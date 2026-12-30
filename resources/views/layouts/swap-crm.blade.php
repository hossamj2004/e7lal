<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CRM البدل') — E7lal.com</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --primary-color: #1a5f7a;
            --secondary-color: #159895;
            --accent-color: #57c5b6;
            --dark-color: #0b2447;
            --light-bg: #f3f6f8;
            --danger-soft: #fff1f0;
            --warning-soft: #fff8e8;
            --success-soft: #eefaf4;
        }

        *, *::before, *::after { box-sizing: border-box; }
        * { font-family: 'Cairo', sans-serif; }

        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            background:
                radial-gradient(circle at top left, rgba(87, 197, 182, 0.16), transparent 42%),
                linear-gradient(180deg, #eef4f7 0%, var(--light-bg) 38%, #f8fafb 100%);
            min-height: 100vh;
            color: var(--dark-color);
        }

        img, svg, video, canvas, table { max-width: 100%; }

        .crm-topbar {
            background: linear-gradient(135deg, var(--dark-color), var(--primary-color));
            color: #fff;
            padding: 14px 0;
            box-shadow: 0 4px 18px rgba(11, 36, 71, 0.18);
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .crm-shell {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 16px;
        }

        .crm-topbar .crm-shell {
            padding-top: 0;
            padding-bottom: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            justify-content: space-between;
        }

        .crm-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #fff;
            text-decoration: none;
            font-weight: 800;
            font-size: 1.2rem;
        }

        .crm-brand span.sub {
            display: block;
            font-size: 0.78rem;
            font-weight: 500;
            opacity: 0.8;
        }

        .crm-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .outreach-pill {
            background: rgba(255,255,255,0.14);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 0.9rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .outreach-pill .num {
            color: var(--accent-color);
            font-weight: 800;
        }

        .btn-crm-primary {
            background: var(--accent-color);
            border: none;
            color: var(--dark-color);
            font-weight: 700;
        }

        .btn-crm-primary:hover {
            background: #6fd2c4;
            color: var(--dark-color);
        }

        .btn-crm-ghost {
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2);
            color: #fff;
            font-weight: 600;
        }

        .btn-crm-ghost:hover {
            background: rgba(255,255,255,0.22);
            color: #fff;
        }

        .stage-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 6px;
            margin: 0 -4px 16px;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }

        .stage-tab {
            flex: 0 0 auto;
            border: 1px solid rgba(26, 95, 122, 0.15);
            background: #fff;
            color: var(--dark-color);
            border-radius: 999px;
            padding: 8px 14px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            white-space: nowrap;
            transition: 0.15s ease;
        }

        .stage-tab .count {
            display: inline-flex;
            min-width: 1.4rem;
            justify-content: center;
            background: rgba(26, 95, 122, 0.1);
            border-radius: 999px;
            padding: 0 6px;
            margin-inline-start: 4px;
            font-size: 0.8rem;
        }

        .stage-tab.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: #fff;
        }

        .stage-tab.active .count {
            background: rgba(255,255,255,0.22);
        }

        .search-bar {
            background: #fff;
            border: 1px solid rgba(26, 95, 122, 0.12);
            border-radius: 14px;
            padding: 10px 14px;
            display: flex;
            gap: 10px;
            align-items: center;
            margin-bottom: 16px;
        }

        .search-bar input {
            border: none;
            outline: none;
            width: 100%;
            background: transparent;
            font-weight: 500;
        }

        .lead-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 14px;
        }

        .lead-card {
            background: #fff;
            border: 1px solid rgba(26, 95, 122, 0.1);
            border-radius: 16px;
            padding: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
            box-shadow: 0 8px 24px rgba(11, 36, 71, 0.04);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .lead-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(11, 36, 71, 0.08);
        }

        .lead-card.overdue {
            border-color: #e35d5b;
            background: linear-gradient(180deg, var(--danger-soft), #fff);
        }

        .lead-card.due-today {
            border-color: #e0a800;
            background: linear-gradient(180deg, var(--warning-soft), #fff);
        }

        .lead-card.action-urgent {
            border-color: #d64545;
            background: linear-gradient(180deg, #fff1f0, #fff);
            box-shadow: 0 8px 24px rgba(214, 69, 69, 0.08);
        }

        .lead-card.action-important {
            border-color: #d4a017;
            background: linear-gradient(180deg, #fff8e8, #fff);
        }

        .lead-card h3 {
            font-size: 1.05rem;
            margin: 0;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .today-actions {
            margin-bottom: 22px;
            background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(26, 95, 122, 0.12);
            border-radius: 18px;
            padding: 14px 14px 10px;
        }

        .today-actions__head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 4px;
        }

        .today-actions__head h2 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 800;
        }

        .today-actions__count,
        .waiting-section__count {
            display: inline-flex;
            min-width: 1.6rem;
            justify-content: center;
            background: var(--primary-color);
            color: #fff;
            border-radius: 999px;
            padding: 2px 8px;
            font-size: 0.85rem;
            font-weight: 700;
        }

        .today-actions__hint {
            color: #5b6b7c;
            font-size: 0.9rem;
            margin-bottom: 12px;
        }

        .today-actions__empty {
            background: #f4f8fa;
            border-radius: 12px;
            padding: 14px;
            color: #5b6b7c;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .today-group {
            margin-bottom: 14px;
        }

        .today-group__head {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .today-group__head h3 {
            margin: 0;
            font-size: 1.02rem;
            font-weight: 800;
        }

        .today-group--urgent .today-group__head h3 { color: #a12828; }
        .today-group--important .today-group__head h3 { color: #8a6200; }

        .overdue-section {
            margin-top: 8px;
            margin-bottom: 4px;
        }

        .list-section-title {
            font-size: 1.05rem;
            font-weight: 800;
            margin: 4px 0 12px;
            color: var(--dark-color);
        }

        .waiting-section {
            background: #fff;
            border: 1px dashed rgba(26, 95, 122, 0.22);
            border-radius: 16px;
            padding: 12px 14px;
            margin-top: 8px;
        }

        .waiting-section summary {
            cursor: pointer;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
            list-style: none;
        }

        .waiting-section summary::-webkit-details-marker { display: none; }

        .waiting-section__count {
            background: #6a7a8a;
        }

        .action-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
        }

        .action-badge {
            display: inline-flex;
            align-items: center;
            max-width: 100%;
            background: #e8f3f6;
            color: var(--primary-color);
            border: 1px solid rgba(26, 95, 122, 0.18);
            border-radius: 10px;
            padding: 5px 10px;
            font-weight: 800;
            font-size: 0.88rem;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .action-badge--lg {
            font-size: 1.02rem;
            padding: 7px 12px;
        }

        .action-badge--call_client,
        .action-badge--schedule_inspection,
        .action-badge--inspect_their_car,
        .action-badge--meet_at_tagamoa,
        .action-badge--finalize_deal,
        .action-badge--send_other_car {
            background: #dff5ef;
            color: #0b5c52;
            border-color: rgba(21, 152, 149, 0.35);
        }

        .action-badge--waiting_client {
            background: #f1f3f5;
            color: #526274;
            border-color: rgba(82, 98, 116, 0.2);
        }

        .action-badge--closed {
            background: #eceff1;
            color: #6a7a8a;
            border-color: rgba(106, 122, 138, 0.25);
        }

        .priority-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 3px 10px;
            font-size: 0.78rem;
            font-weight: 800;
            border: 1px solid transparent;
        }

        .priority-badge--urgent {
            background: #ffe3e0;
            color: #a12828;
            border-color: #f0b0aa;
        }

        .priority-badge--important {
            background: #fff0cc;
            color: #8a6200;
            border-color: #e6c86a;
        }

        .priority-badge--normal {
            background: #eef2f5;
            color: #526274;
            border-color: #d5dde5;
        }

        .last-msg-snippet {
            background: #f4f8fa;
            border-radius: 10px;
            padding: 8px 10px;
            font-size: 0.84rem;
            color: #3d4f60;
            overflow-wrap: anywhere;
            line-height: 1.4;
        }

        .btn-crm-done {
            background: #1f8f6e;
            border: none;
            color: #fff;
            font-weight: 700;
        }

        .btn-crm-done:hover {
            background: #187557;
            color: #fff;
        }

        .next-action-panel .next-action-hero {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--dark-color);
            margin: 0 0 6px;
            line-height: 1.35;
        }

        .meta-line {
            color: #5b6b7c;
            font-size: 0.88rem;
            overflow-wrap: anywhere;
        }

        .quick-row {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .quick-row .btn {
            font-size: 0.82rem;
            font-weight: 600;
        }

        .stage-select {
            width: 100%;
            border-radius: 10px;
            border: 1px solid rgba(26, 95, 122, 0.18);
            padding: 8px 10px;
            font-weight: 600;
            background: #f8fbfc;
        }

        .alert-banner {
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 14px;
            font-weight: 600;
        }

        .panel {
            background: #fff;
            border: 1px solid rgba(26, 95, 122, 0.1);
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 16px;
            min-width: 0;
        }

        .panel h2 {
            font-size: 1.1rem;
            font-weight: 800;
            margin: 0 0 12px;
        }

        .chat-thread {
            display: flex;
            flex-direction: column;
            gap: 4px;
            max-height: 520px;
            overflow-y: auto;
            padding: 8px 6px;
            background:
                linear-gradient(180deg, rgba(26, 95, 122, 0.04), transparent 28%),
                #e8eef1;
            border: 1px solid rgba(26, 95, 122, 0.1);
            border-radius: 14px;
        }

        .chat-row {
            display: flex;
            width: 100%;
        }

        .chat-row--incoming {
            justify-content: flex-start; /* RTL: client on the right */
        }

        .chat-row--outgoing {
            justify-content: flex-end; /* RTL: us on the left */
        }

        .chat-row--note {
            justify-content: center;
        }

        .chat-bubble {
            width: fit-content;
            max-width: min(88%, 34rem);
            padding: 8px 10px 6px;
            border-radius: 14px;
            font-size: 0.92rem;
            line-height: 1.45;
            text-align: start;
            box-shadow: 0 1px 1px rgba(11, 36, 71, 0.06);
        }

        .chat-body {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            word-break: break-word;
            margin: 0;
            direction: rtl;
            text-align: right;
            unicode-bidi: isolate;
        }

        .chat-bubble--incoming {
            background: #ffffff;
            border: 1px solid rgba(26, 95, 122, 0.1);
            border-start-start-radius: 4px;
        }

        .chat-bubble--outgoing {
            background: #d7f3ea;
            border: 1px solid rgba(21, 152, 149, 0.22);
            border-start-end-radius: 4px;
        }

        .chat-bubble--note {
            max-width: 100%;
            background: var(--warning-soft);
            border: 1px dashed #e0a800;
            box-shadow: none;
            text-align: center;
        }

        .chat-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: baseline;
            justify-content: space-between;
            gap: 2px 10px;
            margin-top: 5px;
            font-size: 0.74rem;
            line-height: 1.35;
            color: #526274;
            font-weight: 600;
        }

        .chat-meta-who {
            display: inline;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .chat-meta-time {
            margin-inline-start: auto;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            direction: ltr;
            unicode-bidi: embed;
            opacity: 0.9;
        }

        .chat-meta-sender,
        .chat-meta-role {
            overflow-wrap: anywhere;
        }

        .chat-meta-sep {
            opacity: 0.55;
        }

        .chat-meta-paste {
            opacity: 0.75;
        }

        .timeline-item {
            border-right: 3px solid var(--accent-color);
            padding: 8px 12px;
            margin-bottom: 8px;
            background: #f8fbfc;
            border-radius: 0 10px 10px 0;
            overflow-wrap: anywhere;
        }

        .follow-up-item {
            border-radius: 12px;
            padding: 10px 12px;
            margin-bottom: 8px;
            border: 1px solid rgba(26, 95, 122, 0.12);
        }

        .follow-up-item.overdue {
            background: var(--danger-soft);
            border-color: #e35d5b;
        }

        .follow-up-item.due-today {
            background: var(--warning-soft);
            border-color: #e0a800;
        }

        .follow-up-item.completed {
            opacity: 0.65;
            text-decoration: line-through;
        }

        .empty-state {
            text-align: center;
            padding: 48px 16px;
            color: #6a7a8a;
        }

        .modal-content { border-radius: 16px; }
        .form-label { font-weight: 700; }

        @media (max-width: 576px) {
            .crm-brand { font-size: 1.05rem; }
            .outreach-pill { font-size: 0.82rem; padding: 7px 10px; }
            .lead-grid { grid-template-columns: 1fr; }
            .next-action-panel .next-action-hero { font-size: 1.25rem; }
            .action-badge--lg { font-size: 0.98rem; }
            .today-actions__head h2 { font-size: 1.12rem; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <header class="crm-topbar">
        <div class="crm-shell">
            <a href="{{ route('swap-crm.index') }}" class="crm-brand">
                <i class="bi bi-arrow-left-right"></i>
                <span>
                    CRM البدل
                    <span class="sub">E7lal.com · بدون تسجيل دخول</span>
                </span>
            </a>
            <div class="crm-actions">
                <div class="outreach-pill" id="outreachCounter" title="تواصل اليوم (جديد → تم التواصل)">
                    تواصل اليوم:
                    <span class="num" id="outreachTodayNum">{{ $outreachToday ?? 0 }}</span>
                    /
                    <span>{{ $outreachCap ?? 30 }}</span>
                </div>
                @yield('header_actions')
            </div>
        </div>
    </header>

    <main class="crm-shell">
        @if(session('success'))
            <div class="alert-banner" style="background: var(--success-soft); color: #0d6b4c;">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert-banner" style="background: var(--danger-soft); color: #a33;">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="alert-banner" style="background: var(--danger-soft); color: #a33;">
                <ul class="mb-0 pe-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        window.swapCrm = {
            csrf: document.querySelector('meta[name="csrf-token"]').content,
            async post(url, data = {}) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(data),
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const msg = json.message
                        || (json.errors ? Object.values(json.errors).flat().join('\\n') : null)
                        || 'حدث خطأ';
                    throw new Error(msg);
                }
                return json;
            }
        };
    </script>
    @stack('scripts')
</body>
</html>
