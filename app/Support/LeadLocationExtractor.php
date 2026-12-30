<?php

namespace App\Support;

class LeadLocationExtractor
{
    /**
     * Canonical city => [canonical Arabic name, governorate?, aliases].
     * Longer aliases are matched first.
     */
    private const CITIES = [
        ['العاشر من رمضان', false, ['العاشر من رمضان', 'العاشر', '10th of Ramadan City', '10th of Ramadan']],
        ['بدر', false, ['مدينة بدر', 'بدر', 'Badr City']],
        ['الشروق', false, ['الشروق', 'El Shorouk', 'Shorouk']],
        ['بلبيس', false, ['بلبيس', 'Bilbeis']],
        ['التجمع الخامس', false, ['التجمع الخامس', 'Fifth Settlement']],
        ['التجمع الأول', false, ['التجمع الأول']],
        ['التجمع', false, ['التجمع']],
        ['القاهرة الجديدة', false, ['القاهرة الجديدة', 'New Cairo']],
        ['أرض اللواء', false, ['أرض اللواء']],
        ['بلقاس', false, ['بلقاس']],
        ['شبرا الخيمة', false, ['شبرا الخيمة', 'Shubra El Kheima']],
        ['شبرا', false, ['شبرا']],
        ['الخانكة', false, ['الخانكة']],
        ['العتبة', false, ['العتبة']],
        ['عين الصيرة', false, ['عين الصيرة']],
        ['شبين القناطر', false, ['شبين القناطر']],
        ['شبين الكوم', false, ['شبين الكوم']],
        ['طوخ', false, ['طوخ']],
        ['المعادي', false, ['المعادي', 'Maadi']],
        ['قويسنا', false, ['قويسنا']],
        ['الغردقة', false, ['الغردقة', 'Hurghada']],
        ['سفاجا', false, ['سفاجا', 'Safaga']],
        ['بولاق الدكرور', false, ['بولاق الدكرور']],
        ['بولاق أبو العلا', false, ['بولاق أبو العلا']],
        ['مطروح', false, ['مرسى مطروح', 'مطروح']],
        ['حدائق الأهرام', false, ['حدائق الأهرام']],
        ['الهرم', false, ['الهرم', 'هرم']],
        ['بورسعيد', false, ['بورسعيد', 'Port Said']],
        ['مغاغة', false, ['مغاغة']],
        ['العبور', false, ['العبور الجديدة', 'العبور', 'Obour']],
        ['حدائق القبة', false, ['حدائق القبة']],
        ['مدينة نصر', false, ['مدينة نصر', 'Nasr City']],
        ['أشمون', false, ['أشمون', 'إشمون']],
        ['الفيوم', false, ['الفيوم', 'Fayoum']],
        ['المقطم', false, ['المقطم', 'Mokattam']],
        ['الصف', false, ['الصف']],
        ['المنصورة', false, ['المنصورة', 'Mansoura']],
        ['أبو كبير', false, ['أبو كبير', 'أبوكبير']],
        ['المرج', false, ['المرج الجديدة', 'المرج']],
        ['بنها', false, ['بنها', 'Banha']],
        ['حلوان', false, ['حلوان', 'Helwan']],
        ['عين شمس', false, ['عين شمس', 'Ain Shams']],
        ['الأميرية', false, ['الأميرية']],
        ['الزقازيق', false, ['الزقازيق', 'Zagazig']],
        ['منوف', false, ['منوف']],
        ['6 أكتوبر', false, ['6 أكتوبر', '٦ أكتوبر', 'السادس من أكتوبر', 'أكتوبر', '6th of October']],
        ['ميت غمر', false, ['ميت غمر']],
        ['فيصل', false, ['فيصل']],
        ['قليوب', false, ['قليوب']],
        ['القاهرة', true, ['القاهرة', 'Cairo']],
        ['الجيزة', true, ['الجيزة', 'Giza']],
        ['الإسكندرية', false, ['الإسكندرية', 'اسكندرية', 'Alexandria']],
        ['المنوفية', true, ['المنوفية']],
        ['القليوبية', true, ['القليوبية']],
        ['الشرقية', true, ['الشرقية']],
        ['المنيا', false, ['المنيا']],
        ['البحر الأحمر', true, ['البحر الأحمر']],
        ['الدقهلية', true, ['الدقهلية']],
        ['الغربية', true, ['الغربية']],
        ['البحيرة', true, ['البحيرة']],
        ['أسيوط', false, ['أسيوط']],
        ['سوهاج', false, ['سوهاج']],
        ['قنا', false, ['قنا']],
        ['الأقصر', false, ['الأقصر']],
        ['أسوان', false, ['أسوان']],
        ['بني سويف', false, ['بني سويف']],
        ['الإسماعيلية', false, ['الإسماعيلية', 'Ismailia']],
        ['السويس', false, ['السويس']],
        ['دمياط', false, ['دمياط']],
        ['طنطا', false, ['طنطا', 'Tanta']],
        ['المحلة الكبرى', false, ['المحلة الكبرى']],
        ['كفر الشيخ', false, ['كفر الشيخ']],
        ['دمنهور', false, ['دمنهور']],
        ['السلام', false, ['مدينة السلام']],
        ['الرحاب', false, ['الرحاب']],
        ['مدينتي', false, ['مدينتي']],
        ['مصر الجديدة', false, ['مصر الجديدة', 'Heliopolis']],
        ['الشيخ زايد', false, ['الشيخ زايد']],
        ['حدائق أكتوبر', false, ['حدائق أكتوبر']],
        ['زهراء المعادي', false, ['زهراء المعادي']],
        ['زهراء مدينة نصر', false, ['زهراء مدينة نصر']],
        ['الزاوية الحمراء', false, ['الزاوية الحمراء']],
        ['شبرامنت', false, ['شبرامنت']],
        ['إمبابة', false, ['إمبابة']],
        ['الدقي', false, ['الدقي']],
        ['المهندسين', false, ['المهندسين']],
        ['العجوزة', false, ['العجوزة']],
        ['الزمالك', false, ['الزمالك']],
        ['وسط البلد', false, ['وسط البلد']],
        ['السيدة زينب', false, ['السيدة زينب']],
        ['الزيتون', false, ['الزيتون']],
        ['المطرية', false, ['المطرية']],
        ['دار السلام', false, ['دار السلام']],
        ['العباسية', false, ['العباسية']],
        ['الواحات', false, ['الواحات']],
        ['القرين', false, ['القرين']],
        ['فاقوس', false, ['فاقوس']],
        ['ههيا', false, ['ههيا']],
        ['الحسينية', false, ['الحسينية']],
        ['المنزلة', false, ['المنزلة']],
        ['طلخا', false, ['طلخا']],
        ['الخصوص', false, ['الخصوص']],
        ['القناطر الخيرية', false, ['القناطر الخيرية']],
        ['مدينة المستقبل', false, ['مدينة المستقبل', 'مستقبل سيتي']],
        ['15 مايو', false, ['15 مايو']],
        ['التبين', false, ['التبين']],
        ['أطفيح', false, ['أطفيح']],
        ['العياط', false, ['العياط']],
        ['أوسيم', false, ['أوسيم']],
        ['كرداسة', false, ['كرداسة']],
        ['الوراق', false, ['الوراق']],
        ['العامرية', false, ['العامرية']],
    ];

