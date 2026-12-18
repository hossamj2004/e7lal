@extends('layouts.app')

@section('title', 'تقرير كشف ' . $inspection->car_name . ' - E7lal.com')

@push('meta')
<meta name="robots" content="noindex, nofollow">
@endpush

@section('styles')
<style>
    .share-page {
        padding: 40px 0 60px;
    }
    .share-card {
        background: #fff;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 0 8px 30px rgba(11, 36, 71, 0.08);
    }
    .share-actions .btn {
        border-radius: 10px;
        font-weight: 600;
    }
    .brand-strip {
        background: linear-gradient(135deg, var(--dark-color), var(--primary-color));
        color: #fff;
        border-radius: 16px;
        padding: 20px 24px;
        margin-bottom: 20px;
    }
</style>
@endsection

@section('content')
<div class="share-page">
    <div class="container" style="max-width: 860px;">
        <div class="brand-strip d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-bold fs-5 mb-1">تقرير كشف عربية — E7lal.com</div>
                <div class="opacity-75 small">تقرير جاهز للمشاركة (بدون بيانات التواصل الخاصة)</div>
            </div>
            <img src="/imgs/logo.png" alt="E7lal.com" style="height: 42px; border-radius: 8px;">
        </div>

        <div class="share-card mb-4">
            <div class="share-actions d-flex flex-wrap gap-2 mb-4">
                <button type="button" class="btn btn-primary-custom" id="copy-share-url">
                    <i class="bi bi-clipboard me-1"></i>نسخ الرابط
                </button>
                <a class="btn btn-success" target="_blank" rel="noopener"
                   href="https://wa.me/?text={{ urlencode('تقرير كشف العربية - ' . $inspection->car_name . "\n" . $inspection->share_url) }}">
                    <i class="bi bi-whatsapp me-1"></i>مشاركة على واتساب
                </a>
                <span id="copy-feedback" class="align-self-center text-success d-none">تم النسخ</span>
            </div>
            <input type="hidden" id="share-url" value="{{ $inspection->share_url }}">

            @include('admin.inspections._report', ['inspection' => $inspection, 'public' => true])
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.getElementById('copy-share-url').addEventListener('click', async function () {
    var url = document.getElementById('share-url').value;
    try {
        await navigator.clipboard.writeText(url);
    } catch (e) {
        var temp = document.createElement('input');
        temp.value = url;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
    }
    var feedback = document.getElementById('copy-feedback');
    feedback.classList.remove('d-none');
    setTimeout(function () { feedback.classList.add('d-none'); }, 2000);
});
</script>
@endsection
