<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMonth;
use App\Models\Setting;
use App\Models\Transaction;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    private const QRIS_PATH = 'img/QRIS.jpeg';

    public function qris()
    {
        abort_unless(Storage::disk('public')->exists(self::QRIS_PATH), 404);

        return Storage::disk('public')->response(self::QRIS_PATH, 'QRIS.jpeg', [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function settle(Request $request, Member $member)
    {
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);

        if (! $member->is_active) {
            throw ValidationException::withMessages(['month' => 'Anggota tidak aktif sehingga tagihan tidak dapat dicatat.']);
        }

        $month = Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth();
        if ($month->greaterThan(now()->startOfMonth())) {
            throw ValidationException::withMessages(['month' => 'Tagihan untuk bulan yang belum berjalan tidak dapat dilunasi.']);
        }

        $fee = Setting::monthlyFee();
        $label = $month->translatedFormat('F Y');
        $duplicate = ValidationException::withMessages(['month' => "Iuran {$label} untuk {$member->name} sudah tercatat lunas."]);

        try {
            DB::transaction(function () use ($member, $month, $fee, $label, $duplicate) {
                $alreadyPaid = PaymentMonth::query()
                    ->where('member_id', $member->id)
                    ->whereDate('month', $month->toDateString())
                    ->exists();

                if ($alreadyPaid) {
                    throw $duplicate;
                }

                $payment = Payment::create([
                    'member_id' => $member->id,
                    'amount' => $fee,
                    'paid_at' => now()->toDateString(),
                    'note' => 'Pelunasan tagihan iuran '.$label,
                ]);

                $payment->months()->create([
                    'member_id' => $member->id,
                    'month' => $month->toDateString(),
                ]);

                Transaction::create([
                    'payment_id' => $payment->id,
                    'type' => 'income',
                    'description' => Str::limit("Iuran kas {$member->name} - {$label}", 160, ''),
                    'amount' => $fee,
                    'occurred_at' => now()->toDateString(),
                    'note' => 'Otomatis dari tombol Lunas tagihan anggota.',
                ]);
            });
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'payment_months.member_id, payment_months.month')) {
                throw $exception;
            }
            throw $duplicate;
        }

        return back()->with('success', "Pembayaran iuran {$member->name} periode {$label} berhasil dicatat dan masuk ke transaksi kas.");
    }
}
