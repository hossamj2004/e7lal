<?php

namespace App\Support;

use App\Models\SwapLead;
use App\Models\SwapLeadMessage;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Derives Hossam's next human action + priority from stage, meeting, and chat.
 *
 * Manual overrides on the lead win when set. Otherwise rules below apply.
 *
 * Priority is intentionally strict so عاجل stays rare:
 * - عاجل: fresh accept / viewing ask within 48h, or unreplied inbound 4h–48h, or meeting today
 * - مهم: actionable with activity in the last 14 days (but not in the urgent window)
 * - عادي: human action with no activity for >14 days (shown under متأخرين)
 */
class SwapLeadActionResolver
{
    /** Unreplied inbound becomes عاجل after this many hours. */
    public const UNREPLIED_URGENT_AFTER_HOURS = 4;

    /** Unreplied inbound / fresh accept stops being عاجل after this many hours. */
    public const URGENT_WINDOW_HOURS = 48;

    /** Human actions older than this (no activity) drop to عادي / متأخرين. */
    public const STALE_AFTER_DAYS = 14;

    public const ACTION_CALL_CLIENT = 'call_client';
    public const ACTION_SCHEDULE_INSPECTION = 'schedule_inspection';
    public const ACTION_INSPECT_THEIR_CAR = 'inspect_their_car';
    public const ACTION_MEET_AT_TAGAMOA = 'meet_at_tagamoa';
    public const ACTION_SEND_OTHER_CAR = 'send_other_car';
    public const ACTION_FINALIZE_DEAL = 'finalize_deal';
    public const ACTION_WAITING_CLIENT = 'waiting_client';
    public const ACTION_CLOSED = 'closed';

    public const ACTIONS = [
        self::ACTION_CALL_CLIENT => 'اتصل بالعميل',
        self::ACTION_SCHEDULE_INSPECTION => 'حدد معاد معاينة',
        self::ACTION_INSPECT_THEIR_CAR => 'روح عاين عربيته',
        self::ACTION_MEET_AT_TAGAMOA => 'روح المعاينة (التجمع الأول)',
        self::ACTION_SEND_OTHER_CAR => 'ابعتله عربية تانية تناسبه',
        self::ACTION_FINALIZE_DEAL => 'كمّل الاتفاق / العرض',
        self::ACTION_WAITING_CLIENT => 'مستني رد العميل (البوت متابع)',
        self::ACTION_CLOSED => 'مقفول',
    ];

    /** Actions that need Hossam's hands (shown in today / متأخرين boards). */
    public const HUMAN_ACTIONS = [
        self::ACTION_CALL_CLIENT,
        self::ACTION_SCHEDULE_INSPECTION,
        self::ACTION_INSPECT_THEIR_CAR,
        self::ACTION_MEET_AT_TAGAMOA,
        self::ACTION_SEND_OTHER_CAR,
        self::ACTION_FINALIZE_DEAL,
    ];

    public const PRIORITY_URGENT = 'urgent';
    public const PRIORITY_IMPORTANT = 'important';
    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITIES = [
        self::PRIORITY_URGENT => 'عاجل',
        self::PRIORITY_IMPORTANT => 'مهم',
        self::PRIORITY_NORMAL => 'عادي',
    ];

    public const PRIORITY_SORT = [
        self::PRIORITY_URGENT => 0,
        self::PRIORITY_IMPORTANT => 1,
        self::PRIORITY_NORMAL => 2,
    ];

