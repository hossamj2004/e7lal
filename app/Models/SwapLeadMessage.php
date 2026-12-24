<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SwapLeadMessage extends Model
{
    use HasFactory;

    public const DIRECTIONS = [
        'incoming' => 'من العميل',
        'outgoing' => 'من حسام',
        'note' => 'ملاحظة',
    ];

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

    public function getDirectionLabelAttribute(): string
    {
        return self::DIRECTIONS[$this->direction] ?? $this->direction;
    }
}
