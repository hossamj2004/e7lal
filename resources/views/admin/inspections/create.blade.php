@extends('layouts.inspections')

@section('title', 'كشف عربية جديد - E7lal.com')
@section('page-title', 'كشف عربية جديد')

@section('styles')
@include('admin.inspections._styles')
@endsection

@section('content')
<div class="mb-4">
    <p class="text-muted mb-0">املأ الكشف بسرعة من الموبايل أو الكمبيوتر</p>
</div>

<form action="{{ route('inspections.store') }}" method="POST" id="inspection-form">
    @csrf
    @include('admin.inspections._form')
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
