<?php

namespace Tests\Unit;

use App\Services\Billing\QrisLink;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class QrisLinkTest extends TestCase
{
    public function test_url_uses_short_encrypted_path(): void
    {
        $url = QrisLink::url();

        $this->assertMatchesRegularExpression('#/q/[A-Za-z0-9_-]{40,255}$#', $url);
        $this->assertStringNotContainsString('qris', $url);
        $this->assertStringNotContainsString('/publik/', $url);
    }

    public function test_token_is_url_safe_and_does_not_contain_payload(): void
    {
        $token = QrisLink::token(7);

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{40,255}$/', $token);
        $this->assertLessThanOrEqual(44, strlen($token));
        $this->assertStringNotContainsString('qris', $token);
        $this->assertStringNotContainsString('ref', $token);
    }

    public function test_tokens_with_and_without_member_reference_are_valid(): void
    {
        $this->assertTrue(QrisLink::isValid(QrisLink::token()));
        $this->assertTrue(QrisLink::isValid(QrisLink::token(7)));
    }

    public function test_malformed_and_altered_tokens_are_rejected(): void
    {
        $this->assertFalse(QrisLink::isValid(null));
        $this->assertFalse(QrisLink::isValid(''));
        $this->assertFalse(QrisLink::isValid('acak'));
        $this->assertFalse(QrisLink::isValid(str_repeat('a', 60)));

        $token = QrisLink::token();

        $this->assertFalse(QrisLink::isValid(substr($token, 0, -1)));
        $this->assertFalse(QrisLink::isValid(strrev($token)));
    }

    public function test_tokens_from_other_source_or_version_are_rejected(): void
    {
        // Token lama (format Crypt::encryptString) dan token acak bersih harus ditolak.
        $legacy = rtrim(strtr(Crypt::encryptString(json_encode(['p' => 'qris', 'v' => 1])), '+/', '-_'), '=');

        $this->assertFalse(QrisLink::isValid($legacy));
        $this->assertFalse(QrisLink::isValid(rtrim(strtr(base64_encode(random_bytes(33)), '+/', '-_'), '=')));
    }
}
