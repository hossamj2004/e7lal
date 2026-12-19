@extends('layouts.inspections')

@section('title', 'تعديل كشف عربية - E7lal.com')
@section('page-title', 'تعديل كشف: ' . $inspection->car_name)

@section('styles')
@include('admin.inspections._styles')
@endsection

@section('content')
<div class="mb-4">
    <p class="text-muted mb-0">تعديل كشف محفوظ رقم #{{ $inspection->id }}</p>
</div>

<form action="{{ route('inspections.update', $inspection) }}" method="POST" id="inspection-form">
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
