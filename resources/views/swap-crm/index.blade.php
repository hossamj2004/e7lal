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
    @php
        $todayTotal = (int) ($todayCounts['today'] ?? 0);
        $urgentCount = (int) ($todayCounts['urgent'] ?? 0);
        $importantCount = (int) ($todayCounts['important'] ?? 0);
        $overdueCount = (int) ($todayCounts['overdue'] ?? 0);
        $actionableCount = (int) ($todayCounts['actionable'] ?? 0);
    @endphp

    {{-- Focused board: ALL open leads, ignores stage/search/city/pagination below --}}
    <section class="today-actions" aria-labelledby="today-actions-heading">
        <div class="today-actions__head">
            <h2 id="today-actions-heading">المطلوب منك النهارده</h2>
            <span class="today-actions__count">{{ $todayTotal }}</span>
        </div>
        <p class="today-actions__hint">
            من كل الليدات المفتوحة (مش بس الصفحة دي) — عاجل أولاً، بعدين مهم.
            @if($actionableCount > 0)
                · إجمالي يحتاج فعلك: {{ $actionableCount }}
            @endif
        </p>

        @if($urgentLeads->isEmpty() && $importantLeads->isEmpty())
            <div class="today-actions__empty">مفيش حاجة عاجلة أو مهمة دلوقتي — راجع المتأخرين تحت لو حابب.</div>
        @else
            @if($urgentLeads->isNotEmpty())
                <div class="today-group today-group--urgent">
                    <div class="today-group__head">
                        <h3>عاجل</h3>
                        <span class="priority-badge priority-badge--urgent">{{ $urgentCount }}</span>
                    </div>
                    <div class="lead-grid">
                        @foreach($urgentLeads as $lead)
                            @include('swap-crm.partials.lead-card', ['lead' => $lead])
                        @endforeach
                    </div>
                </div>
            @endif

            @if($importantLeads->isNotEmpty())
                <div class="today-group today-group--important">
                    <div class="today-group__head">
                        <h3>مهم</h3>
                        <span class="priority-badge priority-badge--important">{{ $importantCount }}</span>
                    </div>
                    <div class="lead-grid">
                        @foreach($importantLeads as $lead)
                            @include('swap-crm.partials.lead-card', ['lead' => $lead])
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        @if($overdueLeads->isNotEmpty())
            <details class="waiting-section overdue-section">
                <summary>
                    <span>متأخرين / محتاجين متابعة</span>
                    <span class="waiting-section__count">{{ $overdueCount }}</span>
                </summary>
                <p class="today-actions__hint mt-2 mb-2">نشاط أقدم من ١٤ يوم — مش أولوية النهارده، بس لسه محتاجين فعل منك.</p>
                <div class="lead-grid mt-2">
                    @foreach($overdueLeads as $lead)
                        @include('swap-crm.partials.lead-card', ['lead' => $lead])
                    @endforeach
                </div>
            </details>
        @endif
    </section>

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

    <h2 class="list-section-title">كل الليدات</h2>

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
                @include('swap-crm.partials.lead-card', ['lead' => $lead])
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