    /**
     * Suggested next actions after marking the current one done.
     *
     * @return array<string, string>
     */
    public static function suggestedFollowUps(string $completedAction): array
    {
        return match ($completedAction) {
            self::ACTION_CALL_CLIENT => [
                self::ACTION_SCHEDULE_INSPECTION => self::ACTIONS[self::ACTION_SCHEDULE_INSPECTION],
                self::ACTION_MEET_AT_TAGAMOA => self::ACTIONS[self::ACTION_MEET_AT_TAGAMOA],
                self::ACTION_INSPECT_THEIR_CAR => self::ACTIONS[self::ACTION_INSPECT_THEIR_CAR],
                self::ACTION_WAITING_CLIENT => self::ACTIONS[self::ACTION_WAITING_CLIENT],
                self::ACTION_FINALIZE_DEAL => self::ACTIONS[self::ACTION_FINALIZE_DEAL],
                self::ACTION_CLOSED => self::ACTIONS[self::ACTION_CLOSED],
            ],
            self::ACTION_SCHEDULE_INSPECTION => [
                self::ACTION_MEET_AT_TAGAMOA => self::ACTIONS[self::ACTION_MEET_AT_TAGAMOA],
                self::ACTION_INSPECT_THEIR_CAR => self::ACTIONS[self::ACTION_INSPECT_THEIR_CAR],
                self::ACTION_WAITING_CLIENT => self::ACTIONS[self::ACTION_WAITING_CLIENT],
                self::ACTION_CALL_CLIENT => self::ACTIONS[self::ACTION_CALL_CLIENT],
            ],
            self::ACTION_INSPECT_THEIR_CAR, self::ACTION_MEET_AT_TAGAMOA => [
                self::ACTION_FINALIZE_DEAL => self::ACTIONS[self::ACTION_FINALIZE_DEAL],
                self::ACTION_CALL_CLIENT => self::ACTIONS[self::ACTION_CALL_CLIENT],
                self::ACTION_WAITING_CLIENT => self::ACTIONS[self::ACTION_WAITING_CLIENT],
                self::ACTION_SEND_OTHER_CAR => self::ACTIONS[self::ACTION_SEND_OTHER_CAR],
            ],
            self::ACTION_SEND_OTHER_CAR => [
                self::ACTION_WAITING_CLIENT => self::ACTIONS[self::ACTION_WAITING_CLIENT],
                self::ACTION_CALL_CLIENT => self::ACTIONS[self::ACTION_CALL_CLIENT],
                self::ACTION_SCHEDULE_INSPECTION => self::ACTIONS[self::ACTION_SCHEDULE_INSPECTION],
            ],
            self::ACTION_FINALIZE_DEAL => [
                self::ACTION_WAITING_CLIENT => self::ACTIONS[self::ACTION_WAITING_CLIENT],
                self::ACTION_CALL_CLIENT => self::ACTIONS[self::ACTION_CALL_CLIENT],
                self::ACTION_CLOSED => self::ACTIONS[self::ACTION_CLOSED],
            ],
            default => self::ACTIONS,
        };
    }

    public static function label(?string $action): string
    {
        if ($action === null || $action === '') {
            return '—';
        }

        return self::ACTIONS[$action] ?? $action;
    }

    public static function priorityLabel(?string $priority): string
    {
        if ($priority === null || $priority === '') {
            return self::PRIORITIES[self::PRIORITY_NORMAL];
        }

        return self::PRIORITIES[$priority] ?? $priority;
    }

    public static function isHumanAction(?string $action): bool
    {
        return in_array($action, self::HUMAN_ACTIONS, true);
    }

    /**
     * @return array{action: string, priority: string, due_at: ?CarbonInterface, source: string, label: string, priority_label: string, is_human: bool, activity_at: ?CarbonInterface}
     */
    public function resolve(SwapLead $lead): array
    {
        $derived = $this->derive($lead);

        $action = filled($lead->next_action_override) && array_key_exists($lead->next_action_override, self::ACTIONS)
            ? $lead->next_action_override
            : $derived['action'];

        $priority = filled($lead->priority_override) && array_key_exists($lead->priority_override, self::PRIORITIES)
            ? $lead->priority_override
            : $derived['priority'];

        // Manual action override without priority: still age the priority for human actions.
        if (
            filled($lead->next_action_override)
            && blank($lead->priority_override)
            && self::isHumanAction($action)
        ) {
            $priority = $this->priorityForHumanSignal(
                signalAt: $lead->next_action_due_at ?? $derived['activity_at'] ?? $lead->stage_entered_at,
                urgentInWindow: false,
            );
        }

        $dueAt = $lead->next_action_due_at ?? $derived['due_at'];

        $source = filled($lead->next_action_override) || filled($lead->priority_override)
            ? 'manual'
            : 'auto';

        return [
            'action' => $action,
            'priority' => $priority,
            'due_at' => $dueAt,
            'source' => $source,
            'label' => self::label($action),
            'priority_label' => self::priorityLabel($priority),
            'is_human' => self::isHumanAction($action),
            'activity_at' => $derived['activity_at'] ?? null,
        ];
    }

