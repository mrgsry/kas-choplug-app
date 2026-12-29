<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Services\Billing\TagihanMessage;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TagihanMessageTest extends TestCase
{
    public function test_phone_numbers_are_normalized_to_international_format(): void
    {
        $this->assertSame('6281234567890', TagihanMessage::normalizePhone('081234567890'));
        $this->assertSame('6281234567890', TagihanMessage::normalizePhone('+62 812-3456-7890'));
        $this->assertSame('6281234567890', TagihanMessage::normalizePhone('81234567890'));
        $this->assertSame('6281234567890', TagihanMessage::normalizePhone('6281234567890'));
    }

    public function test_invalid_phone_numbers_are_rejected(): void
    {
        $this->assertNull(TagihanMessage::normalizePhone(null));
        $this->assertNull(TagihanMessage::normalizePhone(''));
        $this->assertNull(TagihanMessage::normalizePhone('0812'));
        $this->assertNull(TagihanMessage::normalizePhone('021-5551234'));
        $this->assertNull(TagihanMessage::normalizePhone('6281234567890123456'));
    }

    public function test_message_contains_member_period_fee_due_date_and_qris_link(): void
    {
        $member = new Member(['name' => 'Ayu Lestari', 'nickname' => 'Ayu']);
        $month = Carbon::createFromFormat('Y-m', '2026-12')->startOfMonth();
        $dueDate = Carbon::create(2026, 12, 29);

        $text = TagihanMessage::text($member, $month, 25000, $dueDate, 'https://kas.example/publik/qris');

        $this->assertStringContainsString('Ayu Lestari (Ayu)', $text);
        $this->assertStringContainsString('Periode     : Desember 2026', $text);
        $this->assertStringContainsString('Nominal     : Rp 25.000', $text);
        $this->assertStringContainsString('Jatuh tempo : 29 Desember 2026', $text);
        $this->assertStringContainsString('Status      : Belum dibayar', $text);
        $this->assertStringContainsString('https://kas.example/publik/qris', $text);
    }

    public function test_whatsapp_url_encodes_message_and_requires_valid_phone(): void
    {
        $text = "Halo Ayu\nTagihan Desember 2026 & QRIS";
        $url = TagihanMessage::whatsappUrl('0812-3456-7890', $text);

        $this->assertSame('https://wa.me/6281234567890?text='.rawurlencode($text), $url);
        $this->assertNull(TagihanMessage::whatsappUrl(null, $text));
        $this->assertNull(TagihanMessage::whatsappUrl('0812', $text));
    }
}
