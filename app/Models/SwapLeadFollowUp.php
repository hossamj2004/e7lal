<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SwapLeadFollowUp extends Model
{
    use HasFactory;

    protected $fillable = [
        'swap_lead_id',
        'due_at',
        'note',
        'completed_at',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(SwapLead::class, 'swap_lead_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function isOverdue(): bool
    {
        return !$this->isCompleted() && $this->due_at->isPast();
    }

    public function isDueToday(): bool
    {
        return !$this->isCompleted() && $this->due_at->isToday();
    }

    public function markCompleted(): void
    {
        $this->update(['completed_at' => now()]);
    }

    public function getStatusClassAttribute(): string
    {
        if ($this->isCompleted()) {
            return 'completed';
        }

        if ($this->isOverdue()) {
            return 'overdue';
        }

        if ($this->isDueToday()) {
            return 'due-today';
        }

        return 'upcoming';
    }
}
