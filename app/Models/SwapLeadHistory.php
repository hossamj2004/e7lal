<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SwapLeadHistory extends Model
{
    use HasFactory;

    protected $table = 'swap_lead_history';

    protected $fillable = [
        'swap_lead_id',
        'from_stage',
        'to_stage',
        'note',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(SwapLead::class, 'swap_lead_id');
    }

    public function getFromStageLabelAttribute(): ?string
    {
        if ($this->from_stage === null) {
            return null;
        }

        return SwapLead::STAGES[$this->from_stage] ?? $this->from_stage;
    }

    public function getToStageLabelAttribute(): string
    {
        return SwapLead::STAGES[$this->to_stage] ?? $this->to_stage;
    }
}
