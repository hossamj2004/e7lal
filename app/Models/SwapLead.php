<?php

namespace App\Models;

use App\Support\EgyptianPhone;
use App\Support\LeadLocationExtractor;
use App\Support\SwapLeadActionResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class SwapLead extends Model
{
    use HasFactory;

    public const STAGE_NEW = 'new';
    public const STAGE_CONTACTED = 'contacted';
    public const STAGE_MY_CAR_ACCEPTED = 'my_car_accepted';
    public const STAGE_OTHER_CAR = 'other_car';
    public const STAGE_MEET_DONE = 'meet_done';
    public const STAGE_OFFER = 'offer';
    public const STAGE_FINALIZE = 'finalize';
    public const STAGE_CLOSED_LOST = 'closed_lost';

    public const STAGES = [
        self::STAGE_NEW => 'جديد',
        self::STAGE_CONTACTED => 'تم التواصل',
        self::STAGE_MY_CAR_ACCEPTED => 'قبل عربيتي',
        self::STAGE_OTHER_CAR => 'عايز عربية تانية',
        self::STAGE_MEET_DONE => 'تمت المعاينة',
        self::STAGE_OFFER => 'عرض',
        self::STAGE_FINALIZE => 'اتفاق / إنهاء',
        self::STAGE_CLOSED_LOST => 'مغلق / خسران',
    ];

    public const SOURCES = [
        'facebook' => 'فيسبوك',
        'whatsapp' => 'واتساب',
        'e7lal.com' => 'e7lal.com',
        'manual' => 'يدوي',
    ];

    public const SWAP_TYPES = [
        'my_stock' => 'بدل بعربية من المخزون',
        'custom_request' => 'عايز عربية تانية',
    ];

    protected $fillable = [
        'client_name',
        'phone',
        'phone_normalized',
        'source',
        'source_url',
        'stage',
        'stage_entered_at',
        'car_title',
        'car_specs',
        'asking_price',
        'swap_type',
        'target_car_id',
        'wanted_car',
        'meeting_at',
        'meeting_location',
        'city',
        'location_details',
        'closed_reason',
        'notes',
        'next_action_override',
        'next_action_due_at',
        'priority_override',
        'next_action_completed_at',
        'exchange_request_id',
    ];

    protected $casts = [
        'asking_price' => 'decimal:2',
        'stage_entered_at' => 'datetime',
        'meeting_at' => 'datetime',
        'next_action_due_at' => 'datetime',
        'next_action_completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (SwapLead $lead) {
            $lead->phone_normalized = EgyptianPhone::normalize($lead->phone);
            $lead->phone = EgyptianPhone::display($lead->phone) ?: $lead->phone;
            $lead->stage = $lead->stage ?: self::STAGE_NEW;
            $lead->stage_entered_at = $lead->stage_entered_at ?: now();

            if (blank($lead->city)) {
                $location = LeadLocationExtractor::extract([
                    'car_specs' => (string) $lead->car_specs,
                    'car_title' => (string) $lead->car_title,
                    'notes' => (string) $lead->notes,
                ]);
                $lead->city = $location['city'];
                if (blank($lead->location_details) && $location['city'] !== null) {
                    $lead->location_details = $location['location_details'];
                }
            }
        });

        static::updating(function (SwapLead $lead) {
            if ($lead->isDirty('phone')) {
                $lead->phone_normalized = EgyptianPhone::normalize($lead->phone);
                $lead->phone = EgyptianPhone::display($lead->phone) ?: $lead->phone;
            }
        });
    }

    public function targetCar(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'target_car_id');
    }

    public function exchangeRequest(): BelongsTo
    {
        return $this->belongsTo(ExchangeRequest::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SwapLeadMessage::class)->orderBy('sent_at')->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(SwapLeadMessage::class)->latestOfMany(['sent_at', 'id']);
    }

    public function history(): HasMany
    {
        return $this->hasMany(SwapLeadHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(SwapLeadFollowUp::class)->orderBy('due_at');
    }

    public function openFollowUps(): HasMany
    {
        return $this->hasMany(SwapLeadFollowUp::class)
            ->whereNull('completed_at')
            ->orderBy('due_at');
    }

    public function getStageLabelAttribute(): string
    {
        return self::STAGES[$this->stage] ?? $this->stage;
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function getSwapTypeLabelAttribute(): string
    {
        return self::SWAP_TYPES[$this->swap_type] ?? $this->swap_type;
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        return EgyptianPhone::whatsappUrl($this->phone_normalized ?: $this->phone);
    }

    public function getTelUrlAttribute(): ?string
    {
        return EgyptianPhone::telUrl($this->phone_normalized ?: $this->phone);
    }

    public function getFormattedAskingPriceAttribute(): string
    {
        return $this->asking_price !== null
            ? number_format((float) $this->asking_price, 0) . ' جنيه'
            : 'غير محدد';
    }

    /** @var array<string, mixed>|null */
    protected ?array $resolvedActionCache = null;

    /**
     * Resolved next action for Hossam (manual override or auto-derived).
     *
     * @return array{action: string, priority: string, due_at: mixed, source: string, label: string, priority_label: string, is_human: bool}
     */
    public function resolvedAction(?SwapLeadActionResolver $resolver = null): array
    {
        if ($this->resolvedActionCache !== null && $resolver === null) {
            return $this->resolvedActionCache;
        }

        $useCache = $resolver === null;
        $resolver ??= app(SwapLeadActionResolver::class);
        $resolved = $resolver->resolve($this);

        if ($useCache) {
            $this->resolvedActionCache = $resolved;
        }

        return $resolved;
    }

    public function forgetResolvedActionCache(): void
    {
        $this->resolvedActionCache = null;
    }

    public function getNextActionAttribute(): string
    {
        return $this->resolvedAction()['action'];
    }

    public function getNextActionLabelAttribute(): string
    {
        return $this->resolvedAction()['label'];
    }

    public function getActionPriorityAttribute(): string
    {
        return $this->resolvedAction()['priority'];
    }

    public function getActionPriorityLabelAttribute(): string
    {
        return $this->resolvedAction()['priority_label'];
    }

    public function needsHumanAction(): bool
    {
        return (bool) $this->resolvedAction()['is_human'];
    }

    /**
     * Set or clear manual next-action / priority overrides.
     */
    public function setActionOverrides(
        ?string $nextAction,
        ?string $priority = null,
        $dueAt = null,
        bool $clearDueAt = false
    ): self {
        $payload = [];

        if ($nextAction === null || $nextAction === '') {
            $payload['next_action_override'] = null;
        } elseif (array_key_exists($nextAction, SwapLeadActionResolver::ACTIONS)) {
            $payload['next_action_override'] = $nextAction;
        } else {
            throw new \InvalidArgumentException('إجراء غير صحيح');
        }

        if ($priority === null || $priority === '') {
            $payload['priority_override'] = null;
        } elseif (array_key_exists($priority, SwapLeadActionResolver::PRIORITIES)) {
            $payload['priority_override'] = $priority;
        } else {
            throw new \InvalidArgumentException('أولوية غير صحيحة');
        }

        if ($clearDueAt) {
            $payload['next_action_due_at'] = null;
        } elseif ($dueAt !== null) {
            $payload['next_action_due_at'] = $dueAt;
        }

        $this->update($payload);

        return $this->fresh();
    }

    /**
     * Mark current action done, log history, and optionally set the next override.
     */
    public function completeCurrentAction(?string $nextAction = null, ?string $note = null): self
    {
        return DB::transaction(function () use ($nextAction, $note) {
            $resolved = $this->resolvedAction();
            $completed = $resolved['action'];
            $label = $resolved['label'];

            $historyNote = 'تم: ' . $label;
            if (filled($note)) {
                $historyNote .= ' — ' . $note;
            }

            $this->history()->create([
                'from_stage' => $this->stage,
                'to_stage' => $this->stage,
                'note' => $historyNote,
            ]);

            $payload = [
                'next_action_completed_at' => now(),
            ];

            if ($nextAction !== null && $nextAction !== '') {
                if (!array_key_exists($nextAction, SwapLeadActionResolver::ACTIONS)) {
                    throw new \InvalidArgumentException('إجراء غير صحيح');
                }
                $payload['next_action_override'] = $nextAction;
                // Clear priority override so urgency re-derives for the new action,
                // unless the next action is passive.
                if (SwapLeadActionResolver::isHumanAction($nextAction)) {
                    $payload['priority_override'] = null;
                } else {
                    $payload['priority_override'] = SwapLeadActionResolver::PRIORITY_NORMAL;
                }
            } else {
                // Default: after a human action, wait on client/bot unless closed.
                $payload['next_action_override'] = $completed === SwapLeadActionResolver::ACTION_CLOSED
                    ? SwapLeadActionResolver::ACTION_CLOSED
                    : SwapLeadActionResolver::ACTION_WAITING_CLIENT;
                $payload['priority_override'] = SwapLeadActionResolver::PRIORITY_NORMAL;
            }

            $payload['next_action_due_at'] = null;

            $this->update($payload);

            return $this->fresh();
        });
    }

    public function hasOverdueFollowUp(): bool
    {
        return $this->openFollowUps()
            ->where('due_at', '<', now())
            ->exists();
    }

    public function hasDueTodayFollowUp(): bool
    {
        return $this->openFollowUps()
            ->whereDate('due_at', today())
            ->exists();
    }

    /**
     * Move lead to a new stage and write history.
     */
    public function transitionTo(string $toStage, ?string $note = null, ?string $closedReason = null): self
    {
        if (!array_key_exists($toStage, self::STAGES)) {
            throw new \InvalidArgumentException('مرحلة غير صحيحة');
        }

        return DB::transaction(function () use ($toStage, $note, $closedReason) {
            $from = $this->stage;

            if ($from === $toStage && blank($note) && blank($closedReason)) {
                return $this->fresh();
            }

            $payload = [
                'stage' => $toStage,
                'stage_entered_at' => now(),
            ];

            if ($toStage === self::STAGE_CLOSED_LOST && $closedReason !== null) {
                $payload['closed_reason'] = $closedReason;
            }

            if ($toStage !== self::STAGE_CLOSED_LOST) {
                $payload['closed_reason'] = null;
            }

            $this->update($payload);

            if ($from !== $toStage || filled($note)) {
                $this->history()->create([
                    'from_stage' => $from,
                    'to_stage' => $toStage,
                    'note' => $note,
                ]);
            }

            return $this->fresh();
        });
    }

    public const UNKNOWN_CITY = '__unknown__';

    public function scopeCityFilter($query, ?string $city)
    {
        if ($city === null || $city === '') {
            return $query;
        }
        if ($city === self::UNKNOWN_CITY) {
            return $query->where(function ($q) {
                $q->whereNull('city')->orWhere('city', '');
            });
        }

        return $query->where('city', $city);
    }

    public function locationMapUrl(): string
    {
        $details = trim((string) $this->location_details);
        if (preg_match('~^https?://~i', $details) && filter_var($details, FILTER_VALIDATE_URL)) {
            return $details;
        }
        $parts = array_filter([trim((string) $this->city), $details === '' ? '' : $details]);

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode('، ', $parts));
    }

    public static function stageCounts(?string $search = null, ?string $city = null): array
    {
        $query = static::query()->cityFilter($city);

        if (filled($search)) {
            $query->searchFilter($search);
        }

        $counts = $query
            ->select('stage', DB::raw('count(*) as aggregate'))
            ->groupBy('stage')
            ->pluck('aggregate', 'stage')
            ->all();

        $result = [];
        foreach (array_keys(self::STAGES) as $stage) {
            $result[$stage] = (int) ($counts[$stage] ?? 0);
        }
        $result['all'] = array_sum($result);

        return $result;
    }

    public function scopeSearchFilter($query, string $search)
    {
        $term = '%' . trim($search) . '%';
        $normalized = EgyptianPhone::normalize($search);

        return $query->where(function ($q) use ($term, $normalized, $search) {
            $q->where('client_name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('car_title', 'like', $term)
                ->orWhere('wanted_car', 'like', $term)
                ->orWhere('notes', 'like', $term)
                ->orWhere('city', 'like', $term)
                ->orWhere('location_details', 'like', $term);

            if ($normalized) {
                $q->orWhere('phone_normalized', $normalized)
                    ->orWhere('phone_normalized', 'like', '%' . $normalized . '%');
            }
        });
    }

    public static function todaysOutreachCount(): int
    {
        return SwapLeadHistory::query()
            ->where('from_stage', self::STAGE_NEW)
            ->where('to_stage', self::STAGE_CONTACTED)
            ->whereDate('created_at', today())
            ->count();
    }
}
