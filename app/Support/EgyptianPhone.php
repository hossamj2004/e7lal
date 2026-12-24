<?php

namespace App\Support;

class EgyptianPhone
{
    /**
     * Strip non-digits and normalize common Egyptian mobile formats.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        // +20 / 0020 / 20 prefix
        if (str_starts_with($digits, '0020')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '20') && strlen($digits) >= 12) {
            return $digits;
        }

        // Local 01xxxxxxxxx → 201xxxxxxxxx
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '20' . substr($digits, 1);
        }

        // 1xxxxxxxxx (missing leading 0)
        if (str_starts_with($digits, '1') && strlen($digits) === 10) {
            return '20' . $digits;
        }

        return $digits;
    }

    /**
     * Display-friendly local Egyptian number when possible.
     */
    public static function display(?string $phone): string
    {
        $normalized = self::normalize($phone);

        if ($normalized && str_starts_with($normalized, '20') && strlen($normalized) === 12) {
            return '0' . substr($normalized, 2);
        }

        return trim((string) $phone);
    }

    /**
     * WhatsApp deep link: https://wa.me/20...
     */
    public static function whatsappUrl(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if (!$normalized) {
            return null;
        }

        return 'https://wa.me/' . $normalized;
    }

    /**
     * tel: link using local display form when possible.
     */
    public static function telUrl(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if (!$normalized) {
            return null;
        }

        if (str_starts_with($normalized, '20') && strlen($normalized) === 12) {
            return 'tel:0' . substr($normalized, 2);
        }

        return 'tel:+' . $normalized;
    }
}
