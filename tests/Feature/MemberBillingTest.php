<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMonth;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserLevel;
use App\Services\Billing\QrisLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function activeMember(string $name = 'Ayu Lestari', array $attributes = []): Member
    {
        return Member::create(array_merge([
            'name' => $name,
            'phone' => '081234567890',
            'joined_at' => '2026-01-01',
            'is_active' => true,
        ], $attributes));
    }

    private function markPaid(Member $member, string $month): Payment
    {
        $payment = Payment::create([
            'member_id' => $member->id,
            'amount' => 50000,
            'paid_at' => $month.'-05',
        ]);
        $payment->months()->create(['member_id' => $member->id, 'month' => $month.'-01']);

        return $payment;
    }

    public function test_billing_button_only_shows_from_billing_day_for_unpaid_active_members(): void
    {
        $unpaid = $this->activeMember('Belum Bayar');
        $paid = $this->activeMember('Sudah Bayar');
        $inactive = $this->activeMember('Anggota Nonaktif', ['is_active' => false]);
        $newcomer = $this->activeMember('Anggota Baru', ['joined_at' => '2027-01-01']);
        $this->markPaid($paid, '2026-12');

        Carbon::setTestNow('2026-12-23 09:00:00');
        $this->get('/members')
            ->assertOk()
            ->assertDontSee(route('members.settle', $unpaid))
            ->assertDontSee('data-tagihan-settle-url', false);

        Carbon::setTestNow('2026-12-24 09:00:00');
        $this->get('/members')
            ->assertOk()
            ->assertSee('data-tagihan-settle-url="'.route('members.settle', $unpaid).'"', false)
            ->assertSee('data-tagihan-period="Desember 2026"', false)
            ->assertSee('data-tagihan-due="29 Desember 2026"', false)
            ->assertDontSee('data-tagihan-settle-url="'.route('members.settle', $paid).'"', false)
            ->assertDontSee('data-tagihan-settle-url="'.route('members.settle', $inactive).'"', false)
            ->assertDontSee('data-tagihan-settle-url="'.route('members.settle', $newcomer).'"', false);
    }
    public function test_due_date_uses_due_day_and_clamps_to_shorter_months(): void
    {
        $member = $this->activeMember('Belum Bayar');

        Carbon::setTestNow('2027-02-25 09:00:00');
        $this->get('/members')
            ->assertOk()
            ->assertSee('data-tagihan-settle-url="'.route('members.settle', $member).'"', false)
            ->assertSee('data-tagihan-due="28 Februari 2027"', false);

        Carbon::setTestNow('2027-03-29 09:00:00');
        $this->get('/members')
            ->assertOk()
            ->assertSee('data-tagihan-due="29 Maret 2027"', false);
    }

    public function test_lunas_button_records_payment_month_and_linked_cash_transaction(): void
    {
        Carbon::setTestNow('2026-12-29 10:15:00');
        Setting::setMonthlyFee(25000);
        $member = $this->activeMember();

        $this->from('/members')
            ->post(route('members.settle', $member), ['month' => '2026-12'])
            ->assertRedirect('/members')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $payment = Payment::sole();
        $this->assertSame($member->id, $payment->member_id);
        $this->assertSame(25000, $payment->amount);
        $this->assertSame('2026-12-29', $payment->paid_at->toDateString());
        $this->assertSame('Pelunasan tagihan iuran Desember 2026', $payment->note);

        $paidMonth = PaymentMonth::sole();
        $this->assertSame($payment->id, $paidMonth->payment_id);
        $this->assertSame($member->id, $paidMonth->member_id);
        $this->assertSame('2026-12', $paidMonth->month->format('Y-m'));

        $transaction = Transaction::sole();
        $this->assertSame($payment->id, $transaction->payment_id);
        $this->assertSame('income', $transaction->type);
        $this->assertSame(25000, $transaction->amount);
        $this->assertSame('2026-12-29', $transaction->occurred_at->toDateString());
        $this->assertSame('Iuran kas Ayu Lestari - Desember 2026', $transaction->description);
        $this->assertSame($payment->id, $transaction->payment->id);
    }

    public function test_settled_billing_is_not_counted_twice_in_cash_totals(): void
    {
        Carbon::setTestNow('2026-12-29 10:15:00');
        Setting::setMonthlyFee(25000);
        $member = $this->activeMember();

        Transaction::create(['type' => 'income', 'description' => 'Donasi', 'amount' => 15000, 'occurred_at' => '2026-12-01']);
        Transaction::create(['type' => 'expense', 'description' => 'Konsumsi', 'amount' => 5000, 'occurred_at' => '2026-12-02']);

        $this->post(route('members.settle', $member), ['month' => '2026-12'])->assertSessionHasNoErrors();

        // Pemasukan 25.000 + 15.000, pengeluaran 5.000 -> saldo 35.000 (bukan 60.000 bila iuran terhitung dua kali).
        $this->get('/transactions')
            ->assertOk()
            ->assertSee('Rp 35.000')
            ->assertSee('Iuran kas Ayu Lestari - Desember 2026')
            ->assertSee('Iuran anggota');

        $this->get('/admin')->assertOk()->assertSee('Rp 35.000');

        $this->get('/?month=2026-12')
            ->assertOk()
            ->assertSee('Rp 35.000')
            ->assertDontSee('Rp 60.000');
    }

    public function test_settle_rejects_duplicate_future_invalid_month_and_inactive_member(): void
    {
        Carbon::setTestNow('2026-12-29 10:15:00');
        $member = $this->activeMember();
        $inactive = $this->activeMember('Anggota Nonaktif', ['is_active' => false]);

        $this->from('/members')->post(route('members.settle', $member), ['month' => '12-2026'])
            ->assertSessionHasErrors('month');
        $this->from('/members')->post(route('members.settle', $member), ['month' => '2027-01'])
            ->assertSessionHasErrors('month');
        $this->from('/members')->post(route('members.settle', $inactive), ['month' => '2026-12'])
            ->assertSessionHasErrors('month');

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_months', 0);
        $this->assertDatabaseCount('transactions', 0);

        $this->from('/members')->post(route('members.settle', $member), ['month' => '2026-12'])
            ->assertSessionHasNoErrors();
        $this->from('/members')->post(route('members.settle', $member), ['month' => '2026-12'])
            ->assertSessionHasErrors('month');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('payment_months', 1);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_read_only_payments_user_cannot_settle_and_sees_no_billing_button(): void
    {
        Carbon::setTestNow('2026-12-29 10:15:00');
        $member = $this->activeMember();
        $level = UserLevel::factory()
            ->withAccess(['members' => 'read', 'payments' => 'read', 'dashboard' => 'read'])
            ->create();
        $viewer = User::factory()->create(['user_level_id' => $level->id]);

        $this->actingAs($viewer)->get('/members')
            ->assertOk()
            ->assertDontSee('data-tagihan-settle-url', false);

        $this->actingAs($viewer)->post(route('members.settle', $member), ['month' => '2026-12'])
            ->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('payment_months', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_linked_cash_transaction_is_guarded_and_removed_with_its_payment(): void
    {
        Carbon::setTestNow('2026-12-29 10:15:00');
        Setting::setMonthlyFee(50000);
        $member = $this->activeMember();

        $this->post(route('members.settle', $member), ['month' => '2026-12'])->assertSessionHasNoErrors();
        $transaction = Transaction::sole();
        $payment = Payment::sole();

        $this->from('/transactions')->put(route('transactions.update', $transaction), [
            'type' => 'expense',
            'description' => 'Diubah manual',
            'amount' => 1000,
            'occurred_at' => '2026-12-29',
        ])->assertSessionHasErrors('transaction');

        $this->from('/transactions')->delete(route('transactions.destroy', $transaction))
            ->assertSessionHasErrors('transaction');

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'type' => 'income',
            'amount' => 50000,
        ]);

        $this->get('/transactions')
            ->assertOk()
            ->assertDontSee(route('transactions.destroy', $transaction), false);

        $this->delete(route('payments.destroy', $payment))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_qris_image_is_served_only_through_encrypted_link(): void
    {
        Storage::fake('public');
        auth()->logout();

        // URL polos sudah tidak dilayani lagi, dan gambar belum ada di disk.
        $this->get('/publik/qris')->assertNotFound();
        $this->get(QrisLink::url())->assertNotFound();

        Storage::disk('public')->put('img/QRIS.jpeg', UploadedFile::fake()->image('QRIS.jpeg')->get());

        // Jalur lama tetap mati walau file sudah ada.
        $this->get('/publik/qris')->assertNotFound();

        $token = QrisLink::token();
        $response = $this->get('/q/'.$token);

        $response->assertOk();
        $this->assertStringContainsString('image/jpeg', (string) $response->headers->get('content-type'));

        // Token yang diubah satu karakter dianggap palsu.
        $tampered = substr($token, 0, -1).(str_ends_with($token, 'A') ? 'B' : 'A');
        $this->get('/q/'.$tampered)->assertNotFound();

        // Token format lama (Crypt::encryptString) sudah tidak berlaku.
        $legacy = rtrim(strtr(Crypt::encryptString(json_encode(['p' => 'qris', 'v' => 1])), '+/', '-_'), '=');
        $this->get('/q/'.$legacy)->assertNotFound();
    }
}