    /**
     * @return array{action: string, priority: string, due_at: ?CarbonInterface, activity_at: ?CarbonInterface}
     */
    public function derive(SwapLead $lead): array
    {
        if ($lead->stage === SwapLead::STAGE_CLOSED_LOST) {
            return [
                'action' => self::ACTION_CLOSED,
                'priority' => self::PRIORITY_NORMAL,
                'due_at' => null,
                'activity_at' => $this->activityAt($lead, null),
            ];
        }

        $lastMessage = $this->lastChatMessage($lead);
        $lastDirection = $lastMessage?->normalized_direction;
        $lastAt = $lastMessage?->sent_at;
        $activityAt = $this->activityAt($lead, $lastAt);
        $unrepliedHours = ($lastDirection === 'incoming' && $lastAt)
            ? max(0, $lastAt->diffInHours(now(), false))
            : null;

        // Meeting already booked → go do it.
        if ($lead->meeting_at !== null) {
            $meetingAction = $this->meetingAction($lead);

            return [
                'action' => $meetingAction,
                'priority' => $this->meetingPriority($lead->meeting_at, $activityAt),
                'due_at' => $lead->meeting_at,
                'activity_at' => $activityAt,
            ];
        }

        return match ($lead->stage) {
            SwapLead::STAGE_MY_CAR_ACCEPTED => [
                'action' => self::ACTION_CALL_CLIENT,
                'priority' => $this->priorityForHumanSignal(
                    signalAt: $lead->stage_entered_at ?? $activityAt,
                    urgentInWindow: true,
                ),
                'due_at' => $lead->stage_entered_at,
                'activity_at' => $activityAt,
            ],
            SwapLead::STAGE_OTHER_CAR => [
                'action' => self::ACTION_SEND_OTHER_CAR,
                'priority' => $this->priorityForUnrepliedOrAge($unrepliedHours, $lastAt, $activityAt),
                'due_at' => $lastAt ?? $lead->stage_entered_at,
                'activity_at' => $activityAt,
            ],
            SwapLead::STAGE_MEET_DONE, SwapLead::STAGE_OFFER, SwapLead::STAGE_FINALIZE => [
                'action' => self::ACTION_FINALIZE_DEAL,
                'priority' => $this->priorityForHumanSignal(
                    signalAt: $lead->stage_entered_at ?? $activityAt,
                    urgentInWindow: false,
                ),
                'due_at' => $lead->stage_entered_at,
                'activity_at' => $activityAt,
            ],
            SwapLead::STAGE_NEW => $this->deriveNewOrContacted(
                $lead,
                $lastDirection,
                $lastAt,
                $unrepliedHours,
                $activityAt,
                waitingDefault: true
            ),
            SwapLead::STAGE_CONTACTED => $this->deriveNewOrContacted(
                $lead,
                $lastDirection,
                $lastAt,
                $unrepliedHours,
                $activityAt,
                waitingDefault: false
            ),
            default => [
                'action' => self::ACTION_WAITING_CLIENT,
                'priority' => self::PRIORITY_NORMAL,
                'due_at' => null,
                'activity_at' => $activityAt,
            ],
        };
    }

