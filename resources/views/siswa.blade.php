<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Siswa - Racer Robotic Kids</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/racer-logo.webp') }}">

    <!-- Google Font: Fredoka & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --sidebar-width: 84px;
            --navy-sidebar: #3b4b7c;
            --primary-kid: #4c5fa8;
            --primary-kid-hover: #3b4b8a;
            --periwinkle-start: #8f9fe0;
            --periwinkle-end: #a7b4eb;
            --bg-canvas: #f6f7fb;
            --card-border-radius: 20px;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-canvas);
            min-height: 100vh;
            color: #1e293b;
            overflow-x: clip;
        }

        .heading-kid {
            font-family: 'Fredoka', 'Plus Jakarta Sans', sans-serif;
        }

        /* Sidebar Navigation (Slim Icon Rail Inspired by SMART UI) */
        .kid-sidebar {
            width: var(--sidebar-width);
            min-height: 100vh;
            background: var(--navy-sidebar);
            color: #e2e8f0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1030;
            padding: 1.5rem 0;
            overflow-y: auto;
            overflow-x: visible;
            box-shadow: 4px 0 24px rgba(30, 41, 59, 0.08);
            transition: transform 0.28s ease;
        }

        .kid-main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .kid-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            z-index: 1025;
        }

        .kid-sidebar-backdrop.show {
            display: block;
        }

        .kid-nav-list {
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.55rem;
        }

        .kid-nav-link {
            position: relative;
            width: 100%;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, 0.72);
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .kid-nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }

        .kid-nav-link.active {
            color: #ffffff;
        }

        .kid-nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 5px;
            height: 34px;
            background: #b8c4f4;
            border-radius: 0 8px 8px 0;
        }

        .kid-nav-link i {
            font-size: 1.3rem;
        }

        .kid-nav-label {
            display: none;
            font-size: 0.88rem;
            font-weight: 600;
        }

        .kid-logout-icon-btn {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            background: rgba(255, 255, 255, 0.08);
            color: rgba(255, 255, 255, 0.85);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .kid-logout-icon-btn:hover {
            background: #e11d48;
            border-color: #e11d48;
            color: #ffffff;
        }

        @media (max-width: 991.98px) {
            .kid-sidebar {
                width: 232px;
                align-items: stretch;
                padding: 1.4rem 1rem;
                transform: translateX(-100%);
            }

            .kid-sidebar.show {
                transform: translateX(0);
            }

            .kid-main-wrapper {
                margin-left: 0;
            }

            .kid-nav-list {
                align-items: stretch;
                gap: 0.25rem;
            }

            .kid-nav-link {
                height: auto;
                justify-content: flex-start;
                gap: 0.75rem;
                padding: 0.68rem 0.95rem;
                border-radius: 12px;
            }

            .kid-nav-link.active {
                background: #ffffff;
                color: var(--navy-sidebar);
            }

            .kid-nav-link.active::before {
                display: none;
            }

            .kid-nav-label {
                display: inline;
            }

            .kid-logout-icon-btn {
                width: 100%;
                gap: 0.5rem;
            }
        }

        /* Top Navbar */
        .kid-topbar {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.75);
            padding: 0.8rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1015;
        }

        .kid-section {
            scroll-margin-top: 84px;
        }

        /* Tombol Keluar */
        .btn-keluar-siswa {
            background: #fff1f2;
            color: #e11d48;
            border: 1.5px solid #fecdd3;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.45rem 1rem;
            border-radius: 50rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .btn-keluar-siswa:hover {
            background: #e11d48;
            color: #ffffff;
            border-color: #e11d48;
        }

        /* Periwinkle Hero Banner */
        .hero-student-card {
            background: linear-gradient(135deg, #5d6fb8 0%, #8e9ee0 100%);
            border-radius: var(--card-border-radius);
            padding: 1.5rem 1.75rem;
            color: #ffffff;
            box-shadow: 0 16px 32px -12px rgba(76, 95, 168, 0.4);
            position: relative;
            overflow: hidden;
        }

        .avatar-robot-box {
            width: 74px;
            height: 74px;
            border-radius: 22px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.14);
            border: 3px solid rgba(255, 255, 255, 0.8);
            flex-shrink: 0;
        }

        .btn-absen-cepat {
            background: #10b981;
            color: #ffffff;
            border: none;
            border-radius: 14px;
            padding: 0.7rem 1.25rem;
            font-weight: 700;
            font-size: 0.9rem;
            box-shadow: 0 8px 18px rgba(16, 185, 129, 0.35);
            transition: all 0.2s ease;
        }

        .btn-absen-cepat:hover {
            background: #059669;
            color: #ffffff;
            transform: translateY(-2px);
        }

        /* Feature Cards */
        .kid-feature-card {
            background: #ffffff;
            border-radius: var(--card-border-radius);
            padding: 1.45rem;
            border: 1px solid rgba(226, 232, 240, 0.7);
            box-shadow: 0 8px 24px rgba(59, 75, 124, 0.05);
            height: 100%;
        }

        .icon-circle-badge {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
        }

        .sesi-progress-track {
            height: 12px;
            border-radius: 50rem;
            background: #e2e8f0;
            overflow: hidden;
        }

        .sesi-progress-bar {
            height: 100%;
            border-radius: 50rem;
            background: linear-gradient(90deg, #4c5fa8, #10b981);
            transition: width 0.6s ease;
        }

        .jadwal-item-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #4c5fa8;
            border-radius: 16px;
            padding: 1rem 1.15rem;
        }

        .mission-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.85rem 1rem;
            border-radius: 14px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            margin-bottom: 0.65rem;
        }

        @media (max-width: 575.98px) {
            .kid-topbar {
                padding: 0.7rem 1rem;
            }

            .hero-student-card {
                padding: 1.25rem;
            }

            .avatar-robot-box {
                width: 60px;
                height: 60px;
                font-size: 2rem;
                border-radius: 18px;
            }
        }
    </style>