    public static function normalize(string $text): string
    {
        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text) ?? $text;
        $text = strtr($text, [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ى' => 'ي', 'ة' => 'ه',
        ]);

        return mb_strtolower($text);
    }

    private static function aliases(): array
    {
        static $aliases = null;
        if ($aliases !== null) {
            return $aliases;
        }
        $aliases = [];
        foreach (self::CITIES as [$city, $broad, $names]) {
            $city = trim($city);
            foreach ($names as $name) {
                $n = self::normalize($name);
                $aliases[$n] = ['city' => $city, 'broad' => $broad];
            }
        }
        uksort($aliases, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));

        return $aliases;
    }

    public static function cities(): array
    {
        return array_values(array_unique(array_map(
            fn ($c) => trim($c[0]),
            array_filter(self::CITIES, fn ($c) => !empty($c[2]))
        )));
    }

    /** Extract only locations stated in the supplied fields. */
    public static function extract(array $fields): array
    {
        $matches = [];
        $registration = [];
        $details = null;
        $order = 0;

        foreach ($fields as $field => $raw) {
            if (!is_string($raw) || trim($raw) === '') {
                continue;
            }

            // Our own offered car and the Marketplace search area are not the client's location.
            $text = preg_replace('/مستهدف\s+بدل\s+ب[ـ]?\s*.*?(?=\||$)/us', ' ', $raw) ?? $raw;
            $text = preg_replace('/Facebook\s+Marketplace\s+Vehicles\s*[،,]?\s*[^.،,\n]*\.?/iu', ' ', $text) ?? $text;

            // Publication dates and other date references are not the October city.
            $text = preg_replace('/(?:منشور|نشر|تاريخ)[^)\n]*\)/u', ' ', $text) ?? $text;
            $text = preg_replace('/(?<![\p{L}\p{N}])(?:[0-9٠-٩]+\s+)?(?:من\s+)?(?:شهر\s+)?(?:أكتوبر|اكتوبر|أكتوير)\s+(?=[0-9٠-٩]{4})/u', ' ', $text) ?? $text;
            $text = preg_replace('/(?<![\p{L}\p{N}])(?!(?:6|٦)\s)[0-9٠-٩]{1,2}\s+(?:أكتوبر|اكتوبر)(?![\p{L}])/u', ' ', $text) ?? $text;

            if ($details === null && preg_match('~https?://(?:www\.)?(?:maps\.google\.[a-z.]+|google\.[a-z.]+/maps|maps\.app\.goo\.gl|goo\.gl/maps)[^\s<>"\']*~iu', $text, $m)) {
                $details = $m[0];
            }
            $text = preg_replace('~https?://\S+~iu', ' ', $text) ?? $text;

            $parts = preg_split('/[\r\n،,;؛|]+|\.(?=\s|$)/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                $norm = self::normalize($part);
                $found = self::find($norm);
                foreach ($found as $f) {
                    $before = substr($norm, 0, $f['offset']);
                    $traffic = self::isRegistration($before);
                    if ($traffic) {
                        $registration[] = $f['city'];
                        continue;
                    }

                    $priority = 1;
                    if ($field === 'exchange_location') {
                        $priority = 4;
                    } elseif (preg_match('/(?:الموقع|المكان|العنوان|المنطقه|ساكن|ساكنه|location|address)/u', $before)) {
                        $priority = 3;
                    } elseif (preg_match('/(?:معاينه|المعاينه|للمعاينه|والمعاينه)/u', $before)) {
                        $priority = 3;
                    }

                    $matches[] = $f + [
                        'field' => (string) $field,
                        'snippet' => self::shorten($part, $f['offset']),
                        'priority' => $priority,
                        'order' => $order++,
                    ];
                }

                if ($details === null && !empty($found)) {
                    // Extract a more precise address only from an explicit inspection/address phrase.
                    $partsByCue = preg_split('/(?:و)?(?:المعاينة|المعاينه|معاينة|معاينه|العنوان|الموقع)\s*:?\s*/u', $part);
                    for ($i = 1; $i < count($partsByCue); $i++) {
                        $detail = trim($partsByCue[$i]);
                        $dn = self::normalize($detail);
                        if (!preg_match('/(?:^|\s)(?:شارع|امام|قدام|بجوار|جنب|جمب|عند|خلف|وراء|مقابل|متفرع|فيلا|المطبعه)(?:\s|$)/u', $dn)) {
                            continue;
                        }
                        $df = self::find($dn);
                        $df = array_filter($df, fn ($f) => !self::isRegistration(substr($dn, 0, $f['offset'])));
                        if (!$df) {
                            continue;
                        }
                        $detail = preg_replace('/\s+(?:واتس|واتساب|فون|تليفون|للتواصل|التواصل|السعر|مطلوب|رقم).*$/us', '', $detail) ?? $detail;
                        $detail = preg_replace('/(?:\+?20)?0?1[0125][0-9]{8}|٠١[٠١٢٥][٠-٩]{8}.*/u', '', $detail) ?? $detail;
                        $detail = trim($detail, " \t-—:");
                        if ($detail !== '' && !preg_match('/\s(?:أو|او)\s/u', $detail)) {
                            $details = $detail;
                            break;
                        }
                    }
                }

            }
        }

        // Notes sometimes repeat only the traffic-office name from the ad.
        $matches = array_values(array_filter($matches, function ($m) use ($registration) {
            return !($m['field'] === 'notes' && $m['priority'] === 1 && in_array($m['city'], $registration, true));
        }));

        if (!$matches) {
            return [
                'city' => null,
                'location_details' => $details,
                'field' => null,
                'snippet' => null,
                'status' => $registration ? 'registration_only' : 'unknown',
                'candidates' => array_values(array_unique($registration)),
            ];
        }

        $top = max(array_column($matches, 'priority'));
        $best = array_values(array_filter($matches, fn ($m) => $m['priority'] === $top));

        // Explicit location labels in different fields should agree; inspect the same priority.
        $specific = array_values(array_filter($best, fn ($m) => !$m['broad']));
        if ($specific) {
            $best = $specific;
        }
        $cities = array_values(array_unique(array_column($best, 'city')));

        foreach ([['القاهرة الجديدة', 'التجمع الخامس'], ['القاهرة الجديدة', 'التجمع الأول'], ['القاهرة الجديدة', 'التجمع']] as [$parent, $child]) {
            if (in_array($parent, $cities, true) && in_array($child, $cities, true)) {
                $cities = array_values(array_diff($cities, [$parent]));
                $best = array_values(array_filter($best, fn ($m) => $m['city'] !== $parent));
            }
        }

        if (count($cities) > 1) {
            return [
                'city' => null,
                'location_details' => null,
                'field' => $best[0]['field'],
                'snippet' => implode(' | ', array_unique(array_column($best, 'snippet'))),
                'status' => 'ambiguous',
                'candidates' => $cities,
            ];
        }

        // Prefer the ad description as the displayed evidence.
        usort($best, fn ($a, $b) => $a['order'] <=> $b['order']);

        return [
            'city' => $cities[0],
            'location_details' => $details,
            'field' => $best[0]['field'],
            'snippet' => $best[0]['snippet'],
            'status' => 'found',
            'candidates' => $cities,
        ];
    }

    private static function isRegistration(string $before): bool
    {
        $lastTraffic = -1;
        if (preg_match_all('/(?:^|[^\p{L}])(?:و)?(?:مرور|المرور)(?=$|[^\p{L}])/u', $before, $m, PREG_OFFSET_CAPTURE)) {
            $lastTraffic = end($m[0])[1];
        }
        if (preg_match_all('/(?:^|[^\p{L}])(?:و)?(?:رخصه|الرخصه)(?:\s+(?:سنه|سنتين|شهرين|شهور|سنوات|ايام|ساريه|منتهيه|[0-9]+))*(?=\s*$|(?=\s))/u', $before, $m, PREG_OFFSET_CAPTURE)) {
            // A license phrase counts only when directly followed by the place.
            $last = end($m[0]);
            $tail = substr($before, $last[1]);
            if (preg_match('/^(?:و)?(?:رخصه|الرخصه)\s+(?:(?:سنه|سنتين|شهرين|شهور|سنوات|[0-9]+|ونص|و)\s*)+$/u', $tail)) {
                $lastTraffic = max($lastTraffic, $last[1]);
            }
        }

        if ($lastTraffic < 0) {
            return false;
        }

        $after = substr($before, $lastTraffic);
        // A later inspection/location cue starts a new context.
        if (preg_match('/(?:معاينه|الموقع|المكان|العنوان|المنطقه|ساكن)/u', $after)) {
            return false;
        }
        // Limit the traffic context to a few following words.
        $words = preg_split('/\s+/u', trim($after)) ?: [];

        return count($words) <= 6;
    }

    private static function find(string $norm): array
    {
        $found = [];
        $occupied = [];
        foreach (self::aliases() as $alias => $info) {
            $pattern = '/(?<![\p{L}\p{N}])(?:و|ب|وب|ل|لل)?'.preg_quote((string) $alias, '/').'(?![\p{L}\p{N}])/u';
            if (!preg_match_all($pattern, $norm, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach ($m[0] as [$value, $offset]) {
                $end = $offset + strlen($value);
                foreach ($occupied as [$a, $b]) {
                    if ($offset < $b && $end > $a) {
                        continue 2;
                    }
                }
                $occupied[] = [$offset, $end];
                $found[] = $info + ['offset' => $offset, 'alias' => (string) $alias];
            }
        }
        usort($found, fn ($a, $b) => $a['offset'] <=> $b['offset']);

        return $found;
    }

    private static function shorten(string $part, int $offset): string
    {
        if (mb_strlen($part) <= 240) {
            return $part;
        }
        $prefix = mb_strlen(substr($part, 0, $offset));
        // Normalization can change offsets only slightly; use a wider window around the position.
        return trim(mb_substr($part, max(0, $prefix - 100), 240));
    }
}
