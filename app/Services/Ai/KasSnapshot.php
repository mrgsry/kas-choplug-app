<?php

namespace App\Services\Ai;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMonth;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class KasSnapshot
{
    private const MAX_MEMBERS = 300;
    private const MAX_MONTHS_PER_MEMBER = 24;
    private const RECENT_LIMIT = 10;
    private const MONTHS_SHOWN = 6;

    public function toPromptString(): string
    {
        $data = $this->build();
        $limit = max(2000, (int) config('ai.snapshot_max_chars', 40000));
        $json = $this->encode($data);
        if (strlen($json) <= $limit) {
            return $json;
        }

        $data['terpotong'] = true;
        $data['catatan_potongan'] = 'Daftar anggota dipersingkat agar sesuai batas ukuran data.';
        while ($data['anggota_pembayaran'] !== []) {
            $data['anggota_pembayaran'] = array_slice($data['anggota_pembayaran'], 0, intdiv(count($data['anggota_pembayaran']), 2));
            $json = $this->encode($data);
            if (strlen($json) <= $limit) {
                break;
            }
        }

        return $json;
    }

    /** @return array<string, mixed> */
    public function build(): array
    {
        $today = Carbon::today();
        $currentMonth = $today->copy()->startOfMonth();
        $currentKey = $currentMonth->format('Y-m');
        $monthlyFee = Setting::monthlyFee();
        $members = Member::query()->orderBy('name')->get();
        $activeMembers = $members->where('is_active', true)->values();

        $paymentMonths = PaymentMonth::query()->with('payment:id,amount')->get();
        $monthsPerPayment = $paymentMonths->countBy('payment_id');
        $paidByMonth = $paymentMonths->groupBy(fn (PaymentMonth $paid) => $paid->month->format('Y-m'));
        $paidKeysByMember = $paymentMonths->groupBy('member_id')
            ->map(fn (Collection $rows) => $rows->pluck('month')->map(fn (Carbon $month) => $month->format('Y-m'))->sort()->values());

        $monthly = collect(range(self::MONTHS_SHOWN - 1, 0))
            ->map(fn (int $offset) => $currentMonth->copy()->subMonths($offset))
            ->map(function (Carbon $period) use ($paidByMonth, $activeMembers, $monthsPerPayment) {
                $rows = $paidByMonth->get($period->format('Y-m'), collect());
                $paidIds = $rows->pluck('member_id')->unique()->all();
                $collected = $rows->sum(function (PaymentMonth $paid) use ($monthsPerPayment) {
                    $monthsInPayment = (int) $monthsPerPayment->get($paid->payment_id, 0);

                    return $monthsInPayment > 0 ? ($paid->payment?->amount ?? 0) / $monthsInPayment : 0;
                });

                return [
                    'bulan' => $period->format('Y-m'),
                    'lunas' => $activeMembers->whereIn('id', $paidIds)->count(),
                    'belum' => $activeMembers->whereNotIn('id', $paidIds)->count(),
                    'terkumpul' => (int) round($collected),
                ];
            })->all();

        $withPhone = (bool) config('ai.include_phone', false);

        $membersPayload = $members->take(self::MAX_MEMBERS)->map(function (Member $member) use ($paidKeysByMember, $withPhone) {
            $paidMonths = $paidKeysByMember->get($member->id, collect());
            $row = [
                'nama' => $member->name,
                'panggilan' => $member->nickname,
                'sejak' => $member->joined_at->copy()->startOfMonth()->format('Y-m'),
                'aktif' => (bool) $member->is_active,
                'bulan_lunas' => $paidMonths->take(-self::MAX_MONTHS_PER_MEMBER)->values()->all(),
            ];
            if ($withPhone && filled($member->phone)) {
                $row['telepon'] = $member->phone;
            }

            return $row;
        })->values()->all();

        $paidThisMonthIds = ($paidByMonth->get($currentKey) ?? collect())->pluck('member_id')->unique()->all();
        $unpaidThisMonth = $activeMembers->whereNotIn('id', $paidThisMonthIds)->map(function (Member $member) use ($paidKeysByMember, $currentMonth, $monthlyFee, $withPhone) {
            $paidMonths = $paidKeysByMember->get($member->id, collect());
            $joined = $member->joined_at->copy()->startOfMonth();
            $unpaidMonths = $this->unpaidMonthsCount($joined, $currentMonth, $paidMonths);
            $row = [
                'nama' => $member->name,
                'panggilan' => $member->nickname,
                'sejak' => $joined->format('Y-m'),
                'tunggakan_bulan' => $unpaidMonths,
                'tunggakan_rupiah' => $unpaidMonths * $monthlyFee,
                'terakhir_bayar' => $paidMonths->last(),
            ];
            if ($withPhone && filled($member->phone)) {
                $row['telepon'] = $member->phone;
            }

            return $row;
        })->values()->all();

        return [
            'hari_ini' => $today->toDateString(),
            'bulan_berjalan' => $currentKey,
            'tarif_iuran_bulanan' => $monthlyFee,
            'jumlah_anggota' => [
                'total' => $members->count(),
                'aktif' => $activeMembers->count(),
                'nonaktif' => $members->count() - $activeMembers->count(),
            ],
            'keuangan' => $this->financeTotals(),
            'iuran_per_bulan_terakhir' => $monthly,
            'belum_bayar_bulan_ini' => $unpaidThisMonth,
            'anggota_pembayaran' => $membersPayload,
            'pembayaran_terakhir' => $this->recentPayments(),
            'transaksi_terakhir' => $this->recentTransactions(),
            'catatan' => 'Terkumpul per bulan dihitung pro-rata dari nominal pembayaran tercatat. Tunggakan dihitung memakai tarif bulanan saat ini.',
        ];
    }

