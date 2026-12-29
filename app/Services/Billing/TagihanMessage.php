<?php

namespace App\Services\Billing;

use App\Models\Member;
use Illuminate\Support\Carbon;

class TagihanMessage
{
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        // Nomor seluler Indonesia selalu diawali 8 setelah kode negara; nomor rumah (21, 22, ...) ditolak.
        if (! str_starts_with($digits, '8')) {
            return null;
        }

        $normalized = '62'.$digits;
        $length = strlen($normalized);

        return $length >= 10 && $length <= 15 ? $normalized : null;
    }

    public static function text(Member $member, Carbon $month, int $amount, Carbon $dueDate, string $qrisUrl): string
    {
        $nickname = $member->nickname ? ' ('.$member->nickname.')' : '';

        return implode("\n", [
            'Halo '.$member->name.', berikut rincian tagihan kas '.config('app.name').':',
            '',
            'Nama        : '.$member->name.$nickname,
            'Periode     : '.$month->copy()->translatedFormat('F Y'),
            'Nominal     : Rp '.number_format($amount, 0, ',', '.'),
            'Jatuh tempo : '.$dueDate->copy()->translatedFormat('d F Y'),
            'Status      : Belum dibayar',
            '',
            'Silakan scan QRIS berikut untuk membayar:',
            $qrisUrl,
            '',
            'Setelah membayar, mohon kirim bukti transfer ke admin. Terima kasih.',
        ]);
    }

    public static function whatsappUrl(?string $phone, string $text): ?string
    {
        $number = self::normalizePhone($phone);

        return $number === null ? null : 'https://wa.me/'.$number.'?text='.rawurlencode($text);
    }
}
