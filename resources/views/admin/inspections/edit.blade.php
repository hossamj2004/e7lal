@extends('layouts.dashboard')

@section('title', 'تعديل كشف عربية - E7lal.com')
@section('page-title', 'تعديل كشف: ' . $inspection->car_name)

@section('styles')
<style>
    .inspection-table .form-check-input {
        width: 1.35rem;
        height: 1.35rem;
        cursor: pointer;
        margin: 0;
    }
    .inspection-table tbody tr:hover { background: #f8fafb; }
    .bulk-select .btn { font-size: 0.8rem; }
    .sticky-actions {
        position: sticky;
        bottom: 0;
        background: rgba(248, 249, 250, 0.95);
        padding: 12px 0;
        z-index: 10;
        border-top: 1px solid #e9ecef;
    }
    @media (max-width: 576px) {
        .bulk-select { width: 100%; }
        .bulk-select .btn { flex: 1 1 100%; }
    }
</style>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">تعديل كشف محفوظ رقم #{{ $inspection->id }}</p>
</div>

<form action="{{ route('admin.inspections.update', $inspection) }}" method="POST" id="inspection-form">
    @csrf
    @method('PUT')
    @include('admin.inspections._form', ['inspection' => $inspection])
</form>
@endsection

@section('scripts')
<script>
document.querySelectorAll('.inspection-section').forEach(function (section) {
    section.querySelectorAll('.bulk-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var value = btn.getAttribute('data-value');
            section.querySelectorAll('tbody tr').forEach(function (row) {
                var radio = row.querySelector('input[type="radio"][value="' + value + '"]');
                if (radio) {
                    radio.checked = true;
                }
            });
        });
    });
});
</script>
@endsection