    /** @return array<string, int> */
    private function financeTotals(): array
    {
        $paymentsTotal = (int) Payment::sum('amount');
        // Transaksi ber-payment_id adalah cermin iuran anggota agar tidak terhitung dua kali.
        $incomeTotal = (int) Transaction::where('type', 'income')->whereNull('payment_id')->sum('amount');
        $expenseTotal = (int) Transaction::where('type', 'expense')->sum('amount');

        return [
            'iuran_terkumpul' => $paymentsTotal,
            'transaksi_masuk' => $incomeTotal,
            'total_pemasukan' => $paymentsTotal + $incomeTotal,
            'total_pengeluaran' => $expenseTotal,
            'saldo' => $paymentsTotal + $incomeTotal - $expenseTotal,
        ];
    }


    /** @return array<int, array<string, mixed>> */
    private function recentPayments(): array
    {
        return Payment::query()
            ->with(['member:id,name', 'months:id,payment_id,month'])
            ->latest('paid_at')->latest('id')
            ->limit(self::RECENT_LIMIT)->get()
            ->map(fn (Payment $payment) => [
                'tanggal' => $payment->paid_at->toDateString(),
                'nama' => $payment->member?->name,
                'jumlah' => (int) $payment->amount,
                'bulan_terbayar' => $payment->months->map(fn (PaymentMonth $month) => $month->month->format('Y-m'))->sort()->values()->all(),
                'catatan' => $payment->note,
            ])->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function recentTransactions(): array
    {
        return Transaction::query()
            ->whereNull('payment_id')
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->limit(self::RECENT_LIMIT)->get()
            ->map(fn (Transaction $transaction) => [
                'tanggal' => $transaction->occurred_at->toDateString(),
                'jenis' => $transaction->type === 'income' ? 'pemasukan' : 'pengeluaran',
                'keterangan' => $transaction->description,
                'jumlah' => (int) $transaction->amount,
                'catatan' => $transaction->note,
            ])->all();
    }

    /** @param Collection<int, string> $paidKeys */
    private function unpaidMonthsCount(Carbon $joined, Carbon $currentMonth, Collection $paidKeys): int
    {
        $total = (($currentMonth->year - $joined->year) * 12) + ($currentMonth->month - $joined->month) + 1;
        if ($total <= 0) {
            return 0;
        }

        $paidInRange = $paidKeys->filter(function (string $key) use ($joined, $currentMonth) {
            $month = Carbon::createFromFormat('Y-m', $key)->startOfMonth();

            return $month->gte($joined) && $month->lte($currentMonth);
        })->count();

        return max(0, $total - $paidInRange);
    }

    /** @param array<string, mixed> $data */
    private function encode(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
