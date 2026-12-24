<?php

namespace Tests\Unit;

use App\Support\EgyptianPhone;
use App\Support\WhatsAppChatParser;
use Tests\TestCase;

class EgyptianPhoneTest extends TestCase
{
    public function test_normalize_local_mobile(): void
    {
        $this->assertSame('201098765432', EgyptianPhone::normalize('01098765432'));
    }

    public function test_whatsapp_url(): void
    {
        $this->assertSame('https://wa.me/201098765432', EgyptianPhone::whatsappUrl('01098765432'));
    }

    public function test_chat_parser_splits_classic_export(): void
    {
        $raw = "12/24/24, 10:30 - أحمد: مرحبا\n12/24/24, 10:31 - Hossam: أهلاً";
        $parsed = WhatsAppChatParser::parse($raw, 'أحمد');

        $this->assertCount(2, $parsed);
        $this->assertSame('incoming', $parsed[0]['direction']);
        $this->assertSame('outgoing', $parsed[1]['direction']);
        $this->assertSame('مرحبا', $parsed[0]['body']);
    }

    public function test_chat_parser_falls_back_to_note_for_plain_text(): void
    {
        $parsed = WhatsAppChatParser::parse("سطر واحد بدون تنسيق واتساب");
        $this->assertCount(1, $parsed);
        $this->assertSame('note', $parsed[0]['direction']);
    }
}
