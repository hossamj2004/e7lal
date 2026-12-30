<?php

namespace App\Support;

use Carbon\Carbon;

class WhatsAppChatParser
{
    /**
     * Parse a pasted WhatsApp / bulk transcript into message rows.
     *
     * @return array<int, array{direction:string,body:string,sender_label:?string,sent_at:?Carbon}>
     */
    public static function parse(string $raw, ?string $clientName = null): array
    {
        $raw = str_replace("\r\n", "\n", trim($raw));

        if ($raw === '') {
            return [];
        }

        $lines = explode("\n", $raw);
        $messages = [];
        $current = null;

        $patterns = [
            // [12/24/2024, 10:30:00 AM] Name: message
            '/^\[(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4}),?\s+(\d{1,2}:\d{2}(?::\d{2})?(?:\s*[APap][Mm])?)\]\s*([^:]+):\s*(.*)$/u',
            // 12/24/24, 10:30 - Name: message  (classic export)
            '/^(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4}),?\s+(\d{1,2}:\d{2}(?::\d{2})?(?:\s*[APap][Mm])?)\s*[-–]\s*([^:]+):\s*(.*)$/u',
            // 24/12/2024 10:30:00 - Name: message
            '/^(\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4})\s+(\d{1,2}:\d{2}(?::\d{2})?)\s*[-–]\s*([^:]+):\s*(.*)$/u',
        ];

        foreach ($lines as $line) {
            $matched = false;

            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $line, $m)) {
                    if ($current !== null) {
                        $messages[] = $current;
                    }

                    $sender = trim($m[3]);
                    $body = $m[4];
                    $sentAt = self::parseDateTime($m[1], $m[2]);

                    $current = [
                        'direction' => self::guessDirection($sender, $clientName),
                        'body' => $body,
                        'sender_label' => $sender,
                        'sent_at' => $sentAt,
                    ];
                    $matched = true;
                    break;
                }
            }

            if (!$matched) {
                if ($current === null) {
                    // Orphan line before any header — treat as a single note block later
                    $current = [
                        'direction' => 'note',
                        'body' => $line,
                        'sender_label' => null,
                        'sent_at' => now(),
                    ];
                } else {
                    $current['body'] .= "\n" . $line;
                }
            }
        }

        if ($current !== null) {
            $messages[] = $current;
        }

        if (count($messages) === 0) {
            return [[
                'direction' => 'note',
                'body' => $raw,
                'sender_label' => null,
                'sent_at' => now(),
            ]];
        }

        return $messages;
    }

    protected static function parseDateTime(string $date, string $time): ?Carbon
    {
        $candidates = [
            'd/m/Y H:i:s',
            'd/m/Y H:i',
            'd/m/y H:i:s',
            'd/m/y H:i',
            'm/d/Y H:i:s',
            'm/d/Y H:i',
            'm/d/y H:i:s',
            'm/d/y H:i',
            'd-m-Y H:i:s',
            'd-m-Y H:i',
            'd.m.Y H:i:s',
            'd.m.Y H:i',
            'd/m/Y h:i:s A',
            'd/m/Y h:i A',
            'm/d/Y h:i:s A',
            'm/d/Y h:i A',
            'd/m/y h:i A',
            'm/d/y h:i A',
        ];

        $combined = trim($date) . ' ' . trim($time);

        foreach ($candidates as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $combined);
                if ($parsed !== false) {
                    return $parsed;
                }
            } catch (\Throwable) {
                // try next
            }
        }

        try {
            return Carbon::parse($combined);
        } catch (\Throwable) {
            return now();
        }
    }

    protected static function guessDirection(string $sender, ?string $clientName): string
    {
        $senderLower = mb_strtolower(trim($sender));
        $clientLower = $clientName ? mb_strtolower(trim($clientName)) : null;

        $ownerHints = ['hossam', 'حسام', 'e7lal', 'احلال', 'grok bot', 'you', 'أنت', 'انت'];

        foreach ($ownerHints as $hint) {
            if (str_contains($senderLower, $hint)) {
                return 'outgoing';
            }
        }

        if ($clientLower && (str_contains($senderLower, $clientLower) || str_contains($clientLower, $senderLower))) {
            return 'incoming';
        }

        return 'incoming';
    }
}