    /**
     * Build the focused today board across ALL open leads (ignores list filters/pagination).
     *
     * @return array{
     *   urgent: Collection<int, SwapLead>,
     *   important: Collection<int, SwapLead>,
     *   overdue: Collection<int, SwapLead>,
     *   counts: array{urgent: int, important: int, overdue: int, today: int, actionable: int}
     * }
     */
    public function buildTodayBoard(?Collection $leads = null): array
    {
        $leads ??= SwapLead::query()
            ->where('stage', '!=', SwapLead::STAGE_CLOSED_LOST)
            ->with(['targetCar', 'openFollowUps', 'latestMessage'])
            ->withCount(['messages', 'openFollowUps'])
            ->get();

        $human = $leads
            ->map(function (SwapLead $lead) {
                $resolved = $lead->resolvedAction($this);
                $lead->setAttribute('_resolved_action', $resolved);
                $due = $resolved['due_at'] ?? $resolved['activity_at'] ?? $lead->stage_entered_at;
                $lead->setAttribute('_action_sort_priority', self::sortKey($resolved['priority']));
                $lead->setAttribute('_action_sort_age', $due?->getTimestamp() ?? 0);

                return $lead;
            })
            ->filter(fn (SwapLead $lead) => ($lead->getAttribute('_resolved_action')['is_human'] ?? false))
            ->sort(function (SwapLead $a, SwapLead $b) {
                $p = $a->getAttribute('_action_sort_priority') <=> $b->getAttribute('_action_sort_priority');
                if ($p !== 0) {
                    return $p;
                }

                return $a->getAttribute('_action_sort_age') <=> $b->getAttribute('_action_sort_age');
            })
            ->values();

        $urgent = $human->filter(
            fn (SwapLead $lead) => ($lead->getAttribute('_resolved_action')['priority'] ?? '') === self::PRIORITY_URGENT
        )->values();

        $important = $human->filter(
            fn (SwapLead $lead) => ($lead->getAttribute('_resolved_action')['priority'] ?? '') === self::PRIORITY_IMPORTANT
        )->values();

        $overdue = $human->filter(
            fn (SwapLead $lead) => ($lead->getAttribute('_resolved_action')['priority'] ?? '') === self::PRIORITY_NORMAL
        )->values();

        return [
            'urgent' => $urgent,
            'important' => $important,
            'overdue' => $overdue,
            'counts' => [
                'urgent' => $urgent->count(),
                'important' => $important->count(),
                'overdue' => $overdue->count(),
                'today' => $urgent->count() + $important->count(),
                'actionable' => $human->count(),
            ],
        ];
    }

    /**
     * @return array{action: string, priority: string, due_at: ?CarbonInterface, activity_at: ?CarbonInterface}
     */
    protected function deriveNewOrContacted(
        SwapLead $lead,
        ?string $lastDirection,
        ?CarbonInterface $lastAt,
        ?float $unrepliedHours,
        ?CarbonInterface $activityAt,
        bool $waitingDefault
    ): array {
        if ($lastDirection === 'incoming') {
            return [
                'action' => self::ACTION_CALL_CLIENT,
                'priority' => $this->priorityForUnrepliedOrAge($unrepliedHours, $lastAt, $activityAt),
                'due_at' => $lastAt,
                'activity_at' => $activityAt,
            ];
        }

        if ($waitingDefault || $lastDirection === 'outgoing' || $lastDirection === null) {
            return [
                'action' => self::ACTION_WAITING_CLIENT,
                'priority' => self::PRIORITY_NORMAL,
                'due_at' => null,
                'activity_at' => $activityAt,
            ];
        }

        return [
            'action' => self::ACTION_WAITING_CLIENT,
            'priority' => self::PRIORITY_NORMAL,
            'due_at' => null,
            'activity_at' => $activityAt,
        ];
    }

    /**
     * Map unreplied inbound age (or general activity) onto priority.
     */
    protected function priorityForUnrepliedOrAge(
        ?float $unrepliedHours,
        ?CarbonInterface $lastAt,
        ?CarbonInterface $activityAt
    ): string {
        if ($unrepliedHours !== null) {
            if (
                $unrepliedHours >= self::UNREPLIED_URGENT_AFTER_HOURS
                && $unrepliedHours <= self::URGENT_WINDOW_HOURS
            ) {
                return self::PRIORITY_URGENT;
            }

            // Fresher than 4h: on the radar, not a fire yet.
            if ($unrepliedHours < self::UNREPLIED_URGENT_AFTER_HOURS) {
                return self::PRIORITY_IMPORTANT;
            }

            // Older than 48h unreplied → age by overall activity.
            return $this->priorityForHumanSignal($lastAt ?? $activityAt, urgentInWindow: false);
        }

        return $this->priorityForHumanSignal($activityAt, urgentInWindow: false);
    }

