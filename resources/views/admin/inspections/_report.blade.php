@php
    use App\Models\CarInspection;
    $public = $public ?? false;
@endphp

<div class="report-header mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div class="min-w-0 flex-grow-1">
            <h3 class="fw-bold mb-1 text-break">{{ $inspection->car_name }}</h3>
            <p class="text-muted mb-0">تاريخ الكشف: {{ $inspection->created_at->format('Y-m-d H:i') }}</p>
            @unless($public)
                <p class="mb-0 mt-1">
                    <span class="text-muted">تليفون صاحب العربية:</span>
                    <strong dir="ltr" class="text-break">{{ $inspection->owner_phone }}</strong>
                </p>
            @endunless
        </div>
        @unless($public)
            <span class="badge text-bg-secondary">كشف #{{ $inspection->id }}</span>
        @endunless
    </div>
</div>

<div class="mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-palette me-2"></i>كشف البودي والدهان</h5>

    <h6 class="fw-semibold text-primary mb-2">أ) الخوارج</h6>
    <div class="report-table-wrap mb-4">
        <table class="table table-bordered align-middle report-table mb-0">
            <colgroup>
                <col style="width: 45%;">
                <col style="width: 55%;">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <th>الجزء</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach(CarInspection::EXTERIOR_PARTS as $key => $label)
                    <tr>
                        <td>@include('admin.inspections._part_label', ['key' => $key, 'label' => $label])</td>
                        <td>
                            @php $paint = $inspection->paintValue($key); @endphp
                            <span class="badge rounded-pill text-wrap
                                {{ $paint === 'factory' ? 'text-bg-success' : ($paint === 'spray_no_filler' ? 'text-bg-warning' : 'text-bg-danger') }}">
                                {{ $inspection->paintLabel($key) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <h6 class="fw-semibold text-primary mb-2">ب) الدواخل والقوايم</h6>
    <div class="report-table-wrap">
        <table class="table table-bordered align-middle report-table mb-0">
            <colgroup>
                <col style="width: 45%;">
                <col style="width: 55%;">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <th>الجزء</th>
                    <th>الحالة</th>
                </tr>
            </thead>
            <tbody>
                @foreach(CarInspection::INTERIOR_PARTS as $key => $label)
                    <tr>
                        <td>@include('admin.inspections._part_label', ['key' => $key, 'label' => $label])</td>
                        <td>
                            @php $paint = $inspection->paintValue($key); @endphp
                            <span class="badge rounded-pill text-wrap
                                {{ $paint === 'factory' ? 'text-bg-success' : ($paint === 'spray_no_filler' ? 'text-bg-warning' : 'text-bg-danger') }}">
                                {{ $inspection->paintLabel($key) }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-gear me-2"></i>حالة الميكانيكا والأساسيات</h5>
    <div class="report-table-wrap">
        <table class="table table-bordered align-middle report-table mb-0">
            <colgroup>
                <col style="width: 28%;">
                <col style="width: 28%;">
                <col style="width: 44%;">
            </colgroup>
            <thead class="table-light">
                <tr>
                    <th>البند</th>
                    <th>الحالة</th>
                    <th>ملاحظة</th>
                </tr>
            </thead>
            <tbody>
                @foreach(CarInspection::MECHANICAL_ITEMS as $key => $label)
                    <tr>
                        <td>{{ $label }}</td>
                        <td>{{ $inspection->mechanicalStatusLabel($key) }}</td>
                        <td>{{ $inspection->mechanicalNote($key) ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@if($inspection->general_notes)
    <div class="mb-2">
        <h5 class="fw-bold mb-2"><i class="bi bi-chat-left-text me-2"></i>ملاحظات عامة</h5>
        <p class="mb-0" style="white-space: pre-wrap;">{{ $inspection->general_notes }}</p>
    </div>
@endif
