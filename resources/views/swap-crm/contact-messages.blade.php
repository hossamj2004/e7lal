@extends('layouts.swap-crm')

@section('title', 'رسائل التواصل')

@section('header_actions')
    <a href="{{ route('swap-crm.index') }}" class="btn btn-crm-ghost btn-sm">
        <i class="bi bi-arrow-right"></i> رجوع للـ CRM
    </a>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 mb-1 fw-bold">رسائل نموذج التواصل</h1>
            <p class="text-muted mb-0" style="font-size: 0.95rem;">الرسائل الواردة من صفحة /contact — الأحدث أولاً</p>
        </div>
    </div>

    <nav class="stage-tabs" aria-label="تصفية الرسائل">
        <a href="{{ route('swap-crm.contact-messages.index') }}"
           class="stage-tab {{ $filter === 'all' ? 'active' : '' }}">
            الكل <span class="count">{{ $counts['all'] }}</span>
        </a>
        <a href="{{ route('swap-crm.contact-messages.index', ['filter' => 'unread']) }}"
           class="stage-tab {{ $filter === 'unread' ? 'active' : '' }}">
            غير مقروءة <span class="count">{{ $counts['unread'] }}</span>
        </a>
        <a href="{{ route('swap-crm.contact-messages.index', ['filter' => 'read']) }}"
           class="stage-tab {{ $filter === 'read' ? 'active' : '' }}">
            مقروءة <span class="count">{{ $counts['read'] }}</span>
        </a>
    </nav>

    @if($messages->isEmpty())
        <div class="empty-state panel">
            <i class="bi bi-envelope-open" style="font-size: 2.5rem;"></i>
            <p class="mt-2 mb-0">مفيش رسائل{{ $filter === 'unread' ? ' غير مقروءة' : ($filter === 'read' ? ' مقروءة' : '') }} حالياً</p>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($messages as $message)
                <article class="panel" style="{{ $message->is_read ? '' : 'border-color: var(--accent-color); box-shadow: 0 0 0 1px rgba(87,197,182,0.25);' }}">
                    <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start mb-2">
                        <div style="min-width:0">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h2 class="h5 mb-0 fw-bold">{{ $message->name }}</h2>
                                @if($message->is_read)
                                    <span class="badge text-bg-light border">مقروءة</span>
                                @else
                                    <span class="badge" style="background: var(--accent-color); color: var(--dark-color);">جديدة</span>
                                @endif
                            </div>
                            <div class="text-muted" style="font-size: 0.9rem;">
                                {{ $message->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}
                                · {{ $message->subject }}
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @if($message->is_read)
                                <form method="POST" action="{{ route('swap-crm.contact-messages.unread', $message) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">تعليم كغير مقروءة</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('swap-crm.contact-messages.read', $message) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-crm-primary">تعليم كمقروءة</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="row g-2 mb-3" style="font-size: 0.95rem;">
                        <div class="col-md-4">
                            <i class="bi bi-telephone"></i>
                            <a href="tel:{{ $message->phone }}" class="text-decoration-none">{{ $message->phone }}</a>
                        </div>
                        <div class="col-md-4">
                            <i class="bi bi-envelope"></i>
                            <a href="mailto:{{ $message->email }}" class="text-decoration-none">{{ $message->email }}</a>
                        </div>
                        <div class="col-md-4 text-muted" style="overflow-wrap:anywhere; font-size: 0.85rem;">
                            <i class="bi bi-globe"></i> {{ $message->ip ?? '—' }}
                        </div>
                    </div>

                    <div style="background:#f8fbfc; border-radius:12px; padding:14px; white-space:pre-wrap; overflow-wrap:anywhere;">
                        {{ $message->message }}
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-3">
            {{ $messages->links() }}
        </div>
    @endif
@endsection
