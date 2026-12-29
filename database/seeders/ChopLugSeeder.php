<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMonth;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ChopLugSeeder extends Seeder
{
    private const MEMBERS = [
        ['Ikhsan Setiawan', 'El Bibir'],
        ['Hasbi Hardian', 'El Resik'],
        ['Iqbal Taufik', 'Pengepul Pokemon'],
        ['Master Fauza', 'Yteam Senior'],
        ['Dany Saripudin', 'El Berusaha Berguna'],
        ['Robertus Adam', 'El Marlong'],
        ['Shandy Wibisono', 'El Pokalis'],
        ['Syarif', 'El Telanjang Dada'],
        ['Rinaldi Rachman', 'El Erte'],
        ['Asinth Maratimbo', 'El Donatur'],
        ['Irvan Azri', 'El Serius'],
        ['Hidayat', 'El Sotoy'],
    ];

    private const JOINED_AT = '2026-01-01';

    private const PAID_FROM = '2026-01';

    private const PAID_UNTIL = '2026-11';

    private const NOTE_PREFIX = 'Iuran kas ';

    public function run(): void
    {
        $fee = Setting::monthlyFee();
        $periods = $this->paidPeriods();

        foreach (self::MEMBERS as [$name, $nickname]) {
            DB::transaction(function () use ($name, $nickname, $fee, $periods) {
                $member = Member::updateOrCreate(
                    ['name' => $name],
                    ['nickname' => $nickname, 'joined_at' => self::JOINED_AT, 'is_active' => true],
                );

                foreach ($periods as $period) {
                    $month = $period->toDateString();
                    $recorded = PaymentMonth::with('payment')->where('member_id', $member->id)->where('month', $month)->first();

                    if ($recorded) {
                        $this->syncAmount($recorded, $fee);
                        continue;
                    }

                    $payment = Payment::create([
                        'member_id' => $member->id,
                        'amount' => $fee,
                        'paid_at' => $period->copy()->day(5)->toDateString(),
                        'note' => self::NOTE_PREFIX.$period->translatedFormat('F Y'),
                    ]);

                    $payment->months()->create(['member_id' => $member->id, 'month' => $month]);
                }
            });
        }
    }

    /** Samakan nominal payment hasil seeder dengan tarif kas yang berlaku saat ini. */
    private function syncAmount(PaymentMonth $recorded, int $fee): void
    {
        $payment = $recorded->payment;
        if (! $payment || ! str_starts_with((string) $payment->note, self::NOTE_PREFIX)) {
            return;
        }

        $expected = $fee * $payment->months()->count();
        if ($payment->amount !== $expected) {
            $payment->update(['amount' => $expected]);
        }
    }

    /** Bulan yang sudah lunas: Januari 2026 sampai November 2026 (Desember 2026 belum dibayar). */
    private function paidPeriods()
    {
        $start = Carbon::createFromFormat('Y-m', self::PAID_FROM)->startOfMonth();
        $end = Carbon::createFromFormat('Y-m', self::PAID_UNTIL)->startOfMonth();

        $periods = [];
        for ($period = $start->copy(); $period->lte($end); $period->addMonth()) {
            $periods[] = $period->copy();
        }

        return $periods;
    }
}
