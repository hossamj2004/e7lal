@extends('layouts.app')

@section('title', 'تقرير كشف ' . $inspection->car_name . ' - E7lal.com')

@push('meta')
<meta name="robots" content="noindex, nofollow">
@endpush

@section('styles')
@include('admin.inspections._styles')
<style>
    html, body { max-width: 100%; overflow-x: hidden; }
    .share-page {
        padding: 24px 0 48px;
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
    }
    .share-shell {
        width: 100%;
        max-width: 860px;
        margin: 0 auto;
        padding: 0 12px;
    }
    .share-card {
        background: #fff;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 8px 30px rgba(11, 36, 71, 0.08);
        width: 100%;
        max-width: 100%;
        overflow-x: hidden;
    }
    .share-actions .btn {
        border-radius: 10px;
        font-weight: 600;
        max-width: 100%;
    }
    .brand-strip {
        background: linear-gradient(135deg, var(--dark-color), var(--primary-color));
        color: #fff;
        border-radius: 16px;
        padding: 18px 20px;
        margin-bottom: 20px;
        width: 100%;
        max-width: 100%;
    }
    @media (max-width: 576px) {
        .share-card { padding: 14px; }
        .brand-strip { padding: 14px; }
        .brand-strip .fs-5 { font-size: 1.05rem !important; }
    }
</style>
@endsection

@section('content')
<div class="share-page">
    <div class="share-shell">
        <div class="brand-strip d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="min-w-0">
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
