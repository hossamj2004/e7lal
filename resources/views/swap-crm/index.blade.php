@extends('layouts.swap-crm')

@section('title', 'CRM البدل')

@section('header_actions')
    <a href="{{ route('swap-crm.contact-messages.index') }}" class="btn btn-crm-ghost btn-sm">
        <i class="bi bi-envelope"></i> رسائل التواصل
    </a>
    <button type="button" class="btn btn-crm-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addLeadModal">
        <i class="bi bi-plus-lg"></i> إضافة ليد
    </button>
    @if($importableRequests->isNotEmpty())
        <button type="button" class="btn btn-crm-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#importModal">
            <i class="bi bi-download"></i> استيراد طلبات
        </button>
    @endif
@endsection

@section('content')
    <nav class="stage-tabs" aria-label="مراحل الليدات">
        <a href="{{ route('swap-crm.index', array_filter(['q' => $search ?: null, 'city' => $city ?: null])) }}"
           class="stage-tab {{ $stage === 'all' ? 'active' : '' }}">
            الكل <span class="count">{{ $stageCounts['all'] ?? 0 }}</span>
        </a>
        @foreach(\App\Models\SwapLead::STAGES as $key => $label)
            <a href="{{ route('swap-crm.index', array_filter(['stage' => $key, 'q' => $search ?: null, 'city' => $city ?: null])) }}"
               class="stage-tab {{ $stage === $key ? 'active' : '' }}">
                {{ $label }} <span class="count">{{ $stageCounts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <form method="get" action="{{ route('swap-crm.index') }}" class="search-bar flex-wrap">
        @if($stage !== 'all')
            <input type="hidden" name="stage" value="{{ $stage }}">
        @endif
        <i class="bi bi-search text-muted"></i>
        <input type="search" name="q" value="{{ $search }}" placeholder="بحث بالاسم أو الهاتف أو العربية..." autocomplete="off">
        <select name="city" class="form-select form-select-sm" aria-label="تصفية حسب مدينة العميل" style="width:auto;max-width:100%">
            <option value="">كل المدن والمناطق</option>
            <option value="{{ \App\Models\SwapLead::UNKNOWN_CITY }}" @selected($city === \App\Models\SwapLead::UNKNOWN_CITY)>غير معروف</option>
            @foreach($cities as $cityOption)
                <option value="{{ $cityOption }}" @selected($city === $cityOption)>{{ $cityOption }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm btn-outline-secondary" type="submit">بحث</button>
        @if($city !== '')
            <a class="btn btn-sm btn-link" href="{{ route('swap-crm.index', array_filter(['stage' => $stage !== 'all' ? $stage : null, 'q' => $search ?: null])) }}">مسح تصفية المدينة</a>
        @endif
    </form>

    @if($leads->isEmpty())
        <div class="empty-state panel">
            <i class="bi bi-inbox" style="font-size: 2.5rem;"></i>
            <p class="mt-2 mb-0">مفيش ليدات في المرحلة دي</p>
            <button type="button" class="btn btn-crm-primary mt-3" data-bs-toggle="modal" data-bs-target="#addLeadModal">
                إضافة أول ليد
            </button>
        </div>
    @else
        <div class="lead-grid">
            @foreach($leads as $lead)
                @php
                    $cardClass = '';
                    if ($lead->openFollowUps->contains(fn ($f) => $f->isOverdue())) {
                        $cardClass = 'overdue';
                    } elseif ($lead->openFollowUps->contains(fn ($f) => $f->isDueToday())) {
                        $cardClass = 'due-today';
                    }
                @endphp
                <article class="lead-card {{ $cardClass }}">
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

                    <div class="quick-row">
                        @if($lead->whatsapp_url)
                            <a class="btn btn-success btn-sm" href="{{ $lead->whatsapp_url }}" target="_blank" rel="noopener">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        @endif
                        @if($lead->tel_url)
                            <a class="btn btn-outline-primary btn-sm" href="{{ $lead->tel_url }}">
                                <i class="bi bi-telephone"></i>
                            </a>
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
            @endforeach
        </div>

        <div class="mt-3">
            {{ $leads->links() }}
        </div>
    @endif

    @include('swap-crm.partials.add-lead-modal', ['cars' => $cars])
    @include('swap-crm.partials.import-modal', ['importableRequests' => $importableRequests])
@endsection

@push('scripts')
<script>
document.querySelectorAll('.js-stage-select').forEach((select) => {
    select.addEventListener('change', async () => {
        const form = select.closest('form');
        const stage = select.value;
        let note = '';
        let closed_reason = '';

        if (stage === 'closed_lost') {
            closed_reason = prompt('سبب الإغلاق (اختياري):') || '';
        } else {
            note = prompt('ملاحظة الانتقال (اختياري):') || '';
        }

        try {
            const data = await window.swapCrm.post(form.action, { stage, note, closed_reason });
            if (data.outreach_today !== undefined) {
                const el = document.getElementById('outreachTodayNum');
                if (el) el.textContent = data.outreach_today;
            }
            window.location.reload();
        } catch (e) {
            alert(e.message);
            window.location.reload();
        }
    });
});
</script>
@endpush
