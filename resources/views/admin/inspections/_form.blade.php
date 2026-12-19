@php
    use App\Models\CarInspection;

    $isEdit = isset($inspection);
    $bodyPaint = old('body_paint', $isEdit ? ($inspection->body_paint ?? []) : []);
    $mechanical = old('mechanical', $isEdit ? ($inspection->mechanical ?? []) : []);
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <p class="mb-0">{{ $error }}</p>
        @endforeach
    </div>
@endif

{{-- بيانات العربية --}}
<div class="table-card mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-car-front me-2"></i>بيانات العربية وصاحبها</h5>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold">اسم العربية ونوعها <span class="text-danger">*</span></label>
            <input type="text" name="car_name" class="form-control form-control-lg"
                   value="{{ old('car_name', $isEdit ? $inspection->car_name : '') }}"
                   placeholder="مثال: هيونداي النترا 2018" required>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold">رقم تليفون صاحبها <span class="text-danger">*</span></label>
            <input type="tel" name="owner_phone" class="form-control form-control-lg" dir="ltr"
                   value="{{ old('owner_phone', $isEdit ? $inspection->owner_phone : '') }}"
                   placeholder="01xxxxxxxxx" required>
        </div>
    </div>
</div>

{{-- كشف البودي والدهان --}}
<div class="table-card mb-4">
    <h5 class="fw-bold mb-1"><i class="bi bi-palette me-2"></i>كشف البودي والدهان</h5>
    <p class="text-muted small mb-4">اختار حالة كل جزء: فابريكا / راشش بدون معجون / راشش بمعجون</p>

    {{-- الخوارج --}}
    <div class="inspection-section mb-4" data-section="exterior">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h6 class="fw-bold mb-0 text-primary">أ) الخوارج</h6>
            <div class="bulk-select btn-group flex-wrap" role="group" aria-label="تحديد سريع للخوارج">
                <button type="button" class="btn btn-sm btn-outline-success bulk-btn" data-value="factory">فابريكا بالكامل من برا</button>
                <button type="button" class="btn btn-sm btn-outline-warning bulk-btn" data-value="spray_no_filler">راشة برا بدون معجون</button>
                <button type="button" class="btn btn-sm btn-outline-danger bulk-btn" data-value="spray_with_filler">راشة برا بمعجون</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle inspection-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 140px;">الجزء</th>
                        @foreach(CarInspection::PAINT_OPTIONS as $value => $label)
                            <th class="text-center" style="min-width: 110px;">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach(CarInspection::EXTERIOR_PARTS as $key => $label)
                        @php $selected = $bodyPaint[$key] ?? ''; @endphp
                        <tr>
                            <td class="fw-semibold">{{ $label }}</td>
                            @foreach(CarInspection::PAINT_OPTIONS as $value => $optionLabel)
                                <td class="text-center">
                                    <input class="form-check-input paint-radio" type="radio"
                                           name="body_paint[{{ $key }}]"
                                           id="paint_{{ $key }}_{{ $value }}"
                                           value="{{ $value }}"
                                           {{ $selected === $value ? 'checked' : '' }}
                                           required>
                                    <label class="visually-hidden" for="paint_{{ $key }}_{{ $value }}">{{ $optionLabel }}</label>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- الدواخل والقوايم --}}
    <div class="inspection-section" data-section="interior">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h6 class="fw-bold mb-0 text-primary">ب) الدواخل والقوايم</h6>
            <div class="bulk-select btn-group flex-wrap" role="group" aria-label="تحديد سريع للدواخل">
                <button type="button" class="btn btn-sm btn-outline-success bulk-btn" data-value="factory">فابريكا بالكامل من جوا</button>
                <button type="button" class="btn btn-sm btn-outline-warning bulk-btn" data-value="spray_no_filler">راشة جوا بدون معجون</button>
                <button type="button" class="btn btn-sm btn-outline-danger bulk-btn" data-value="spray_with_filler">راشة جوا بمعجون</button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered align-middle inspection-table mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="min-width: 140px;">الجزء</th>
                        @foreach(CarInspection::PAINT_OPTIONS as $value => $label)
                            <th class="text-center" style="min-width: 110px;">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach(CarInspection::INTERIOR_PARTS as $key => $label)
                        @php $selected = $bodyPaint[$key] ?? ''; @endphp
                        <tr>
                            <td class="fw-semibold">{{ $label }}</td>
                            @foreach(CarInspection::PAINT_OPTIONS as $value => $optionLabel)
                                <td class="text-center">
                                    <input class="form-check-input paint-radio" type="radio"
                                           name="body_paint[{{ $key }}]"
                                           id="paint_{{ $key }}_{{ $value }}"
                                           value="{{ $value }}"
                                           {{ $selected === $value ? 'checked' : '' }}
                                           required>
                                    <label class="visually-hidden" for="paint_{{ $key }}_{{ $value }}">{{ $optionLabel }}</label>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- الميكانيكا --}}
<div class="table-card mb-4">
    <h5 class="fw-bold mb-1"><i class="bi bi-gear me-2"></i>حالة الميكانيكا والأساسيات</h5>
    <p class="text-muted small mb-4">اختار الحالة، والملاحظة اختيارية</p>

    <div class="row g-3">
        @foreach(CarInspection::MECHANICAL_ITEMS as $key => $label)
            @php
                $status = $mechanical[$key]['status'] ?? '';
                $note = $mechanical[$key]['note'] ?? '';
            @endphp
            <div class="col-12">
                <div class="mechanical-item p-3 border rounded-3 bg-white">
                    <div class="fw-semibold mb-2">{{ $label }}</div>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        @foreach(CarInspection::MECHANICAL_STATUSES as $value => $statusLabel)
                            <input type="radio" class="btn-check"
                                   name="mechanical[{{ $key }}][status]"
                                   id="mech_{{ $key }}_{{ $value }}"
                                   value="{{ $value }}"
                                   {{ $status === $value ? 'checked' : '' }}
                                   required>
                            <label class="btn btn-outline-secondary btn-sm" for="mech_{{ $key }}_{{ $value }}">{{ $statusLabel }}</label>
                        @endforeach
                    </div>
                    <input type="text" name="mechanical[{{ $key }}][note]" class="form-control form-control-sm"
                           value="{{ $note }}" placeholder="ملاحظة قصيرة (اختياري)">
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ملاحظات عامة --}}
<div class="table-card mb-4">
    <label class="form-label fw-semibold">ملاحظات عامة</label>
    <textarea name="general_notes" class="form-control" rows="3"
              placeholder="أي ملاحظات إضافية عن العربية...">{{ old('general_notes', $isEdit ? $inspection->general_notes : '') }}</textarea>
</div>

<div class="d-flex flex-wrap gap-2 sticky-actions">
    <button type="submit" class="btn btn-primary-custom btn-lg">
        <i class="bi bi-check2-circle me-1"></i>{{ $isEdit ? 'تحديث الكشف' : 'حفظ الكشف' }}
    </button>
    <a href="{{ route('admin.inspections.index') }}" class="btn btn-outline-secondary btn-lg">رجوع للقائمة</a>
</div>
