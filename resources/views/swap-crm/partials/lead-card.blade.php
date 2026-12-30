@php
    $resolved = $lead->getAttribute('_resolved_action') ?: $lead->resolvedAction();
    $cardClass = '';
    if (($resolved['priority'] ?? '') === 'urgent' && ($resolved['is_human'] ?? false)) {
        $cardClass = 'action-urgent';
    } elseif (($resolved['priority'] ?? '') === 'important' && ($resolved['is_human'] ?? false)) {
        $cardClass = 'action-important';
    } elseif ($lead->openFollowUps->contains(fn ($f) => $f->isOverdue())) {
        $cardClass = 'overdue';
    } elseif ($lead->openFollowUps->contains(fn ($f) => $f->isDueToday())) {
        $cardClass = 'due-today';
    }

    $lastSnippet = null;
    $lastMsg = null;
    if ($lead->relationLoaded('latestMessage') && $lead->latestMessage
        && in_array($lead->latestMessage->normalized_direction, ['incoming', 'outgoing'], true)) {
        $lastMsg = $lead->latestMessage;
    } elseif ($lead->relationLoaded('messages') && $lead->messages->isNotEmpty()) {
        $lastMsg = $lead->messages
            ->filter(fn ($m) => in_array($m->normalized_direction, ['incoming', 'outgoing'], true))
            ->sortBy([['sent_at', 'asc'], ['id', 'asc']])
            ->last();
    }
    if ($lastMsg) {
        $who = $lastMsg->normalized_direction === 'incoming' ? 'العميل' : 'إحنا';
        $lastSnippet = $who . ': ' . \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', $lastMsg->body), 90);
    }
@endphp
<article class="lead-card {{ $cardClass }}">
    <div class="action-row">
        @include('swap-crm.partials.lead-action-badges', ['lead' => $lead, 'resolved' => $resolved, 'size' => 'lg'])
    </div>

    <div class="d-flex justify-content-between gap-2 align-items-start">
        <div style="min-width:0">
            <h3>
                <a href="{{ route('swap-crm.show', $lead) }}" class="text-decoration-none text-dark">
                    {{ $lead->client_name }}
                </a>
            </h3>
            <div class="meta-line">{{ $lead->phone }} · {{ $lead->source_label }}</div>
        </div>
        <span class="badge text-bg-light border">{{ $lead->stage_label }}</span>
    </div>

    <div class="meta-line">
        <strong>{{ $lead->car_title }}</strong>
        · {{ $lead->formatted_asking_price }}
    </div>

    <div class="meta-line" style="overflow-wrap:anywhere">
        <i class="bi bi-geo-alt"></i>
        مكان العميل:
        @if(filled($lead->city))
            <strong>{{ $lead->city }}</strong>
        @else
            <span class="text-muted">غير معروف</span>
        @endif
        @if(filled($lead->location_details))
            · @if(preg_match('~^https?://~i', trim($lead->location_details)) && filter_var(trim($lead->location_details), FILTER_VALIDATE_URL))
                <a href="{{ trim($lead->location_details) }}" target="_blank" rel="noopener noreferrer">الخريطة</a>
              @else
                {{ \Illuminate\Support\Str::limit($lead->location_details, 100) }}
              @endif
        @endif
    </div>

    @if($lead->wanted_car || $lead->targetCar)
        <div class="meta-line">
            عايز:
            {{ $lead->wanted_car ?: ($lead->targetCar?->full_name) }}
        </div>
    @endif

    @if($lastSnippet)
        <div class="last-msg-snippet" title="{{ $lastSnippet }}">
            <i class="bi bi-chat-quote"></i> {{ $lastSnippet }}
        </div>
    @endif

    @if(!empty($resolved['due_at']))
        <div class="meta-line">
            <i class="bi bi-clock"></i>
            معاد: {{ \Illuminate\Support\Carbon::parse($resolved['due_at'])->timezone('Africa/Cairo')->format('d/m H:i') }}
        </div>
    @endif

    <div class="quick-row">
        @if($lead->tel_url)
            <a class="btn btn-outline-primary btn-sm" href="{{ $lead->tel_url }}">
                <i class="bi bi-telephone"></i> اتصال
            </a>
        @endif
        @if($lead->whatsapp_url)
            <a class="btn btn-success btn-sm" href="{{ $lead->whatsapp_url }}" target="_blank" rel="noopener">
                <i class="bi bi-whatsapp"></i>
            </a>
        @endif
        @if($resolved['is_human'] ?? false)
            <form method="post" action="{{ route('swap-crm.leads.next-action.complete', $lead) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-crm-done btn-sm" title="تم الإجراء">
                    <i class="bi bi-check2"></i> تم
                </button>
            </form>
        @endif
        @if($lead->source_url)
            <a class="btn btn-outline-secondary btn-sm" href="{{ $lead->source_url }}" target="_blank" rel="noopener">
                <i class="bi bi-link-45deg"></i>
            </a>
        @endif
        <a class="btn btn-outline-dark btn-sm" href="{{ route('swap-crm.show', $lead) }}">
            التفاصيل
        </a>
    </div>

    <form class="stage-form" data-lead-id="{{ $lead->id }}" action="{{ route('swap-crm.leads.stage', $lead) }}" method="post">
        @csrf
        <label class="visually-hidden" for="stage-{{ $lead->id }}">تغيير المرحلة</label>
        <select id="stage-{{ $lead->id }}" name="stage" class="stage-select js-stage-select">
            @foreach(\App\Models\SwapLead::STAGES as $key => $label)
                <option value="{{ $key }}" @selected($lead->stage === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</article>
