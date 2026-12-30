<?php

namespace App\Http\Controllers\SwapCrm;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\ExchangeRequest;
use App\Models\SwapLead;
use App\Models\SwapLeadFollowUp;
use App\Models\SwapLeadMessage;
use App\Support\EgyptianPhone;
use App\Support\LeadLocationExtractor;
use App\Support\SwapLeadActionResolver;
use App\Support\WhatsAppChatParser;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SwapCrmController extends Controller
{
    public function index(Request $request)
    {
        $stage = $request->get('stage', 'all');
        $search = trim((string) $request->get('q', ''));
        $cityInput = $request->query('city', '');
        $city = is_string($cityInput) ? trim($cityInput) : '';

        if ($stage !== 'all' && !array_key_exists($stage, SwapLead::STAGES)) {
            $stage = 'all';
        }

        $query = SwapLead::query()
            ->with(['targetCar', 'openFollowUps', 'latestMessage'])
            ->withCount(['messages', 'openFollowUps']);

        if ($stage !== 'all') {
            $query->where('stage', $stage);
        }

        if ($search !== '') {
            $query->searchFilter($search);
        }

        $query->cityFilter($city);
        $cities = SwapLead::query()
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        $leads = $query
            ->orderByDesc('stage_entered_at')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        [$actionNeededLeads, $waitingLeads] = $this->partitionLeadsByAction($leads->getCollection());

        $stageCounts = SwapLead::stageCounts($search !== '' ? $search : null, $city);
        $outreachToday = SwapLead::todaysOutreachCount();
        $outreachCap = (int) config('swap_crm.daily_outreach_cap', 30);
        $cars = Car::query()->orderByDesc('created_at')->limit(200)->get();
        $importableRequests = $this->importableExchangeRequests();

        return view('swap-crm.index', compact(
            'leads',
            'actionNeededLeads',
            'waitingLeads',
            'stage',
            'search',
            'city',
            'cities',
            'stageCounts',
            'outreachToday',
            'outreachCap',
            'cars',
            'importableRequests'
        ));
    }

    public function show(SwapLead $lead)
    {
        $lead->load([
            'targetCar',
            'exchangeRequest',
            'messages',
            'history',
            'followUps',
        ]);

        $cars = Car::query()->orderByDesc('created_at')->limit(200)->get();
        $outreachToday = SwapLead::todaysOutreachCount();
        $outreachCap = (int) config('swap_crm.daily_outreach_cap', 30);

        return view('swap-crm.show', compact('lead', 'cars', 'outreachToday', 'outreachCap'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateLead($request);

        $lead = DB::transaction(function () use ($validated) {
            $lead = SwapLead::create($validated);

            $lead->history()->create([
                'from_stage' => null,
                'to_stage' => $lead->stage,
                'note' => 'تم إنشاء الليد',
            ]);

            return $lead;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إضافة الليد بنجاح',
                'redirect' => route('swap-crm.show', $lead),
            ]);
        }

        return redirect()
            ->route('swap-crm.show', $lead)
            ->with('success', 'تم إضافة الليد بنجاح');
    }

    public function update(Request $request, SwapLead $lead)
    {
        $validated = $this->validateLead($request, $lead);

        $lead->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الليد بنجاح',
            ]);
        }

        return redirect()
            ->route('swap-crm.show', $lead)
            ->with('success', 'تم تحديث الليد بنجاح');
    }

    public function changeStage(Request $request, SwapLead $lead)
    {
        $validated = $request->validate([
            'stage' => ['required', Rule::in(array_keys(SwapLead::STAGES))],
            'note' => ['nullable', 'string', 'max:2000'],
            'closed_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['stage'] === SwapLead::STAGE_CLOSED_LOST && blank($validated['closed_reason'] ?? null) && blank($lead->closed_reason)) {
            // allow empty but prefer a reason when provided
        }

        $lead->transitionTo(
            $validated['stage'],
            $validated['note'] ?? null,
            $validated['closed_reason'] ?? null
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تغيير المرحلة',
                'stage' => $lead->fresh()->stage,
                'stage_label' => $lead->fresh()->stage_label,
                'outreach_today' => SwapLead::todaysOutreachCount(),
            ]);
        }

        return back()->with('success', 'تم تغيير المرحلة');
    }

    public function storeMessage(Request $request, SwapLead $lead)
    {
        $validated = $request->validate([
            'direction' => ['required', Rule::in(array_keys(SwapLeadMessage::DIRECTIONS))],
            'body' => ['required', 'string', 'max:20000'],
            'sent_at' => ['nullable', 'date'],
            'sender_label' => ['nullable', 'string', 'max:255'],
        ]);

        $message = $lead->messages()->create([
            'direction' => $validated['direction'],
            'body' => $validated['body'],
            'sender_label' => $validated['sender_label'] ?? null,
            'sent_at' => $validated['sent_at'] ?? now(),
            'from_paste' => false,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم حفظ الرسالة',
                'id' => $message->id,
            ]);
        }

        return back()->with('success', 'تم حفظ الرسالة');
    }

    public function pasteChat(Request $request, SwapLead $lead)
    {
        $validated = $request->validate([
            'transcript' => ['required', 'string', 'max:500000'],
        ]);

        $parsed = WhatsAppChatParser::parse($validated['transcript'], $lead->client_name);

        $created = 0;

        DB::transaction(function () use ($lead, $parsed, &$created) {
            foreach ($parsed as $row) {
                $lead->messages()->create([
                    'direction' => $row['direction'],
                    'body' => $row['body'],
                    'sender_label' => $row['sender_label'],
                    'sent_at' => $row['sent_at'] ?? now(),
                    'from_paste' => true,
                ]);
                $created++;
            }
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "تم حفظ {$created} رسالة من المحادثة",
                'count' => $created,
            ]);
        }

        return back()->with('success', "تم حفظ {$created} رسالة من المحادثة");
    }

    public function storeFollowUp(Request $request, SwapLead $lead)
    {
        $validated = $request->validate([
            'due_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $followUp = $lead->followUps()->create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إضافة المتابعة',
                'id' => $followUp->id,
            ]);
        }

        return back()->with('success', 'تم إضافة المتابعة');
    }

    public function completeFollowUp(Request $request, SwapLeadFollowUp $followUp)
    {
        $followUp->markCompleted();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم إنهاء المتابعة',
            ]);
        }

        return back()->with('success', 'تم إنهاء المتابعة');
    }

    public function updateNextAction(Request $request, SwapLead $lead)
    {
        $validated = $request->validate([
            'next_action_override' => ['nullable', 'string', Rule::in(array_keys(SwapLeadActionResolver::ACTIONS))],
            'priority_override' => ['nullable', 'string', Rule::in(array_keys(SwapLeadActionResolver::PRIORITIES))],
            'next_action_due_at' => ['nullable', 'date'],
            'clear_overrides' => ['nullable', 'boolean'],
        ]);

        if (!empty($validated['clear_overrides'])) {
            $lead->setActionOverrides(null, null, null, clearDueAt: true);
        } else {
            $clearDue = $request->boolean('clear_due_at');
            $lead->setActionOverrides(
                $validated['next_action_override'] ?? null,
                $validated['priority_override'] ?? null,
                $validated['next_action_due_at'] ?? null,
                clearDueAt: $clearDue && blank($validated['next_action_due_at'] ?? null)
            );
        }

        $lead->forgetResolvedActionCache();
        $resolved = $lead->fresh()->resolvedAction();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تحديث الإجراء المطلوب',
                'action' => $resolved['action'],
                'action_label' => $resolved['label'],
                'priority' => $resolved['priority'],
                'priority_label' => $resolved['priority_label'],
            ]);
        }

        return back()->with('success', 'تم تحديث الإجراء المطلوب');
    }

    public function completeNextAction(Request $request, SwapLead $lead)
    {
        $validated = $request->validate([
            'next_action' => ['nullable', 'string', Rule::in(array_keys(SwapLeadActionResolver::ACTIONS))],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $lead->completeCurrentAction(
            $validated['next_action'] ?? null,
            $validated['note'] ?? null
        );

        $lead->forgetResolvedActionCache();
        $resolved = $lead->fresh()->resolvedAction();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم تسجيل إنجاز الإجراء',
                'action' => $resolved['action'],
                'action_label' => $resolved['label'],
                'priority' => $resolved['priority'],
                'priority_label' => $resolved['priority_label'],
            ]);
        }

        return back()->with('success', 'تم — الإجراء اتسجّل والتالي اتظبط');
    }

    /**
     * Split page leads into "needs Hossam" vs waiting/closed, sorted by priority then age.
     *
     * @return array{0: Collection<int, SwapLead>, 1: Collection<int, SwapLead>}
     */
    protected function partitionLeadsByAction(Collection $leads): array
    {
        $decorate = function (SwapLead $lead) {
            $resolved = $lead->resolvedAction();
            $lead->setAttribute('_resolved_action', $resolved);
            $due = $resolved['due_at'] ?? $lead->stage_entered_at;
            $lead->setAttribute('_action_sort_priority', SwapLeadActionResolver::sortKey($resolved['priority']));
            $lead->setAttribute('_action_sort_age', $due?->getTimestamp() ?? 0);

            return $lead;
        };

        $sorted = $leads->map($decorate)->sort(function (SwapLead $a, SwapLead $b) {
            $p = $a->getAttribute('_action_sort_priority') <=> $b->getAttribute('_action_sort_priority');
            if ($p !== 0) {
                return $p;
            }

            // Older due / stage age first within same priority.
            return $a->getAttribute('_action_sort_age') <=> $b->getAttribute('_action_sort_age');
        })->values();

        $needed = $sorted->filter(fn (SwapLead $lead) => ($lead->getAttribute('_resolved_action')['is_human'] ?? false))->values();
        $waiting = $sorted->reject(fn (SwapLead $lead) => ($lead->getAttribute('_resolved_action')['is_human'] ?? false))->values();

        return [$needed, $waiting];
    }

    public function importExchangeRequest(Request $request, ExchangeRequest $exchangeRequest)
    {
        $normalized = EgyptianPhone::normalize($exchangeRequest->phone);

        $existing = SwapLead::query()
            ->where(function ($q) use ($exchangeRequest, $normalized) {
                $q->where('exchange_request_id', $exchangeRequest->id);
                if ($normalized) {
                    $q->orWhere('phone_normalized', $normalized);
                } else {
                    $q->orWhere('phone', $exchangeRequest->phone);
                }
            })
            ->first();

        if ($existing) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'يوجد ليد بنفس رقم الهاتف بالفعل',
                    'redirect' => route('swap-crm.show', $existing),
                ], 422);
            }

            return redirect()
                ->route('swap-crm.show', $existing)
                ->with('error', 'يوجد ليد بنفس رقم الهاتف بالفعل');
        }

        $lead = DB::transaction(function () use ($exchangeRequest) {
            $importedLocation = trim((string) $exchangeRequest->location);
            $parsedLocation = LeadLocationExtractor::extract(['exchange_location' => $importedLocation]);
            $importedCity = $parsedLocation['city'];
            if ($importedCity === null && $importedLocation !== '' && $parsedLocation['status'] === 'unknown') {
                $importedCity = $importedLocation;
            }

            $lead = SwapLead::create([
                'client_name' => $exchangeRequest->user?->name ?: ('عميل ' . EgyptianPhone::display($exchangeRequest->phone)),
                'phone' => $exchangeRequest->phone,
                'source' => 'e7lal.com',
                'source_url' => $exchangeRequest->ad_link,
                'stage' => SwapLead::STAGE_NEW,
                'car_title' => $exchangeRequest->car_model,
                'car_specs' => collect([
                    $exchangeRequest->location ? 'الموقع: ' . $exchangeRequest->location : null,
                    $exchangeRequest->desired_price_range ? 'رينج مطلوب: ' . $exchangeRequest->desired_price_range : null,
                    $exchangeRequest->admin_notes,
                ])->filter()->implode("\n"),
                'asking_price' => $exchangeRequest->car_price,
                'swap_type' => 'my_stock',
                'meeting_location' => $exchangeRequest->location,
                'city' => $importedCity,
                'location_details' => $importedLocation !== '' && $importedLocation !== $importedCity ? $importedLocation : null,
                'notes' => 'مستورد من طلب تبديل #' . $exchangeRequest->id,
                'exchange_request_id' => $exchangeRequest->id,
            ]);

            $lead->history()->create([
                'from_stage' => null,
                'to_stage' => SwapLead::STAGE_NEW,
                'note' => 'استيراد من طلب تبديل #' . $exchangeRequest->id,
            ]);

            return $lead;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'تم استيراد الطلب كـ ليد',
                'redirect' => route('swap-crm.show', $lead),
            ]);
        }

        return redirect()
            ->route('swap-crm.show', $lead)
            ->with('success', 'تم استيراد الطلب كـ ليد');
    }

    protected function validateLead(Request $request, ?SwapLead $lead = null): array
    {
        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'source' => ['required', Rule::in(array_keys(SwapLead::SOURCES))],
            'source_url' => ['nullable', 'url', 'max:1000'],
            'car_title' => ['required', 'string', 'max:255'],
            'car_specs' => ['nullable', 'string', 'max:5000'],
            'asking_price' => ['nullable', 'numeric', 'min:0'],
            'swap_type' => ['required', Rule::in(array_keys(SwapLead::SWAP_TYPES))],
            'target_car_id' => ['nullable', 'exists:cars,id'],
            'wanted_car' => ['nullable', 'string', 'max:255'],
            'meeting_at' => ['nullable', 'date'],
            'meeting_location' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'location_details' => ['nullable', 'string', 'max:2000'],
            'closed_reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'stage' => ['nullable', Rule::in(array_keys(SwapLead::STAGES))],
        ]);

        $normalized = EgyptianPhone::normalize($validated['phone']);
        $display = EgyptianPhone::display($validated['phone']);

        $duplicateQuery = SwapLead::query()
            ->when($lead, fn ($q) => $q->where('id', '!=', $lead->id))
            ->where(function ($q) use ($normalized, $display, $validated) {
                if ($normalized) {
                    $q->where('phone_normalized', $normalized);
                }
                if ($display) {
                    $q->orWhere('phone', $display);
                }
                $q->orWhere('phone', $validated['phone']);
            });

        if ($duplicateQuery->exists()) {
            throw ValidationException::withMessages([
                'phone' => 'رقم الهاتف مسجل بالفعل لليد آخر',
            ]);
        }

        if (!isset($validated['stage']) || blank($validated['stage'])) {
            unset($validated['stage']);
        }

        foreach (['city', 'location_details'] as $locationField) {
            if (array_key_exists($locationField, $validated)) {
                $value = trim((string) $validated[$locationField]);
                $validated[$locationField] = $value === '' ? null : $value;
            }
        }

        // Empty string target_car_id → null
        if (($validated['target_car_id'] ?? null) === '' || ($validated['target_car_id'] ?? null) === null) {
            $validated['target_car_id'] = null;
        }

        return $validated;
    }

    protected function importableExchangeRequests()
    {
        $importedIds = SwapLead::query()
            ->whereNotNull('exchange_request_id')
            ->pluck('exchange_request_id');

        $importedPhones = SwapLead::query()
            ->whereNotNull('phone_normalized')
            ->pluck('phone_normalized')
            ->filter()
            ->all();

        return ExchangeRequest::query()
            ->with('user')
            ->whereNotIn('id', $importedIds)
            ->orderByDesc('created_at')
            ->limit(40)
            ->get()
            ->reject(function (ExchangeRequest $req) use ($importedPhones) {
                $norm = EgyptianPhone::normalize($req->phone);
                return $norm && in_array($norm, $importedPhones, true);
            })
            ->values();
    }
}
