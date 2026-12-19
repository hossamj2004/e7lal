<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CarInspection extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'car_name',
        'owner_phone',
        'body_paint',
        'mechanical',
        'general_notes',
        'share_token',
    ];

    protected function casts(): array
    {
        return [
            'body_paint' => 'array',
            'mechanical' => 'array',
        ];
    }

    /** All known paint values (for labels / reports). */
    public const PAINT_OPTIONS = [
        'factory' => 'فابريكا',
        'cold_repair' => 'رد على البارد',
        'spray_no_filler' => 'راشش بدون معجون',
        'spray_with_filler' => 'راشش بمعجون',
    ];

    /** الخوارج — 3 options only (no cold_repair). */
    public const EXTERIOR_PAINT_OPTIONS = [
        'factory' => 'فابريكا',
        'spray_no_filler' => 'راشش بدون معجون',
        'spray_with_filler' => 'راشش بمعجون',
    ];

    /** الدواخل والقوايم — includes رد على البارد. */
    public const INTERIOR_PAINT_OPTIONS = [
        'factory' => 'فابريكا',
        'cold_repair' => 'رد على البارد',
        'spray_no_filler' => 'راشش بدون معجون',
        'spray_with_filler' => 'راشش بمعجون',
    ];

    public const EXTERIOR_PARTS = [
        'hood' => 'الكبوت',
        'roof' => 'السقف',
        'trunk' => 'الشنطة',
        'front_fender_right' => 'رفرف أمامي يمين',
        'front_fender_left' => 'رفرف أمامي شمال',
        'front_door_right' => 'باب أمامي يمين',
        'front_door_left' => 'باب أمامي شمال',
        'rear_door_right' => 'باب خلفي يمين',
        'rear_door_left' => 'باب خلفي شمال',
        'rear_fender_right' => 'رفرف خلفي يمين',
        'rear_fender_left' => 'رفرف خلفي شمال',
        'front_bumper' => 'إكصدام أمامي',
        'rear_bumper' => 'إكصدام خلفي',
    ];

    public const INTERIOR_PARTS = [
        'front_pillar_right' => 'قايم أمامي يمين',
        'front_pillar_left' => 'قايم أمامي شمال',
        'middle_pillar_right' => 'قايم وسطي يمين',
        'middle_pillar_left' => 'قايم وسطي شمال',
        'rear_pillar_right' => 'قايم خلفي يمين',
        'rear_pillar_left' => 'قايم خلفي شمال',
        'apron_right' => 'كرتيرة يمين',
        'apron_left' => 'كرتيرة شمال',
        'chassis_rail_right' => 'شاسيه يمين',
        'chassis_rail_left' => 'شاسيه شمال',
        'radiator_support' => 'ستارة الحوض',
        'trunk_curtain' => 'ستارة الشنطة',
        'trunk_well' => 'حلة / حوض الشنطة',
        'trunk_inner_rest' => 'باقي الشنطة من الداخل',
        'sill_right' => 'عتب يمين',
        'sill_left' => 'عتب شمال',
    ];

    /**
     * Old body_paint keys → new keys that inherit their value when missing.
     */
    public const LEGACY_PAINT_FALLBACKS = [
        'apron_right' => 'engine_bay',
        'apron_left' => 'engine_bay',
        'chassis_rail_right' => 'engine_bay',
        'chassis_rail_left' => 'engine_bay',
        'radiator_support' => 'engine_bay',
        'trunk_curtain' => 'trunk_bay',
        'trunk_well' => 'trunk_bay',
        'trunk_inner_rest' => 'trunk_bay',
    ];

    public const MECHANICAL_ITEMS = [
        'engine' => 'الموتور',
        'transmission' => 'الفتيس',
        'ac' => 'التكييف',
        'power_steering' => 'الباور',
        'suspension' => 'العفشة',
        'tires' => 'الكاوتش',
    ];

    public const MECHANICAL_STATUSES = [
        'excellent' => 'ممتاز',
        'good' => 'جيد',
        'fair' => 'مقبول',
        'needs_service' => 'يحتاج صيانة',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (CarInspection $inspection) {
            if (empty($inspection->share_token)) {
                $inspection->share_token = Str::random(40);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getShareUrlAttribute(): string
    {
        return route('inspections.share', $this->share_token);
    }

    public static function allBodyParts(): array
    {
        return array_merge(self::EXTERIOR_PARTS, self::INTERIOR_PARTS);
    }

    public static function paintOptionsFor(string $partKey): array
    {
        if (array_key_exists($partKey, self::EXTERIOR_PARTS)) {
            return self::EXTERIOR_PAINT_OPTIONS;
        }

        return self::INTERIOR_PAINT_OPTIONS;
    }

    public static function paintValueFrom(array $bodyPaint, string $partKey): ?string
    {
        if (array_key_exists($partKey, $bodyPaint) && $bodyPaint[$partKey] !== null && $bodyPaint[$partKey] !== '') {
            return $bodyPaint[$partKey];
        }

        $legacyKey = self::LEGACY_PAINT_FALLBACKS[$partKey] ?? null;
        if ($legacyKey && array_key_exists($legacyKey, $bodyPaint) && $bodyPaint[$legacyKey] !== null && $bodyPaint[$legacyKey] !== '') {
            return $bodyPaint[$legacyKey];
        }

        return null;
    }

    public function paintValue(string $partKey): ?string
    {
        return self::paintValueFrom($this->body_paint ?? [], $partKey);
    }

    public function paintLabel(string $partKey): string
    {
        $value = $this->paintValue($partKey);

        return self::PAINT_OPTIONS[$value] ?? '—';
    }

    public static function paintBadgeClass(?string $value): string
    {
        return match ($value) {
            'factory' => 'text-bg-success',
            'cold_repair' => 'text-bg-info',
            'spray_no_filler' => 'text-bg-warning',
            'spray_with_filler' => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    }

    public function mechanicalStatusLabel(string $itemKey): string
    {
        $status = $this->mechanical[$itemKey]['status'] ?? null;

        return self::MECHANICAL_STATUSES[$status] ?? '—';
    }

    public function mechanicalNote(string $itemKey): ?string
    {
        $note = $this->mechanical[$itemKey]['note'] ?? null;

        return $note !== null && $note !== '' ? $note : null;
    }

    public static function partImageUrl(string $partKey): string
    {
        $relative = 'imgs/inspections/' . $partKey . '.webp';
        $path = public_path($relative);
        $version = is_file($path) ? (string) filemtime($path) : '1';

        return asset($relative) . '?v=' . $version;
    }
}