</head>

<body>
    @php
        $user = Auth::user();
        $namaLengkap = $siswa?->nama_lengkap ?? $siswa?->nama ?? $user->name ?? 'Siswa Hebat';
        $namaPanggilan = $siswa?->nama_panggilan ?? explode(' ', $namaLengkap)[0];
        $jenjang = $siswa?->jenjang ?? 'SD';
        $kelas = $siswa?->kelas ?? '3';
        $program = $siswa?->program ?? 'Junior Robotics';
        $totalSesi = (int) ($siswa?->total_sesi ?? 8);
        $sesiTerpakai = (int) ($siswa?->sesi_terpakai ?? 0);
        $sisaSesi = max(0, $totalSesi - $sesiTerpakai);
        $persentase = $totalSesi > 0 ? min(100, round(($sesiTerpakai / $totalSesi) * 100)) : 0;
        $jadwalList = $jadwalList ?? $jadwalSiswa ?? collect();
        $nextAbsenJadwal = $jadwalList->first(fn ($j) => empty($j->sudah_dikonfirmasi_tutor) && empty($j->sudah_presensi_mandiri));
        $indikator = $indikatorKuota ?? app(\App\Services\KuotaPaketService::class)->getIndikatorKuota((int) $totalSesi, (int) $sesiTerpakai, $siswa?->status_paket ?? null);
    @endphp

    <div class="kid-sidebar-backdrop" id="kidSidebarBackdrop" onclick="toggleKidSidebar(false)"></div>

    <!-- ================= SIDEBAR KIRI RACER KIDS (SLIM ICON RAIL) ================= -->
    <aside class="kid-sidebar" id="kidSidebar">
        <div class="w-100 d-flex flex-column align-items-center align-items-lg-center">
            <a href="{{ route('siswa.beranda') }}" class="d-flex flex-column align-items-center text-decoration-none mb-5" title="Racer Kids">
                <img src="{{ asset('images/racer-logo.webp') }}" alt="Logo Racer Robotic" class="rounded-circle bg-white p-1 mb-1" style="width: 40px; height: 40px; object-fit: cover;">
                <span class="heading-kid fw-bold text-white text-center" style="font-size: 0.68rem; letter-spacing: 0.4px; line-height: 1.15;">Racer Kids</span>
            </a>

            <nav class="kid-nav-list" id="kidSidebarNav">
                <a href="#sectionBerandaSiswa" class="kid-nav-link active" title="Beranda" onclick="setActiveKidNav(this)">
                    <i class="bi bi-display"></i>
                    <span class="kid-nav-label">Beranda</span>
                </a>
                <a href="#sectionProgramSiswa" class="kid-nav-link" title="Program Belajar" onclick="setActiveKidNav(this)">
                    <i class="bi bi-cpu"></i>
                    <span class="kid-nav-label">Program Belajar</span>
                </a>
                <a href="#sectionMisiSiswa" class="kid-nav-link" title="Misi Belajar" onclick="setActiveKidNav(this)">
                    <i class="bi bi-pencil"></i>
                    <span class="kid-nav-label">Misi Belajar</span>
                </a>
                <a href="#sectionJadwalSiswa" class="kid-nav-link" title="Jadwal Kelas" onclick="setActiveKidNav(this)">
                    <i class="bi bi-calendar4-week"></i>
                    <span class="kid-nav-label">Jadwal Kelas</span>
                </a>
                <a href="#sectionRaporSiswa" class="kid-nav-link" title="Rapor Perkembangan" onclick="setActiveKidNav(this)">
                    <i class="bi bi-book"></i>
                    <span class="kid-nav-label">Rapor Perkembangan</span>
                </a>
            </nav>
        </div>

        <form method="POST" action="{{ route('logout') }}" id="formLogoutSiswa" class="m-0 px-2 w-100 d-flex justify-content-center">
            @csrf
            <button type="submit" class="kid-logout-icon-btn" title="Keluar">
                <i class="bi bi-box-arrow-right"></i>
                <span class="kid-nav-label">Keluar</span>
            </button>
        </form>
    </aside>

    <!-- ================= MAIN CONTENT ================= -->
    <div class="kid-main-wrapper">
        <!-- Topbar -->
        <header class="kid-topbar d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-light border d-lg-none rounded-3" onclick="toggleKidSidebar(true)" aria-label="Buka Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <span class="heading-kid fw-bold text-dark d-block" style="font-size: 1.05rem;">Halo, {{ $namaPanggilan }}! 👋</span>
                    <small class="text-muted d-none d-sm-block" style="font-size: 0.76rem;">{{ $program }} &middot; Sisa {{ $sisaSesi }} sesi</small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if ($nextAbsenJadwal)
                    <form method="POST" action="{{ route('siswa.jadwal.hadir', ['id' => $nextAbsenJadwal->id_jadwal]) }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm rounded-pill fw-bold px-3 py-2 shadow-sm">
                            <i class="bi bi-hand-index-thumb-fill me-1"></i>Absen Hadir
                        </button>
                    </form>
                @endif
                <button type="button" class="btn-keluar-siswa" onclick="document.getElementById('formLogoutSiswa').submit();">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-sm-inline">Keluar</span>
                </button>
            </div>
        </header>

        <main class="container-fluid p-3 p-md-4">
            <!-- Flash Alert -->
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show rounded-4 py-3 px-4 shadow-sm border-0 d-flex align-items-center gap-3 mb-3"
                    style="background: #ecfdf5; color: #065f46; border-left: 5px solid #10b981 !important;">
                    <span style="font-size: 1.6rem;">🎉</span>
                    <div class="flex-grow-1">
                        <strong class="d-block heading-kid">Berhasil!</strong>
                        <span style="font-size: 0.9rem;">{{ session('success') }}</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show rounded-4 py-3 px-4 shadow-sm border-0 d-flex align-items-center gap-3 mb-3"
                    style="background: #fef2f2; color: #991b1b; border-left: 5px solid #ef4444 !important;">
                    <span style="font-size: 1.5rem;">⚠️</span>
                    <div class="flex-grow-1">
                        <strong class="d-block heading-kid">Oops! Ada yang perlu dicek</strong>
                        <span style="font-size: 0.9rem;">{{ $errors->first() }}</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Hero Card + One-Tap Absensi -->
            <section id="sectionBerandaSiswa" class="kid-section hero-student-card mb-4">
                <div class="row align-items-center g-3">
                    <div class="col-auto">
                        <div class="avatar-robot-box">{{ session('avatar') ?? '🤖' }}</div>
                    </div>
                    <div class="col">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge rounded-pill bg-white text-dark fw-bold px-3 py-1" style="font-size: 0.78rem;">
                                <i class="bi bi-patch-check-fill text-success me-1"></i>Siswa Aktif
                            </span>
                            <span class="badge rounded-pill bg-warning text-dark fw-bold px-3 py-1" style="font-size: 0.78rem;">
                                <i class="bi bi-mortarboard me-1"></i>{{ $jenjang }} · Kelas {{ $kelas }}
                            </span>
                        </div>
                        <h2 class="heading-kid fw-bold mb-1" style="font-size: clamp(1.3rem, 3vw, 1.9rem);">
                            Selamat Belajar, {{ $namaPanggilan }}!
                        </h2>
                        <p class="mb-0 text-white-50" style="font-size: 0.9rem;">
                            Program: <strong class="text-white">{{ $program }}</strong> &middot; {{ $sesiTerpakai }}/{{ $totalSesi }} sesi terpakai
                        </p>
                    </div>
                    <div class="col-12 col-md-auto">
                        @if ($nextAbsenJadwal)
                            <form method="POST" action="{{ route('siswa.jadwal.hadir', ['id' => $nextAbsenJadwal->id_jadwal]) }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn-absen-cepat w-100">
                                    <i class="bi bi-hand-index-thumb-fill me-2"></i>Tekan untuk Absen Hadir!
                                    <span class="d-block fw-normal" style="font-size: 0.74rem; opacity: 0.9;">
                                        {{ $nextAbsenJadwal->nama_kelas }} ({{ $nextAbsenJadwal->jam_mulai_tampil }})
                                    </span>
                                </button>
                            </form>
                        @elseif ($jadwalList->isNotEmpty())
                            <span class="badge bg-white text-success rounded-pill px-3 py-2 fw-bold" style="font-size: 0.82rem;">
                                <i class="bi bi-check-circle-fill me-1"></i>Presensi Kelas Terkini Sudah Tercatat
                            </span>
                        @endif
                    </div>
                </div>
            </section>

            @include('partials.pengumuman-hero', [
                'pengumumanList' => $pengumumanList ?? collect(),
                'carouselId' => 'carouselPengumumanSiswa',
                'wrapperId' => 'pengumumanLembagaSiswa',
                'showEmptyState' => false,
            ])

            <!-- Program Belajar & Misi Belajar -->
            <div class="row g-4 mt-1">
                <div class="col-12 col-xl-7 kid-section" id="sectionProgramSiswa">
                    <div class="kid-feature-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-circle-badge" style="background: #eef2ff; color: #4c5fa8;">
                                    <i class="bi bi-cpu-fill"></i>
                                </div>
                                <div>
                                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Program Belajar</small>
                                    <h3 class="heading-kid fw-bold mb-0 text-dark" style="font-size: 1.25rem;">{{ $program }}</h3>
                                </div>
                            </div>
                            <span class="badge rounded-pill px-3 py-2" style="background: #dbeafe; color: #1e40af; font-size: 0.78rem;">
                                <i class="bi bi-stars me-1"></i>Level Praktikum
                            </span>
                        </div>

                        <div class="p-3 rounded-4 mb-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="fw-semibold text-muted" style="font-size: 0.85rem;">
                                    <i class="bi bi-calendar-check me-1 text-primary"></i>{{ $indikator['label_pertemuan'] }}
                                </span>
                                <span class="badge rounded-pill px-3 py-1 {{ $indikator['is_habis'] ? 'bg-secondary text-white' : ($indikator['is_hampir_habis'] ? 'bg-warning text-dark' : 'bg-success-subtle text-success') }}" style="font-size: 0.75rem;">
                                    {{ $indikator['status_paket'] }}
                                </span>
                            </div>
                            <div class="sesi-progress-track mb-2">
                                <div class="sesi-progress-bar" style="width: {{ $persentase }}%;"></div>
                            </div>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 text-muted" style="font-size: 0.78rem;">
                                <span>Sisa sesi belajar: <strong class="{{ $indikator['is_hampir_habis'] ? 'text-warning' : ($indikator['is_habis'] ? 'text-danger' : 'text-success') }}">{{ $sisaSesi }} sesi lagi</strong></span>
                                <span>{{ $sesiTerpakai }} / {{ $totalSesi }} Sesi ({{ $persentase }}%)</span>
                            </div>
                            @if (!empty($indikator['peringatan_kuota']))
                                <div class="alert {{ $indikator['is_habis'] ? 'alert-secondary' : 'alert-warning' }} py-2 px-3 mt-2 mb-0 rounded-3" style="font-size: 0.78rem;">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $indikator['peringatan_kuota'] }}
                                </div>
                            @endif
                        </div>

                        <div class="row g-2 text-muted" style="font-size: 0.84rem;">
                            <div class="col-sm-6">
                                <div class="p-2 px-3 rounded-3 bg-light d-flex align-items-center gap-2">
                                    <i class="bi bi-person-badge text-primary"></i>
                                    <div>
                                        <div style="font-size: 0.71rem;">Nama Lengkap</div>
                                        <strong class="text-dark">{{ $namaLengkap }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 px-3 rounded-3 bg-light d-flex align-items-center gap-2">
                                    <i class="bi bi-at text-info"></i>
                                    <div>
                                        <div style="font-size: 0.71rem;">Username Akun</div>
                                        <strong class="text-dark">{{ $user->username }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Misi Belajar -->
                <div class="col-12 col-xl-5 kid-section" id="sectionMisiSiswa">
                    <div class="kid-feature-card">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="icon-circle-badge" style="background: #fef3c7; color: #d97706;">
                                <i class="bi bi-trophy-fill"></i>
                            </div>
                            <div>
                                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Misi Belajar</small>
                                <h3 class="heading-kid fw-bold mb-0 text-dark" style="font-size: 1.25rem;">Tantangan Robotik</h3>
                            </div>
                        </div>

                        <div class="mission-item">
                            <div style="font-size: 1.4rem;">🧩</div>
                            <div class="flex-grow-1">
                                <strong class="d-block text-dark" style="font-size: 0.86rem;">Rakit Modul Sensor Cahaya</strong>
                                <small class="text-muted" style="font-size: 0.75rem;">Gunakan resistor dan sensor LDR pada breadboard.</small>
                            </div>
                            <span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 0.7rem;">Siap</span>
                        </div>

                        <div class="mission-item" style="background: #fdf4ff; border-color: #f5d0fe;">
                            <div style="font-size: 1.4rem;">💻</div>
                            <div class="flex-grow-1">
                                <strong class="d-block text-dark" style="font-size: 0.86rem;">Logika Blok Perulangan (Loop)</strong>
                                <small class="text-muted" style="font-size: 0.75rem;">Gerakkan roda motor maju 5 detik lalu berbelok.</small>
                            </div>
                            <span class="badge bg-primary rounded-pill px-2 py-1" style="font-size: 0.7rem;">Praktik</span>
                        </div>

                        <div class="mission-item mb-0" style="background: #eff6ff; border-color: #bfdbfe;">
                            <div style="font-size: 1.4rem;">🛡️</div>
                            <div class="flex-grow-1">
                                <strong class="d-block text-dark" style="font-size: 0.86rem;">Tips Keamanan PIN Rahasia</strong>
                                <small class="text-muted" style="font-size: 0.75rem;">Jangan bagikan 6 angka PIN kamu ke orang lain ya!</small>
                            </div>
                            <i class="bi bi-check-circle-fill text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal Kelas -->
            <div class="row mt-4 kid-section" id="sectionJadwalSiswa">
                <div class="col-12">
                    <div class="kid-feature-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-circle-badge" style="background: #ecfdf5; color: #059669;">
                                    <i class="bi bi-calendar-event-fill"></i>
                                </div>
                                <div>
                                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Jadwal Kelas</small>
                                    <h3 class="heading-kid fw-bold mb-0 text-dark" style="font-size: 1.25rem;">Jadwal Belajar Kamu</h3>
                                </div>
                            </div>
                            <span class="badge bg-light text-muted border px-3 py-2" style="font-size: 0.78rem;">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>Robotics Hub
                            </span>
                        </div>

                        @if ($jadwalList->isNotEmpty())
                            <div class="row g-3">
                                @foreach ($jadwalList as $j)
                                    <div class="col-12 col-md-6 col-xl-4">
                                        <div class="jadwal-item-card h-100 d-flex flex-column justify-content-between" style="border-left-color: {{ $j->is_online ? '#06b6d4' : '#4c5fa8' }};">
                                            <div>
                                                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                                    <span class="badge {{ $j->is_online ? 'bg-info text-white' : 'bg-primary text-white' }} fw-bold">
                                                        {{ $j->moda_tampil }}
                                                    </span>
                                                    <small class="text-muted fw-semibold">{{ $j->jam_mulai_tampil }} - {{ $j->jam_selesai_tampil }}</small>
                                                </div>
                                                <h4 class="fw-bold text-dark mb-1" style="font-size: 1rem;">{{ $j->nama_kelas }}</h4>
                                                <div class="text-muted mb-1" style="font-size: 0.8rem;">
                                                    <i class="bi bi-calendar3 me-1 text-primary"></i>{{ $j->hari_tanggal_tampil }}
                                                </div>
                                                <div class="text-muted mb-2" style="font-size: 0.8rem;">
                                                    <i class="bi bi-person-video3 me-1 text-primary"></i>Tutor: {{ $j->nama_tutor }}
                                                </div>
                                            </div>

                                            <div class="pt-2 border-top d-flex flex-column gap-2">
                                                @if ($j->can_join_online)
                                                    <a href="{{ $j->link_kelas }}" target="_blank" rel="noopener noreferrer"
                                                        class="btn btn-info text-white fw-bold btn-sm rounded-pill w-100">
                                                        <i class="bi bi-camera-video-fill me-1"></i>Masuk Kelas Online
                                                    </a>
                                                @endif

                                                @if ($j->sudah_dikonfirmasi_tutor)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill py-2 px-3 w-100" style="font-size: 0.78rem;">
                                                        <i class="bi bi-check-circle-fill me-1"></i>Presensi: {{ $j->status_kehadiran }}
                                                    </span>
                                                @elseif ($j->sudah_presensi_mandiri)
                                                    <button type="button" class="btn btn-warning btn-sm rounded-pill fw-bold w-100" disabled>
                                                        <i class="bi bi-hourglass-split me-1"></i>Menunggu Konfirmasi Tutor
                                                    </button>
                                                @else
                                                    <form method="POST" action="{{ route('siswa.jadwal.hadir', ['id' => $j->id_jadwal]) }}" class="m-0">
                                                        @csrf
                                                        <button type="submit" class="btn btn-success btn-sm rounded-pill fw-bold w-100">
                                                            <i class="bi bi-hand-index-thumb-fill me-1"></i>Aku Hadir!
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-4 px-3 rounded-4" style="background: #f8fafc; border: 1.5px dashed #cbd5e1;">
                                <div style="font-size: 2.4rem;" class="mb-2">🗓️</div>
                                <h4 class="heading-kid fw-bold text-dark mb-1" style="font-size: 1.1rem;">Belum Ada Jadwal Kelas Terdaftar</h4>
                                <p class="text-muted mb-0 mx-auto" style="max-width: 480px; font-size: 0.86rem;">
                                    Begitu Admin menjadwalkan kelasmu, kartu jadwal beserta tombol <strong>Aku Hadir!</strong> dan <strong>Masuk Kelas Online</strong> akan muncul otomatis di sini.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Rapor Perkembangan -->
            @php
                $raporData = $raporSiswa ?? ['evaluasi_sesi' => collect(), 'rapor_akhir' => null, 'has_data' => false];
                $raporAkhirSiswa = $raporData['rapor_akhir'] ?? null;
                $evaluasiSesiSiswa = $raporData['evaluasi_sesi'] ?? collect();
                $pesanSemangatTerbaru = $raporAkhirSiswa?->pesan_penyemangat
                    ?: ($evaluasiSesiSiswa->first()?->pesan_penyemangat ?? null);
            @endphp
            <div class="row mt-4 kid-section" id="sectionRaporSiswa">
                <div class="col-12">
                    <div class="kid-feature-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-circle-badge" style="background: #fef3c7; color: #d97706;">
                                    <i class="bi bi-stars"></i>
                                </div>
                                <div>
                                    <small class="text-muted text-uppercase fw-bold" style="font-size: 0.72rem; letter-spacing: 0.5px;">Rapor Perkembangan</small>
                                    <h3 class="heading-kid fw-bold mb-0 text-dark" style="font-size: 1.25rem;">Rapor Bintangku</h3>
                                </div>
                            </div>
                            @if ($raporAkhirSiswa)
                                <span class="badge rounded-pill px-3 py-2" style="background: #dcfce7; color: #166534; font-size: 0.78rem;">
                                    <i class="bi bi-award-fill me-1"></i>Rapor Akhir Dipublikasikan
                                </span>
                            @endif
                        </div>

                        @if ($raporAkhirSiswa || $evaluasiSesiSiswa->isNotEmpty())
                            @if ($pesanSemangatTerbaru)
                                <div class="p-3 p-md-4 rounded-4 mb-3 d-flex align-items-start gap-3"
                                    style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 1.5px solid #fde68a;">
                                    <div style="font-size: 2rem; line-height: 1;">🌟</div>
                                    <div>
                                        <strong class="heading-kid d-block text-dark mb-1" style="font-size: 0.98rem;">Pesan Penyemangat dari Kak Tutor</strong>
                                        <p class="mb-0 text-dark" style="font-size: 0.9rem;">{{ $pesanSemangatTerbaru }}</p>
                                    </div>
                                </div>
                            @endif

                            @php
                                $itemsVisual = $raporAkhirSiswa
                                    ? (array) $raporAkhirSiswa->rangkuman_rubrik
                                    : (array) ($evaluasiSesiSiswa->first()?->nilai_rubrik ?? []);
                            @endphp

                            @if (!empty($itemsVisual))
                                <div class="row g-3 mb-3">
                                    @foreach ($itemsVisual as $aspek)
                                        @php
                                            $bintang = (int) ($aspek['bintang'] ?? $aspek['tingkat_capaian'] ?? 1);
                                            $badgeBg = match ($bintang) {
                                                4 => '#dcfce7; color: #166534;',
                                                3 => '#dbeafe; color: #1e40af;',
                                                2 => '#fef3c7; color: #92400e;',
                                                default => '#f3e8ff; color: #6b21a8;',
                                            };
                                        @endphp
                                        <div class="col-12 col-sm-6 col-lg-3">
                                            <div class="p-3 rounded-4 h-100 d-flex flex-column justify-content-between"
                                                style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                                <div>
                                                    <div class="fw-bold text-dark mb-2" style="font-size: 0.92rem;">
                                                        {{ $aspek['nama_aspek'] ?? 'Aspek Belajar' }}
                                                    </div>
                                                    <div class="mb-2" style="font-size: 1.2rem; letter-spacing: 2px;" aria-label="{{ $bintang }} dari 4 bintang">
                                                        @for ($i = 1; $i <= 4; $i++)
                                                            <i class="bi {{ $i <= $bintang ? 'bi-star-fill text-warning' : 'bi-star text-muted opacity-50' }}"></i>
                                                        @endfor
                                                    </div>
                                                </div>
                                                <span class="badge rounded-pill px-3 py-1 align-self-start fw-bold" style="background: {{ $badgeBg }} font-size: 0.76rem;">
                                                    🏅 {{ $aspek['label_capaian'] ?? 'Berkembang' }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($raporAkhirSiswa && !empty($raporAkhirSiswa->kesimpulan_ulasan))
                                <div class="p-3 rounded-4 bg-light border">
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 0.72rem;">Kesimpulan Perkembangan Paket</small>
                                    <p class="mb-0 text-dark" style="font-size: 0.88rem;">{{ $raporAkhirSiswa->kesimpulan_ulasan }}</p>
                                </div>
                            @endif
                        @else
                            <div class="text-center py-4 px-3 rounded-4" style="background: #fdf4ff; border: 1.5px dashed #e9d5ff;">
                                <div style="font-size: 2.5rem;" class="mb-2">🚀</div>
                                <h4 class="heading-kid fw-bold text-dark mb-1" style="font-size: 1.1rem;">Rapor Bintangmu Belum Tersedia</h4>
                                <p class="text-muted mb-0 mx-auto" style="max-width: 460px; font-size: 0.86rem;">
                                    Terus semangat ikut kelas robotika ya! Setelah Kak Tutor mengisi penilaian dan mempublikasikan rapormu, bintang capaian dan pesan penyemangat akan muncul di sini.
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
                <!-- B-61: Modul & Materi Belajar Ramah Anak -->
                <section class="mt-4 p-4 rounded-4 bg-white border shadow-sm" id="modulBelajarSiswa">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-circle d-inline-flex align-items-center justify-content-center"
                                style="width: 40px; height: 40px; background: #fef3c7; color: #d97706; font-size: 1.25rem;">
                                <i class="bi bi-book-half"></i>
                            </span>
                            <div>
                                <small class="text-muted text-uppercase fw-bold" style="font-size: 0.7rem; letter-spacing: 0.5px;">Belajar Seru</small>
                                <h3 class="heading-kid fw-bold mb-0 text-dark" style="font-size: 1.25rem;">Modul &amp; Materi Belajarku</h3>
                            </div>
                        </div>
                        <span class="badge rounded-pill px-3 py-1" style="background: #dbeafe; color: #1e40af; font-size: 0.78rem;">
                            {{ isset($materiSiswaList) ? $materiSiswaList->count() : 0 }} Materi
                        </span>
                    </div>

                    @if (isset($materiSiswaList) && $materiSiswaList->isNotEmpty())
                        <div class="row g-3">
                            @foreach ($materiSiswaList as $mt)
                                <div class="col-md-6 col-lg-4">
                                    <div class="border rounded-4 p-3 h-100 d-flex flex-column bg-light bg-opacity-50">
                                        @if ($mt->hasModul() && $mt->isImage())
                                            <a href="{{ route('materi.preview', $mt->id) }}" target="_blank" class="d-block mb-2">
                                                <img src="{{ route('materi.preview', $mt->id) }}" alt="{{ $mt->judul_topik }}"
                                                    class="img-fluid rounded-3 border w-100" style="height: 150px; object-fit: cover;">
                                            </a>
                                        @elseif ($mt->hasModul())
                                            <div class="rounded-3 border bg-white d-flex align-items-center justify-content-center mb-2 text-primary"
                                                style="height: 110px; font-size: 2.2rem;">
                                                <i class="bi {{ $mt->isPdf() ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-slides-fill text-warning' }}"></i>
                                            </div>
                                        @endif

                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                            <span class="badge {{ $mt->is_tuntas ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                                                {{ $mt->is_tuntas ? 'Selesai!' : 'Yuk Pelajari' }}
                                            </span>
                                            <small class="text-muted" style="font-size: 0.72rem;">{{ $mt->jadwal?->formatted_tanggal ?? '' }}</small>
                                        </div>

                                        <h6 class="fw-bold text-dark mb-1" style="font-size: 0.94rem;">{{ $mt->judul_topik }}</h6>
                                        @if (! empty($mt->deskripsi))
                                            <p class="text-muted mb-2 flex-grow-1" style="font-size: 0.8rem;">{{ \Illuminate\Support\Str::limit($mt->deskripsi, 100) }}</p>
                                        @else
                                            <div class="flex-grow-1"></div>
                                        @endif

                                        @if ($mt->hasModul())
                                            <div class="d-flex gap-2 mt-2">
                                                <a href="{{ route('materi.preview', $mt->id) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1 fw-semibold" style="font-size: 0.78rem;">
                                                    <i class="bi bi-eye me-1"></i>Buka
                                                </a>
                                                <a href="{{ route('materi.download', $mt->id) }}" class="btn btn-sm btn-primary rounded-pill flex-grow-1 fw-semibold" style="font-size: 0.78rem;">
                                                    <i class="bi bi-download me-1"></i>Unduh
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4 text-muted" style="font-size: 0.88rem;">
                            <i class="bi bi-journal-bookmark fs-1 d-block mb-2 text-primary opacity-50"></i>
                            Belum ada modul belajar dari Kak Tutor. Tunggu ya!
                        </div>
                    @endif
                </section>
            </div>
        </main>
    </div>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleKidSidebar(show) {
            var sb = document.getElementById('kidSidebar');
            var bd = document.getElementById('kidSidebarBackdrop');
            if (!sb || !bd) return;
            sb.classList.toggle('show', !!show);
            bd.classList.toggle('show', !!show);
        }

        function setActiveKidNav(el) {
            document.querySelectorAll('#kidSidebarNav .kid-nav-link').forEach(function (a) {
                a.classList.remove('active');
            });
            el.classList.add('active');
            if (window.innerWidth < 992) {
                toggleKidSidebar(false);
            }
        }

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>

</html>
