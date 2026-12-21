<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Absensi JSG</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Tombol hamburger: hanya tampil di mobile */
        .mobile-menu-btn,
        .mobile-sidebar-overlay,
        .mobile-sidebar-close {
            display: none;
        }

        @media (max-width: 768px) {
            html, body {
                width: 100%;
                max-width: 100%;
                overflow-x: hidden;
            }

            .app-shell {
                display: block !important;
                width: 100% !important;
                min-height: 100dvh;
                overflow-x: hidden;
            }

            /* Sidebar menjadi drawer */
            .sidebar {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                bottom: 0 !important;
                z-index: 1001 !important;

                width: min(82vw, 290px) !important;
                height: 100dvh !important;
                max-height: 100dvh !important;

                display: flex !important;
                flex-direction: column !important;

                overflow-y: auto !important;
                overflow-x: hidden !important;

                transform: translateX(-105%);
                transition: transform .28s ease;
                box-shadow: none;
            }

            body.sidebar-open .sidebar {
                transform: translateX(0);
                box-shadow: 12px 0 35px rgba(15, 23, 42, .18);
            }

            /* Menu sidebar selalu vertikal di mobile */
            .sidebar-nav {
                display: flex !important;
                flex-direction: column !important;
                width: 100% !important;
                gap: 4px;
            }

            .sidebar-nav .nav-link {
                display: flex !important;
                width: 100% !important;
                white-space: normal !important;
                flex-shrink: 0;
            }

            .nav-caption {
                flex-shrink: 0;
            }

            .sidebar-bottom {
                margin-top: auto !important;
                flex-shrink: 0;
            }

            /* Overlay di belakang drawer */
            .mobile-sidebar-overlay {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 1000;
                background: rgba(15, 23, 42, .48);
                opacity: 0;
                visibility: hidden;
                transition: opacity .25s ease, visibility .25s ease;
            }

            body.sidebar-open .mobile-sidebar-overlay {
                opacity: 1;
                visibility: visible;
            }

            /* Panel utama */
            .main-panel {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                margin: 0 !important;
                overflow-x: hidden !important;
            }

            /* Topbar mobile */
            .topbar {
                width: 100% !important;
                min-width: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                gap: 10px !important;
                padding: 12px 14px !important;
            }

            .topbar-title {
                display: flex;
                align-items: center;
                gap: 10px;
                flex: 1;
                min-width: 0;
                overflow: hidden;
            }

            .topbar-title > div {
                min-width: 0;
            }

            .topbar-title .breadcrumb {
                font-size: 10px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .topbar-title h1 {
                font-size: 16px !important;
                line-height: 1.3;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin: 2px 0 0;
            }

            .mobile-menu-btn {
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                flex: 0 0 38px;
                width: 38px;
                height: 38px;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                background: #fff;
                color: #334155;
                cursor: pointer;
            }

            .mobile-menu-btn:active {
                background: #f1f5f9;
            }

            .topbar-right {
                display: flex !important;
                align-items: center !important;
                gap: 8px !important;
                flex-shrink: 0;
            }

            .date-chip {
                display: none !important;
            }

            .topbar-right > a {
                width: 36px !important;
                height: 36px !important;
                flex-shrink: 0;
            }

            .top-avatar {
                width: 34px !important;
                height: 34px !important;
                flex-shrink: 0;
            }

            /* Konten halaman */
            .page-content {
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                padding: 14px !important;
                overflow-x: auto;
            }

            .page-footer {
                font-size: 10px;
                text-align: center;
                flex-wrap: wrap;
            }
        }

        @media (max-width: 380px) {
            .topbar {
                padding: 10px !important;
                gap: 7px !important;
            }

            .topbar-title h1 {
                font-size: 14px !important;
            }

            .topbar-right {
                gap: 6px !important;
            }

            .topbar-right > a {
                width: 33px !important;
                height: 33px !important;
            }

            .top-avatar {
                width: 31px !important;
                height: 31px !important;
            }

            .page-content {
                padding: 10px !important;
            }
        }

        /* Accordion Manajemen HRD */
        .management-toggle { display:flex; align-items:center; justify-content:space-between; width:100%; padding:0 12px; margin-top:22px; margin-bottom:8px; background:transparent; border:0; color:#7893a7; font-size:10px; font-weight:800; letter-spacing:.18em; text-align:left; cursor:pointer; }
        .management-toggle .management-chevron { transition:transform .22s ease; font-size:14px; letter-spacing:0; }
        .management-toggle[aria-expanded="false"] .management-chevron { transform:rotate(-90deg); }
        .management-nav { display:grid; grid-template-rows:1fr; opacity:1; transition:grid-template-rows .24s ease, opacity .2s ease; }
        .management-nav-inner { min-height:0; overflow:hidden; }
        .management-nav.is-collapsed { grid-template-rows:0fr; opacity:0; pointer-events:none; }
        .management-nav .nav-link { margin-bottom:4px; }
    </style>
</head>

<body class="min-h-screen">

    <div class="mobile-sidebar-overlay"
         id="sidebarOverlay"
         onclick="closeMobileSidebar()"></div>

    <div class="app-shell">

        <aside class="sidebar" id="mainSidebar">

            <a href="{{ route('dashboard') }}" class="brand">
                <span class="brand-logo-wrap">
                    <img src="{{ asset('images/jsg.png') }}"
                         alt="Logo PT Juwara Solution Global">
                </span>
                <span>
                    <strong>JSG <b>ATTENDANCE</b></strong>
                    <small>People & Workforce</small>
                </span>
            </a>

            <div class="nav-caption">MENU UTAMA</div>

            <nav class="sidebar-nav">
                <a href="{{ route('dashboard') }}"
                   class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="nav-icon">▦</span>Dashboard
                </a>

                <a href="{{ route('attendance.index') }}"
                   class="nav-link {{ request()->routeIs('attendance.*') ? 'active' : '' }}">
                    <span class="nav-icon">◷</span>Data Absensi
                </a>

                @if(auth()->user()->role === 'karyawan')
                    <a href="{{ route('calendar.index') }}"
                       class="nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}">
                        <span class="nav-icon">▦</span>Kalender Kehadiran
                    </a>
                @endif

                <a href="{{ route('leaves.index') }}"
                   class="nav-link {{ request()->routeIs('leaves.*') ? 'active' : '' }}">
                    <span class="nav-icon">▤</span>Izin & Cuti
                </a>

                @if(auth()->user()->role === 'karyawan')
                    <a href="{{ route('employee.payroll.index') }}" class="nav-link {{ request()->routeIs('employee.payroll.*') ? 'active' : '' }}">
                        <span class="nav-icon">Rp</span>Slip Gaji
                    </a>
                @endif

                <a href="{{ route('account.edit') }}"
                   class="nav-link {{ request()->routeIs('account.*') ? 'active' : '' }}">
                    <span class="nav-icon">⚙</span>Pengaturan Akun
                </a>
            </nav>

            @if(auth()->user()->role === 'hrd')
                @php
                    $managementActive = request()->routeIs('employees.*', 'payroll.*', 'departments.*', 'schedules.*', 'office.*');
                @endphp
                <button type="button" class="management-toggle" id="managementToggle"
                        aria-controls="managementNav" aria-expanded="{{ $managementActive ? 'true' : 'false' }}">
                    <span>MANAJEMEN</span>
                    <span class="management-chevron" aria-hidden="true">⌄</span>
                </button>

                <div class="management-nav {{ $managementActive ? '' : 'is-collapsed' }}" id="managementNav">
                    <div class="management-nav-inner">
                        <nav class="sidebar-nav">
                            <a href="{{ route('employees.index') }}" class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                                <span class="nav-icon">♙</span>Data Karyawan
                            </a>
                            <a href="{{ route('payroll.index') }}" class="nav-link {{ request()->routeIs('payroll.*') ? 'active' : '' }}">
                                <span class="nav-icon">Rp</span>Payroll
                            </a>
                            <a href="{{ route('departments.index') }}" class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                                <span class="nav-icon">▥</span>Departemen
                            </a>
                            <a href="{{ route('schedules.index') }}" class="nav-link {{ request()->routeIs('schedules.*') ? 'active' : '' }}">
                                <span class="nav-icon">◴</span>Jadwal Kerja
                            </a>
                            <a href="{{ route('office.edit') }}" class="nav-link {{ request()->routeIs('office.*') ? 'active' : '' }}">
                                <span class="nav-icon">⚙</span>Pengaturan Kantor
                            </a>
                        </nav>
                    </div>
                </div>
            @endif

            <div class="sidebar-bottom">
                <div class="profile-mini">
                    <div class="avatar">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="profile-copy">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ ucfirst(auth()->user()->role) }}</small>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout-btn" title="Keluar">↗</button>
                    </form>
                </div>
            </div>

        </aside>

        <main class="main-panel">

            <header class="topbar">

                <div class="topbar-title">

                    <button type="button"
                            class="mobile-menu-btn"
                            id="mobileMenuBtn"
                            onclick="toggleMobileSidebar()"
                            aria-label="Buka menu"
                            aria-expanded="false">

                        <svg id="menuIcon"
                             xmlns="http://www.w3.org/2000/svg"
                             width="21"
                             height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             stroke-linecap="round">
                            <path d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <div>
                        <div class="breadcrumb">
                            Workspace
                            <span>/</span>
                            {{ View::yieldContent('title', 'Dashboard') }}
                        </div>

                        <h1>@yield('title', 'Dashboard')</h1>
                    </div>

                </div>

                <div class="topbar-right">

                    <div class="date-chip">
                        <span>◷</span>{{ now()->translatedFormat('l, d F Y') }}
                    </div>

                    <a href="{{ route('notifications.index') }}"
                       class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-emerald-600"
                       title="Notifikasi"
                       aria-label="Notifikasi">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="21"
                             height="21"
                             viewBox="0 0 24 24"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>

                        @php
                            $unreadCount = auth()->user()->unreadNotifications()->count();
                        @endphp

                        @if($unreadCount > 0)
                            <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white">
                                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                            </span>
                        @endif
                    </a>

                    <div class="top-avatar">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                </div>
            </header>

            <div class="page-content">

                @if(session('success'))
                    <div class="alert alert-success">
                        <span>✓</span>{{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-error">
                        <span>!</span>
                        <div>
                            @foreach($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @yield('content')

                <footer class="page-footer">
                    © {{ date('Y') }} JSG Attendance
                    <span>•</span>
                    Sistem Manajemen Kehadiran
                </footer>

            </div>
        </main>
    </div>

    <script>
        function toggleMobileSidebar() {
            const isOpen = document.body.classList.contains('sidebar-open');

            if (isOpen) {
                closeMobileSidebar();
            } else {
                openMobileSidebar();
            }
        }

        function openMobileSidebar() {
            document.body.classList.add('sidebar-open');

            const button = document.getElementById('mobileMenuBtn');
            if (button) button.setAttribute('aria-expanded', 'true');
        }

        function closeMobileSidebar() {
            document.body.classList.remove('sidebar-open');

            const button = document.getElementById('mobileMenuBtn');
            if (button) button.setAttribute('aria-expanded', 'false');
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeMobileSidebar();
            }
        });

        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                closeMobileSidebar();
            }
        });

        // Accordion menu Manajemen (HRD). Halaman aktif otomatis membuka grup.
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.getElementById('managementToggle');
            const panel = document.getElementById('managementNav');
            if (!toggle || !panel) return;
            toggle.addEventListener('click', function () {
                const expanded = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                panel.classList.toggle('is-collapsed', expanded);
            });
        });
    </script>

</body>
</html>
