<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'كشف السيارات - E7lal.com')</title>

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
        }

        *, *::before, *::after { box-sizing: border-box; }
        * { font-family: 'Cairo', sans-serif; }

        html, body {
            max-width: 100%;
            overflow-x: hidden;
        }

        body {
            background:
                radial-gradient(circle at top left, rgba(87, 197, 182, 0.18), transparent 40%),
                linear-gradient(180deg, #eef4f7 0%, var(--light-bg) 40%, #f8fafb 100%);
            min-height: 100vh;
        }

        img, svg, video, canvas, table {
            max-width: 100%;
        }

        .inspection-topbar {
            background: linear-gradient(135deg, var(--dark-color), var(--primary-color));
            color: #fff;
            padding: 14px 0;
            box-shadow: 0 4px 18px rgba(11, 36, 71, 0.18);
        }

        .inspection-topbar a {
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            font-weight: 600;
        }

        .inspection-topbar a:hover { color: #fff; }

        .inspection-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            font-size: 1.15rem;
            color: #fff;
            text-decoration: none;
        }

        .inspection-brand img {
            height: 40px;
            border-radius: 8px;
        }

        .inspection-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }

        .inspection-nav .nav-pill {
            background: rgba(255,255,255,0.12);
            border-radius: 999px;
            padding: 8px 14px;
            font-size: 0.92rem;
        }

        .inspection-nav .nav-pill.active,
        .inspection-nav .nav-pill:hover {
            background: rgba(255,255,255,0.22);
        }

        .page-shell {
            width: 100%;
            max-width: 960px;
            margin: 0 auto;
            padding: 24px 16px 48px;
        }

        .inspection-topbar > .page-shell {
            padding-top: 0;
            padding-bottom: 0;
        }

        .page-heading {
            margin-bottom: 20px;
        }

        .page-heading h1 {
            font-size: 1.55rem;
            font-weight: 800;
            color: var(--dark-color);
            margin-bottom: 4px;
        }

        .table-card {
            background: #fff;
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 8px 28px rgba(11, 36, 71, 0.06);
            width: 100%;
            max-width: 100%;
            overflow-x: hidden;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: #fff;
            border: none;
            border-radius: 10px;
            padding: 10px 22px;
            font-weight: 600;
        }

        .btn-primary-custom:hover {
            background: linear-gradient(135deg, var(--secondary-color), var(--accent-color));
            color: #fff;
        }

        @media (max-width: 576px) {
            .page-shell { padding: 16px 12px 36px; }
            .inspection-topbar > .page-shell { padding-top: 0; padding-bottom: 0; }
            .table-card { padding: 14px; border-radius: 14px; }
            .page-heading h1 { font-size: 1.25rem; }
            .inspection-brand span { font-size: 1rem; }
            .inspection-nav { width: 100%; }
            .inspection-nav .nav-pill { font-size: 0.85rem; padding: 7px 12px; }
        }
    </style>
    @yield('styles')
</head>
<body>
    <header class="inspection-topbar">
        <div class="page-shell">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <a href="{{ route('inspections.index') }}" class="inspection-brand">
                    <img src="/imgs/logo.png" alt="E7lal.com">
                    <span>كشف السيارات</span>
                </a>
                <nav class="inspection-nav">
                    <a href="{{ route('inspections.index') }}"
                       class="nav-pill {{ request()->routeIs('inspections.index') ? 'active' : '' }}">
                        الكشوفات
                    </a>
                    <a href="{{ route('inspections.create') }}"
                       class="nav-pill {{ request()->routeIs('inspections.create') ? 'active' : '' }}">
                        كشف جديد
                    </a>
                    <a href="{{ route('home') }}" class="nav-pill">الرئيسية</a>
                    @auth
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="nav-pill">لوحة التحكم</a>
                        @endif
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <main class="page-shell">
        <div class="page-heading">
            <h1>@yield('page-title', 'كشف السيارات')</h1>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>
