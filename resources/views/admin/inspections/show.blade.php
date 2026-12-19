@extends('layouts.inspections')

@section('title', 'عرض كشف عربية - E7lal.com')
@section('page-title', 'تفاصيل كشف العربية')

@section('styles')
@include('admin.inspections._styles')
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('inspections.edit', $inspection) }}" class="btn btn-primary-custom">
            <i class="bi bi-pencil me-1"></i>تعديل
        </a>
        <a href="{{ route('inspections.index') }}" class="btn btn-outline-secondary">رجوع للقائمة</a>
    </div>
</div>

<div class="table-card mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-share me-2"></i>مشاركة التقرير</h5>
    <div class="input-group share-url-group mb-3" dir="ltr">
        <input type="text" class="form-control" id="share-url" value="{{ $inspection->share_url }}" readonly>
        <button type="button" class="btn btn-outline-primary" id="copy-share-url">
            <i class="bi bi-clipboard me-1"></i>نسخ الرابط
        </button>
    </div>
    <a class="btn btn-success" id="whatsapp-share"
       href="https://wa.me/?text={{ urlencode('تقرير كشف العربية - ' . $inspection->car_name . "\n" . $inspection->share_url) }}"
       target="_blank" rel="noopener">
        <i class="bi bi-whatsapp me-1"></i>مشاركة على واتساب
    </a>
    <span id="copy-feedback" class="text-success ms-2 d-none">تم النسخ</span>
</div>

<div class="table-card">
    @include('admin.inspections._report', ['inspection' => $inspection, 'public' => false])
</div>
@endsection

@section('scripts')
<script>
document.getElementById('copy-share-url').addEventListener('click', async function () {
    var url = document.getElementById('share-url').value;
    try {
        await navigator.clipboard.writeText(url);
    } catch (e) {
        document.getElementById('share-url').select();
        document.execCommand('copy');
    }
    var feedback = document.getElementById('copy-feedback');
    feedback.classList.remove('d-none');
    setTimeout(function () { feedback.classList.add('d-none'); }, 2000);
});
</script>
@endsection
