<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Visualization MQTT')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>
        :root {
            --sidebar-bg: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
            --brand-grad: linear-gradient(135deg, #6366f1 0%, #8b5cf6 50%, #ec4899 100%);
            --card-shadow: 0 4px 20px rgba(15, 23, 42, .06);
            --soft-bg: #f1f5f9;
        }

        * { font-family: 'Inter', system-ui, -apple-system, sans-serif; }

        body { background: var(--soft-bg); color: #1e293b; min-height: 100vh; }

        .app-wrapper { display: flex; min-height: 100vh; }

        .sidebar {
            width: 260px; background: var(--sidebar-bg); color: #cbd5e1;
            position: fixed; top: 0; left: 0; bottom: 0;
            padding: 1.5rem 0; overflow-y: auto; z-index: 1030;
            transition: transform .3s ease;
        }
        .sidebar .brand {
            display: flex; align-items: center; gap: .75rem;
            padding: 0 1.5rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
            margin-bottom: 1rem;
        }
        .sidebar .brand-icon {
            width: 42px; height: 42px; background: var(--brand-grad);
            border-radius: 12px; display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.4rem;
            box-shadow: 0 4px 14px rgba(139, 92, 246, .4);
        }
        .sidebar .brand-text { color: #fff; font-weight: 700; font-size: 1.05rem; line-height: 1.1; }
        .sidebar .brand-text small { color: #94a3b8; font-weight: 400; font-size: .72rem; }

        .sidebar .nav-section {
            padding: .75rem 1.5rem .25rem;
            font-size: .7rem; text-transform: uppercase; letter-spacing: .08em;
            color: #64748b; font-weight: 600;
        }
        .sidebar .nav-link {
            color: #cbd5e1; display: flex; align-items: center; gap: .85rem;
            padding: .7rem 1.5rem; margin: .15rem .75rem; border-radius: 10px;
            font-weight: 500; transition: all .2s;
        }
        .sidebar .nav-link i { font-size: 1.15rem; width: 22px; text-align: center; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,.05); color: #fff; }
        .sidebar .nav-link.active {
            background: var(--brand-grad); color: #fff;
            box-shadow: 0 4px 14px rgba(99, 102, 241, .35);
        }

        .main { margin-left: 260px; flex: 1; min-width: 0; }

        .topbar {
            background: #fff; padding: 1rem 1.75rem;
            box-shadow: 0 1px 3px rgba(15,23,42,.04);
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 1020;
        }
        .topbar h5 { margin: 0; font-weight: 600; }
        .topbar .topbar-sub { font-size: .8rem; color: #64748b; }

        .content { padding: 1.75rem; }

        .card { border: 0; border-radius: 14px; box-shadow: var(--card-shadow); }
        .card-body { padding: 1.25rem 1.4rem; }

        .stat-card { position: relative; overflow: hidden; border-radius: 14px; color: #fff; }
        .stat-card .card-body { padding: 1.4rem; }
        .stat-card .stat-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .07em; opacity: .85; font-weight: 600; }
        .stat-card .stat-value { font-size: 2.1rem; font-weight: 700; line-height: 1.1; margin-top: .35rem; }
        .stat-card .stat-icon { position: absolute; top: 1.1rem; right: 1.1rem; font-size: 2.2rem; opacity: .25; }
        .stat-card .stat-foot { font-size: .72rem; opacity: .85; margin-top: .5rem; }
        .stat-temp  { background: linear-gradient(135deg, #f43f5e, #fb7185); }
        .stat-hum   { background: linear-gradient(135deg, #3b82f6, #60a5fa); }
        .stat-press { background: linear-gradient(135deg, #10b981, #34d399); }
        .stat-total { background: linear-gradient(135deg, #6366f1, #8b5cf6); }

        .chart-card .card-header {
            background: transparent; border-bottom: 1px solid #f1f5f9;
            padding: 1rem 1.4rem; font-weight: 600; display: flex; align-items: center; gap: .5rem;
        }
        .chart-card canvas { max-height: 280px; }

        table.dataTable thead th { background: #f8fafc; border-bottom: 2px solid #e2e8f0; font-weight: 600; color: #475569; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #6366f1 !important; color: #fff !important; border: 0 !important;
        }

        .sidebar-toggle { display: none; background: none; border: 0; font-size: 1.4rem; color: #1e293b; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main { margin-left: 0; }
            .sidebar-toggle { display: inline-block; }
        }

        .pulse {
            display: inline-block; width: 8px; height: 8px;
            background: #22c55e; border-radius: 50%;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, .7);
            animation: pulse 1.6s infinite;
        }
        @keyframes pulse {
            0%   { box-shadow: 0 0 0 0 rgba(34,197,94,.6); }
            70%  { box-shadow: 0 0 0 10px rgba(34,197,94,0); }
            100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); }
        }
    </style>

    @stack('head')
</head>
<body>

<div class="app-wrapper">

    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-icon"><i class="bi bi-broadcast-pin"></i></div>
            <div>
                <div class="brand-text">MQTT Vision</div>
                <small>ESP32 Sensor Dashboard</small>
            </div>
        </div>

        <div class="nav-section">Main</div>
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('dashboard') || request()->routeIs('home') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <i class="bi bi-grid-1x2-fill"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('log-temperatures.*') ? 'active' : '' }}" href="{{ route('log-temperatures.index') }}">
                    <i class="bi bi-table"></i> Log Temperature
                </a>
            </li>
        </ul>

        <div class="nav-section mt-3">Status</div>
        <div class="px-4 py-2" style="font-size: .82rem; color:#94a3b8;">
            <span class="pulse me-2"></span> MQTT Worker
            <div class="mt-1" style="font-size:.72rem;">Run <code class="text-light">php artisan mqtt:listen</code></div>
        </div>
    </aside>

    <div class="main">
        <div class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="sidebar-toggle" onclick="document.getElementById('sidebar').classList.toggle('show')">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h5>@yield('page_title', 'Dashboard')</h5>
                    <div class="topbar-sub">@yield('page_subtitle', 'Realtime ESP32 sensor visualization')</div>
                </div>
            </div>
            <div class="d-none d-md-flex align-items-center gap-2 text-muted" style="font-size:.85rem;">
                <i class="bi bi-clock"></i> <span id="topClock"></span>
            </div>
        </div>

        <div class="content">
            @yield('content')
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
    function tickClock() {
        const el = document.getElementById('topClock');
        if (!el) return;
        el.textContent = new Date().toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'medium' });
    }
    tickClock(); setInterval(tickClock, 1000);
</script>

@stack('scripts')

</body>
</html>
