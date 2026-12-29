<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        Setting::setMonthlyFee(50000);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function member(string $name, string $joinedAt = '2026-01-01'): Member
    {
        return Member::create([
            'name' => $name,
            'phone' => '081234567890',
            'joined_at' => $joinedAt,
            'is_active' => true,
        ]);
    }

    private function markPaid(Member $member, string $month, int $amount = 50000): Payment
    {
        $payment = Payment::create([
            'member_id' => $member->id,
            'amount' => $amount,
            'paid_at' => $month.'-05',
        ]);
        $payment->months()->create(['member_id' => $member->id, 'month' => $month.'-01']);

        return $payment;
    }

    public function test_status_summary_reconciles_paid_single_arrears_and_two_month_arrears(): void
    {
        Carbon::setTestNow('2026-12-10 09:00:00');
        $lunas = $this->member('Ayu Lestari');
        $singleArrears = $this->member('Budi Santoso');
        $doubleArrears = $this->member('Citra Dewi');
        $newcomer = $this->member('Dwi Anggraini', '2026-12-05');
        $this->member('Eka Mendatang', '2027-01-01');

        foreach (range(1, 12) as $month) {
            $this->markPaid($lunas, sprintf('2026-%02d', $month));
        }
        foreach (range(1, 11) as $month) {
            $this->markPaid($singleArrears, sprintf('2026-%02d', $month));
        }
        foreach (range(1, 9) as $month) {
            $this->markPaid($doubleArrears, sprintf('2026-%02d', $month));
        }

        $response = $this->get('/admin')->assertOk();

        $summary = $response->viewData('statusSummary');
        $this->assertSame(4, $response->viewData('totalMembers'));
        $this->assertSame(1, $summary['lunas']['count']);
        $this->assertSame(2, $summary['belum']['count']);
        $this->assertSame(1, $summary['menunggak']['count']);
        $this->assertSame(25.0, $summary['lunas']['percent']);
        $this->assertSame(50.0, $summary['belum']['percent']);
        $this->assertSame(100000, $summary['belum']['amount']);
        $this->assertSame(150000, $summary['menunggak']['amount']);
        $this->assertSame(50000, $response->viewData('collected'));

        $rows = $response->viewData('rows')->keyBy(fn ($row) => $row['member']->name);
        $this->assertSame('lunas', $rows['Ayu Lestari']['status']);
        $this->assertSame(0, $rows['Ayu Lestari']['arrears']);
        $this->assertSame('belum', $rows['Budi Santoso']['status']);
        $this->assertSame(1, $rows['Budi Santoso']['arrears']);
        $this->assertSame('menunggak', $rows['Citra Dewi']['status']);
        $this->assertSame(3, $rows['Citra Dewi']['arrears']);
        $this->assertSame('belum', $rows['Dwi Anggraini']['status']);
        $this->assertFalse($rows->has('Eka Mendatang'));

        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, 'data-member-status="lunas"'));
        $this->assertSame(2, substr_count($html, 'data-member-status="belum"'));
        $this->assertSame(1, substr_count($html, 'data-member-status="menunggak"'));
        $this->assertStringContainsString('Tunggak 3 bln', $html);
        $this->assertStringContainsString('data-status-segment="lunas"', $html);
    }

    public function test_cash_flow_buckets_payments_and_manual_transactions_without_double_counting(): void
    {
        Carbon::setTestNow('2026-12-10 09:00:00');
        $member = $this->member('Ayu Lestari');

        $this->post(route('members.settle', $member), ['month' => '2026-12'])->assertSessionHasNoErrors();
        $this->markPaid($member, '2026-10');
        Transaction::create(['type' => 'income', 'description' => 'Donasi', 'amount' => 15000, 'occurred_at' => '2026-12-03']);
        Transaction::create(['type' => 'expense', 'description' => 'Konsumsi', 'amount' => 5000, 'occurred_at' => '2026-11-20']);

        $response = $this->get('/admin')->assertOk();
        $cashFlow = $response->viewData('cashFlow');
        $buckets = array_combine($cashFlow['keys'], array_map(null, $cashFlow['income'], $cashFlow['expense']));

        $this->assertCount(12, $cashFlow['keys']);
        $this->assertSame('2026-01', $cashFlow['keys'][0]);
        $this->assertSame('2026-12', $cashFlow['keys'][11]);
        // Iuran 50.000 + donasi 15.000; transaksi cermin milik payment tidak boleh dihitung lagi.
        $this->assertSame([65000, 0], $buckets['2026-12']);
        $this->assertSame([0, 5000], $buckets['2026-11']);
        $this->assertSame([50000, 0], $buckets['2026-10']);
        $this->assertSame([0, 0], $buckets['2026-01']);
        $this->assertTrue($cashFlow['has_data']);
        $this->assertSame(65000, $cashFlow['max']);

        $this->assertSame(115000, $response->viewData('incomeTotal'));
        $this->assertSame(5000, $response->viewData('expensesTotal'));
        $this->assertSame(110000, $response->viewData('balance'));
    }

    public function test_month_parameter_shifts_period_and_rejects_invalid_values(): void
    {
        Carbon::setTestNow('2026-12-10 09:00:00');
        $member = $this->member('Ayu Lestari');
        $this->markPaid($member, '2026-10');
        $this->member('Dwi Anggraini', '2026-11-01');

        $october = $this->get('/admin?month=2026-10')->assertOk();
        $this->assertSame('2026-10', $october->viewData('month')->format('Y-m'));
        $this->assertSame(1, $october->viewData('totalMembers'));
        $this->assertSame(1, $october->viewData('statusSummary')['lunas']['count']);
        $october->assertSee('Status iuran Oktober 2026');

        $september = $this->get('/admin?month=2026-09')->assertOk();
        $this->assertSame(0, $september->viewData('statusSummary')['lunas']['count']);
        $this->assertSame(0, $september->viewData('statusSummary')['belum']['count']);
        $this->assertSame(1, $september->viewData('statusSummary')['menunggak']['count']);

        $this->get('/admin?month=ngawur')->assertStatus(302)->assertSessionHasErrors('month');

        // Tanggal 31 tidak boleh membuat bulan pendek meluber ke bulan berikutnya.
        Carbon::setTestNow('2026-12-31 09:00:00');
        $february = $this->get('/admin?month=2026-02')->assertOk();
        $this->assertSame('2026-02', $february->viewData('month')->format('Y-m'));
        $this->assertSame('2025-03', $february->viewData('cashFlow')['keys'][0]);
        $this->assertSame('2026-02', $february->viewData('cashFlow')['keys'][11]);
    }
}
