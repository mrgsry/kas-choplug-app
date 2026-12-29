<?php

namespace App\Services\Billing;

use RuntimeException;

/**
 * Token tautan gambar QRIS publik.
 *
 * URL polos /publik/qris sudah dihapus; gambar hanya bisa dibuka lewat token
 * pendek (44 karakter) hasil AES-256-GCM dengan kunci turunan APP_KEY. Kunci
 * diikat ke purpose "qris" sehingga token fitur lain tidak berlaku di sini.
 */
class QrisLink
{
    private const PURPOSE = 'qris';

    private const VERSION = 1;

    private const CIPHER = 'aes-256-gcm';

    private const IV_LENGTH = 12;

    private const TAG_LENGTH = 16;

    private const PAYLOAD_LENGTH = 5;

    private const PATTERN = '/^[A-Za-z0-9_-]{40,255}$/';

    public static function url(?int $memberId = null): string
    {
        return route('public.qris', ['token' => self::token($memberId)]);
    }

    public static function token(?int $memberId = null): string
    {
        $iv = random_bytes(self::IV_LENGTH);
        $plain = chr(self::VERSION).pack('N', $memberId ?? 0);
        $tag = '';

        $cipher = openssl_encrypt($plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);

        if ($cipher === false) {
            throw new RuntimeException('Token QRIS gagal dibuat.');
        }

        return rtrim(strtr(base64_encode($iv.$cipher.$tag), '+/', '-_'), '=');
    }

    public static function isValid(?string $token): bool
    {
        if ($token === null || preg_match(self::PATTERN, $token) !== 1) {
            return false;
        }

        $raw = base64_decode(strtr($token, '-_', '+/'), true);

        if ($raw === false || strlen($raw) <= self::IV_LENGTH + self::TAG_LENGTH) {
            return false;
        }

        $plain = openssl_decrypt(
            substr($raw, self::IV_LENGTH, -self::TAG_LENGTH),
            self::CIPHER,
            self::key(),
            OPENSSL_RAW_DATA,
            substr($raw, 0, self::IV_LENGTH),
            substr($raw, -self::TAG_LENGTH),
        );

        // Isi token tidak pernah dipakai untuk otorisasi; cukup utuh, versi dikenal, dan panjang sesuai.
        return $plain !== false
            && strlen($plain) === self::PAYLOAD_LENGTH
            && ord($plain[0]) === self::VERSION;
    }

    private static function key(): string
    {
        $appKey = (string) config('app.key');
        $appKey = str_starts_with($appKey, 'base64:') ? (string) base64_decode(substr($appKey, 7)) : $appKey;

        // 32 byte dan terikat purpose; rotasi APP_KEY otomatis membatalkan semua tautan lama.
        return hash_hmac('sha256', self::PURPOSE, $appKey, true);
    }
}
