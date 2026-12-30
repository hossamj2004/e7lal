<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SwapLeadMessage extends Model
{
    use HasFactory;

    public const DIRECTIONS = [
        'incoming' => 'العميل',
        'outgoing' => 'إحنا',
        'note' => 'ملاحظة',
    ];

    /** Legacy / external aliases stored in some rows. */
    public const DIRECTION_ALIASES = [
        'inbound' => 'incoming',
        'outbound' => 'outgoing',
    ];

    public const DISPLAY_TIMEZONE = 'Africa/Cairo';

    protected $fillable = [
        'swap_lead_id',
        'direction',
        'body',
        'sender_label',
        'sent_at',
        'from_paste',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'from_paste' => 'boolean',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(SwapLead::class, 'swap_lead_id');
    }

    public function getNormalizedDirectionAttribute(): string
    {
        $direction = strtolower(trim((string) $this->direction));

        return self::DIRECTION_ALIASES[$direction] ?? $direction;
    }

    public function getDirectionLabelAttribute(): string
    {
        $normalized = $this->normalized_direction;

        return self::DIRECTIONS[$normalized] ?? $this->direction;
    }

    public function getDisplaySenderAttribute(): string
    {
        $sender = trim((string) $this->sender_label);

        return $sender !== '' ? $sender : $this->direction_label;
    }

    public function getCairoSentAtAttribute(): ?CarbonInterface
    {
        return $this->sent_at?->copy()->timezone(self::DISPLAY_TIMEZONE);
    }

    public function getFormattedSentAtAttribute(): ?string
    {
        return $this->cairo_sent_at?->format('d/m H:i');
    }
}