    /**
     * @param  bool  $urgentInWindow  When true, signal age within 48h is عاجل (e.g. my_car_accepted).
     */
    protected function priorityForHumanSignal(?CarbonInterface $signalAt, bool $urgentInWindow): string
    {
        if ($signalAt === null) {
            return self::PRIORITY_IMPORTANT;
        }

        $hours = max(0, $signalAt->diffInHours(now(), false));
        $days = max(0, $signalAt->diffInDays(now(), false));

        if ($days > self::STALE_AFTER_DAYS) {
            return self::PRIORITY_NORMAL;
        }

        if ($urgentInWindow && $hours <= self::URGENT_WINDOW_HOURS) {
            return self::PRIORITY_URGENT;
        }

        return self::PRIORITY_IMPORTANT;
    }

    protected function meetingPriority(CarbonInterface $meetingAt, ?CarbonInterface $activityAt): string
    {
        // Meeting today (Cairo day) → must go — rare meaningful urgent.
        $cairoToday = now('Africa/Cairo')->toDateString();
        $meetingDay = $meetingAt->copy()->timezone('Africa/Cairo')->toDateString();

        if ($meetingDay === $cairoToday) {
            return self::PRIORITY_URGENT;
        }

        // Overdue meeting or within next day → مهم unless stale overall.
        if ($meetingAt->lessThanOrEqualTo(now()->addDay()->endOfDay())) {
            return $this->priorityForHumanSignal($activityAt ?? $meetingAt, urgentInWindow: false);
        }

        return $this->priorityForHumanSignal($activityAt ?? $meetingAt, urgentInWindow: false);
    }

    protected function meetingAction(SwapLead $lead): string
    {
        $location = mb_strtolower(trim((string) $lead->meeting_location));

        if ($location === '' || $this->looksLikeOurShowroom($location)) {
            return self::ACTION_MEET_AT_TAGAMOA;
        }

        return self::ACTION_INSPECT_THEIR_CAR;
    }

    protected function looksLikeOurShowroom(string $location): bool
    {
        $needles = ['تجمع', 'التجمع', 'tagamoa', 'tagamo', 'rehab', 'رحاب'];

        foreach ($needles as $needle) {
            if (str_contains($location, mb_strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    protected function activityAt(SwapLead $lead, ?CarbonInterface $lastMessageAt): ?CarbonInterface
    {
        // Do not use updated_at — any CRM edit would hide real staleness.
        $candidates = array_filter([
            $lastMessageAt,
            $lead->stage_entered_at,
            $lead->meeting_at,
            $lead->next_action_due_at,
        ]);

        if ($candidates === []) {
            return null;
        }

        return collect($candidates)->sortByDesc(fn (CarbonInterface $dt) => $dt->getTimestamp())->first();
    }

    protected function lastChatMessage(SwapLead $lead): ?SwapLeadMessage
    {
        if ($lead->relationLoaded('messages')) {
            return $lead->messages
                ->filter(fn (SwapLeadMessage $m) => in_array($m->normalized_direction, ['incoming', 'outgoing'], true))
                ->sortBy([
                    ['sent_at', 'asc'],
                    ['id', 'asc'],
                ])
                ->last();
        }

        if ($lead->relationLoaded('latestMessage') && $lead->latestMessage) {
            $direction = $lead->latestMessage->normalized_direction;
            if (in_array($direction, ['incoming', 'outgoing'], true)) {
                return $lead->latestMessage;
            }
        }

        return $lead->messages()
            ->reorder()
            ->whereIn('direction', ['incoming', 'outgoing', 'inbound', 'outbound'])
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->first();
    }

    public static function sortKey(string $priority): int
    {
        return self::PRIORITY_SORT[$priority] ?? 99;
    }
}
