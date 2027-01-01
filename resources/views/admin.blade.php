<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RACER ROBOTIC - Administrasi Akademik</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/racer-logo.webp') }}">
    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --bs-body-font-family: 'Plus Jakarta Sans', sans-serif;
            --sidebar-width: 256px;
            --primary-blue: #4c5fa8;
            --primary-hover: #3b4b8a;
            --navy-sidebar: #3b4b7c;
            --periwinkle-start: #3b4b8a;
            --periwinkle-end: #405193ff;
            --bg-canvas: #f6f7fb;
            --card-border: rgba(226, 232, 240, 0.7);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background-color: var(--bg-canvas);
            font-family: var(--bs-body-font-family);
            color: #1e293b;
            overflow-x: clip;
        }

        .admin-section {
            scroll-margin-top: calc(var(--topbar-height, 66px) + var(--kpi-bar-height, 130px) + 16px);
        }

        .kpi-sticky-bar {
            position: sticky;
            top: var(--topbar-height, 66px);
            z-index: 1010;
            background: rgba(246, 247, 251, 0.94);
            backdrop-filter: blur(8px);
            padding: 0.55rem 0.25rem 0.85rem 0.25rem;
            margin: 0 -0.25rem 1.25rem -0.25rem;
        }

        .kpi-hero-banner {
            background: linear-gradient(135deg, var(--periwinkle-start) 0%, var(--periwinkle-end) 100%);
            border-radius: 22px;
            padding: 1.25rem 1.5rem;
            color: #ffffff;
            box-shadow: 0 14px 30px -12px rgba(76, 95, 168, 0.45);
        }

        .kpi-hero-item {
            position: relative;
            padding: 0.25rem 0.75rem;
        }

        @media (min-width: 1200px) {
            .kpi-hero-item:not(:last-child)::after {
                content: '';
                position: absolute;
                right: 0;
                top: 12%;
                height: 76%;
                width: 1px;
                background: rgba(255, 255, 255, 0.28);
            }
        }

        .kpi-hero-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.92);
            display: flex;
            align-items: center;
            gap: 0.45rem;
            margin-bottom: 0.45rem;
        }

        .kpi-hero-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.1;
            color: #ffffff;
            letter-spacing: -0.5px;
        }

        .kpi-hero-unit {
            font-size: 0.88rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.82);
            margin-left: 0.3rem;
        }

        .kpi-hero-sub {
            font-size: 0.74rem;
            color: rgba(255, 255, 255, 0.85);
            margin-top: 0.35rem;
            display: block;
        }

        @media (max-width: 991.98px) {
            .top-navbar {
                padding: 0.7rem 1rem;
            }
            .kpi-sticky-bar {
                position: static;
                box-shadow: none;
                border-bottom: none;
                padding: 0;
                margin: 0 0 1.25rem 0;
                background: transparent;
            }
            .admin-section {
                scroll-margin-top: calc(var(--topbar-height, 66px) + 16px);
            }
        }

        .section-divider-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .section-icon-pill {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .quota-bar-mini {
            height: 6px;
            border-radius: 50rem;
            background-color: #e2e8f0;
            overflow: hidden;
            min-width: 90px;
        }

        .quota-bar-mini-fill {
            height: 100%;
            border-radius: 50rem;
            background: linear-gradient(90deg, #1d68f0, #0ea5e9);
        }

        .quota-bar-mini-fill.low {
            background: linear-gradient(90deg, #f59e0b, #ef4444);
        }

        /* Sidebar Styling (Inspired by Clean Slate-Navy Sidebar) */
        .sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: var(--navy-sidebar);
            color: #e2e8f0;
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1020;
            padding: 1.5rem 1rem;
            overflow-y: auto;
            box-shadow: 4px 0 24px rgba(30, 41, 59, 0.08);
        }

        .sidebar .sidebar-brand-title {
            color: #ffffff !important;
        }

        .sidebar .sidebar-brand-sub {
            color: rgba(255, 255, 255, 0.68) !important;
        }

        .sidebar .sidebar-section-label {
            color: rgba(255, 255, 255, 0.55) !important;
        }

        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
                transition: margin 0.3s ease;
            }

            .sidebar.show {
                margin-left: 0;
            }

            .main-wrapper {
                margin-left: 0;
            }
        }

        /* Brand Header */
        .brand-logo {
            width: 42px;
            height: 42px;
            background: #1d68f0;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.4rem;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.95rem;
            color: rgba(255, 255, 255, 0.78);
            font-weight: 500;
            font-size: 0.87rem;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.2s ease;
            margin-bottom: 0.25rem;
        }

        .nav-link-custom:hover {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.12);
        }

        .nav-link-custom.active {
            color: var(--navy-sidebar);
            background-color: #ffffff;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
        }

        .nav-link-custom i {
            font-size: 1.15rem;
        }

        /* Tombol Logout Sidebar dengan Efek Hover */
        .btn-logout-sidebar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            background-color: transparent;
            border: 1px solid transparent;
            transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            text-decoration: none;
        }

        .btn-logout-sidebar:hover {
            color: #dc2626 !important;
            background-color: #fee2e2;
            border-color: #fecaca;
            transform: scale(1.08) translateX(2px);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.15);
        }

        .btn-logout-sidebar:active {
            transform: scale(0.96);
        }

        /* Hover pada Tombol Konfirmasi Logout di Dalam Modal */
        .btn-confirm-logout {
            background-color: #dc2626 !important;
            border-color: #dc2626 !important;
            color: #ffffff !important;
            transition: all 0.2s ease;
        }

        .btn-confirm-logout:hover {
            background-color: #b91c1c !important;
            border-color: #b91c1c !important;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(220, 38, 38, 0.35) !important;
        }

        /* Support Box */
        .support-card {
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 0.95rem;
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }

        .support-card h6 {
            color: #ffffff !important;
        }

        .support-card p {
            color: rgba(255, 255, 255, 0.75) !important;
        }

        .support-card a {
            color: #dbeafe !important;
        }

        /* Top Bar — Fixed/Sticky saat di-scroll */
        .top-navbar {
            position: sticky;
            top: 0;
            z-index: 1015;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.65);
            padding: 0.8rem 1.75rem;
        }

        .search-container {
            position: relative;
            max-width: 480px;
            width: 100%;
        }

        .search-input {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0.62rem 3.8rem 0.62rem 2.6rem;
            font-size: 0.88rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        }

        .search-input:focus {
            border-color: #93c5fd;
            box-shadow: 0 0 0 3px rgba(29, 104, 240, 0.1);
            outline: none;
        }

        .search-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.95rem;
            pointer-events: none;
        }

        .search-shortcut {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 0.15rem 0.4rem;
            font-size: 0.72rem;
            color: #64748b;
            font-family: monospace;
            pointer-events: none;
        }

        .search-clear-btn {
            position: absolute;
            right: 0.7rem;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: #e2e8f0;
            color: #475569;
            width: 24px;
            height: 24px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            line-height: 1;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .search-clear-btn:hover {
            background: #cbd5e1;
            color: #0f172a;
        }

        /* Client-side Pagination Footer per Tabel */
        .table-pager {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding: 0.75rem 0.25rem 0.1rem 0.25rem;
            margin-top: 0.5rem;
            border-top: 1px solid #eef2f7;
            font-size: 0.78rem;
            color: #64748b;
        }

        .table-pager-select {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background-color: #ffffff;
            color: #334155;
            font-size: 0.76rem;
            padding: 0.22rem 0.45rem;
        }

        .table-pager-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 0.5rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 0.76rem;
            font-weight: 600;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .table-pager-btn:hover:not(:disabled):not(.active) {
            background: #f1f5fd;
            border-color: #bfdbfe;
            color: var(--primary-blue);
        }

        .table-pager-btn.active {
            background: var(--primary-blue);
            border-color: var(--primary-blue);
            color: #ffffff;
        }

        .table-pager-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        /* Scroll internal seragam untuk semua box & tabel di dashboard */
        .box-scroll,
        .kuota-warning-scroll {
            max-height: 460px;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        .box-scroll-table {
            max-height: 440px;
            overflow-y: auto;
            overflow-x: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        .box-scroll-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background-color: #ffffff;
            box-shadow: inset 0 -1px 0 #e2e8f0;
        }

        .box-scroll::-webkit-scrollbar,
        .box-scroll-table::-webkit-scrollbar,
        .kuota-warning-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        .box-scroll::-webkit-scrollbar-track,
        .box-scroll-table::-webkit-scrollbar-track,
        .kuota-warning-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .box-scroll::-webkit-scrollbar-thumb,
        .box-scroll-table::-webkit-scrollbar-thumb,
        .kuota-warning-scroll::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 999px;
        }

        .box-scroll::-webkit-scrollbar-thumb:hover,
        .box-scroll-table::-webkit-scrollbar-thumb:hover,
        .kuota-warning-scroll::-webkit-scrollbar-thumb:hover {
            background-color: #94a3b8;
        }

        /* Dashboard Cards */
        .dash-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(59, 75, 124, 0.05);
            padding: 1.4rem;
        }

        .stat-value {
            font-size: 2.25rem;
            font-weight: 700;
            line-height: 1.2;
            color: #0f172a;
        }

        .stat-unit {
            font-size: 0.85rem;
            font-weight: 500;
            color: #64748b;
            margin-left: 0.35rem;
        }

        /* Featured Schedule Card (Clean Soft-Shadow Surface) */
        .featured-schedule-card {
            border: 1px solid rgba(147, 162, 223, 0.35) !important;
            border-radius: 20px;
            background: #ffffff;
            box-shadow: 0 10px 28px rgba(59, 75, 124, 0.07);
        }

        /* Badges */
        .badge-soft-success {
            background-color: #dcfce7;
            color: #15803d;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.35rem 0.65rem;
        }

        .badge-soft-primary {
            background-color: #dbeafe;
            color: #1d4ed8;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.35rem 0.65rem;
        }

        .badge-soft-warning {
            background-color: #fef3c7;
            color: #b45309;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.35rem 0.65rem;
        }

        .badge-soft-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.35rem 0.65rem;
        }

        .badge-soft-secondary {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: 600;
            border-radius: 8px;
            padding: 0.35rem 0.65rem;
        }

        /* Table styling */
        .table-custom th {
            color: #94a3b8;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 0.75rem;
        }

        .table-custom td {
            vertical-align: middle;
            font-size: 0.88rem;
            padding: 0.85rem 0.25rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-custom tr:last-child td {
            border-bottom: none;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 600;
            color: #475569;
        }

        .progress-slim {
            height: 6px;
            border-radius: 999px;
            background-color: #e2e8f0;
        }
    </style>
</head>

<body>

    <div class="d-flex">
        <!-- ================= SIDEBAR ================= -->
        <aside class="sidebar d-flex flex-column justify-content-between">
            <div>
                <!-- Brand Header -->
                <div class="d-flex align-items-center gap-2 mb-4 px-1">
                    <img src="{{ asset('images/racer-logo.webp') }}" alt="Logo Racer Robotic" class="rounded-circle bg-white p-1" style="width: 42px; height: 42px; object-fit: cover; flex-shrink: 0;">
                    <div>
                        <h6 class="fw-bold mb-0 sidebar-brand-title" style="letter-spacing: -0.2px;">RACER ROBOTIC</h6>
                        <small class="sidebar-brand-sub" style="font-size: 0.74rem;">Administrasi Akademik</small>
                    </div>
                </div>

                <!-- Navigation Links -->
                <div class="mb-3">
                    <small class="text-uppercase sidebar-section-label fw-bold px-2 mb-2 d-block"
                        style="font-size: 0.68rem; letter-spacing: 0.8px;">Menu Utama</small>
                    <nav class="nav flex-column" id="adminSidebarNav">
                        <a href="#sectionBeranda" class="nav-link-custom active" data-section="sectionBeranda">
                            <i class="bi bi-grid-fill"></i>
                            <span>Beranda</span>
                        </a>
                        <a href="#sectionKeluarga" class="nav-link-custom" data-section="sectionKeluarga">
                            <i class="bi bi-people"></i>
                            <span>Akun Keluarga &amp; Siswa</span>
                        </a>
                        <a href="#sectionDirektori" class="nav-link-custom" data-section="sectionDirektori">
                            <i class="bi bi-person-lines-fill"></i>
                            <span>Direktori Siswa</span>
                        </a>
                        <a href="#sectionTutor" class="nav-link-custom" data-section="sectionTutor">
                            <i class="bi bi-person-badge"></i>
                            <span>Data Tutor</span>
                        </a>
                        <a href="#sectionPenjadwalan" class="nav-link-custom" data-section="sectionPenjadwalan">
                            <i class="bi bi-calendar4-week"></i>
                            <span>Penjadwalan Terpusat</span>
                        </a>
                        <a href="#tabelPresensi" class="nav-link-custom" data-section="tabelPresensi">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>Presensi &amp; Reschedule</span>
                        </a>
                        <a href="#tabelPengumuman" class="nav-link-custom" data-section="tabelPengumuman">
                            <i class="bi bi-megaphone"></i>
                            <span>Pengumuman Lembaga</span>
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Bottom Support & User Profile -->
            <div>
                <!-- Support Banner -->
                <div class="support-card mb-3">
                    <div class="d-flex gap-2">
                        <div class="text-primary mt-1">
                            <i class="bi bi-question-circle-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.85rem;">Butuh bantuan operasional?
                            </h6>
                            <p class="text-muted mb-2" style="font-size: 0.74rem; line-height: 1.3;">Tim support siap
                                membantu Anda.</p>
                            <a href="#" class="text-primary fw-semibold text-decoration-none"
                                style="font-size: 0.76rem;">Hubungi tim support <i class="bi bi-arrow-up-right"></i></a>
                        </div>
                    </div>
                </div>

                <!-- User profile info -->
                <div class="pt-3 border-top border-light border-opacity-25 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'Admin Operasional') }}&background=ffffff&color=3b4b7c&bold=true"
                            alt="Avatar" class="rounded-circle" width="36" height="36">
                        <div style="line-height: 1.2;">
                            <div class="fw-bold text-white text-truncate" style="max-width: 120px; font-size: 0.82rem;">
                                {{ Auth::user()->name ?? 'Admin Operasional' }}
                            </div>
                            <small class="text-white-50" style="font-size: 0.7rem;">{{ Auth::user()->email ??
                                'admin@racer-robotic.id' }}</small>
                        </div>
                    </div>
                    <button type="button" class="btn-logout-sidebar text-white-50" title="Logout" data-bs-toggle="modal"
                        data-bs-target="#modalKonfirmasiLogout">
                        <i class="bi bi-box-arrow-right fs-5"></i>
                    </button>
                </div>
            </div>
        </aside>

        <!-- ================= MAIN CONTENT WRAPPER ================= -->
        <main class="main-wrapper flex-grow-1">

            <!-- Top Header Search & Controls -->
            <header class="top-navbar d-flex align-items-center justify-content-between flex-wrap gap-3">
                <!-- Mobile toggle & Search bar -->
                <div class="d-flex align-items-center gap-2 flex-grow-1">
                    <button class="btn btn-light d-lg-none border" id="toggleSidebar">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <form action="{{ route('admin') }}" method="GET" id="globalSearchForm" class="search-container flex-grow-1"
                        style="max-width: 480px;">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" name="q" id="globalSearchInput" class="search-input w-100" value="{{ $search ?? '' }}"
                            placeholder="Cari nama siswa, nama wali, atau tutor..." autocomplete="off">
                        <span class="search-shortcut" id="globalSearchShortcut">Ctrl K</span>
                        <button type="button" class="search-clear-btn d-none" id="globalSearchClear" title="Hapus pencarian" aria-label="Hapus pencarian">
                            <i class="bi bi-x"></i>
                        </button>
                    </form>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="badge border bg-light text-secondary rounded-pill px-3 py-2 fw-semibold"
                        style="font-size: 0.78rem;">
                        <i class="bi bi-calendar-event me-1 text-primary"></i> T.A 2026/2027
                    </span>

                    <button class="btn btn-white bg-white border rounded-circle p-2 position-relative"
                        style="width: 40px; height: 40px;" title="Notifikasi">
                        <i class="bi bi-bell text-secondary"></i>
                        <span
                            class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle"></span>
                    </button>

                    <div class="d-flex align-items-center gap-2 ps-2 border-start">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode(Auth::user()->name ?? 'Admin Operasional') }}&background=fee2e2&color=dc2626&bold=true"
                            alt="Avatar" class="rounded-circle" width="36" height="36">
                        <div class="d-none d-md-block text-start">
                            <div class="fw-bold text-dark" style="font-size: 0.8rem; line-height: 1.1;">
                                {{ Auth::user()->name ?? 'Admin' }}</div>
                            <small class="text-muted" style="font-size: 0.68rem;">Super Admin</small>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Dashboard Body -->
            <div class="p-4 pt-2">

                <!-- Flash Alert Messages -->
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2"
                        role="alert">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                        @if (session('selected_siswa_id'))
                            <button type="button"
                                onclick="openModalAktivasiPaketAdmin('{{ session('selected_siswa_id') }}')"
                                class="btn btn-sm btn-success text-white fw-semibold rounded-pill px-3 py-1 shadow-sm">
                                <i class="bi bi-lightning-charge me-1"></i> Aktivasi Paket Sekarang
                            </button>
                        @endif
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('wa_kredensial_url'))
                    <div class="alert alert-success rounded-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
                        <div>
                            <i class="bi bi-whatsapp me-2"></i>
                            <strong>Kredensial {{ session('wa_kredensial_keluarga') }} siap dikirim</strong> (tanpa password plaintext lama).
                        </div>
                        <a href="{{ session('wa_kredensial_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                            <i class="bi bi-whatsapp me-1"></i> Buka WhatsApp (wa.me)
                        </a>
                    </div>
                @endif

                @if (session('reset_credential_once'))
                    <div class="alert alert-warning rounded-3 mb-4" role="alert">
                        <i class="bi bi-shield-lock-fill me-2"></i>
                        <strong>{{ session('reset_credential_once')['label'] ?? 'Kredensial Baru' }}:</strong>
                        <span class="badge bg-dark text-white font-monospace fs-6 ms-1">{{ session('reset_credential_once')['value'] ?? '-' }}</span>
                        <small class="d-block text-muted mt-1">Salin sekarang — nilai ini hanya ditampilkan satu kali dan tersimpan sebagai hash di database.</small>
                    </div>
                @endif

                @if (session('error_aktivasi'))
                    <div class="alert alert-warning alert-dismissible fade show rounded-3 mb-4" role="alert">
                        <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error_aktivasi') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>Terjadi kesalahan
                            input:</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <!-- Welcome Greeting -->
                <div id="sectionBeranda" class="admin-section">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-2">
                    <div>
                        <h3 class="fw-bold text-dark mb-1" style="letter-spacing: -0.3px;">Selamat Datang,
                            {{ Auth::user()->name ?? 'Administrator' }}!
                        </h3>
                        <p class="text-muted mb-0" style="font-size: 0.88rem;">Pantau operasional kelas dan paket siswa
                            hari ini.</p>
                    </div>
                </div>
                </div> <!-- /#sectionBeranda greeting anchor -->

                <!-- 4 Top Metric Summary Banner — Inspired by Soft Periwinkle Card -->
                <div class="kpi-sticky-bar">
                    <div class="kpi-hero-banner">
                        <div class="row g-3 align-items-center">
                            <div class="col-6 col-xl-3 kpi-hero-item">
                                <div class="kpi-hero-label">
                                    <i class="bi bi-people-fill"></i>
                                    <span>Siswa Aktif</span>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="kpi-hero-value">{{ $siswaAktifCount }}</span>
                                    <span class="kpi-hero-unit">siswa</span>
                                </div>
                                <span class="kpi-hero-sub">Terdaftar aktif di sistem</span>
                            </div>

                            <div class="col-6 col-xl-3 kpi-hero-item">
                                <div class="kpi-hero-label">
                                    <i class="bi bi-calendar-check"></i>
                                    <span>Kelas Hari Ini</span>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="kpi-hero-value">{{ $kelasHariIniCount }}</span>
                                    <span class="kpi-hero-unit">kelas</span>
                                </div>
                                <span class="kpi-hero-sub">{{ $kelasSelesai }} selesai · {{ $kelasBerlangsung }} berlangsung · {{ $kelasBerikutnya }} berikutnya</span>
                            </div>

                            <div class="col-6 col-xl-3 kpi-hero-item">
                                <div class="kpi-hero-label">
                                    <i class="bi bi-person-badge"></i>
                                    <span>Tutor Aktif</span>
                                </div>
                                <div class="d-flex align-items-baseline">
                                    <span class="kpi-hero-value">{{ $tutorAktifCount }}</span>
                                    <span class="kpi-hero-unit">tutor</span>
                                </div>
                                <span class="kpi-hero-sub">{{ $tutorMengajarCount }} tutor mengajar hari ini</span>
                            </div>

                            <div class="col-6 col-xl-3 kpi-hero-item">
                                <a href="#widgetPaketHampirHabis" class="text-decoration-none d-block text-white">
                                    <div class="kpi-hero-label">
                                        <i class="bi bi-exclamation-circle"></i>
                                        <span>Paket Hampir Habis</span>
                                    </div>
                                    <div class="d-flex align-items-baseline">
                                        <span class="kpi-hero-value">{{ $paketHampirHabisCount }}</span>
                                        <span class="kpi-hero-unit">siswa</span>
                                    </div>
                                    <span class="kpi-hero-sub text-warning-emphasis bg-white bg-opacity-75 rounded-pill px-2 py-0 d-inline-block mt-1 fw-semibold">
                                        {{ $paketHampirHabisCount }} paket perlu perhatian
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div> <!-- /.kpi-sticky-bar -->

                <!-- Main Content Split: Left (8 cols) and Right (4 cols) -->
                <div class="row g-4 align-items-start">

                    <!-- ================= LEFT COLUMN ================= -->
                    <div class="col-12 col-xl-8">

                        <!-- Featured Schedule Card (Blue Dashed Border) -->
                        <div class="dash-card featured-schedule-card p-4 mb-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <h5 class="fw-bold mb-0 text-dark">Jadwal Kelas Hari Ini</h5>
                                    <span class="badge-soft-primary px-2 py-1"
                                        style="font-size: 0.75rem;">{{ $kelasHariIniCount }} kelas</span>
                                </div>
                                <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.82rem;">
                                    <i class="bi bi-calendar2-event"></i>
                                    <span>{{ date('l, d F Y') }}</span>
                                </div>
                            </div>

                            <div class="table-responsive box-scroll-table">
                                <table class="table table-custom align-middle mb-0" data-page-size="5" data-page-label="jadwal">
                                    <thead>
                                        <tr>
                                            <th style="width: 13%;">Waktu</th>
                                            <th style="width: 27%;">Kelas / Lokasi</th>
                                            <th style="width: 16%;">Tutor</th>
                                            <th style="width: 15%;">Status</th>
                                            <th style="width: 29%;" class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($jadwalHariIni as $j)
                                            <tr>
                                                <td class="text-nowrap">
                                                    <div class="fw-bold text-dark">{{ $j->waktu_mulai }}</div>
                                                    <small class="text-muted"
                                                        style="font-size: 0.75rem;">{{ $j->waktu_selesai }}</small>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark">{{ $j->kelas }}</div>
                                                    <small class="text-muted"
                                                        style="font-size: 0.75rem;">{{ $j->lokasi }}</small>
                                                </td>
                                                <td class="text-nowrap"><span class="text-muted">{{ $j->tutor }}</span></td>
                                                <td class="text-nowrap">
                                                    @if ($j->status === 'Selesai')
                                                        <span class="badge-soft-success">Selesai</span>
                                                    @elseif ($j->status === 'Berlangsung')
                                                        <span class="badge-soft-primary">Berlangsung</span>
                                                    @else
                                                        <span class="badge-soft-secondary">Terjadwal</span>
                                                    @endif
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                        <!-- Tombol Reschedule Kelas (B-39) -->
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-warning text-dark rounded-3 px-2 py-1"
                                                            onclick="openModalRescheduleAdmin({{ $j->id }}, '{{ addslashes($j->kelas ?? $j->program) }}', '{{ addslashes($j->tutor_pengampu ?? $j->tutor ?? '') }}', '{{ addslashes($j->tanggal ?? date('Y-m-d')) }}', '{{ addslashes($j->jam_mulai ?? $j->waktu_mulai ?? '09:00') }}', '{{ addslashes($j->jam_selesai ?? $j->waktu_selesai ?? '10:30') }}', '{{ addslashes($j->lokasi ?? '') }}', '{{ addslashes($j->moda ?? 'Offline') }}')"
                                                            title="Reschedule Kelas Pengganti" style="font-size: 0.73rem;">
                                                            <i class="bi bi-calendar2-event me-1"></i>Reschedule
                                                        </button>

                                                        <!-- Tombol Buka Detail & Peserta Jadwal -->
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-primary rounded-3 px-2 py-1"
                                                            onclick="openPesertaModalAdmin({{ $j->id }}, '{{ addslashes($j->kelas ?? $j->program) }}', '{{ addslashes($j->program ?? '') }}', '{{ addslashes($j->tutor ?? '') }}', '{{ addslashes($j->lokasi ?? '') }}', '{{ addslashes($j->tanggal ?? 'Hari Ini') }}', '{{ addslashes($j->waktu_mulai . ' - ' . $j->waktu_selesai) }}', '{{ addslashes($j->moda ?? 'Offline') }}', '{{ addslashes($j->status ?? 'Terjadwal') }}')"
                                                            title="Detail & Peserta Siswa" style="font-size: 0.73rem;">
                                                            <i class="bi bi-people-fill me-1"></i>Peserta
                                                        </button>

                                                        <!-- Dropdown Ubah Status -->
                                                        <div class="dropdown d-inline-block">
                                                            <button class="btn btn-sm btn-light border rounded-3 px-2 py-1 text-muted"
                                                                data-bs-toggle="dropdown" title="Ubah Status Jadwal" style="font-size: 0.73rem;">
                                                                <i class="bi bi-three-dots-vertical"></i>
                                                            </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm"
                                                            style="font-size: 0.8rem;">
                                                            <li>
                                                                <h6 class="dropdown-header">Ubah Status</h6>
                                                            </li>
                                                            <li>
                                                                <form action="{{ route('admin.jadwal.status', $j->id) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    <input type="hidden" name="status" value="Berlangsung">
                                                                    <button type="submit" class="dropdown-item">Mulai
                                                                        (Berlangsung)</button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form action="{{ route('admin.jadwal.status', $j->id) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    <input type="hidden" name="status" value="Selesai">
                                                                    <button type="submit" class="dropdown-item">Tandai
                                                                        Selesai</button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form action="{{ route('admin.jadwal.status', $j->id) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    <input type="hidden" name="status" value="Terjadwal">
                                                                    <button type="submit" class="dropdown-item">Reset ke
                                                                        Terjadwal</button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-4">Belum ada jadwal kelas
                                                    hari ini.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="text-center pt-3 border-top mt-2">
                                <a href="#sectionPenjadwalan"
                                    class="text-primary fw-semibold text-decoration-none d-inline-flex align-items-center gap-1"
                                    style="font-size: 0.85rem;">
                                    Buka penjadwalan terpusat <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Paket Siswa Perlu Perhatian -->
                        <div class="dash-card p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h5 class="fw-bold mb-1 text-dark">Paket Siswa Perlu Perhatian</h5>
                                    <small class="text-muted">Hubungi wali untuk perpanjangan paket belajar.</small>
                                </div>
                                <a href="#modalAkunKeluarga" data-bs-toggle="modal"
                                    class="text-primary fw-semibold text-decoration-none" style="font-size: 0.85rem;">
                                    + Tambah Siswa <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>

                            <div class="table-responsive box-scroll-table">
                                <table class="table table-custom mb-0" data-page-size="5" data-page-label="siswa">
                                    <thead>
                                        <tr>
                                            <th>Siswa / Wali</th>
                                            <th>Paket Belajar</th>
                                            <th>Pemakaian</th>
                                            <th class="text-end">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($paketPerhatian as $p)
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold text-dark">
                                                        {{ $p->nama }}
                                                        @if (!empty($p->nama_panggilan))
                                                            <span class="text-muted fw-normal"
                                                                style="font-size: 0.78rem;">({{ $p->nama_panggilan }})</span>
                                                        @endif
                                                    </div>
                                                    <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                        {{ $p->nama_wali }}
                                                        @if (!empty($p->jenjang) || !empty($p->kelas))
                                                            · {{ $p->jenjang }}
                                                            {{ !str_starts_with(strtoupper((string) $p->kelas), strtoupper((string) $p->jenjang)) ? 'Kelas ' . $p->kelas : $p->kelas }}
                                                        @endif
                                                        @if (!empty($p->tanggal_lahir))
                                                            · Lahir:
                                                            {{ \Carbon\Carbon::parse($p->tanggal_lahir)->format('d/m/Y') }}
                                                        @endif
                                                    </small>
                                                </td>
                                                <td>
                                                    <span class="text-muted">{{ str_replace(['â€¢', 'Â·'], '·', (string) $p->paket_belajar) }}</span>
                                                </td>
                                                <td style="min-width: 140px;">
                                                    <div class="d-flex justify-content-between mb-1"
                                                        style="font-size: 0.75rem;">
                                                        <span class="text-muted">{{ $p->sesi_terpakai }} dari
                                                            {{ $p->total_sesi }} sesi</span>
                                                    </div>
                                                    <div class="progress progress-slim">
                                                        <div class="progress-bar {{ $p->sisa_sesi === 0 ? 'bg-danger' : 'bg-primary' }}"
                                                            style="width: {{ $p->persentase }}%;"></div>
                                                    </div>
                                                </td>
                                                <td class="text-end text-nowrap">
                                                    @php
                                                        $statusPaketP = strtolower(trim((string) ($p->status_paket ?? '')));
                                                        $statusBayarP = strtolower(trim((string) ($p->status_pembayaran ?? '')));
                                                        $isMenungguP = in_array($statusPaketP, ['', 'menunggu aktivasi', 'belum aktif'], true);
                                                    @endphp
                                                    <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                                        <div class="text-end">
                                                            @if ($isMenungguP)
                                                                <span class="badge-soft-warning">Menunggu Aktivasi</span>
                                                                <div class="text-muted mt-1" style="font-size: 0.68rem;">Belum Bayar</div>
                                                            @elseif ($statusPaketP === 'selesai')
                                                                <span class="badge-soft-secondary">Selesai</span>
                                                            @elseif ($statusBayarP === 'belum bayar')
                                                                <span class="badge-soft-warning">Menunggu Aktivasi</span>
                                                                <div class="text-muted mt-1" style="font-size: 0.68rem;">Belum Bayar</div>
                                                            @elseif ($p->sisa_sesi === 0)
                                                                <span class="badge-soft-danger">Paket habis</span>
                                                            @elseif ($p->sisa_sesi <= 2)
                                                                <span class="badge-soft-warning">Sisa {{ $p->sisa_sesi }} sesi</span>
                                                            @else
                                                                <span class="badge-soft-success">Aktif</span>
                                                            @endif
                                                        </div>
                                                        <div class="dropdown">
                                                            <button type="button" class="btn btn-sm btn-light border-0 rounded-circle p-1 dropdown-table-fixed"
                                                                data-bs-toggle="dropdown" aria-expanded="false" title="Aksi paket">
                                                                <i class="bi bi-three-dots text-muted"></i>
                                                            </button>
                                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3" style="font-size: 0.82rem;">
                                                                <li>
                                                                    <button type="button" class="dropdown-item"
                                                                        onclick="openModalAktivasiPaketAdmin('{{ $p->id_siswa }}', '{{ addslashes($p->program ?? 'Junior Robotics') }}')">
                                                                        <i class="bi bi-lightning-charge text-primary me-2"></i>Kelola / Aktivasi Paket
                                                                    </button>
                                                                </li>
                                                                <li>
                                                                    <form method="POST" action="{{ route('admin.keluarga.toggle-pembayaran', $p->id_siswa) }}">
                                                                        @csrf
                                                                        <input type="hidden" name="redirect_to" value="admin">
                                                                        <button type="submit" class="dropdown-item">
                                                                            @if ($statusBayarP === 'belum bayar')
                                                                                <i class="bi bi-check-circle text-success me-2"></i>Tandai Lunas
                                                                            @else
                                                                                <i class="bi bi-clock text-warning me-2"></i>Tandai Belum Bayar
                                                                            @endif
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted py-4">Tidak ada data paket
                                                    siswa.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                    <!-- ================= RIGHT COLUMN ================= -->
                    <div class="col-12 col-xl-4">

                        <!-- Widget Peringatan Sisa Kuota Hampir Habis (B-21) -->
                        <div class="dash-card p-4 mb-4 border-warning-subtle" id="widgetPaketHampirHabis" style="border-left: 4px solid #f59e0b;">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <div style="min-width: 0;">
                                    <h6 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2" style="font-size: 1rem;">
                                        <i class="bi bi-exclamation-triangle-fill text-warning flex-shrink-0"></i>
                                        <span>Peringatan Kuota Hampir Habis</span>
                                    </h6>
                                    <small class="text-muted">Paket aktif dengan sisa kuota &le; 2 sesi</small>
                                </div>
                                <span class="badge-soft-warning px-2 py-1 flex-shrink-0 text-nowrap rounded-pill" style="font-size: 0.74rem;">
                                    {{ $paketHampirHabisList->count() }} siswa
                                </span>
                            </div>

                            <div class="kuota-warning-scroll pe-1">
                            @forelse ($paketHampirHabisList as $peringatan)
                                <div class="p-3 rounded-3 mb-2 border {{ $peringatan->is_kritis ? 'bg-danger-subtle border-danger-subtle' : 'bg-warning-subtle border-warning-subtle' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 0.88rem;">
                                                {{ $peringatan->nama_siswa }}
                                            </div>
                                            <small class="text-muted d-block" style="font-size: 0.75rem;">
                                                {{ $peringatan->paket_belajar }} · {{ $peringatan->label_pertemuan }}
                                            </small>
                                        </div>
                                        <span class="badge {{ $peringatan->is_kritis ? 'bg-danger text-white' : 'bg-warning text-dark' }} rounded-pill px-2 py-1" style="font-size: 0.72rem; white-space: nowrap;">
                                            Sisa {{ $peringatan->sisa_sesi }} sesi
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top border-secondary-subtle">
                                        <small class="text-muted" style="font-size: 0.74rem;">
                                            <i class="bi bi-person-lines-fill me-1"></i>{{ $peringatan->nama_wali }}
                                        </small>
                                        <div class="d-flex align-items-center gap-1">
                                            @if (!empty($peringatan->whatsapp_url))
                                                <a href="{{ $peringatan->whatsapp_url }}" target="_blank" rel="noopener noreferrer"
                                                    class="btn btn-sm btn-success rounded-pill px-2 py-0" style="font-size: 0.72rem;">
                                                    <i class="bi bi-whatsapp me-1"></i>Hubungi Wali
                                                </a>
                                            @endif
                                            <button type="button"
                                                onclick="openModalAktivasiPaketAdmin('{{ $peringatan->id_siswa }}')"
                                                class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0" style="font-size: 0.72rem;">
                                                Perpanjang
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-muted py-3 rounded-3 bg-light" style="font-size: 0.8rem;">
                                    <i class="bi bi-check-circle-fill text-success d-block fs-5 mb-1"></i>
                                    Semua kuota paket aktif masih aman (&gt; 2 sesi).
                                </div>
                            @endforelse
                            </div>
                        </div>

                    </div>

                </div> <!-- /.row overview grid -->

                @php
                    $keluargaListSafe = $keluargaList ?? collect();
                    $totalKeluargaSafe = $totalKeluargaCount ?? $keluargaListSafe->count();
                    $waliMapSafe = $waliMap ?? collect();
                    $siswaCountByKeluargaSafe = $siswaCountByKeluarga ?? collect();
                    $direktoriSiswaSafe = $direktoriSiswaList ?? collect();
                    $daftarJenjangSafe = $daftarJenjangDirektori ?? collect(['TK', 'SD', 'SMP']);
                    $daftarProgramSafe = $daftarProgramDirektori ?? collect(['Junior Robotics', 'Robotic Scratch', 'Python for Kids', 'Arduino Explorer', 'AI Builder', 'IoT Smart Home']);
                    $daftarStatusPaketSafe = $daftarStatusPaketDirektori ?? collect(['Aktif', 'Selesai', 'Belum Bayar', 'Belum Aktif']);
                    $tutorListSafe = $tutorList ?? collect();
                    $allJadwalSafe = $allJadwalList ?? ($jadwalHariIni ?? collect());
                @endphp

                <!-- ================= SECTION: AKUN KELUARGA & SISWA ================= -->
                <section id="sectionKeluarga" class="admin-section mt-4 pt-2">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-primary-subtle text-primary">
                                    <i class="bi bi-people-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Akun Keluarga &amp; Siswa</h5>
                                    <small class="text-muted">Ringkasan akun keluarga, wali utama, dan jumlah anak terdaftar.</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge-soft-primary px-3 py-1 rounded-pill" style="font-size: 0.76rem;">
                                    {{ $totalKeluargaSafe }} keluarga
                                </span>
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-3 px-3 fw-semibold"
                                    onclick="openModalAktivasiPaketAdmin()">
                                    <i class="bi bi-lightning-charge me-1"></i>Aktivasi Paket
                                </button>
                                <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#modalAkunKeluarga">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Akun Keluarga
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive box-scroll-table">
                            <table class="table table-custom align-middle mb-0" data-page-size="10" data-page-label="keluarga">
                                <thead>
                                    <tr>
                                        <th>Nama Keluarga</th>
                                        <th>Wali Utama &amp; WhatsApp</th>
                                        <th>Alamat Domisili</th>
                                        <th>Jumlah Anak</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($keluargaListSafe as $klg)
                                        @php
                                            $waliKlg = $waliMapSafe->get($klg->id_keluarga);
                                            $jmlAnak = (int) ($siswaCountByKeluargaSafe->get($klg->id_keluarga) ?? 0);
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $klg->nama_keluarga ?: ('Keluarga #' . $klg->id_keluarga) }}</div>
                                                <small class="text-muted" style="font-size: 0.74rem;">ID Keluarga: #{{ $klg->id_keluarga }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $waliKlg->nama_lengkap ?? '-' }}</div>
                                                <small class="text-muted" style="font-size: 0.75rem;">
                                                    <i class="bi bi-whatsapp text-success me-1"></i>{{ $waliKlg->nomor_whatsapp ?? '-' }}
                                                </small>
                                            </td>
                                            <td class="text-muted" style="font-size: 0.82rem; max-width: 280px;">
                                                {{ $klg->alamat_domisili ?: '-' }}
                                            </td>
                                            <td>
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1">
                                                    {{ $jmlAnak }} anak
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                @php
                                                    $siswaKlgPertama = $direktoriSiswaSafe->firstWhere('id_keluarga', $klg->id_keluarga);
                                                @endphp
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    @if ($siswaKlgPertama)
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-primary rounded-3 px-2 py-1"
                                                            style="font-size: 0.74rem;"
                                                            onclick="openModalAktivasiPaketAdmin('{{ $siswaKlgPertama->id_siswa }}', '{{ addslashes($siswaKlgPertama->program !== '-' ? $siswaKlgPertama->program : 'Junior Robotics') }}')">
                                                            <i class="bi bi-lightning-charge me-1"></i>Kelola Paket
                                                        </button>
                                                    @endif
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-warning text-dark rounded-3 px-2 py-1"
                                                        style="font-size: 0.74rem;"
                                                        onclick="openModalEditKontakAdmin('{{ $klg->id_keluarga }}', '{{ addslashes($klg->nama_keluarga ?? '') }}', '{{ addslashes($waliKlg->nomor_whatsapp ?? '') }}', '{{ addslashes($klg->alamat_domisili ?? '') }}')">
                                                        <i class="bi bi-geo-alt me-1"></i>Kontak
                                                    </button>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-light border rounded-3 px-2 py-1 text-secondary"
                                                            type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Kelola Kredensial" style="font-size: 0.74rem;">
                                                            <i class="bi bi-three-dots-vertical"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-2" style="font-size: 0.8rem; min-width: 210px;">
                                                            <li>
                                                                <form method="POST" action="{{ route('admin.keluarga.kirim-whatsapp', $klg->id_keluarga) }}">
                                                                    @csrf
                                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                                        <i class="bi bi-whatsapp text-success"></i> Kirim Info Kredensial WA
                                                                    </button>
                                                                </form>
                                                            </li>
                                                            @if ($siswaKlgPertama)
                                                                <li>
                                                                    <form method="POST" action="{{ route('admin.siswa.reset-pin', $siswaKlgPertama->id_siswa) }}">
                                                                        @csrf
                                                                        <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                                            <i class="bi bi-key text-warning"></i> Reset PIN 6 Digit Anak
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            @endif
                                                            @if ($waliKlg)
                                                                <li>
                                                                    <form method="POST" action="{{ route('admin.orang-tua.reset-password', $waliKlg->id_orang_tua) }}">
                                                                        @csrf
                                                                        <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                                            <i class="bi bi-shield-lock text-danger"></i> Reset Sandi Wali Utama
                                                                        </button>
                                                                    </form>
                                                                </li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Belum ada akun keluarga terdaftar. Klik <strong>Tambah Akun Keluarga</strong> untuk mulai menambahkan.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ================= SECTION: DIREKTORI DATA INDUK SISWA (B-16) ================= -->
                <section id="sectionDirektori" class="admin-section mt-4 pt-2">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-info-subtle text-info-emphasis">
                                    <i class="bi bi-person-lines-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Direktori Data Induk Siswa</h5>
                                    <small class="text-muted">Pencarian dan filter langsung seluruh siswa, kontak wali, program, dan sisa kuota (B-16).</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ route('admin.export.students') }}" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1">
                                    <i class="bi bi-file-earmark-spreadsheet-fill"></i> Ekspor CSV
                                </a>
                                <form method="GET" action="{{ route('admin.export.rekap-kehadiran') }}" class="d-inline-flex align-items-center gap-1" id="formExportRekapKehadiran">
                                    <select name="bulan" class="form-select form-select-sm rounded-pill" style="width: auto;" title="Bulan Rekap">
                                        @for ($m = 1; $m <= 12; $m++)
                                            <option value="{{ $m }}" @selected($m === now()->month)>{{ \Illuminate\Support\Carbon::createFromDate(null, $m, 1)->locale('id')->isoFormat('MMM') }}</option>
                                        @endfor
                                    </select>
                                    <input type="number" name="tahun" value="{{ now()->year }}" min="2020" max="2100" class="form-control form-control-sm rounded-pill" style="width: 78px;" title="Tahun Rekap">
                                    <button type="submit" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1" title="Unduh rekap kehadiran bulanan seluruh siswa (CSV, B-26)">
                                        <i class="bi bi-download"></i> Rekap Hadir CSV
                                    </button>
                                </form>
                                <a href="{{ route('admin.siswa.direktori') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                    Kelola Status &amp; Filter
                                </a>
                                <span class="badge-soft-primary px-3 py-1 rounded-pill" id="direktoriCountBadge" style="font-size: 0.76rem;">
                                    {{ $direktoriSiswaSafe->count() }} siswa
                                </span>
                            </div>
                        </div>

                        <!-- Live Filter Bar (Zero Reload) -->
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-12 col-md-4">
                                <label for="dirSearchInput" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.78rem;">Cari Nama Siswa / Keluarga / Wali</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" id="dirSearchInput" class="form-control border-start-0"
                                        placeholder="Ketik nama siswa, panggilan, NISN, atau keluarga...">
                                </div>
                            </div>
                            <div class="col-6 col-md-2">
                                <label for="dirFilterJenjang" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.78rem;">Jenjang</label>
                                <select id="dirFilterJenjang" class="form-select form-select-sm rounded-3">
                                    <option value="">Semua Jenjang</option>
                                    @foreach ($daftarJenjangSafe as $jItem)
                                        <option value="{{ strtolower($jItem) }}">{{ $jItem }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label for="dirFilterProgram" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.78rem;">Program</label>
                                <select id="dirFilterProgram" class="form-select form-select-sm rounded-3">
                                    <option value="">Semua Program</option>
                                    @foreach ($daftarProgramSafe as $pItem)
                                        <option value="{{ strtolower($pItem) }}">{{ $pItem }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-8 col-md-2">
                                <label for="dirFilterStatus" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.78rem;">Status Paket</label>
                                <select id="dirFilterStatus" class="form-select form-select-sm rounded-3">
                                    <option value="">Semua Status</option>
                                    @foreach ($daftarStatusPaketSafe as $stItem)
                                        <option value="{{ strtolower($stItem) }}">{{ $stItem }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4 col-md-1 d-grid">
                                <button type="button" id="dirResetBtn" class="btn btn-light border btn-sm rounded-3">Reset</button>
                            </div>
                        </div>

                        <div class="table-responsive box-scroll-table">
                            <table class="table table-custom align-middle mb-0" id="direktoriSiswaTable" data-page-size="10" data-page-label="siswa">
                                <thead>
                                    <tr>
                                        <th>Nama Siswa</th>
                                        <th>Jenjang</th>
                                        <th>Wali &amp; WhatsApp</th>
                                        <th>Program Aktif</th>
                                        <th>Sisa Kuota</th>
                                        <th>Status Paket</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($direktoriSiswaSafe as $ds)
                                        @php
                                            $persenDs = $ds->total_sesi > 0 ? min(100, round(($ds->sesi_terpakai / $ds->total_sesi) * 100)) : 0;
                                            $isLowDs = $ds->total_sesi > 0 && $ds->sisa_kuota <= 2;
                                            $stPaketDsRaw = strtolower(trim((string) $ds->status_paket));
                                            $stBayarDsRaw = strtolower(trim((string) ($ds->status_pembayaran ?? '')));
                                            $isMenungguDs = in_array($stPaketDsRaw, ['', 'menunggu aktivasi', 'belum aktif'], true) || ($stPaketDsRaw === 'aktif' && $stBayarDsRaw === 'belum bayar');
                                            $labelStatusDs = $isMenungguDs ? 'Menunggu Aktivasi' : $ds->status_paket;
                                            $badgeDs = match (true) {
                                                $isMenungguDs => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                                $stPaketDsRaw === 'aktif' => 'bg-success-subtle text-success border border-success-subtle',
                                                $stPaketDsRaw === 'selesai' => 'bg-secondary-subtle text-secondary border',
                                                $stPaketDsRaw === 'belum bayar' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                                default => 'bg-light text-muted border',
                                            };
                                            $haystack = strtolower(implode(' ', [$ds->nama_lengkap, $ds->nama_panggilan, $ds->nisn, $ds->nama_wali, $ds->nama_keluarga]));
                                        @endphp
                                        <tr class="direktori-row"
                                            data-search="{{ $haystack }}"
                                            data-jenjang="{{ strtolower($ds->jenjang) }}"
                                            data-program="{{ strtolower($ds->program) }}"
                                            data-status="{{ strtolower($labelStatusDs) }}">
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $ds->nama_lengkap }}</div>
                                                <small class="text-muted" style="font-size: 0.74rem;">
                                                    Panggilan: {{ $ds->nama_panggilan }}
                                                    @if ($ds->nisn !== '-')
                                                        &middot; NISN: {{ $ds->nisn }}
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1">{{ $ds->jenjang }}</span>
                                                <div class="text-muted mt-1" style="font-size: 0.72rem;">Kelas {{ $ds->kelas }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $ds->nama_wali }}</div>
                                                <small class="text-muted" style="font-size: 0.74rem;">
                                                    <i class="bi bi-whatsapp text-success me-1"></i>{{ $ds->nomor_whatsapp }}
                                                </small>
                                                @if ($ds->nama_keluarga !== '-')
                                                    <div class="text-muted" style="font-size: 0.71rem;">{{ $ds->nama_keluarga }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark">{{ $ds->program }}</div>
                                                <small class="text-muted" style="font-size: 0.72rem;">{{ str_replace(['â€¢', 'Â·'], '·', (string) $ds->paket_belajar) }}</small>
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1" style="font-size: 0.76rem;">
                                                    <strong class="{{ $isLowDs ? 'text-danger' : 'text-dark' }}">Sisa {{ $ds->sisa_kuota }} sesi</strong>
                                                    <span class="text-muted">{{ $ds->sesi_terpakai }}/{{ $ds->total_sesi }}</span>
                                                </div>
                                                <div class="quota-bar-mini">
                                                    <div class="quota-bar-mini-fill {{ $isLowDs ? 'low' : '' }}" style="width: {{ $persenDs }}%;"></div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge {{ $badgeDs }} rounded-pill px-3 py-1">{{ $labelStatusDs }}</span>
                                                <div class="text-muted mt-1" style="font-size: 0.71rem;">
                                                    @if ($stBayarDsRaw === 'belum bayar')
                                                        Belum Bayar
                                                    @else
                                                        Siswa: {{ $ds->status_siswa }}
                                                    @endif
                                                </div>
                                                @if (!empty($ds->bukti_pembayaran))
                                                    <button type="button"
                                                        class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 mt-1"
                                                        style="font-size: 0.69rem;"
                                                        onclick="openLihatBuktiModal('{{ route('pembayaran.bukti', $ds->id_siswa) }}', '{{ addslashes($ds->nama_lengkap ?? $ds->nama ?? 'Siswa') }}')">
                                                        <i class="bi bi-image me-1"></i>Cek Bukti
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr id="direktoriEmptyRow" class="{{ $direktoriSiswaSafe->isEmpty() ? '' : 'd-none' }}">
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="bi bi-search fs-4 d-block mb-1 opacity-50"></i>
                                            <strong class="text-dark d-block">Tidak ada siswa yang cocok</strong>
                                            <small>{{ $direktoriSiswaSafe->isEmpty() ? 'Belum ada data siswa di database.' : 'Coba ubah kata kunci pencarian atau reset filter di atas.' }}</small>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ================= SECTION: DATA TUTOR ================= -->
                <section id="sectionTutor" class="admin-section mt-4 pt-2">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-success-subtle text-success">
                                    <i class="bi bi-person-badge-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Data Tutor</h5>
                                    <small class="text-muted">Daftar akun tutor pengajar, kontak WhatsApp, spesialisasi, dan status aktif.</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge-soft-success px-3 py-1 rounded-pill" style="font-size: 0.76rem;">
                                    {{ $tutorListSafe->where('status', 'Aktif')->count() }} aktif / {{ $tutorListSafe->count() }} total
                                </span>
                                <button type="button" class="btn btn-success btn-sm rounded-3 px-3 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#modalTambahTutorQuick">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Tutor
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive box-scroll-table">
                            <table class="table table-custom align-middle mb-0" data-page-size="10" data-page-label="tutor">
                                <thead>
                                    <tr>
                                        <th>Tutor</th>
                                        <th>WhatsApp &amp; Email</th>
                                        <th>Program / Spesialisasi</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($tutorListSafe as $tut)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $tut->nama_lengkap ?: ($tut->nama_gelar ?: '-') }}</div>
                                                <small class="text-muted" style="font-size: 0.74rem;">
                                                    {{ $tut->nama_panggilan ?: '-' }}
                                                    @if (!empty($tut->kode_tutor))
                                                        &middot; {{ $tut->kode_tutor }}
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                <div class="text-dark" style="font-size: 0.82rem;">
                                                    <i class="bi bi-whatsapp text-success me-1"></i>{{ $tut->nomor_whatsapp ?: ($tut->whatsapp ?: '-') }}
                                                </div>
                                                <small class="text-muted" style="font-size: 0.74rem;">{{ $tut->email ?: '-' }}</small>
                                            </td>
                                            <td class="text-muted" style="font-size: 0.82rem;">
                                                {{ $tut->jenjang_modul ?: ($tut->spesialisasi ?: '-') }}
                                                @if (!empty($tut->penempatan))
                                                    <div style="font-size: 0.72rem;">{{ $tut->penempatan }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="{{ ($tut->status ?? 'Aktif') === 'Aktif' ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                                    {{ $tut->status ?? 'Aktif' }}
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary rounded-3 px-2 py-1"
                                                        style="font-size: 0.74rem;"
                                                        onclick="openModalEditTutorAdmin({{ (int) $tut->id_tutor }}, '{{ addslashes($tut->nama_gelar ?: ($tut->nama_lengkap ?: '')) }}', '{{ addslashes($tut->whatsapp ?: ($tut->nomor_whatsapp ?: '')) }}', '{{ addslashes($tut->email ?: '') }}', '{{ addslashes($tut->tautan_meeting ?: '') }}', '{{ addslashes($tut->jenjang_modul ?: '') }}', '{{ addslashes($tut->penempatan ?: '') }}', '{{ addslashes($tut->max_kelas_minggu ?: '') }}', '{{ addslashes($tut->preferensi_mengajar ?: '') }}')">
                                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                                    </button>
                                                    <form action="{{ route('admin.tutor.reset-password', $tut->id_tutor) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="redirect_to" value="admin">
                                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark rounded-3 px-2 py-1" style="font-size: 0.74rem;">
                                                            <i class="bi bi-key me-1"></i>Reset Sandi
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('admin.tutor.toggle-status', $tut->id_tutor) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <input type="hidden" name="redirect_to" value="admin">
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3 px-2 py-1" style="font-size: 0.74rem;">
                                                            {{ ($tut->status ?? 'Aktif') === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Belum ada data tutor terdaftar. Klik <strong>Tambah Tutor</strong> untuk menambahkan akun pengajar.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ================= SECTION: KATALOG PROGRAM KELAS (B-05) ================= -->
                <section id="sectionProgramKelas" class="admin-section mt-4 pt-2">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-primary-subtle text-primary">
                                    <i class="bi bi-journal-bookmark-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Katalog Program Kelas</h5>
                                    <small class="text-muted">Kelola daftar jenis program kelas (tambah, ubah, aktif/nonaktif) untuk jadwal baru (B-05).</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge-soft-primary px-3 py-1 rounded-pill" style="font-size: 0.76rem;">
                                    {{ ($programKelasList ?? collect())->where('status_aktif', true)->count() }} aktif / {{ ($programKelasList ?? collect())->count() }} total
                                </span>
                                <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#modalTambahProgramKelas">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Program
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive mt-3">
                            <table class="table table-hover align-middle mb-0" style="font-size: 0.86rem;">
                                <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                                    <tr>
                                        <th>Nama Program</th>
                                        <th>Jenjang</th>
                                        <th>Deskripsi</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($programKelasList ?? collect() as $prog)
                                        <tr>
                                            <td class="fw-semibold text-dark">{{ $prog->nama_program }}</td>
                                            <td><span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1">{{ $prog->jenjang }}</span></td>
                                            <td class="text-muted" style="font-size: 0.8rem;">{{ $prog->deskripsi ?: '-' }}</td>
                                            <td>
                                                <span class="{{ $prog->status_aktif ? 'badge-soft-success' : 'badge-soft-secondary' }}">
                                                    {{ $prog->status_aktif ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary rounded-3 px-2 py-1"
                                                        style="font-size: 0.74rem;"
                                                        onclick="openModalEditProgramKelas({{ (int) $prog->id_program }}, '{{ addslashes($prog->nama_program) }}', '{{ addslashes($prog->jenjang) }}', '{{ addslashes($prog->deskripsi ?? '') }}', {{ (int) $prog->urutan }})">
                                                        <i class="bi bi-pencil-square me-1"></i>Ubah
                                                    </button>
                                                    <form action="{{ route('admin.program-kelas.toggle-status', $prog->id_program) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3 px-2 py-1" style="font-size: 0.74rem;">
                                                            {{ $prog->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">Belum ada program kelas di katalog.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ================= SECTION: PENJADWALAN TERPUSAT ================= -->
                <section id="sectionPenjadwalan" class="admin-section mt-4 pt-2 mb-4">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-warning-subtle text-warning-emphasis">
                                    <i class="bi bi-calendar4-week"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Penjadwalan Terpusat</h5>
                                    <small class="text-muted">Seluruh sesi kelas terjadwal, berlangsung, selesai, beserta tombol reschedule dan peserta.</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge-soft-secondary px-2 py-1 rounded-pill" style="font-size: 0.74rem;">{{ $totalJadwalTerjadwal ?? 0 }} terjadwal</span>
                                <span class="badge-soft-primary px-2 py-1 rounded-pill" style="font-size: 0.74rem;">{{ $totalJadwalBerlangsung ?? 0 }} berlangsung</span>
                                <span class="badge-soft-success px-2 py-1 rounded-pill" style="font-size: 0.74rem;">{{ $totalJadwalSelesai ?? 0 }} selesai</span>
                                <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold"
                                    data-bs-toggle="modal" data-bs-target="#modalBuatJadwal">
                                    <i class="bi bi-plus-lg me-1"></i>Buat Jadwal
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive box-scroll-table">
                            <table class="table table-custom align-middle mb-0" data-page-size="10" data-page-label="jadwal">
                                <thead>
                                    <tr>
                                        <th>Tanggal &amp; Waktu</th>
                                        <th>Kelas / Program</th>
                                        <th>Tutor &amp; Lokasi</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($allJadwalSafe as $jw)
                                        <tr>
                                            <td class="text-nowrap">
                                                <div class="fw-semibold text-dark">{{ $jw->formatted_tanggal ?? ($jw->tanggal ?: 'Hari ini') }}</div>
                                                <small class="text-muted" style="font-size: 0.75rem;">{{ $jw->waktu_mulai ?? $jw->jam_mulai }} - {{ $jw->waktu_selesai ?? $jw->jam_selesai }}</small>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $jw->kelas ?: $jw->program }}</div>
                                                <small class="text-muted" style="font-size: 0.74rem;">{{ $jw->program }} &middot; {{ $jw->moda ?? 'Offline' }}</small>
                                            </td>
                                            <td>
                                                <div class="text-dark" style="font-size: 0.84rem;">{{ $jw->tutor ?: ($jw->tutor_pengampu ?: '-') }}</div>
                                                <small class="text-muted" style="font-size: 0.74rem;">{{ $jw->lokasi ?: '-' }}</small>
                                            </td>
                                            <td class="text-nowrap">
                                                @if ($jw->status === 'Selesai')
                                                    <span class="badge-soft-success">Selesai</span>
                                                @elseif ($jw->status === 'Berlangsung')
                                                    <span class="badge-soft-primary">Berlangsung</span>
                                                @else
                                                    <span class="badge-soft-secondary">{{ $jw->status ?? 'Terjadwal' }}</span>
                                                @endif
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-warning text-dark rounded-3 px-2 py-1"
                                                        onclick="openModalRescheduleAdmin({{ $jw->id }}, '{{ addslashes($jw->kelas ?? $jw->program) }}', '{{ addslashes($jw->tutor_pengampu ?? $jw->tutor ?? '') }}', '{{ addslashes($jw->tanggal ?? date('Y-m-d')) }}', '{{ addslashes($jw->jam_mulai ?? $jw->waktu_mulai ?? '09:00') }}', '{{ addslashes($jw->jam_selesai ?? $jw->waktu_selesai ?? '10:30') }}', '{{ addslashes($jw->lokasi ?? '') }}', '{{ addslashes($jw->moda ?? 'Offline') }}')"
                                                        style="font-size: 0.73rem;">
                                                        <i class="bi bi-calendar2-event me-1"></i>Reschedule
                                                    </button>
                                                    <button type="button"
                                                        class="btn btn-sm btn-outline-primary rounded-3 px-2 py-1"
                                                        onclick="openPesertaModalAdmin({{ $jw->id }}, '{{ addslashes($jw->kelas ?? $jw->program) }}', '{{ addslashes($jw->program ?? '') }}', '{{ addslashes($jw->tutor ?? '') }}', '{{ addslashes($jw->lokasi ?? '') }}', '{{ addslashes($jw->tanggal ?? 'Hari Ini') }}', '{{ addslashes(($jw->waktu_mulai ?? '') . ' - ' . ($jw->waktu_selesai ?? '')) }}', '{{ addslashes($jw->moda ?? 'Offline') }}', '{{ addslashes($jw->status ?? 'Terjadwal') }}')"
                                                        style="font-size: 0.73rem;">
                                                        <i class="bi bi-people-fill me-1"></i>Peserta
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                Belum ada jadwal kelas. Klik <strong>Buat Jadwal</strong> untuk menambahkan sesi baru.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <!-- ================= SECTION: PRESENSI & RESCHEDULE ================= -->
                <section id="tabelPresensi" class="admin-section mt-4 pt-2">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-primary-subtle text-primary">
                                    <i class="bi bi-clipboard2-check-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Presensi &amp; Reschedule</h5>
                                    <small class="text-muted">Ringkasan kehadiran hari ini dan persetujuan pengajuan reschedule.</small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge-soft-warning px-2 py-1 rounded-pill" style="font-size: 0.74rem;">
                                    {{ $rescheduleList->count() }} reschedule menunggu
                                </span>
                                <a href="{{ route('admin.reschedule.riwayat') }}"
                                    class="btn btn-sm btn-outline-primary rounded-pill py-1 px-3 fw-semibold"
                                    style="font-size: 0.74rem;">
                                    <i class="bi bi-clock-history me-1"></i>Log Riwayat
                                </a>
                            </div>
                        </div>

                        <div class="row g-4 align-items-start">
                            <div class="col-12 col-lg-5">
                                <div class="d-flex align-items-baseline justify-content-between mb-2">
                                    <div class="stat-value" style="font-size: 1.85rem;">{{ $presensi['hadir'] }} / {{ $presensi['total'] }} <span class="stat-unit">siswa</span></div>
                                    <span class="badge-soft-success">{{ $presensi['persentase'] }}% hadir</span>
                                </div>
                                <div class="progress progress-slim mb-3" style="height: 8px;">
                                    <div class="progress-bar bg-primary" style="width: {{ $presensi['persentase'] }}%;"></div>
                                </div>
                                <div class="d-flex justify-content-between text-muted mb-3" style="font-size: 0.76rem;">
                                    <span><i class="bi bi-circle-fill text-primary" style="font-size: 0.5rem;"></i> {{ $presensi['hadir'] }} hadir</span>
                                    <span><i class="bi bi-circle-fill text-danger" style="font-size: 0.5rem;"></i> {{ $presensi['absen'] }} absen</span>
                                    <span><i class="bi bi-circle-fill text-secondary" style="font-size: 0.5rem;"></i> {{ $presensi['menunggu'] }} menunggu</span>
                                </div>
                                <div class="alert alert-primary py-2 px-3 d-flex align-items-center gap-2 mb-0"
                                    style="background-color: #ebf3ff; border: none; border-radius: 10px; font-size: 0.8rem; color: #1d4ed8;">
                                    <i class="bi bi-info-circle"></i>
                                    <span>Notifikasi: Presensi kelas otomatis terupdate</span>
                                </div>
                            </div>

                            <div class="col-12 col-lg-7">
                                <div class="fw-bold text-dark mb-2" style="font-size: 0.88rem;">Menunggu persetujuan</div>
                                <div class="box-scroll pe-1" style="max-height: 300px;">
                                @forelse ($rescheduleList as $res)
                                    <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-circle">{{ $res->inisial ?? 'RS' }}</div>
                                            <div style="line-height: 1.2;">
                                                <div class="fw-semibold text-dark" style="font-size: 0.84rem;">{{ $res->nama_siswa }}</div>
                                                <small class="text-muted" style="font-size: 0.72rem;">{{ $res->jadwal_lama }} &rarr; {{ $res->jadwal_baru }} · {{ $res->kelas }}</small>
                                            </div>
                                        </div>
                                        <form action="{{ route('admin.reschedule.approve', $res->id) }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;" title="Setujui">
                                                Setujui
                                            </button>
                                        </form>
                                    </div>
                                @empty
                                    <div class="text-center text-muted py-4 rounded-3 bg-light" style="font-size: 0.82rem;">
                                        Tidak ada pengajuan reschedule pending.
                                    </div>
                                @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ================= SECTION: PENGUMUMAN LEMBAGA (B-23) ================= -->
                <section id="tabelPengumuman" class="admin-section mt-4 pt-2 mb-5">
                    <div class="dash-card p-4">
                        <div class="section-divider-header pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <span class="section-icon-pill bg-danger-subtle text-danger">
                                    <i class="bi bi-megaphone-fill"></i>
                                </span>
                                <div>
                                    <h5 class="fw-bold mb-0 text-dark">Pengumuman Lembaga</h5>
                                    <small class="text-muted">Kelola draf, jadwal tayang, dan publikasi pengumuman resmi (B-23).</small>
                                </div>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold"
                                onclick="openModalPengumumanAdmin()" style="font-size: 0.78rem;">
                                <i class="bi bi-plus-lg me-1"></i>Buat Pengumuman
                            </button>
                        </div>

                        <div class="box-scroll pe-1">
                            @forelse ($pengumumanList as $item)
                                @php
                                    $itemStatus = $item->status ?? 'Publikasi';
                                    $itemAudiens = $item->target_audiens ?? 'Semua';
                                    $itemTanggalTayang = $item->tanggal_tayang ? \Illuminate\Support\Carbon::parse($item->tanggal_tayang)->format('Y-m-d') : now()->format('Y-m-d');
                                    $itemPayload = [
                                        'id' => $item->id,
                                        'judul' => $item->judul,
                                        'konten' => $item->konten,
                                        'gambar' => $item->gambar ?? null,
                                        'kategori' => $item->kategori ?? 'Umum',
                                        'is_penting' => (bool) ($item->is_penting ?? false),
                                        'tanggal_tayang' => $itemTanggalTayang,
                                        'target_audiens' => $itemAudiens,
                                        'status' => $itemStatus,
                                    ];
                                @endphp
                                <div class="py-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2 flex-wrap">
                                        <div class="d-flex align-items-center flex-wrap gap-1">
                                            @if ($item->is_penting)
                                                <span class="badge bg-primary px-2 py-1" style="font-size: 0.68rem;">
                                                    <i class="bi bi-pin-angle-fill me-1"></i>{{ $item->kategori }}
                                                </span>
                                            @else
                                                <span class="badge bg-secondary px-2 py-1" style="font-size: 0.68rem;">{{ $item->kategori }}</span>
                                            @endif
                                            <span class="badge {{ $itemStatus === 'Publikasi' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }} px-2 py-1"
                                                style="font-size: 0.66rem;">{{ $itemStatus }}</span>
                                            <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.66rem;">{{ str_replace('_', ' ', $itemAudiens) }}</span>
                                            <small class="text-muted ms-1" style="font-size: 0.72rem;">{{ $item->tanggal ?? $itemTanggalTayang }}</small>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <form method="POST" action="{{ route('admin.pengumuman.status', $item->id) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $itemStatus === 'Publikasi' ? 'Draft' : 'Publikasi' }}">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.7rem;"
                                                    title="{{ $itemStatus === 'Publikasi' ? 'Jadikan Draft' : 'Publikasikan' }}">
                                                    @if ($itemStatus === 'Publikasi')
                                                        <i class="bi bi-eye-slash me-1"></i>Jadikan Draft
                                                    @else
                                                        <i class="bi bi-send-check me-1"></i>Terbitkan
                                                    @endif
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.7rem;"
                                                onclick='openModalPengumumanAdmin(@json($itemPayload))'>
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="POST" action="{{ route('admin.pengumuman.destroy', $item->id) }}"
                                                class="d-inline" onsubmit="return confirm('Hapus pengumuman ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.7rem;" title="Hapus Pengumuman">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-start gap-3">
                                        @if (! empty($item->gambar))
                                            <img src="{{ asset('storage/' . $item->gambar) }}" alt="{{ $item->judul }}"
                                                class="rounded-3 border flex-shrink-0" style="width: 72px; height: 56px; object-fit: cover;">
                                        @endif
                                        <div class="min-w-0">
                                            <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.88rem;">{{ $item->judul }}</h6>
                                            <p class="text-muted mb-0" style="font-size: 0.78rem;">{{ $item->konten }}</p>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-muted py-4 rounded-3 bg-light" style="font-size: 0.82rem;">
                                    Belum ada pengumuman baru.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <!-- ================= MODAL: AKTIVASI / KELOLA PAKET (SINGLE-PAGE) ================= -->
    <div class="modal fade" id="modalAktivasiPaketAdmin" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Aktivasi &amp; Kelola Paket Belajar</h5>
                        <small class="text-muted">Atur program, tipe paket, kuota otomatis, dan status pembayaran tanpa pindah halaman.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('admin.keluarga.aktivasi-paket') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="redirect_to" value="admin">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih Siswa <span class="text-danger">*</span></label>
                            <select name="id_siswa" id="aktIdSiswa" class="form-select form-select-sm rounded-3" required>
                                <option value="">-- Pilih Siswa --</option>
                                @foreach (($direktoriSiswaList ?? collect()) as $optS)
                                    <option value="{{ $optS->id_siswa }}">{{ $optS->nama_lengkap }} ({{ $optS->jenjang }} · {{ $optS->status_paket }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Program Kelas <span class="text-danger">*</span></label>
                                <select name="program" id="aktProgram" class="form-select form-select-sm rounded-3" required>
                                    <option value="Junior Robotics">Junior Robotics</option>
                                    <option value="Robotic Scratch">Robotic Scratch</option>
                                    <option value="Python for Kids">Python for Kids</option>
                                    <option value="Arduino Explorer">Arduino Explorer</option>
                                    <option value="AI Builder">AI Builder</option>
                                    <option value="IoT Smart Home">IoT Smart Home</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Jenis Paket <span class="text-danger">*</span></label>
                                <select name="jenis_paket" id="aktJenisPaket" class="form-select form-select-sm rounded-3" required
                                    onchange="document.getElementById('aktTotalSesi').value = this.value.includes('Semester') ? 12 : 4;">
                                    <option value="Bulanan">Bulanan (4 sesi)</option>
                                    <option value="Semester" selected>Semester (12 sesi)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Kuota Sesi (Otomatis)</label>
                                <input type="number" name="total_sesi" id="aktTotalSesi" class="form-control form-control-sm rounded-3 bg-light fw-bold" value="12" readonly required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Status Pembayaran <span class="text-danger">*</span></label>
                                <select name="status_pembayaran" class="form-select form-select-sm rounded-3" required>
                                    <option value="Lunas">Lunas (Langsung Aktif)</option>
                                    <option value="Belum Bayar">Belum Bayar (Menunggu Aktivasi)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Bukti Pembayaran (PNG / JPG, Opsional)</label>
                            <input type="file" name="bukti_pembayaran" class="form-control form-control-sm rounded-3" accept=".png,.jpg,.jpeg,image/png,image/jpeg">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                            <input type="text" name="catatan" class="form-control form-control-sm rounded-3" placeholder="Contoh: Transfer BCA / Paket perpanjangan">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan &amp; Aktivasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: LIHAT BUKTI PEMBAYARAN ORANG TUA ================= -->
    <div class="modal fade" id="modalLihatBuktiPembayaran" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Cek Bukti Pembayaran</h5>
                        <small class="text-muted" id="lihatBuktiNamaSiswa">Bukti transfer dari Orang Tua / Wali.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="lihatBuktiImg" src="" alt="Bukti Pembayaran" class="img-fluid rounded-3 border shadow-sm" style="max-height: 70vh; object-fit: contain;">
                </div>
                <div class="modal-footer border-0 pt-0">
                    <a id="lihatBuktiDownloadLink" href="#" target="_blank" class="btn btn-outline-primary btn-sm rounded-3 px-3">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Buka di Tab Baru
                    </a>
                    <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        function openLihatBuktiModal(url, namaSiswa) {
            var img = document.getElementById('lihatBuktiImg');
            var label = document.getElementById('lihatBuktiNamaSiswa');
            var link = document.getElementById('lihatBuktiDownloadLink');
            if (img) img.src = url;
            if (link) link.href = url;
            if (label) label.textContent = 'Bukti pembayaran untuk: ' + namaSiswa;
            var el = document.getElementById('modalLihatBuktiPembayaran');
            if (el && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(el).show();
            }
        }
    </script>

    <!-- ================= MODAL: EDIT KONTAK & ALAMAT KELUARGA (SINGLE-PAGE) ================= -->
    <div class="modal fade" id="modalEditKontakAdmin" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Edit Kontak &amp; Alamat Keluarga</h5>
                        <small class="text-muted">Perbarui nomor WhatsApp wali utama dan alamat domisili.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEditKontakAdmin" action="#">
                    @csrf
                    <input type="hidden" name="redirect_to" value="admin">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Keluarga</label>
                            <input type="text" name="nama_keluarga" id="editKontakNamaKeluarga" class="form-control form-control-sm rounded-3">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">No. WhatsApp Wali Utama <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_whatsapp" id="editKontakWa" class="form-control form-control-sm rounded-3" placeholder="08... / +62..." required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Alamat Domisili <span class="text-danger">*</span></label>
                            <textarea name="alamat_domisili" id="editKontakAlamat" rows="2" class="form-control form-control-sm rounded-3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning text-dark rounded-3 px-4 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: TAMBAH TUTOR (SINGLE-PAGE) ================= -->
    <div class="modal fade" id="modalTambahTutorQuick" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Tambah Akun Tutor Baru</h5>
                        <small class="text-muted">Daftarkan tutor pengajar baru langsung dari dashboard admin.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('admin.tutor.store') }}">
                    @csrf
                    <input type="hidden" name="redirect_to" value="admin">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar</label>
                                <input type="text" name="nama_gelar" class="form-control form-control-sm" placeholder="Contoh: Andi Wijaya, S.T." required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email Login</label>
                                <input type="email" name="email" class="form-control form-control-sm" placeholder="tutor@racer.id" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nomor WhatsApp</label>
                                <input type="text" name="whatsapp" class="form-control form-control-sm" placeholder="081234567890" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kata Sandi Sementara (min. 8 karakter)</label>
                                <input type="password" name="kata_sandi_sementara" class="form-control form-control-sm" minlength="8" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Fokus Program Kursus</label>
                                <select name="jenjang_modul" class="form-select form-select-sm" required>
                                    <option value="Level 1: Building (TK/SD)">Level 1: Building (TK/SD)</option>
                                    <option value="Level 2: Sensor (SD/SMP)">Level 2: Sensor (SD/SMP)</option>
                                    <option value="Level 3: Controller (SMP/SMA)">Level 3: Controller (SMP/SMA)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Penempatan Cabang / Lab</label>
                                <input type="text" name="penempatan" class="form-control form-control-sm" placeholder="Contoh: Lab A · Jakarta Pusat" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Tautan Meeting (Google Meet / Zoom)</label>
                                <input type="url" name="tautan_meeting" class="form-control form-control-sm" placeholder="https://meet.google.com/..." required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold">Simpan Tutor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: BUAT JADWAL ================= -->
    <div class="modal fade" id="modalBuatJadwal" tabindex="-1" aria-labelledby="modalBuatJadwalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="modalBuatJadwalLabel">Buat Jadwal Kelas Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.jadwal.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        @if ($errors->has('jadwal_bentrok') || $errors->has('jam_selesai') || $errors->has('jam_mulai') || $errors->has('tutor_pengampu') || $errors->has('program') || $errors->has('lokasi'))
                            <div class="alert alert-danger py-2 px-3 rounded-3 mb-3 d-flex align-items-center gap-2"
                                role="alert">
                                <i class="bi bi-exclamation-circle-fill text-danger fs-5 flex-shrink-0"></i>
                                <div style="font-size: 0.85rem;">
                                    <strong>Perhatian:</strong>
                                    {{ $errors->first('jadwal_bentrok') ?: $errors->first('jam_selesai') ?: $errors->first('tutor_pengampu') ?: $errors->first('program') ?: $errors->first() }}
                                </div>
                            </div>
                        @endif
                        <div id="alertBentrokJadwalLive" class="alert alert-warning py-2 px-3 rounded-3 mb-3 d-none align-items-center gap-2" role="alert" style="font-size: 0.84rem;">
                            <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0"></i>
                            <div id="alertBentrokJadwalLiveText"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size: 0.85rem;">Program Kelas</label>
                            <select name="program" class="form-select rounded-3" required>
                                <option value="" disabled {{ old('program') ? '' : 'selected' }}>Pilih Program Kelas...</option>
                                @php
                                    $catalogProgramsForSelect = ($activePrograms ?? collect())->isNotEmpty()
                                        ? $activePrograms->pluck('nama_program')
                                        : collect(['Junior Robotics', 'Robotic Scratch', 'Python for Kids', 'Arduino Explorer', 'AI Builder', 'IoT Smart Home']);
                                @endphp
                                @foreach ($catalogProgramsForSelect as $progName)
                                    <option value="{{ $progName }}" {{ old('program') === $progName ? 'selected' : '' }}>{{ $progName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size: 0.85rem;">Lokasi / Ruangan</label>
                            <input type="text" name="lokasi" class="form-control rounded-3"
                                placeholder="Contoh: Lab Robotika 1, Lab Maker, atau Tautan Google Meet"
                                value="{{ old('lokasi') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size: 0.85rem;">Tutor Pengampu <span
                                    class="badge bg-success-subtle text-success fw-normal ms-1"
                                    style="font-size: 0.72rem;">Aktif</span></label>
                            <select name="tutor_pengampu" class="form-select rounded-3" required>
                                <option value="" disabled {{ old('tutor_pengampu') ? '' : 'selected' }}>Pilih Tutor
                                    Pengampu...</option>
                                @if(isset($activeTutors) && count($activeTutors) > 0)
                                    @foreach($activeTutors as $tut)
                                        <option value="{{ $tut->nama_panggilan ?? $tut->nama_lengkap }}" {{ old('tutor_pengampu') === ($tut->nama_panggilan ?? $tut->nama_lengkap) ? 'selected' : '' }}>
                                            {{ $tut->nama_gelar ?? $tut->nama_lengkap }} ({{ $tut->nama_panggilan }})
                                        </option>
                                    @endforeach
                                @else
                                    <option value="" disabled>Belum ada tutor aktif di database</option>
                                @endif
                            </select>
                            @if(!isset($activeTutors) || count($activeTutors) === 0)
                                <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Tambahkan tutor aktif terlebih dahulu di bagian <strong>Data Tutor</strong>.</small>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" style="font-size: 0.85rem;">Tanggal Kelas</label>
                            <input type="date" name="tanggal" class="form-control rounded-3"
                                value="{{ old('tanggal', date('Y-m-d')) }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Jam Mulai</label>
                                <input type="time" name="jam_mulai"
                                    class="form-control rounded-3 {{ $errors->has('jam_mulai') ? 'is-invalid' : '' }}"
                                    value="{{ old('jam_mulai', '09:00') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Jam Selesai</label>
                                <input type="time" name="jam_selesai"
                                    class="form-control rounded-3 {{ $errors->has('jam_selesai') ? 'is-invalid' : '' }}"
                                    value="{{ old('jam_selesai', '10:30') }}" required>
                                @if($errors->has('jam_selesai'))
                                    <div class="invalid-feedback d-block" style="font-size: 0.78rem;">
                                        {{ $errors->first('jam_selesai') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Moda
                                    Pembelajaran</label>
                                <select name="moda" class="form-select rounded-3">
                                    <option value="Offline" selected>Offline (Tatap Muka)</option>
                                    <option value="Online">Online (Daring / Meet)</option>
                                    <option value="Hybrid">Hybrid</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Status</label>
                                <select name="status" class="form-select rounded-3">
                                    <option value="Terjadwal" selected>Terjadwal</option>
                                    <option value="Berlangsung">Berlangsung</option>
                                    <option value="Selesai">Selesai</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4"
                            style="background-color: var(--primary-blue);">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: DETAIL JADWAL & PEMILIHAN PESERTA SISWA ================= -->
    <div class="modal fade" id="modalPesertaJadwalAdmin" tabindex="-1" aria-labelledby="modalPesertaJadwalAdminLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark" id="modalPesertaJadwalAdminLabel">
                            <i class="bi bi-calendar2-week text-primary me-2"></i>Detail Jadwal & Peserta Siswa
                        </h5>
                        <p class="text-muted mb-0" id="pesertaJadwalAdminSubtitle" style="font-size: 0.84rem;">
                            Memuat informasi sesi kelas...
                        </p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 pt-3">
                    <!-- Ringkasan Detail Jadwal Kelas -->
                    <div class="card border-0 rounded-3 p-3 mb-3"
                        style="background-color: #f8fafc; border: 1px solid #e2e8f0 !important;">
                        <div
                            class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                            <div>
                                <span class="fw-bold text-dark" id="adminDetailKelasNama"
                                    style="font-size: 1rem;">-</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-2"
                                    id="adminDetailProgram">-</span>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge bg-secondary-subtle text-secondary"
                                    id="adminDetailModa">Offline</span>
                                <span class="badge bg-success-subtle text-success"
                                    id="adminDetailStatus">Terjadwal</span>
                            </div>
                        </div>
                        <div class="row g-2 text-muted" style="font-size: 0.82rem;">
                            <div class="col-6 col-md-3">
                                <span class="d-block text-secondary" style="font-size: 0.72rem;">TANGGAL</span>
                                <span class="fw-semibold text-dark" id="adminDetailTanggal">-</span>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="d-block text-secondary" style="font-size: 0.72rem;">WAKTU</span>
                                <span class="fw-semibold text-dark" id="adminDetailWaktu">-</span>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="d-block text-secondary" style="font-size: 0.72rem;">LOKASI / RUANGAN</span>
                                <span class="fw-semibold text-dark" id="adminDetailLokasi">-</span>
                            </div>
                            <div class="col-6 col-md-3">
                                <span class="d-block text-secondary" style="font-size: 0.72rem;">TUTOR PENGAMPU</span>
                                <span class="fw-semibold text-dark" id="adminDetailTutor">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Form Tambah Peserta -->
                    <div class="card border-0 bg-light rounded-3 p-3 mb-4">
                        <h6 class="fw-bold text-dark mb-2" style="font-size: 0.9rem;">
                            <i class="bi bi-person-plus-fill text-primary me-1"></i> Tambah Peserta Sesuai Program &
                            Kuota Aktif
                        </h6>
                        <form id="formTambahPesertaAdmin" onsubmit="submitTambahPesertaAdmin(event)">
                            <input type="hidden" id="currentJadwalIdAdmin">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-8">
                                    <label class="form-label text-muted fw-semibold mb-1"
                                        style="font-size: 0.78rem;">Pilih Siswa (Hanya Siswa dengan Program Sesuai &
                                        Sisa Sesi > 0)</label>
                                    <select id="selectPilihPesertaAdmin" class="form-select rounded-3" required
                                        style="font-size: 0.85rem;">
                                        <option value="">-- Memuat siswa yang memenuhi syarat... --</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" id="btnSubmitPesertaAdmin"
                                        class="btn btn-primary w-100 rounded-3 fw-semibold py-2"
                                        style="background-color: var(--primary-blue); font-size: 0.85rem;">
                                        <i class="bi bi-plus-circle me-1"></i> Daftarkan Peserta
                                    </button>
                                </div>
                            </div>
                            <div id="alertPesertaMsgAdmin" class="mt-2" style="display: none;"></div>
                        </form>
                    </div>

                    <!-- Daftar Peserta Terdaftar -->
                    <h6 class="fw-bold text-dark mb-3" style="font-size: 0.9rem;">
                        <i class="bi bi-card-checklist text-primary me-1"></i> Daftar Peserta Terdaftar (<span
                            id="totalPesertaCountAdmin">0</span>)
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.84rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th>Program / Paket</th>
                                    <th>Sisa Kuota</th>
                                    <th>Status Kehadiran</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPesertaJadwalAdmin">
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                                        </div>
                                        Memuat daftar peserta...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 px-3" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: AKUN KELUARGA & SISWA ================= -->
    <div class="modal fade" id="modalAkunKeluarga" tabindex="-1" aria-labelledby="modalAkunKeluargaLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark" id="modalAkunKeluargaLabel">Tambah Akun Keluarga & Siswa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.keluarga.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <!-- Data Siswa -->
                            <div class="col-12">
                                <small class="text-uppercase text-primary fw-bold"
                                    style="font-size: 0.72rem; letter-spacing: 0.6px;">Data Siswa (Anak)</small>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Nama Lengkap
                                    Siswa</label>
                                <input type="text" name="nama" id="inputNamaLengkapSiswa" class="form-control rounded-3"
                                    placeholder="Contoh: Andi Santoso" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Nama Panggilan</label>
                                <input type="text" name="nama_panggilan" id="inputNamaPanggilanSiswa"
                                    class="form-control rounded-3" placeholder="Contoh: Andi" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" class="form-control rounded-3"
                                    value="2017-05-12" required>
                            </div>

                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Jenjang</label>
                                <select name="jenjang" class="form-select rounded-3" required>
                                    <option value="SD" selected>SD</option>
                                    <option value="TK">TK</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Kelas</label>
                                <input type="text" name="kelas" class="form-control rounded-3" value="3"
                                    placeholder="Contoh: 3 / TK B" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">NISN <span
                                        class="text-muted fw-normal">(Opsional)</span></label>
                                <input type="text" name="nisn" class="form-control rounded-3"
                                    placeholder="Nomor Induk Siswa Nasional">
                            </div>

                            <!-- Akun Login Portal Siswa (Username & PIN 6 Digit - B-14) -->
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Username Login Siswa
                                    <span class="text-muted fw-normal">(Opsional)</span></label>
                                <input type="text" name="username_siswa" id="inputUsernameSiswa"
                                    class="form-control rounded-3" placeholder="Contoh: siswa.andi (Otomatis)">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">PIN Login Siswa (6 Digit Angka)
                                    <span class="text-danger">*</span></label>
                                <input type="text" name="pin_siswa" id="inputPinSiswa"
                                    class="form-control rounded-3 font-monospace"
                                    inputmode="numeric" maxlength="6" pattern="[0-9]{6}"
                                    value="123456" placeholder="Contoh: 123456" required
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);">
                                <small class="text-muted" style="font-size: 0.72rem;">Tepat 6 digit angka (0–9) untuk login di portal Siswa.</small>
                            </div>

                            <!-- Komponen Pemilih Tipe Paket & Pengisian Kuota Otomatis -->
                            <div class="col-12 pt-2 border-top">
                                <small class="text-uppercase text-primary fw-bold"
                                    style="font-size: 0.72rem; letter-spacing: 0.6px;">Pilihan Paket Belajar & Kuota
                                    Otomatis</small>
                            </div>
                            <div class="col-12 col-md-8">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Tipe & Paket Belajar
                                    <span class="text-danger">*</span></label>
                                <select name="paket_belajar" id="selectPaketBelajar" class="form-select rounded-3"
                                    required>
                                    <optgroup label="Paket Regular — Per Bulan (4x Pertemuan)">
                                        <option value="Regular Gold (1 Orang) · Bulanan (4x Pertemuan)" data-sesi="4"
                                            selected>Regular - Gold (1 Orang) · Per Bulan (4x Pertemuan)</option>
                                        <option value="Regular Silver (2 Orang) · Bulanan (4x Pertemuan)" data-sesi="4">
                                            Regular - Silver (2 Orang) · Per Bulan (4x Pertemuan)</option>
                                        <option value="Regular Bronze (3 Orang) · Bulanan (4x Pertemuan)" data-sesi="4">
                                            Regular - Bronze (3 Orang) · Per Bulan (4x Pertemuan)</option>
                                    </optgroup>
                                    <optgroup label="Paket Regular — 1 Semester (12x Pertemuan)">
                                        <option value="Regular Gold (1 Orang) · 1 Semester (12x Pertemuan)"
                                            data-sesi="12">Regular - Gold (1 Orang) · 1 Semester (12x Pertemuan)
                                        </option>
                                        <option value="Regular Silver (2 Orang) · 1 Semester (12x Pertemuan)"
                                            data-sesi="12">Regular - Silver (2 Orang) · 1 Semester (12x Pertemuan)
                                        </option>
                                        <option value="Regular Bronze (3 Orang) · 1 Semester (12x Pertemuan)"
                                            data-sesi="12">Regular - Bronze (3 Orang) · 1 Semester (12x Pertemuan)
                                        </option>
                                    </optgroup>
                                    <optgroup label="Paket Private">
                                        <option value="Private · Bulanan (4x Pertemuan)" data-sesi="4">Paket Private ·
                                            Per Bulan (4x Pertemuan)</option>
                                        <option value="Private · 1 Semester (12x Pertemuan)" data-sesi="12">Paket
                                            Private · 1 Semester (12x Pertemuan)</option>
                                    </optgroup>
                                    <optgroup label="Paket Online">
                                        <option value="Online · Bulanan (4x Pertemuan)" data-sesi="4">Paket Online · Per
                                            Bulan (4x Pertemuan)</option>
                                        <option value="Online · 1 Semester (12x Pertemuan)" data-sesi="12">Paket Online
                                            · 1 Semester (12x Pertemuan)</option>
                                    </optgroup>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold d-flex justify-content-between align-items-center"
                                    style="font-size: 0.85rem;">
                                    <span>Kuota Sesi</span>
                                    <span
                                        class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0"
                                        style="font-size: 0.68rem;">Otomatis</span>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-end-0 rounded-start-3">
                                        <i class="bi bi-clock-history text-primary"></i>
                                    </span>
                                    <input type="number" name="total_sesi" id="inputTotalSesi"
                                        class="form-control bg-light fw-bold text-dark border-start-0 rounded-end-3"
                                        value="4" min="1" max="100" readonly style="font-size: 0.9rem;">
                                </div>
                            </div>
                            <div class="col-12 mt-2">
                                <div class="p-2 px-3 rounded-3 d-flex align-items-center gap-2"
                                    style="background-color: #f0fdf4; border: 1px solid #bbf7d0;">
                                    <i class="bi bi-check-circle-fill text-success flex-shrink-0"
                                        style="font-size: 0.92rem;"></i>
                                    <small id="infoKuotaAdminText" class="text-success fw-medium"
                                        style="font-size: 0.78rem;">
                                        Kuota dialokasikan otomatis: <strong>4 sesi</strong> (Paket Bulanan). Sesuai
                                        aturan paket belajar.
                                    </small>
                                </div>
                            </div>

                            <!-- Data Akun Keluarga & Primary Parent (Wali) -->
                            <div class="col-12 pt-2 border-top">
                                <small class="text-uppercase text-primary fw-bold"
                                    style="font-size: 0.72rem; letter-spacing: 0.6px;">Data Akun Keluarga & Primary
                                    Parent</small>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Nama Primary Parent
                                    (Wali) <span class="text-danger">*</span></label>
                                <input type="text" name="nama_wali" id="inputNamaWali" class="form-control rounded-3"
                                    placeholder="Contoh: Ibu Ratna" required>
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Hubungan</label>
                                <select name="hubungan" id="selectHubunganWali" class="form-select rounded-3">
                                    <option value="Ibu" selected>Ibu</option>
                                    <option value="Ayah">Ayah</option>
                                    <option value="Wali">Wali</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Nama Keluarga <span
                                        class="text-muted fw-normal">(Opsional)</span></label>
                                <input type="text" name="nama_keluarga" id="inputNamaKeluarga"
                                    class="form-control rounded-3" placeholder="Contoh: Keluarga Andi (Otomatis)">
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">No. WhatsApp Wali
                                    <span class="text-danger">*</span></label>
                                <input type="text" name="nomor_whatsapp" class="form-control rounded-3"
                                    value="081234567890" placeholder="08... / +62..." required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Username Login <span
                                        class="text-muted fw-normal">(Opsional)</span></label>
                                <input type="text" name="username_wali" id="inputUsernameWali"
                                    class="form-control rounded-3" placeholder="ibu.andi (Otomatis)">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Password Awal</label>
                                <input type="text" name="password_wali" class="form-control rounded-3"
                                    value="RacerWali2026!">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Alamat
                                    Domisili</label>
                                <input type="text" name="alamat_domisili" class="form-control rounded-3"
                                    value="Jl. Contoh No. 1, RT 02/RW 05" placeholder="Jalan, nomor rumah, RT/RW">
                            </div>

                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Kelurahan</label>
                                <input type="text" name="kelurahan" class="form-control rounded-3" value="Menteng"
                                    placeholder="Kelurahan">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Kecamatan</label>
                                <input type="text" name="kecamatan" class="form-control rounded-3" value="Menteng"
                                    placeholder="Kecamatan">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Kota /
                                    Kabupaten</label>
                                <input type="text" name="kota_kabupaten" class="form-control rounded-3"
                                    value="Jakarta Pusat" placeholder="Kota / Kabupaten">
                            </div>

                            <!-- Data Secondary Parent (Opsional - Maks. 1 per Keluarga) -->
                            <div class="col-12 mt-3 pt-3 border-top">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <small class="text-uppercase fw-bold text-muted"
                                        style="font-size: 0.72rem; letter-spacing: 0.6px;">Secondary Parent (Wali
                                        Pendamping - Opsional)</small>
                                    <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">Maks. 1
                                        per Keluarga</span>
                                </div>
                                <p class="text-muted mb-2" style="font-size: 0.78rem;">
                                    Pasangan atau wali pendamping opsional agar memiliki akses login memantau anak di
                                    portal Orang Tua. Kosongkan jika tidak ada.
                                </p>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Nama Secondary
                                    Parent</label>
                                <input type="text" name="nama_secondary_parent" class="form-control rounded-3"
                                    placeholder="Contoh: Bpk. Arif Wibowo">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Hubungan</label>
                                <select name="hubungan_secondary_parent" class="form-select rounded-3">
                                    <option value="Ayah" selected>Ayah</option>
                                    <option value="Ibu">Ibu</option>
                                    <option value="Wali">Wali</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">No. WhatsApp Secondary
                                    Parent</label>
                                <input type="text" name="nomor_whatsapp_secondary_parent" class="form-control rounded-3"
                                    placeholder="081399998888">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Username Login <span
                                        class="text-muted fw-normal">(Opsional)</span></label>
                                <input type="text" name="username_secondary_parent" class="form-control rounded-3"
                                    placeholder="ayah.andi (Otomatis)">
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-semibold" style="font-size: 0.85rem;">Password Awal</label>
                                <input type="text" name="password_secondary_parent" class="form-control rounded-3"
                                    value="RacerWali2026!">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-3 px-3"
                            data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4"
                            style="background-color: var(--primary-blue);">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Logout -->
    <div class="modal fade" id="modalKonfirmasiLogout" tabindex="-1" aria-labelledby="modalKonfirmasiLogoutLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content rounded-4 border-0 shadow-lg text-center p-4">
                <div class="modal-body p-2">
                    <div class="mb-3 d-flex justify-content-center">
                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                            style="width: 70px; height: 70px; background-color: #fee2e2; color: #dc2626;">
                            <i class="bi bi-box-arrow-right fs-1"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold text-dark mb-2" id="modalKonfirmasiLogoutLabel">Konfirmasi Keluar</h5>
                    <p class="text-muted mb-4" style="font-size: 0.9rem; line-height: 1.5;">
                        Apakah Anda yakin ingin keluar dari akun ini? Sesi Anda akan diakhiri.
                    </p>
                    <div class="d-flex gap-2">
                        <button type="button"
                            class="btn btn-light border bg-white px-3 py-2 rounded-3 text-secondary fw-semibold w-50"
                            data-bs-dismiss="modal">
                            Batal
                        </button>
                        <form method="POST" action="{{ route('logout') }}" class="m-0 w-50">
                            @csrf
                            <button type="submit"
                                class="btn btn-confirm-logout px-3 py-2 rounded-3 fw-semibold w-100 shadow-sm">
                                Ya, Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Peringatan Sesi Berakhir (AFK) -->
    <div class="modal fade" id="modalSesiAfk" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="modalSesiAfkLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
            <div class="modal-content rounded-4 border-0 shadow-lg text-center p-4">
                <div class="modal-body p-2">
                    <div class="mb-3 d-flex justify-content-center">
                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                            style="width: 75px; height: 75px; background-color: #fff3cd; color: #ffc107;">
                            <i class="bi bi-clock-history fs-1 text-warning"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold text-dark mb-2" id="modalSesiAfkLabel">Sesi Telah Berakhir</h5>
                    <p class="text-muted mb-4" style="font-size: 0.92rem; line-height: 1.5;">
                        Anda tidak melakukan aktivitas selama <span class="fw-semibold text-danger">15 menit</span>.
                        Demi keamanan akun, sesi Anda telah dinonaktifkan secara otomatis.
                    </p>
                    <a href="{{ route('login') }}" class="btn btn-primary w-100 py-2 rounded-3 fw-semibold shadow-sm"
                        style="background-color: var(--primary-blue, #0d6efd);">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah / Edit Pengumuman Lembaga (B-23) -->
    <div class="modal fade" id="modalPengumumanAdmin" tabindex="-1" aria-labelledby="modalPengumumanAdminLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 p-3 shadow-lg">
                <div class="modal-header border-0 pb-1">
                    <div>
                        <h5 class="fw-bold text-dark mb-0" id="modalPengumumanAdminLabel">Buat Pengumuman Lembaga</h5>
                        <small class="text-muted">Atur isi, target audiens, tanggal tayang, dan status publikasi</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formPengumumanAdmin" action="{{ route('admin.pengumuman.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_method" id="pengumumanMethodInput" value="POST">
                    <div class="modal-body pt-2" style="font-size: 0.86rem;">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1">Judul Pengumuman <span class="text-danger">*</span></label>
                            <input type="text" name="judul" id="pengumumanJudulInput" class="form-control" maxlength="150" required
                                placeholder="Contoh: Libur Nasional & Penyesuaian Jadwal">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark mb-1">Kategori</label>
                                <input type="text" name="kategori" id="pengumumanKategoriInput" class="form-control" maxlength="50" value="Umum"
                                    placeholder="Umum / Akademik / PENTING">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark mb-1">Tanggal Tayang <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_tayang" id="pengumumanTanggalInput" class="form-control"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark mb-1">Target Audiens <span class="text-danger">*</span></label>
                                <select name="target_audiens" id="pengumumanAudiensInput" class="form-select" required>
                                    <option value="Semua">Semua</option>
                                    <option value="Orang_Tua">Orang Tua</option>
                                    <option value="Tutor">Tutor</option>
                                    <option value="Siswa">Siswa</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark mb-1">Status <span class="text-danger">*</span></label>
                                <select name="status" id="pengumumanStatusInput" class="form-select" required>
                                    <option value="Publikasi">Publikasi</option>
                                    <option value="Draft">Draft</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1">Isi Pengumuman <span class="text-danger">*</span></label>
                            <textarea name="konten" id="pengumumanKontenInput" rows="4" class="form-control" maxlength="5000" required
                                placeholder="Tuliskan informasi pengumuman secara jelas..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1">Gambar / Poster (Opsional)</label>
                            <input type="file" name="gambar" id="pengumumanGambarInput" class="form-control"
                                accept="image/jpeg,image/png,image/webp">
                            <small class="text-muted" style="font-size: 0.72rem;">Format JPG, PNG, atau WebP, maksimal 2 MB.</small>
                            <div id="pengumumanGambarPreviewWrap" class="mt-2 d-none">
                                <img id="pengumumanGambarPreview" src="" alt="Preview gambar pengumuman"
                                    class="rounded-3 border w-100" style="max-height: 150px; object-fit: cover;">
                            </div>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_penting" value="1" id="pengumumanPentingInput">
                            <label class="form-check-label text-dark fw-medium" for="pengumumanPentingInput">
                                Sematkan sebagai pengumuman penting (prioritas atas)
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Pengumuman</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Reschedule Kelas Pengganti (B-39) -->
    <div class="modal fade" id="modalRescheduleJadwal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg p-2">
                <div class="modal-header border-0 pb-1">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Reschedule Kelas Pengganti</h5>
                        <small class="text-muted" id="rescheduleJadwalSubtitle">Pindahkan jadwal tanpa memotong kuota ganda</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formRescheduleJadwal" action="#">
                    @csrf
                    <div class="modal-body pt-2" style="font-size: 0.85rem;">
                        <div id="alertBentrokRescheduleLive" class="alert alert-warning py-2 px-3 rounded-3 mb-3 d-none align-items-center gap-2" role="alert">
                            <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0"></i>
                            <div id="alertBentrokRescheduleLiveText"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1">Tanggal Pengganti <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_baru" id="rescheduleTanggalBaru" class="form-control rounded-3" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold text-dark mb-1">Jam Mulai Baru <span class="text-danger">*</span></label>
                                <input type="time" name="jam_mulai_baru" id="rescheduleJamMulaiBaru" class="form-control rounded-3" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold text-dark mb-1">Jam Selesai Baru <span class="text-danger">*</span></label>
                                <input type="time" name="jam_selesai_baru" id="rescheduleJamSelesaiBaru" class="form-control rounded-3" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label fw-semibold text-dark mb-1">Lokasi / Ruangan Baru</label>
                                <input type="text" name="lokasi_baru" id="rescheduleLokasiBaru" class="form-control rounded-3">
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-semibold text-dark mb-1">Moda</label>
                                <select name="moda_baru" id="rescheduleModaBaru" class="form-select rounded-3">
                                    <option value="Offline">Offline</option>
                                    <option value="Online">Online</option>
                                    <option value="Hybrid">Hybrid</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold text-dark mb-1">Alasan Reschedule <span class="text-danger">*</span></label>
                            <textarea name="alasan" id="rescheduleAlasanInput" rows="3" class="form-control rounded-3" required minlength="5" maxlength="500"
                                placeholder="Contoh: Tutor berhalangan hadir / permintaan orang tua"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Reschedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Koreksi (Override) Status Presensi Admin (B-24) -->
    <div class="modal fade" id="modalKoreksiPresensiAdmin" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg p-2">
                <div class="modal-header border-0 pb-1">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Koreksi Status Presensi</h5>
                        <small class="text-muted" id="koreksiPresensiSubtitle">Override status presensi &amp; selaraskan kuota paket otomatis</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formKoreksiPresensiAdmin" onsubmit="submitKoreksiPresensiAdmin(event)">
                    <div class="modal-body pt-2" style="font-size: 0.86rem;">
                        <input type="hidden" id="koreksiJadwalId">
                        <input type="hidden" id="koreksiSiswaId">
                        <div id="alertKoreksiPresensi" class="alert py-2 px-3 rounded-3 mb-3 d-none"></div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1">Status Presensi Saat Ini</label>
                            <div class="form-control bg-light text-muted" id="koreksiStatusLama">-</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1">Status Presensi Baru <span class="text-danger">*</span></label>
                            <select id="koreksiStatusBaru" class="form-select rounded-3" required>
                                <option value="Hadir">Hadir (Memotong 1 sesi)</option>
                                <option value="Izin">Izin (Tidak memotong sesi)</option>
                                <option value="Sakit">Sakit (Tidak memotong sesi)</option>
                                <option value="Hangus">Hangus (Memotong 1 sesi)</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold text-dark mb-1">Alasan Koreksi (Wajib) <span class="text-danger">*</span></label>
                            <textarea id="koreksiAlasanInput" rows="3" class="form-control rounded-3" required minlength="5" maxlength="500"
                                placeholder="Contoh: Salah pencatatan oleh tutor, siswa hadir tepat waktu."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold" id="btnSubmitKoreksiPresensi">Simpan Koreksi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle mobile sidebar
        const toggleBtn = document.getElementById('toggleSidebar');
        const sidebar = document.querySelector('.sidebar');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('show');
            });
        }

        function openModalPengumumanAdmin(item = null) {
            const form = document.getElementById('formPengumumanAdmin');
            const methodInput = document.getElementById('pengumumanMethodInput');
            const titleEl = document.getElementById('modalPengumumanAdminLabel');
            const judulInput = document.getElementById('pengumumanJudulInput');
            const kategoriInput = document.getElementById('pengumumanKategoriInput');
            const tanggalInput = document.getElementById('pengumumanTanggalInput');
            const audiensInput = document.getElementById('pengumumanAudiensInput');
            const statusInput = document.getElementById('pengumumanStatusInput');
            const kontenInput = document.getElementById('pengumumanKontenInput');
            const pentingInput = document.getElementById('pengumumanPentingInput');
            const gambarInput = document.getElementById('pengumumanGambarInput');
            const previewWrap = document.getElementById('pengumumanGambarPreviewWrap');
            const previewImg = document.getElementById('pengumumanGambarPreview');

            if (!form) return;
            if (gambarInput) gambarInput.value = '';

            if (item && item.id) {
                form.action = `/admin/pengumuman/${item.id}`;
                methodInput.value = 'PUT';
                titleEl.textContent = 'Edit Pengumuman Lembaga';
                judulInput.value = item.judul || '';
                kategoriInput.value = item.kategori || 'Umum';
                tanggalInput.value = item.tanggal_tayang || '{{ now()->format('Y-m-d') }}';
                audiensInput.value = item.target_audiens || 'Semua';
                statusInput.value = item.status || 'Publikasi';
                kontenInput.value = item.konten || '';
                pentingInput.checked = Boolean(item.is_penting);
                if (previewWrap && previewImg) {
                    if (item.gambar) {
                        previewImg.src = `/storage/${item.gambar}`;
                        previewWrap.classList.remove('d-none');
                    } else {
                        previewImg.src = '';
                        previewWrap.classList.add('d-none');
                    }
                }
            } else {
                form.action = '{{ route('admin.pengumuman.store') }}';
                methodInput.value = 'POST';
                titleEl.textContent = 'Buat Pengumuman Lembaga';
                judulInput.value = '';
                kategoriInput.value = 'Umum';
                tanggalInput.value = '{{ now()->format('Y-m-d') }}';
                audiensInput.value = 'Semua';
                statusInput.value = 'Publikasi';
                kontenInput.value = '';
                pentingInput.checked = false;
                if (previewWrap && previewImg) {
                    previewImg.src = '';
                    previewWrap.classList.add('d-none');
                }
            }

            const modalEl = document.getElementById('modalPengumumanAdmin');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        // Sinkronisasi otomatis Total Sesi & Kuota berdasarkan dropdown Paket Belajar (Bulanan = 4x, Semester = 12x)
        const selectPaketBelajar = document.getElementById('selectPaketBelajar');
        const inputTotalSesi = document.getElementById('inputTotalSesi');
        const infoKuotaAdminText = document.getElementById('infoKuotaAdminText');

        function updateKuotaAdmin() {
            if (!selectPaketBelajar || !inputTotalSesi) return;
            const selectedOption = selectPaketBelajar.options[selectPaketBelajar.selectedIndex];
            let sesi = 4;
            let labelTipe = 'Paket Bulanan';
            if (selectedOption) {
                sesi = selectedOption.getAttribute('data-sesi') || (selectedOption.value.includes('12') || selectedOption.value.toLowerCase().includes('semester') ? 12 : 4);
                labelTipe = (sesi == 12) ? 'Paket 1 Semester' : 'Paket Bulanan';
            }
            inputTotalSesi.value = sesi;
            if (infoKuotaAdminText) {
                infoKuotaAdminText.innerHTML = `Kuota dialokasikan otomatis: <strong>${sesi} sesi</strong> (${labelTipe}). Sesuai aturan paket belajar.`;
            }
        }

        if (selectPaketBelajar) {
            selectPaketBelajar.addEventListener('change', updateKuotaAdmin);
            updateKuotaAdmin();
        }

        // Otomatis isi Nama Panggilan dari kata pertama Nama Lengkap jika Nama Panggilan belum diubah manual
        const inputNamaLengkap = document.getElementById('inputNamaLengkapSiswa');
        const inputNamaPanggilan = document.getElementById('inputNamaPanggilanSiswa');
        if (inputNamaLengkap && inputNamaPanggilan) {
            let manualPanggilan = false;
            inputNamaPanggilan.addEventListener('input', () => {
                manualPanggilan = inputNamaPanggilan.value.trim() !== '';
            });
            inputNamaLengkap.addEventListener('input', () => {
                if (!manualPanggilan) {
                    const firstWord = inputNamaLengkap.value.trim().split(/\s+/)[0] || '';
                    inputNamaPanggilan.value = firstWord;
                }
            });
        }

        // Otomatis isi Nama Keluarga (berdasarkan nama anak) & Username Login (sesuai hubungan: ibu/ayah/wali.<nama_anak>)
        const inputNamaLengkapSiswa = document.getElementById('inputNamaLengkapSiswa');
        const inputNamaPanggilanSiswa = document.getElementById('inputNamaPanggilanSiswa');
        const selectHubunganWali = document.getElementById('selectHubunganWali');
        const inputNamaWali = document.getElementById('inputNamaWali');
        const inputUsernameWali = document.getElementById('inputUsernameWali');
        const inputNamaKeluarga = document.getElementById('inputNamaKeluarga');

        if (inputUsernameWali && inputNamaKeluarga) {
            let manualUsername = false;
            let manualKeluarga = false;

            inputUsernameWali.addEventListener('input', () => {
                manualUsername = inputUsernameWali.value.trim() !== '';
            });

            inputNamaKeluarga.addEventListener('input', () => {
                manualKeluarga = inputNamaKeluarga.value.trim() !== '';
            });

            function getNamaTargetDanSlug() {
                const panggilan = inputNamaPanggilanSiswa ? inputNamaPanggilanSiswa.value.trim() : '';
                if (panggilan) {
                    const slug = panggilan.toLowerCase().replace(/[^a-z0-9]/g, '');
                    return { name: panggilan, slug: slug };
                }

                const lengkap = inputNamaLengkapSiswa ? inputNamaLengkapSiswa.value.trim() : '';
                if (lengkap) {
                    const firstWord = lengkap.split(/\s+/)[0];
                    const slug = firstWord.toLowerCase().replace(/[^a-z0-9]/g, '');
                    return { name: firstWord, slug: slug };
                }

                // Fallback jika nama anak belum diisi tapi nama wali diisi
                const rawWali = inputNamaWali ? inputNamaWali.value.trim() : '';
                if (rawWali) {
                    const cleaned = rawWali.replace(/^(wali\s*:\s*|bpk\.?\s*|ibu\s*|pak\s*|ayah\s*|bunda\s*|mama\s*|papa\s*)/i, '').trim() || rawWali;
                    const firstWord = cleaned.split(/\s+/)[0] || '';
                    const slug = firstWord.toLowerCase().replace(/[^a-z0-9]/g, '');
                    return { name: cleaned, slug: slug };
                }

                return { name: '', slug: '' };
            }

            function syncKeluargaAndUsername() {
                const target = getNamaTargetDanSlug();
                const hubungan = selectHubunganWali ? selectHubunganWali.value.trim().toLowerCase() : 'ibu';
                const prefix = (hubungan === 'ayah' || hubungan === 'wali') ? hubungan : 'ibu';

                if (!manualUsername) {
                    if (target.slug) {
                        inputUsernameWali.value = prefix + '.' + target.slug;
                    } else {
                        inputUsernameWali.value = '';
                    }
                }

                if (!manualKeluarga) {
                    if (target.name) {
                        inputNamaKeluarga.value = 'Keluarga ' + target.name;
                    } else {
                        inputNamaKeluarga.value = '';
                    }
                }
            }

            if (inputNamaLengkapSiswa) inputNamaLengkapSiswa.addEventListener('input', syncKeluargaAndUsername);
            if (inputNamaPanggilanSiswa) inputNamaPanggilanSiswa.addEventListener('input', syncKeluargaAndUsername);
            if (selectHubunganWali) selectHubunganWali.addEventListener('change', syncKeluargaAndUsername);
            if (inputNamaWali) inputNamaWali.addEventListener('input', syncKeluargaAndUsername);
        }

        // Buka modal otomatis jika terdapat hash #modalAkunKeluarga di URL
        if (window.location.hash === '#modalAkunKeluarga') {
            const modalKeluargaEl = document.getElementById('modalAkunKeluarga');
            if (modalKeluargaEl && window.bootstrap) {
                new bootstrap.Modal(modalKeluargaEl).show();
            }
        }

        let activeRescheduleJadwalId = null;
        let activeRescheduleTutor = '';

        function openModalRescheduleAdmin(id, kelas, tutor, tanggal, jamMulai, jamSelesai, lokasi, moda) {
            activeRescheduleJadwalId = id;
            activeRescheduleTutor = tutor || '';

            const form = document.getElementById('formRescheduleJadwal');
            const sub = document.getElementById('rescheduleJadwalSubtitle');
            const tgl = document.getElementById('rescheduleTanggalBaru');
            const mulai = document.getElementById('rescheduleJamMulaiBaru');
            const selesai = document.getElementById('rescheduleJamSelesaiBaru');
            const lok = document.getElementById('rescheduleLokasiBaru');
            const md = document.getElementById('rescheduleModaBaru');
            const alasan = document.getElementById('rescheduleAlasanInput');
            const alertLive = document.getElementById('alertBentrokRescheduleLive');

            if (form) form.action = `/jadwal/${id}/reschedule`;
            if (sub) sub.textContent = `${kelas} • Tutor: ${tutor || '-'} (ID #${id})`;
            if (tgl) tgl.value = tanggal || '';
            if (mulai) mulai.value = jamMulai || '09:00';
            if (selesai) selesai.value = jamSelesai || '10:30';
            if (lok) lok.value = lokasi || '';
            if (md) md.value = moda || 'Offline';
            if (alasan) alasan.value = '';
            if (alertLive) {
                alertLive.classList.add('d-none');
                alertLive.classList.remove('d-flex');
            }

            const modalEl = document.getElementById('modalRescheduleJadwal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        // B-39: Live cek bentrok pada modal Reschedule
        (function initCekBentrokRescheduleLive() {
            const tgl = document.getElementById('rescheduleTanggalBaru');
            const mulai = document.getElementById('rescheduleJamMulaiBaru');
            const selesai = document.getElementById('rescheduleJamSelesaiBaru');
            const lok = document.getElementById('rescheduleLokasiBaru');
            const md = document.getElementById('rescheduleModaBaru');
            const alertLive = document.getElementById('alertBentrokRescheduleLive');
            const alertText = document.getElementById('alertBentrokRescheduleLiveText');

            if (!tgl || !mulai || !selesai || !alertLive || !alertText) return;

            async function cek() {
                if (!activeRescheduleJadwalId || !tgl.value || !mulai.value || !selesai.value) return;
                try {
                    const res = await fetch('/api/admin/jadwal/cek-bentrok', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            tutor_pengampu: activeRescheduleTutor,
                            lokasi: lok ? lok.value.trim() : '',
                            moda: md ? md.value : 'Offline',
                            tanggal: tgl.value,
                            jam_mulai: mulai.value,
                            jam_selesai: selesai.value,
                            exclude_jadwal_id: activeRescheduleJadwalId,
                        }),
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.bentrok && Array.isArray(data.warnings) && data.warnings.length > 0) {
                        alertText.innerHTML = data.warnings.map((w) => escapeHtml(w.message)).join('<br>');
                        alertLive.classList.remove('d-none');
                        alertLive.classList.add('d-flex');
                    } else {
                        alertLive.classList.add('d-none');
                        alertLive.classList.remove('d-flex');
                    }
                } catch (err) {}
            }

            [tgl, mulai, selesai, lok, md].forEach((el) => {
                if (el) el.addEventListener('change', cek);
            });
        })();

        // B-12: Deteksi bentrok jadwal Tutor & Ruangan secara live di modal Buat Jadwal
        (function initCekBentrokJadwalLive() {
            const modalEl = document.getElementById('modalBuatJadwal');
            if (!modalEl) return;

            const tutorSel = modalEl.querySelector('[name="tutor_pengampu"]');
            const lokasiInput = modalEl.querySelector('[name="lokasi"]');
            const modaSel = modalEl.querySelector('[name="moda"]');
            const tglInput = modalEl.querySelector('[name="tanggal"]');
            const mulaiInput = modalEl.querySelector('[name="jam_mulai"]');
            const selesaiInput = modalEl.querySelector('[name="jam_selesai"]');
            const alertLive = document.getElementById('alertBentrokJadwalLive');
            const alertText = document.getElementById('alertBentrokJadwalLiveText');

            if (!tutorSel || !tglInput || !mulaiInput || !selesaiInput || !alertLive || !alertText) return;

            async function cekBentrok() {
                const tutor = tutorSel.value;
                const lokasi = lokasiInput ? lokasiInput.value.trim() : '';
                const moda = modaSel ? modaSel.value : 'Offline';
                const tanggal = tglInput.value;
                const jamMulai = mulaiInput.value;
                const jamSelesai = selesaiInput.value;

                if ((!tutor && !lokasi) || !tanggal || !jamMulai || !jamSelesai) {
                    alertLive.classList.add('d-none');
                    alertLive.classList.remove('d-flex');
                    return;
                }

                try {
                    const res = await fetch('/api/admin/jadwal/cek-bentrok', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            tutor_pengampu: tutor,
                            lokasi: lokasi,
                            moda: moda,
                            tanggal: tanggal,
                            jam_mulai: jamMulai,
                            jam_selesai: jamSelesai,
                        }),
                    });

                    if (!res.ok) return;
                    const data = await res.json();

                    if (data.bentrok && Array.isArray(data.warnings) && data.warnings.length > 0) {
                        alertText.innerHTML = data.warnings.map((w) => escapeHtml(w.message)).join('<br>');
                        alertLive.classList.remove('d-none');
                        alertLive.classList.add('d-flex');
                    } else {
                        alertLive.classList.add('d-none');
                        alertLive.classList.remove('d-flex');
                    }
                } catch (err) {
                    // Biarkan validasi server menangani jika request gagal
                }
            }

            [tutorSel, lokasiInput, modaSel, tglInput, mulaiInput, selesaiInput].forEach((el) => {
                if (el) {
                    el.addEventListener('change', cekBentrok);
                    if (el.tagName === 'INPUT' && el.type === 'text') {
                        el.addEventListener('blur', cekBentrok);
                    }
                }
            });
        })();

        function openModalKoreksiPresensi(jadwalId, idSiswa, namaSiswa, statusLama) {
            document.getElementById('koreksiJadwalId').value = jadwalId;
            document.getElementById('koreksiSiswaId').value = idSiswa;
            document.getElementById('koreksiPresensiSubtitle').textContent = `${namaSiswa} • Jadwal #${jadwalId}`;
            document.getElementById('koreksiStatusLama').textContent = statusLama || 'Terdaftar';
            document.getElementById('koreksiAlasanInput').value = '';
            const alertEl = document.getElementById('alertKoreksiPresensi');
            if (alertEl) {
                alertEl.classList.add('d-none');
                alertEl.textContent = '';
            }
            const selectEl = document.getElementById('koreksiStatusBaru');
            if (selectEl && ['Hadir', 'Izin', 'Sakit', 'Hangus'].includes(statusLama)) {
                selectEl.value = statusLama;
            }

            const modalEl = document.getElementById('modalKoreksiPresensiAdmin');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        async function submitKoreksiPresensiAdmin(event) {
            event.preventDefault();
            const jadwalId = document.getElementById('koreksiJadwalId').value;
            const idSiswa = document.getElementById('koreksiSiswaId').value;
            const statusBaru = document.getElementById('koreksiStatusBaru').value;
            const alasan = document.getElementById('koreksiAlasanInput').value.trim();
            const alertEl = document.getElementById('alertKoreksiPresensi');
            const btn = document.getElementById('btnSubmitKoreksiPresensi');

            btn.disabled = true;
            try {
                const res = await fetch(`/api/admin/jadwal/${jadwalId}/peserta/${idSiswa}/koreksi-presensi`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        status_kehadiran: statusBaru,
                        alasan: alasan,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    alertEl.className = 'alert alert-danger py-2 px-3 rounded-3 mb-3';
                    alertEl.textContent = data.message || 'Gagal mengoreksi presensi.';
                    return;
                }

                const modalEl = document.getElementById('modalKoreksiPresensiAdmin');
                if (modalEl && window.bootstrap) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }

                const mainAlert = document.getElementById('alertPesertaMsgAdmin');
                if (mainAlert) {
                    mainAlert.className = 'alert alert-success py-2 px-3 rounded-3 mt-2';
                    mainAlert.style.display = 'block';
                    mainAlert.textContent = data.message || 'Status presensi berhasil dikoreksi.';
                }

                await loadPesertaListAdmin(jadwalId);
            } catch (err) {
                alertEl.className = 'alert alert-danger py-2 px-3 rounded-3 mb-3';
                alertEl.textContent = 'Terjadi kesalahan jaringan saat menyimpan koreksi.';
            } finally {
                btn.disabled = false;
            }
        }

        // ================= DETAIL JADWAL & PEMILIHAN PESERTA SISWA (ADMIN) =================
        let activeAdminJadwalId = null;
        let activeAdminProgram = null;

        async function openPesertaModalAdmin(jadwalId, namaKelas, program, tutor, lokasi, tanggal, waktu, moda, status) {
            activeAdminJadwalId = jadwalId;
            activeAdminProgram = program;

            const currentInput = document.getElementById('currentJadwalIdAdmin');
            if (currentInput) currentInput.value = jadwalId;

            const subtitle = document.getElementById('pesertaJadwalAdminSubtitle');
            if (subtitle) subtitle.textContent = `${namaKelas} • Program: ${program || 'Semua Program'}`;

            // Isi rincian detail jadwal
            if (document.getElementById('adminDetailKelasNama')) document.getElementById('adminDetailKelasNama').textContent = namaKelas || '-';
            if (document.getElementById('adminDetailProgram')) document.getElementById('adminDetailProgram').textContent = program || '-';
            if (document.getElementById('adminDetailModa')) document.getElementById('adminDetailModa').textContent = moda || 'Offline';
            if (document.getElementById('adminDetailStatus')) document.getElementById('adminDetailStatus').textContent = status || 'Terjadwal';
            if (document.getElementById('adminDetailTanggal')) document.getElementById('adminDetailTanggal').textContent = tanggal || '-';
            if (document.getElementById('adminDetailWaktu')) document.getElementById('adminDetailWaktu').textContent = waktu || '-';
            if (document.getElementById('adminDetailLokasi')) document.getElementById('adminDetailLokasi').textContent = lokasi || '-';
            if (document.getElementById('adminDetailTutor')) document.getElementById('adminDetailTutor').textContent = tutor || '-';

            const alertBox = document.getElementById('alertPesertaMsgAdmin');
            if (alertBox) alertBox.style.display = 'none';

            const modalEl = document.getElementById('modalPesertaJadwalAdmin');
            if (modalEl && window.bootstrap) {
                const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.show();
            }

            await Promise.all([
                loadPesertaListAdmin(jadwalId),
                loadEligibleStudentsAdmin(jadwalId, program)
            ]);
        }

        // Helper Sanitasi XSS: Escape karakter berbahaya menjadi entitas teks HTML
        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        async function loadPesertaListAdmin(jadwalId) {
            const tbody = document.getElementById('tbodyPesertaJadwalAdmin');
            const totalCount = document.getElementById('totalPesertaCountAdmin');
            if (!tbody) return;
            tbody.innerHTML = `<tr><td colspan="5" class="text-center py-3 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Memuat peserta...</td></tr>`;

            try {
                const res = await fetch(`/api/admin/jadwal/${jadwalId}/peserta`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success && data.data) {
                    if (totalCount) totalCount.textContent = data.data.length;
                    if (data.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted"><i class="bi bi-people fs-4 d-block mb-1"></i>Belum ada peserta yang didaftarkan ke jadwal ini.</td></tr>`;
                        return;
                    }

                    tbody.innerHTML = data.data.map(p => {
                        const siswa = p.siswa || {};
                        const paket = p.paket_siswa || {};
                        const sisa = paket.total_sesi ? (paket.total_sesi - paket.sesi_terpakai) : (siswa.total_sesi - siswa.sesi_terpakai);
                        const safeNama = escapeHtml(siswa.nama_lengkap || siswa.nama || 'Siswa');
                        const safeNisn = escapeHtml(siswa.nisn || '-');
                        const safeProgram = escapeHtml(paket.program || siswa.program || '-');
                        const safePaket = escapeHtml(paket.paket_belajar || siswa.paket_belajar || '-');
                        const safeStatus = escapeHtml(p.status_kehadiran || 'Terdaftar');
                        return `
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark">${safeNama}</div>
                                    <small class="text-muted">NISN: ${safeNisn}</small>
                                </td>
                                <td>
                                    <div>${safeProgram}</div>
                                    <small class="text-muted">${safePaket}</small>
                                </td>
                                <td>
                                    <span class="badge ${sisa > 2 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'}">
                                        ${sisa} Sesi Tersisa
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary">${safeStatus}</span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-warning text-dark rounded-3 px-2 py-1 me-1"
                                        onclick="openModalKoreksiPresensi(${jadwalId}, ${p.id_siswa}, '${safeNama.replace(/'/g, "\\'")}', '${safeStatus.replace(/'/g, "\\'")}')"
                                        title="Koreksi / Override Status Presensi">
                                        <i class="bi bi-pencil-square me-1"></i>Koreksi
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3 px-2 py-1" onclick="hapusPesertaAdmin(${jadwalId}, ${p.id_siswa})" title="Hapus dari jadwal">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join('');
                }
            } catch (e) {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center py-3 text-danger">Gagal memuat peserta jadwal.</td></tr>`;
            }
        }

        async function loadEligibleStudentsAdmin(jadwalId, program) {
            const select = document.getElementById('selectPilihPesertaAdmin');
            if (!select) return;
            select.innerHTML = `<option value="">-- Memuat siswa yang memenuhi syarat... --</option>`;

            try {
                const queryUrl = `/api/admin/siswa/pilih-peserta?program=${encodeURIComponent(program || '')}&id_jadwal=${jadwalId}&hanya_sisa_sesi=1`;
                const res = await fetch(queryUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                const json = await res.json();

                if (json.success && Array.isArray(json.data)) {
                    const available = json.data.filter(s => !s.sudah_terdaftar);
                    if (available.length === 0) {
                        select.innerHTML = `<option value="">-- Tidak ada siswa yang sesuai program / kuota habis --</option>`;
                        return;
                    }

                    select.innerHTML = `<option value="">-- Pilih Siswa (${available.length} siswa memenuhi syarat) --</option>` +
                        available.map(s => `
                            <option value="${s.id_siswa}">
                                ${escapeHtml(s.nama)} (${escapeHtml(s.program)} • Sisa ${s.sisa_sesi} sesi)
                            </option>
                        `).join('');
                }
            } catch (e) {
                select.innerHTML = `<option value="">Gagal memuat data siswa</option>`;
            }
        }

        async function submitTambahPesertaAdmin(event) {
            event.preventDefault();
            const jadwalId = document.getElementById('currentJadwalIdAdmin').value;
            const selectEl = document.getElementById('selectPilihPesertaAdmin');
            const siswaId = selectEl ? selectEl.value : '';
            const alertBox = document.getElementById('alertPesertaMsgAdmin');
            const btnSubmit = document.getElementById('btnSubmitPesertaAdmin');

            if (!siswaId) {
                if (alertBox) {
                    alertBox.className = 'mt-2 alert alert-warning p-2 rounded-3 text-small';
                    alertBox.textContent = 'Silakan pilih siswa terlebih dahulu.';
                    alertBox.style.display = 'block';
                }
                return;
            }

            if (btnSubmit) btnSubmit.disabled = true;
            if (alertBox) alertBox.style.display = 'none';

            try {
                const res = await fetch(`/api/admin/jadwal/${jadwalId}/peserta`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ id_siswa: siswaId })
                });
                const data = await res.json();
                if (btnSubmit) btnSubmit.disabled = false;

                if (res.ok && data.success) {
                    if (alertBox) {
                        alertBox.className = 'mt-2 alert alert-success p-2 rounded-3 text-small';
                        alertBox.textContent = data.message || 'Peserta berhasil didaftarkan.';
                        alertBox.style.display = 'block';
                    }
                    await loadPesertaListAdmin(jadwalId);
                    await loadEligibleStudentsAdmin(jadwalId, activeAdminProgram);
                } else {
                    if (alertBox) {
                        alertBox.className = 'mt-2 alert alert-danger p-2 rounded-3 text-small';
                        alertBox.textContent = (data.errors && data.errors.id_siswa ? data.errors.id_siswa[0] : (data.message || 'Gagal menambahkan peserta.'));
                        alertBox.style.display = 'block';
                    }
                }
            } catch (e) {
                if (btnSubmit) btnSubmit.disabled = false;
                if (alertBox) {
                    alertBox.className = 'mt-2 alert alert-danger p-2 rounded-3 text-small';
                    alertBox.textContent = 'Terjadi kesalahan sistem saat menghubungi server.';
                    alertBox.style.display = 'block';
                }
            }
        }

        async function hapusPesertaAdmin(jadwalId, siswaId) {
            if (!confirm('Apakah Anda yakin ingin menghapus peserta ini dari sesi kelas?')) {
                return;
            }

            try {
                const res = await fetch(`/api/admin/jadwal/${jadwalId}/peserta/${siswaId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await res.json();
                if (data.success) {
                    await loadPesertaListAdmin(jadwalId);
                    await loadEligibleStudentsAdmin(jadwalId, activeAdminProgram);
                } else {
                    alert(data.message || 'Gagal menghapus peserta.');
                }
            } catch (e) {
                alert('Gagal menghubungi server.');
            }
        }

        // Auto-logout otomatis jika AFK (tidak ada aktivitas) selama 15 menit
        let timerAfk;
        const durasiAfk = 15 * 60 * 1000; // 15 menit = 900.000 milidetik
        const aktifitasEvents = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];

        function resetTimerAfk() {
            clearTimeout(timerAfk);
            timerAfk = setTimeout(handleAfkTimeout, durasiAfk);
        }

        function handleAfkTimeout() {
            // Hentikan pemantauan event aktivitas setelah timeout terjadi
            aktifitasEvents.forEach(event => {
                window.removeEventListener(event, resetTimerAfk);
            });

            // Tampilkan Modal Bootstrap elegan di tengah layar (bukan alert bawaan browser)
            const modalEl = document.getElementById('modalSesiAfk');
            if (modalEl && window.bootstrap) {
                const modalInstance = new bootstrap.Modal(modalEl);
                modalInstance.show();
            }

            // Invalidate sesi di server secara otomatis di background
            fetch("{{ route('logout') }}", {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).catch(() => { });
        }

        // Pantau seluruh interaksi pengguna di halaman admin
        aktifitasEvents.forEach(event => {
            window.addEventListener(event, resetTimerAfk, { passive: true });
        });

        // Mulai timer AFK saat halaman pertama kali dimuat
        resetTimerAfk();

        // Anti-Back-Button: Cegah tombol Back browser menampilkan halaman dari cache setelah logout
        window.addEventListener('pageshow', function (event) {
            if (event.persisted || (window.performance && window.performance.getEntriesByType && window.performance.getEntriesByType('navigation')[0] && window.performance.getEntriesByType('navigation')[0].type === 'back_forward')) {
                window.location.reload();
            }
        });

        function openModalAktivasiPaketAdmin(idSiswa, program) {
            const selSiswa = document.getElementById('aktIdSiswa');
            const selProg = document.getElementById('aktProgram');
            if (selSiswa && idSiswa) selSiswa.value = String(idSiswa);
            if (selProg && program) {
                for (const opt of selProg.options) {
                    if (opt.value.toLowerCase() === String(program).toLowerCase()) {
                        selProg.value = opt.value;
                        break;
                    }
                }
            }
            const modalEl = document.getElementById('modalAktivasiPaketAdmin');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.bootstrap && bootstrap.Dropdown) {
                document.querySelectorAll('.dropdown-table-fixed').forEach(function (el) {
                    new bootstrap.Dropdown(el, {
                        popperConfig: {
                            strategy: 'fixed'
                        }
                    });
                });
            }
        });

        function openModalEditKontakAdmin(idKeluarga, namaKeluarga, wa, alamat) {
            const form = document.getElementById('formEditKontakAdmin');
            if (form) form.action = '/admin/keluarga/' + idKeluarga + '/update-kontak-domisili';
            const n = document.getElementById('editKontakNamaKeluarga');
            const w = document.getElementById('editKontakWa');
            const a = document.getElementById('editKontakAlamat');
            if (n) n.value = namaKeluarga || '';
            if (w) w.value = wa || '';
            if (a) a.value = alamat || '';
            const modalEl = document.getElementById('modalEditKontakAdmin');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        }

        // ================= SINGLE-PAGE SCROLLSPY & LIVE DIREKTORI FILTER =================
        (function () {
            const navLinks = Array.from(document.querySelectorAll('#adminSidebarNav .nav-link-custom[data-section]'));
            const sections = navLinks
                .map(link => document.getElementById(link.getAttribute('data-section')))
                .filter(Boolean);

            function setActiveNav(sectionId) {
                navLinks.forEach(link => {
                    link.classList.toggle('active', link.getAttribute('data-section') === sectionId);
                });
            }

            navLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    const targetId = this.getAttribute('data-section');
                    const targetEl = document.getElementById(targetId);
                    if (!targetEl) return;

                    e.preventDefault();
                    setActiveNav(targetId);
                    targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    if (history.replaceState) {
                        history.replaceState(null, '', '#' + targetId);
                    }
                    const sidebarEl = document.querySelector('.sidebar');
                    if (sidebarEl && sidebarEl.classList.contains('show')) {
                        sidebarEl.classList.remove('show');
                    }
                });
            });

            if ('IntersectionObserver' in window && sections.length > 0) {
                const observer = new IntersectionObserver(entries => {
                    const visible = entries
                        .filter(entry => entry.isIntersecting)
                        .sort((a, b) => b.intersectionRatio - a.intersectionRatio);
                    if (visible.length > 0) {
                        setActiveNav(visible[0].target.id);
                    }
                }, { rootMargin: '-20% 0px -65% 0px', threshold: [0.05, 0.2, 0.5] });

                sections.forEach(sec => observer.observe(sec));
            }

            // Helper pagination per tabel (client-side, sinkron dengan search & filter)
            function buildPageNumbers(current, total) {
                if (total <= 7) {
                    return Array.from({ length: total }, (_, i) => i + 1);
                }
                const pages = [1];
                if (current > 3) pages.push('...');
                const start = Math.max(2, current - 1);
                const end = Math.min(total - 1, current + 1);
                for (let i = start; i <= end; i++) pages.push(i);
                if (current < total - 2) pages.push('...');
                pages.push(total);
                return pages;
            }

            function createTablePaginator(table, options) {
                const tbody = table ? table.querySelector('tbody') : null;
                if (!tbody) return { refresh() {} };

                const dataRows = Array.from(tbody.querySelectorAll('tr')).filter(tr => {
                    if (tr.classList.contains('global-search-empty')) return false;
                    if (options.rowSelector && !tr.matches(options.rowSelector)) return false;
                    return !tr.querySelector('td[colspan]');
                });

                const state = {
                    page: 1,
                    pageSize: parseInt(table.getAttribute('data-page-size') || '10', 10),
                    label: table.getAttribute('data-page-label') || 'data',
                };

                const wrapper = table.closest('.table-responsive') || table;
                const pager = document.createElement('div');
                pager.className = 'table-pager d-none';
                pager.innerHTML = `
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <span class="pager-info">Menampilkan 0 data</span>
                        <label class="d-inline-flex align-items-center gap-1 mb-0 text-muted">
                            <span>Tampilkan</span>
                            <select class="table-pager-select pager-size">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                            <span>/ hal</span>
                        </label>
                    </div>
                    <div class="d-flex align-items-center gap-1 pager-buttons"></div>
                `;
                wrapper.insertAdjacentElement('afterend', pager);

                const infoEl = pager.querySelector('.pager-info');
                const sizeEl = pager.querySelector('.pager-size');
                const btnsEl = pager.querySelector('.pager-buttons');
                if (sizeEl) {
                    const hasOpt = Array.from(sizeEl.options).some(o => Number(o.value) === state.pageSize);
                    if (!hasOpt) {
                        const opt = document.createElement('option');
                        opt.value = String(state.pageSize);
                        opt.textContent = String(state.pageSize);
                        sizeEl.appendChild(opt);
                    }
                    sizeEl.value = String(state.pageSize);
                    sizeEl.addEventListener('change', function () {
                        state.pageSize = parseInt(this.value, 10) || 10;
                        state.page = 1;
                        render(false);
                    });
                }

                function render(resetPage) {
                    if (resetPage) state.page = 1;

                    if (dataRows.length === 0) {
                        pager.classList.add('d-none');
                        if (typeof options.onUpdate === 'function') options.onUpdate(0, 0, '');
                        return;
                    }

                    const query = typeof options.getQuery === 'function' ? options.getQuery() : '';
                    const matched = dataRows.filter(tr => options.matchRow(tr, query));
                    const totalMatched = matched.length;
                    const totalPages = Math.max(1, Math.ceil(totalMatched / state.pageSize));
                    if (state.page > totalPages) state.page = totalPages;
                    if (state.page < 1) state.page = 1;

                    const startIdx = (state.page - 1) * state.pageSize;
                    const endIdx = Math.min(startIdx + state.pageSize, totalMatched);
                    const pageSet = new Set(matched.slice(startIdx, endIdx));

                    dataRows.forEach(tr => {
                        tr.classList.toggle('d-none', !pageSet.has(tr));
                    });

                    // Baris kosong saat pencarian/filter tidak menemukan hasil
                    let emptyMsg = options.emptyRow || tbody.querySelector('tr.global-search-empty');
                    if (totalMatched === 0) {
                        if (!emptyMsg) {
                            const colCount = table.querySelectorAll('thead th').length || 1;
                            emptyMsg = document.createElement('tr');
                            emptyMsg.className = 'global-search-empty';
                            emptyMsg.innerHTML = `<td colspan="${colCount}" class="text-center text-muted py-4">Tidak ada data yang cocok dengan pencarian.</td>`;
                            tbody.appendChild(emptyMsg);
                        }
                        emptyMsg.classList.remove('d-none');
                    } else if (emptyMsg) {
                        emptyMsg.classList.add('d-none');
                    }

                    // Update info & tombol halaman
                    pager.classList.remove('d-none');
                    if (infoEl) {
                        infoEl.textContent = totalMatched === 0
                            ? `Menampilkan 0 dari ${dataRows.length} ${state.label}`
                            : `Menampilkan ${startIdx + 1}–${endIdx} dari ${totalMatched} ${state.label}`;
                    }

                    if (btnsEl) {
                        btnsEl.innerHTML = '';
                        const addBtn = (label, targetPage, disabled, active) => {
                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'table-pager-btn' + (active ? ' active' : '');
                            btn.textContent = label;
                            btn.disabled = !!disabled;
                            if (!disabled && !active && typeof targetPage === 'number') {
                                btn.addEventListener('click', function () {
                                    state.page = targetPage;
                                    render(false);
                                });
                            }
                            btnsEl.appendChild(btn);
                        };

                        addBtn('‹', state.page - 1, state.page <= 1 || totalMatched === 0, false);
                        buildPageNumbers(state.page, totalPages).forEach(num => {
                            if (num === '...') {
                                const span = document.createElement('span');
                                span.className = 'px-1 text-muted';
                                span.textContent = '…';
                                btnsEl.appendChild(span);
                            } else {
                                addBtn(String(num), num, totalMatched === 0, num === state.page);
                            }
                        });
                        addBtn('›', state.page + 1, state.page >= totalPages || totalMatched === 0, false);
                    }

                    if (typeof options.onUpdate === 'function') options.onUpdate(totalMatched, dataRows.length, query);
                }

                render(false);
                return { refresh: render };
            }

            // Live search, filter & pagination untuk section Direktori Siswa (tanpa reload)
            const qInput = document.getElementById('dirSearchInput');
            const jSelect = document.getElementById('dirFilterJenjang');
            const pSelect = document.getElementById('dirFilterProgram');
            const sSelect = document.getElementById('dirFilterStatus');
            const resetBtn = document.getElementById('dirResetBtn');
            const countBadge = document.getElementById('direktoriCountBadge');
            const emptyRow = document.getElementById('direktoriEmptyRow');
            const direktoriTable = document.getElementById('direktoriSiswaTable');

            const direktoriPager = createTablePaginator(direktoriTable, {
                rowSelector: 'tr.direktori-row',
                emptyRow: emptyRow,
                getQuery: () => (qInput ? qInput.value : '').trim().toLowerCase(),
                matchRow: (row, q) => {
                    const j = (jSelect ? jSelect.value : '').trim().toLowerCase();
                    const p = (pSelect ? pSelect.value : '').trim().toLowerCase();
                    const s = (sSelect ? sSelect.value : '').trim().toLowerCase();
                    const matchQ = !q || (row.dataset.search || '').includes(q);
                    const matchJ = !j || (row.dataset.jenjang || '') === j;
                    const matchP = !p || (row.dataset.program || '').includes(p);
                    const matchS = !s || (row.dataset.status || '') === s;
                    return matchQ && matchJ && matchP && matchS;
                },
                onUpdate: (totalMatched) => {
                    if (countBadge) countBadge.textContent = totalMatched + ' siswa';
                },
            });

            function applyDirektoriFilter() {
                direktoriPager.refresh(true);
            }

            [qInput, jSelect, pSelect, sSelect].forEach(el => {
                if (!el) return;
                el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applyDirektoriFilter);
            });

            if (resetBtn) {
                resetBtn.addEventListener('click', function () {
                    if (qInput) qInput.value = '';
                    if (jSelect) jSelect.value = '';
                    if (pSelect) pSelect.value = '';
                    if (sSelect) sSelect.value = '';
                    applyDirektoriFilter();
                });
            }

            // Sinkronkan tinggi sticky topbar & KPI bar secara dinamis
            const topbarEl = document.querySelector('.top-navbar');
            const kpiBarEl = document.querySelector('.kpi-sticky-bar');
            function syncStickyOffsets() {
                if (topbarEl) {
                    document.documentElement.style.setProperty('--topbar-height', Math.ceil(topbarEl.getBoundingClientRect().height) + 'px');
                }
                if (kpiBarEl) {
                    document.documentElement.style.setProperty('--kpi-bar-height', Math.ceil(kpiBarEl.getBoundingClientRect().height) + 'px');
                }
            }
            syncStickyOffsets();
            window.addEventListener('resize', syncStickyOffsets);
            if ('ResizeObserver' in window) {
                const ro = new ResizeObserver(syncStickyOffsets);
                if (topbarEl) ro.observe(topbarEl);
                if (kpiBarEl) ro.observe(kpiBarEl);
            }

            // Global live search & pagination di header sticky (semua tabel langsung tersaring tanpa reload)
            const globalForm = document.getElementById('globalSearchForm');
            const globalInput = document.getElementById('globalSearchInput');
            const globalClear = document.getElementById('globalSearchClear');
            const globalShortcut = document.getElementById('globalSearchShortcut');
            const otherPagers = Array.from(document.querySelectorAll('table.table-custom'))
                .filter(t => t.id !== 'direktoriSiswaTable')
                .map(table => createTablePaginator(table, {
                    getQuery: () => (globalInput ? globalInput.value : '').trim().toLowerCase(),
                    matchRow: (tr, q) => !q || (tr.textContent || '').toLowerCase().includes(q),
                }));

            function updateSearchControls() {
                const hasVal = !!(globalInput && globalInput.value.trim().length > 0);
                if (globalClear) globalClear.classList.toggle('d-none', !hasVal);
                if (globalShortcut) globalShortcut.classList.toggle('d-none', hasVal);
            }

            function applyGlobalSearch() {
                updateSearchControls();

                // Sinkronkan ke live search + pagination Direktori Siswa
                if (qInput && qInput.value !== (globalInput ? globalInput.value : '')) {
                    qInput.value = globalInput ? globalInput.value : '';
                    direktoriPager.refresh(true);
                }

                // Filter + reset halaman ke 1 di semua tabel operasional lainnya
                otherPagers.forEach(p => p.refresh(true));
            }

            if (globalInput) {
                globalInput.addEventListener('input', applyGlobalSearch);
                if (globalInput.value.trim() !== '') {
                    applyGlobalSearch();
                } else {
                    updateSearchControls();
                }
            }

            if (globalForm) {
                globalForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    applyGlobalSearch();
                    if (globalInput) globalInput.blur();
                });
            }

            if (globalClear) {
                globalClear.addEventListener('click', function () {
                    const hasServerQ = new URLSearchParams(window.location.search).has('q');
                    if (hasServerQ) {
                        window.location.href = '{{ route('admin') }}';
                        return;
                    }
                    if (globalInput) {
                        globalInput.value = '';
                        globalInput.focus();
                    }
                    applyGlobalSearch();
                });
            }

            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (globalInput) {
                        globalInput.focus();
                        globalInput.select();
                    }
                } else if (e.key === 'Escape' && document.activeElement === globalInput) {
                    if (globalInput.value !== '') {
                        const hasServerQ = new URLSearchParams(window.location.search).has('q');
                        if (hasServerQ) {
                            window.location.href = '{{ route('admin') }}';
                            return;
                        }
                        globalInput.value = '';
                        applyGlobalSearch();
                    }
                    globalInput.blur();
                }
            });
        })();

        @if ($errors->has('jam_selesai') || $errors->has('jam_mulai') || $errors->has('tutor_pengampu') || $errors->has('program') || $errors->has('lokasi'))
            document.addEventListener('DOMContentLoaded', function () {
                const modalBuatJadwalEl = document.getElementById('modalBuatJadwal');
                if (modalBuatJadwalEl && window.bootstrap) {
                    const modalInstance = bootstrap.Modal.getOrCreateInstance(modalBuatJadwalEl);
                    modalInstance.show();
                }
            });
        @endif
    </script>
    <!-- ================= MODAL: EDIT PROFIL TUTOR (B-08) ================= -->
    <div class="modal fade" id="modalEditTutorAdmin" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Perbarui Profil Tutor</h5>
                        <small class="text-muted">Ubah biodata, kontak WhatsApp, email, atau penempatan tutor.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEditTutorAdmin" action="">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_to" value="admin">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                                <input type="text" name="nama_gelar" id="editTutorNamaGelar" class="form-control form-control-sm rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">No. WhatsApp <span class="text-danger">*</span></label>
                                <input type="text" name="whatsapp" id="editTutorWhatsapp" class="form-control form-control-sm rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email Akun <span class="text-danger">*</span></label>
                                <input type="email" name="email" id="editTutorEmail" class="form-control form-control-sm rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tautan Meeting</label>
                                <input type="url" name="tautan_meeting" id="editTutorMeeting" class="form-control form-control-sm rounded-3" placeholder="https://meet.google.com/...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Fokus Program / Modul <span class="text-danger">*</span></label>
                                <input type="text" name="jenjang_modul" id="editTutorModul" class="form-control form-control-sm rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Penempatan Cabang / Lab <span class="text-danger">*</span></label>
                                <input type="text" name="penempatan" id="editTutorPenempatan" class="form-control form-control-sm rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Maks. Kelas / Minggu</label>
                                <input type="text" name="max_kelas_minggu" id="editTutorMaxKelas" class="form-control form-control-sm rounded-3">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Preferensi Mengajar</label>
                                <input type="text" name="preferensi_mengajar" id="editTutorPreferensi" class="form-control form-control-sm rounded-3">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm rounded-3 px-4 fw-semibold">Simpan Profil Tutor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: TAMBAH PROGRAM KELAS (B-05) ================= -->
    <div class="modal fade" id="modalTambahProgramKelas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">Tambah Program Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('admin.program-kelas.store') }}">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Program <span class="text-danger">*</span></label>
                            <input type="text" name="nama_program" class="form-control form-control-sm rounded-3" placeholder="Contoh: Drone Coding" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jenjang <span class="text-danger">*</span></label>
                            <select name="jenjang" class="form-select form-select-sm rounded-3" required>
                                <option value="TK">TK</option>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="TK & SD" selected>TK &amp; SD</option>
                                <option value="SD & SMP">SD &amp; SMP</option>
                                <option value="TK, SD & SMP">TK, SD &amp; SMP</option>
                            </select>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                            <textarea name="deskripsi" rows="2" class="form-control form-control-sm rounded-3" placeholder="Penjelasan singkat program belajar..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm rounded-3 px-4 fw-semibold">Simpan Program</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================= MODAL: UBAH PROGRAM KELAS (B-05) ================= -->
    <div class="modal fade" id="modalEditProgramKelas" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">Ubah Program Kelas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEditProgramKelas" action="">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Program <span class="text-danger">*</span></label>
                            <input type="text" name="nama_program" id="editProgNama" class="form-control form-control-sm rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jenjang <span class="text-danger">*</span></label>
                            <input type="text" name="jenjang" id="editProgJenjang" class="form-control form-control-sm rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                            <textarea name="deskripsi" id="editProgDeskripsi" rows="2" class="form-control form-control-sm rounded-3"></textarea>
                        </div>
                        <div class="mb-0">
                            <label class="form-label small fw-semibold">Urutan Tampil</label>
                            <input type="number" name="urutan" id="editProgUrutan" min="1" class="form-control form-control-sm rounded-3">
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm rounded-3 px-4 fw-semibold">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openModalEditTutorAdmin(id, namaGelar, whatsapp, email, meeting, modul, penempatan, maxKelas, preferensi) {
            document.getElementById('formEditTutorAdmin').action = '{{ url('/admin/tutor') }}/' + id;
            document.getElementById('editTutorNamaGelar').value = namaGelar || '';
            document.getElementById('editTutorWhatsapp').value = whatsapp || '';
            document.getElementById('editTutorEmail').value = email || '';
            document.getElementById('editTutorMeeting').value = meeting || '';
            document.getElementById('editTutorModul').value = modul || '';
            document.getElementById('editTutorPenempatan').value = penempatan || '';
            document.getElementById('editTutorMaxKelas').value = maxKelas || '';
            document.getElementById('editTutorPreferensi').value = preferensi || '';
            if (window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditTutorAdmin')).show();
            }
        }

        function openModalEditProgramKelas(id, nama, jenjang, deskripsi, urutan) {
            document.getElementById('formEditProgramKelas').action = '{{ url('/admin/program-kelas') }}/' + id;
            document.getElementById('editProgNama').value = nama || '';
            document.getElementById('editProgJenjang').value = jenjang || '';
            document.getElementById('editProgDeskripsi').value = deskripsi || '';
            document.getElementById('editProgUrutan').value = urutan || 1;
            if (window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditProgramKelas')).show();
            }
        }
    </script>
</body>

</html>