<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Orang Tua - RACER ROBOTIC</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/racer-logo.webp') }}">

    <!-- Google Font: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --bs-body-font-family: 'Plus Jakarta Sans', sans-serif;
            --primary-blue: #4c5fa8;
            --primary-hover: #3b4b8a;
            --navy-brand: #3b4b7c;
            --indigo-accent: #6366f1;
            --bg-canvas: #f6f7fb;
            --card-border: rgba(226, 232, 240, 0.85);
            --text-dark: #0f172a;
            --text-muted: #64748b;
        }

        body {
            font-family: var(--bs-body-font-family);
            background-color: var(--bg-canvas);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: clip;
        }

        /* Topbar */
        .portal-header {
            background-color: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            padding: 0.8rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1020;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.03);
        }

        .portal-card {
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(30, 41, 59, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .portal-card:hover {
            box-shadow: 0 10px 26px rgba(30, 41, 59, 0.07);
        }

        .badge-role-primary {
            background-color: #eef2ff;
            color: #3b4b7c;
            border: 1px solid #c7d2fe;
        }

        .badge-role-secondary {
            background-color: #f5f3ff;
            color: #6d28d9;
            border: 1px solid #ddd6fe;
        }

        .progress-bar-racer {
            background: linear-gradient(90deg, #4c5fa8, #8f9fe0);
            border-radius: 10px;
        }
    </style>
</head>

<body>
    <!-- Topbar Header -->
    <header class="portal-header d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('home') }}" class="d-inline-flex align-items-center text-decoration-none">
                <img src="{{ asset('images/racer-logo-full.png') }}" alt="RACER Robotic & Coding Academy" style="height: 38px; width: auto; object-fit: contain;">
            </a>
            <span class="badge rounded-pill px-2.5 py-1 fw-bold d-none d-sm-inline-flex align-items-center" style="background: #eef2ff; color: #3b4b7c; font-size: 0.72rem; letter-spacing: 0.4px;">
                Portal Orang Tua
            </span>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Badge Role: Primary vs Secondary Parent -->
            @if(($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent')
                <span class="badge badge-role-secondary rounded-pill px-3 py-2 fw-semibold d-none d-md-inline-flex align-items-center gap-1" style="font-size: 0.8rem;">
                    <i class="bi bi-people-fill text-indigo"></i>
                    <span>Secondary Parent (Wali Pendamping)</span>
                </span>
            @else
                <span class="badge badge-role-primary rounded-pill px-3 py-2 fw-semibold d-none d-md-inline-flex align-items-center gap-1" style="font-size: 0.8rem;">
                    <i class="bi bi-shield-check text-primary"></i>
                    <span>Primary Parent (Wali Utama)</span>
                </span>
            @endif

            <!-- User Menu & Logout -->
            <div class="dropdown">
                <button class="btn btn-light bg-white border rounded-pill px-3 py-1 d-flex align-items-center gap-2 dropdown-toggle"
                    type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.85rem;">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold"
                        style="width: 28px; height: 28px; font-size: 0.75rem; background-color: {{ ($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent' ? '#6366f1' : '#1570EF' }};">
                        {{ strtoupper(substr($user->name ?? 'W', 0, 1)) }}
                    </div>
                    <span class="fw-semibold text-dark">{{ $user->name ?? 'Orang Tua' }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 py-2 mt-2" style="font-size: 0.85rem; min-width: 220px;">
                    <li class="px-3 py-2 border-bottom">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">Masuk sebagai:</small>
                        <span class="fw-bold text-dark d-block">{{ $user->name ?? '-' }}</span>
                        <span class="badge {{ ($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent' ? 'badge-role-secondary' : 'badge-role-primary' }} rounded-pill px-2 py-0 mt-1" style="font-size: 0.68rem;">
                            {{ ($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent' ? 'Secondary Parent' : 'Primary Parent' }}
                        </span>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('home') }}">
                            <i class="bi bi-house-door text-secondary"></i> Beranda Utama
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('orang-tua.edit-kontak') }}">
                            <i class="bi bi-pencil-square text-primary"></i> Edit Kontak & Secondary Parent
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <button type="button" class="dropdown-item py-2 d-flex align-items-center gap-2 text-danger" data-bs-toggle="modal" data-bs-target="#modalLogout">
                            <i class="bi bi-box-arrow-right"></i> Keluar (Logout)
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="container-fluid px-3 px-md-5 py-4 flex-grow-1" style="max-width: 1400px;">

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm p-3 mb-4 d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill text-success fs-5"></i>
                <div class="flex-grow-1" style="font-size: 0.92rem;">
                    {{ session('success') }}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('info'))
            <div class="alert alert-info alert-dismissible fade show border-0 rounded-4 shadow-sm p-3 mb-4 d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-info-circle-fill text-info fs-5"></i>
                <div class="flex-grow-1" style="font-size: 0.92rem;">
                    {{ session('info') }}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Banner Selamat Datang -->
        <div class="portal-card p-4 p-md-4 mb-4 text-white position-relative overflow-hidden border-0"
            style="background: linear-gradient(135deg, #3b4b7c 0%, #5d6fb8 58%, #8e9ee0 100%); box-shadow: 0 12px 28px rgba(59, 75, 124, 0.16);">
            <div style="position: absolute; right: -40px; top: -40px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,0.08); pointer-events: none;"></div>
            <div class="position-relative z-1">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-white text-primary rounded-pill px-3 py-1 fw-bold shadow-sm" style="font-size: 0.75rem;">
                        <i class="bi bi-house-door-fill me-1"></i> {{ $keluarga->nama_keluarga ?? 'Akun Keluarga' }}
                    </span>
                    @if(($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent')
                        <span class="badge rounded-pill px-3 py-1 fw-bold text-white border border-light" style="font-size: 0.75rem; background-color: rgba(99, 102, 241, 0.85);">
                            <i class="bi bi-people-fill me-1"></i> Secondary Parent
                        </span>
                    @else
                        <span class="badge rounded-pill px-3 py-1 fw-bold text-white border border-light" style="font-size: 0.75rem; background-color: rgba(255, 255, 255, 0.25);">
                            <i class="bi bi-shield-check me-1"></i> Primary Parent
                        </span>
                    @endif
                </div>

                <h3 class="fw-bold mb-1" style="letter-spacing: -0.3px;">
                    Selamat Datang, {{ $user->name ?? 'Bpk/Ibu Wali' }}!
                </h3>
                <p class="mb-0 text-white-50" style="font-size: 0.9rem; max-width: 650px;">
                    Pantau kehadiran, kuota sesi belajar robotika, dan perkembangan kurikulum anak Anda secara transparan dan terpadu.
                </p>
            </div>
        </div>

        <!-- Pengumuman Lembaga Hero Carousel (B-46) -->
        @include('partials.pengumuman-hero', [
            'pengumumanList' => $pengumumanList ?? collect(),
            'carouselId' => 'carouselPengumumanPortal',
            'wrapperId' => 'pengumumanLembagaPortal',
            'showEmptyState' => true,
        ])

        <div class="row g-4 mb-4">
            <!-- Kolom 1: Profil Wali yang Sedang Masuk -->
            <div class="col-lg-6">
                <div class="portal-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white"
                                style="width: 36px; height: 36px; background-color: {{ ($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent' ? '#6366f1' : '#1570EF' }};">
                                <i class="bi {{ ($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent' ? 'bi-person-badge' : 'bi-person-check-fill' }}"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.95rem;">Profil Akun Anda</h6>
                                <small class="text-muted" style="font-size: 0.75rem;">Sesi aktif saat ini</small>
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                            <i class="bi bi-circle-fill me-1" style="font-size: 0.45rem;"></i> Aktif
                        </span>
                    </div>

                    <div class="row g-3" style="font-size: 0.85rem;">
                        <div class="col-6">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Nama Lengkap:</span>
                            <span class="fw-semibold text-dark">{{ $orangTua->nama_lengkap ?? $user->name }}</span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Peran Wali:</span>
                            @if(($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent')
                                <span class="fw-bold" style="color: #6366f1;">Secondary Parent (Wali Pendamping)</span>
                            @else
                                <span class="fw-bold text-primary">Primary Parent (Wali Utama)</span>
                            @endif
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Hubungan dengan Anak:</span>
                            <span class="fw-semibold text-dark">{{ $orangTua->hubungan ?? $hubungan ?? 'Orang Tua' }}</span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">No. WhatsApp:</span>
                            <span class="fw-semibold text-dark">{{ $orangTua->nomor_whatsapp ?? session('whatsapp_wali') ?? '-' }}</span>
                        </div>
                        <div class="col-12">
                            <span class="text-muted d-block" style="font-size: 0.75rem;">Alamat Domisili Keluarga:</span>
                            <span class="fw-semibold text-dark">{{ $keluarga->alamat_domisili ?? 'Belum dilengkapi' }}</span>
                            @if(!empty($keluarga->kota_kabupaten))
                                <span class="text-muted">({{ $keluarga->kota_kabupaten }})</span>
                            @endif
                        </div>
                        <div class="col-12 d-flex justify-content-between align-items-center pt-1 flex-wrap gap-2">
                            <div>
                                <span class="text-muted d-block" style="font-size: 0.75rem;">Username Akun Login:</span>
                                <span class="badge bg-light text-dark border px-2 py-1 font-monospace" style="font-size: 0.82rem;">{{ $user->username ?? '-' }}</span>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#modalEditKontakDomisili">
                                    <i class="bi bi-pencil-square"></i> Ubah Kontak & Domisili
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#modalUbahPasswordMandiri">
                                    <i class="bi bi-key-fill"></i> Ubah Sandi
                                </button>
                                <a href="{{ route('orang-tua.edit-kontak') }}" class="btn btn-sm btn-light border rounded-pill px-2 py-1 text-muted" style="font-size: 0.78rem;" title="Buka Halaman Penuh">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom 2: Informasi Mitra Wali dalam Keluarga -->
            <div class="col-lg-6">
                <div class="portal-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-secondary"
                                style="width: 36px; height: 36px;">
                                <i class="bi bi-people fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.95rem;">
                                    {{ ($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent' ? 'Wali Utama (Primary Parent)' : 'Wali Pendamping (Secondary Parent)' }}
                                </h6>
                                <small class="text-muted" style="font-size: 0.75rem;">Pasangan / Wali Lain dalam Keluarga</small>
                            </div>
                        </div>
                    </div>

                    @if(($jenisWali ?? 'Primary_Parent') === 'Secondary_Parent')
                        <!-- Tampilkan Data Primary Parent -->
                        @if($primaryParent)
                            <div class="row g-3" style="font-size: 0.85rem;">
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">Nama Wali Utama:</span>
                                    <span class="fw-semibold text-dark">{{ $primaryParent->nama_lengkap }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">Hubungan:</span>
                                    <span class="fw-semibold text-dark">{{ $primaryParent->hubungan }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">No. WhatsApp:</span>
                                    <span class="fw-semibold text-dark">{{ $primaryParent->nomor_whatsapp }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">Peran:</span>
                                    <span class="badge badge-role-primary rounded-pill px-2 py-1">Primary Parent</span>
                                </div>
                            </div>
                        @else
                            <p class="text-muted mb-0 small">Data Primary Parent tidak ditemukan.</p>
                        @endif
                    @else
                        <!-- Tampilkan Data Secondary Parent -->
                        @if($secondaryParent)
                            <div class="row g-3" style="font-size: 0.85rem;">
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">Nama Wali Pendamping:</span>
                                    <span class="fw-semibold text-dark">{{ $secondaryParent->nama_lengkap }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">Hubungan:</span>
                                    <span class="fw-semibold text-dark">{{ $secondaryParent->hubungan }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">No. WhatsApp:</span>
                                    <span class="fw-semibold text-dark">{{ $secondaryParent->nomor_whatsapp }}</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted d-block" style="font-size: 0.75rem;">Peran:</span>
                                    <span class="badge badge-role-secondary rounded-pill px-2 py-1">Secondary Parent</span>
                                </div>
                                <div class="col-12 pt-1 text-end">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#modalEditSecondaryParent">
                                        <i class="bi bi-person-gear"></i> Kelola Secondary Parent
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="text-center py-3 text-muted">
                                <i class="bi bi-person-dash fs-3 d-block mb-1 opacity-50"></i>
                                <span style="font-size: 0.85rem;">Belum ada Secondary Parent (Wali Pendamping) terdaftar.</span>
                                <small class="d-block text-muted mt-1 mb-2" style="font-size: 0.76rem;">Anda dapat menambahkan wali pendamping opsional (maksimal 1 per keluarga) untuk bersama-sama memantau anak.</small>
                                <button type="button" class="btn btn-sm text-white rounded-pill px-3 py-1 d-inline-flex align-items-center gap-1 shadow-sm" style="font-size: 0.8rem; background-color: #6366f1;" data-bs-toggle="modal" data-bs-target="#modalEditSecondaryParent">
                                    <i class="bi bi-person-plus-fill"></i> Tambah Wali Pendamping
                                </button>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <!-- Section 2.5: Struktur Akun Keluarga & Kredensial Anak (B-45, PIN Dimasking) -->
        <div class="portal-card p-4 mb-4" id="sectionStrukturKeluarga">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white"
                        style="width: 36px; height: 36px; background-color: #3b4b7c;">
                        <i class="bi bi-diagram-3-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.02rem;">Struktur Akun Keluarga &amp; Kredensial Anak</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Daftar wali &amp; akun login anak (PIN 6 digit selalu dimasking demi keamanan)</small>
                    </div>
                </div>
                <span class="badge bg-light text-secondary border rounded-pill px-3 py-1" style="font-size: 0.74rem;">
                    <i class="bi bi-shield-lock-fill text-primary me-1"></i>Privasi Terjaga
                </span>
            </div>

            <div class="row g-3">
                <div class="col-md-5">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Wali Terdaftar</div>
                        <div class="d-flex flex-column gap-2" style="font-size: 0.84rem;">
                            @if($primaryParent)
                                @php
                                    $primaryUsername = !empty($primaryParent->id_pengguna) && \Illuminate\Support\Facades\Schema::hasTable('pengguna')
                                        ? \Illuminate\Support\Facades\DB::table('pengguna')->where('id_pengguna', $primaryParent->id_pengguna)->value('username')
                                        : null;
                                @endphp
                                <div class="p-2 bg-white rounded-2 border">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark">{{ $primaryParent->nama_lengkap }}</span>
                                        <span class="badge badge-role-primary rounded-pill" style="font-size: 0.68rem;">Primary</span>
                                    </div>
                                    <small class="text-muted d-block">Username: <span class="font-monospace text-dark">{{ $primaryUsername ?? '-' }}</span></small>
                                </div>
                            @endif
                            @if($secondaryParent)
                                @php
                                    $secondaryUsername = !empty($secondaryParent->id_pengguna) && \Illuminate\Support\Facades\Schema::hasTable('pengguna')
                                        ? \Illuminate\Support\Facades\DB::table('pengguna')->where('id_pengguna', $secondaryParent->id_pengguna)->value('username')
                                        : null;
                                @endphp
                                <div class="p-2 bg-white rounded-2 border">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-dark">{{ $secondaryParent->nama_lengkap }}</span>
                                        <span class="badge badge-role-secondary rounded-pill" style="font-size: 0.68rem;">Secondary</span>
                                    </div>
                                    <small class="text-muted d-block">Username: <span class="font-monospace text-dark">{{ $secondaryUsername ?? '-' }}</span></small>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Akun Login Anak (Username &amp; PIN Dimasking)</div>
                        @if($siswaList->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-sm table-borderless align-middle mb-0" style="font-size: 0.83rem;">
                                    <thead>
                                        <tr class="text-muted border-bottom">
                                            <th>Nama Anak</th>
                                            <th>Username</th>
                                            <th>PIN (6 Digit)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($siswaList as $anakItem)
                                            @php
                                                $anakPengguna = !empty($anakItem->id_pengguna) && \Illuminate\Support\Facades\Schema::hasTable('pengguna')
                                                    ? \Illuminate\Support\Facades\DB::table('pengguna')->where('id_pengguna', $anakItem->id_pengguna)->first(['username', 'password_hash'])
                                                    : null;
                                                $hasAnakPin = !empty($anakItem->pin_hash) || !empty($anakPengguna?->password_hash);
                                            @endphp
                                            <tr class="border-bottom">
                                                <td class="fw-semibold text-dark">{{ $anakItem->nama_lengkap ?? $anakItem->nama }}</td>
                                                <td><span class="badge bg-white text-dark border font-monospace">{{ $anakPengguna?->username ?? '-' }}</span></td>
                                                <td>
                                                    <span class="badge {{ $hasAnakPin ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary' }} font-monospace">
                                                        {{ $hasAnakPin ? '••••••' : 'Belum diatur' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0 small">Belum ada akun anak terdaftar.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 3: Data Siswa (Anak) Terdaftar - Backlog B-42 -->
        <div class="portal-card p-4 mb-4" id="sectionDataAnak">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white"
                        style="width: 36px; height: 36px; background-color: var(--primary-blue);">
                        <i class="bi bi-backpack4 fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">Profil Siswa (Anak)</h5>
                        <small class="text-muted" style="font-size: 0.78rem;">Pilih dan pantau perkembangan belajar anak di bawah akun keluarga Anda</small>
                    </div>
                </div>
                <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.75rem;" id="childCountBadge">
                    {{ $siswaList->count() }} Anak Terdaftar
                </span>
            </div>

            @if($siswaList->isNotEmpty())
                {{-- Komponen Pemilih Anak (Child Switcher) jika keluarga memiliki >1 anak --}}
                @if($siswaList->count() > 1)
                    <div class="p-3 mb-3 rounded-3 bg-light border" id="childSwitcherContainer">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 fw-bold" style="font-size: 0.72rem;">
                                    Child Switcher
                                </span>
                                <span class="fw-bold text-dark" style="font-size: 0.85rem;">
                                    <i class="bi bi-people-fill text-primary me-1"></i> Pilih Profil Anak yang Dipantau
                                </span>
                            </div>
                            <span class="text-muted" style="font-size: 0.75rem;">Klik nama anak untuk berganti profil instan</span>
                        </div>
                        <div class="child-switcher d-flex flex-wrap gap-2" id="childSwitcher" role="tablist" aria-label="Pemilih Profil Anak">
                            @foreach($siswaList as $idx => $s)
                                @php
                                    $isSelected = (isset($selectedChild) && $selectedChild->id_siswa == $s->id_siswa) || (!isset($selectedChild) && $loop->first);
                                @endphp
                                <button type="button"
                                    class="btn rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2 child-tab-btn transition-all {{ $isSelected ? 'btn-primary text-white shadow-sm active' : 'btn-outline-primary bg-white text-primary' }}"
                                    id="btn-child-{{ $s->id_siswa }}"
                                    data-child-id="{{ $s->id_siswa }}"
                                    role="tab"
                                    aria-controls="child-pane-{{ $s->id_siswa }}"
                                    aria-selected="{{ $isSelected ? 'true' : 'false' }}">
                                    <span class="rounded-circle {{ $isSelected ? 'bg-white text-primary' : 'bg-primary text-white' }} d-inline-flex align-items-center justify-content-center fw-bold child-tab-avatar"
                                        style="width: 22px; height: 22px; font-size: 0.72rem;">
                                        {{ strtoupper(substr($s->nama_panggilan ?? $s->nama_lengkap ?? 'A', 0, 1)) }}
                                    </span>
                                    <span class="child-tab-name">{{ $s->nama_panggilan ?? $s->nama_lengkap }}</span>
                                    <span class="badge {{ $isSelected ? 'bg-white text-primary' : 'bg-primary-subtle text-primary' }} rounded-pill child-tab-level" style="font-size: 0.68rem;">
                                        {{ $s->jenjang ?? 'SD' }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Tampilan Profil Kartu Anak (Default menampilkan anak pertama atau yang dipilih) --}}
                <div id="childPanesContainer">
                    @foreach($siswaList as $s)
                        @php
                            $isPaneActive = (isset($selectedChild) && $selectedChild->id_siswa == $s->id_siswa) || (!isset($selectedChild) && $loop->first);
                            $totalSesi = (int) ($s->total_sesi ?? 12);
                            $terpakai = (int) ($s->sesi_terpakai ?? 0);
                            $sisa = max(0, $totalSesi - $terpakai);
                            $persen = ($totalSesi > 0) ? min(100, round(($terpakai / $totalSesi) * 100, 1)) : 0;
                            $isLunas = ($s->status_pembayaran ?? 'Lunas') === 'Lunas';
                            $statusSiswa = $s->status_siswa ?? 'Aktif';
                            $isAktif = strtolower($statusSiswa) === 'aktif';
                            $sUsername = null;
                            if (!empty($s->id_pengguna) && Schema::hasTable('pengguna')) {
                                $sUsername = DB::table('pengguna')->where('id_pengguna', $s->id_pengguna)->value('username');
                            }
                        @endphp
                        <div class="child-card-pane {{ $isPaneActive ? '' : 'd-none' }}"
                             id="child-pane-{{ $s->id_siswa }}"
                             data-child-id="{{ $s->id_siswa }}"
                             role="tabpanel"
                             aria-labelledby="btn-child-{{ $s->id_siswa }}">
                            <div class="card border rounded-4 p-3 p-md-4 bg-light shadow-xs child-profile-card" id="panelProfilAnak{{ $s->id_siswa }}">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-white text-primary border shadow-sm d-flex align-items-center justify-content-center fw-bold"
                                            style="width: 48px; height: 48px; font-size: 1.15rem; flex-shrink: 0;">
                                            {{ strtoupper(substr($s->nama_lengkap ?? $s->nama ?? 'S', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <h5 class="fw-bold text-dark mb-0 child-nama-lengkap" style="font-size: 1.05rem;">
                                                    {{ $s->nama_lengkap ?? $s->nama }}
                                                </h5>
                                                @if(!empty($s->nama_panggilan))
                                                    <span class="badge bg-secondary-subtle text-secondary border rounded-pill child-nama-panggilan" style="font-size: 0.75rem;">
                                                        Panggilan: {{ $s->nama_panggilan }}
                                                    </span>
                                                @endif
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 mt-1 text-muted" style="font-size: 0.8rem;">
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill child-jenjang">
                                                    Jenjang: {{ $s->jenjang ?? 'SD' }}
                                                </span>
                                                <span class="child-kelas">&bull; Kelas {{ $s->kelas ?? '3' }}</span>
                                                <span class="child-nisn">&bull; NISN: <strong>{{ $s->nisn ?? '-' }}</strong></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="badge {{ $isAktif ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }} rounded-pill px-3 py-2 child-status-keaktifan" style="font-size: 0.75rem;">
                                            <i class="bi {{ $isAktif ? 'bi-check-circle-fill' : 'bi-pause-circle' }} me-1"></i>
                                            Status: {{ $statusSiswa }}
                                        </span>
                                        <span class="badge {{ $isLunas ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' }} rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            <i class="bi {{ $isLunas ? 'bi-credit-card-2-front' : 'bi-clock-history' }} me-1"></i>
                                            {{ $s->status_pembayaran ?? 'Lunas' }}
                                        </span>
                                    </div>
                                </div>

                                <hr class="my-3 border-secondary-subtle">

                                <div class="row g-3">
                                    <div class="col-12 col-md-7">
                                        @php
                                            $indikatorOrtu = app(\App\Services\KuotaPaketService::class)->getIndikatorKuota((int) $totalSesi, (int) $terpakai, $s->status_paket ?? null);
                                        @endphp
                                        <div class="p-3 bg-white rounded-3 border">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">KUOTA SESI PERTEMUAN</div>
                                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                                                    {{ $indikatorOrtu['label_pertemuan'] }}
                                                </span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.82rem;">
                                                <span class="text-muted">Paket: <strong class="text-dark">{{ $s->paket_belajar ?? 'Junior Robotics' }}</strong></span>
                                                <span class="fw-semibold text-dark">{{ $terpakai }} / {{ $totalSesi }} Sesi (Sisa: {{ $sisa }})</span>
                                            </div>
                                            <div class="progress" style="height: 8px; background-color: #e2e8f0; border-radius: 10px;">
                                                <div class="progress-bar progress-bar-racer" role="progressbar" style="width: {{ $persen }}%;" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-2 pt-1" style="font-size: 0.76rem;">
                                                <span class="badge {{ $indikatorOrtu['is_habis'] ? 'bg-secondary text-white' : 'bg-light text-secondary border' }} rounded-pill px-2 py-1">
                                                    Status Paket: {{ $indikatorOrtu['status_paket'] }}
                                                </span>
                                                <span class="text-muted">
                                                    <i class="bi bi-shield-check text-success me-1"></i> Terpantau Resmi Racer
                                                </span>
                                            </div>
                                            @if (!empty($indikatorOrtu['peringatan_kuota']))
                                                <div class="alert {{ $indikatorOrtu['is_habis'] ? 'alert-secondary' : 'alert-warning' }} py-2 px-3 mt-2 mb-0 rounded-3" style="font-size: 0.76rem;">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $indikatorOrtu['peringatan_kuota'] }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <div class="p-3 bg-white rounded-3 border h-100 d-flex flex-column justify-content-center">
                                            <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.68rem; letter-spacing: 0.5px;">AKUN LOGIN SISWA MANDIRI</div>
                                            <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 0.82rem;">
                                                <span class="text-muted">Username Siswa:</span>
                                                <span class="fw-semibold text-dark font-monospace">{{ $sUsername ?? ('#' . $s->id_siswa) }}</span>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 0.82rem;">
                                                <span class="text-muted">Jenjang Pendidikan:</span>
                                                <span class="fw-bold text-primary">{{ $s->jenjang ?? 'SD' }}</span>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between" style="font-size: 0.82rem;">
                                                <span class="text-muted">Status Keaktifan:</span>
                                                <span class="fw-semibold {{ $isAktif ? 'text-success' : 'text-secondary' }}">{{ $statusSiswa }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Form Unggah Bukti Pembayaran (PNG / JPG) oleh Orang Tua --}}
                                <div class="mt-3 p-3 rounded-3 border bg-white">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <div>
                                            <div class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">KONFIRMASI PEMBAYARAN</div>
                                            <strong class="text-dark" style="font-size: 0.9rem;">Bukti Pembayaran</strong>
                                        </div>
                                        @if (!empty($s->bukti_pembayaran))
                                            <a href="{{ route('pembayaran.bukti', $s->id_siswa) }}" target="_blank"
                                                class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none rounded-pill px-3 py-1"
                                                style="font-size: 0.74rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i>Lihat Bukti Terkirim
                                            </a>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('orang-tua.anak.bukti-pembayaran', $s->id_siswa) }}" enctype="multipart/form-data">
                                        @csrf
                                        <div class="mb-2">
                                            <label for="buktiPembayaran{{ $s->id_siswa }}" class="form-label small fw-semibold mb-1">
                                                Bukti Pembayaran (PNG / JPG) <span class="text-danger">*</span>
                                            </label>
                                            <input type="file"
                                                id="buktiPembayaran{{ $s->id_siswa }}"
                                                name="bukti_pembayaran"
                                                class="form-control form-control-sm rounded-3"
                                                accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                                                required>
                                            <div class="form-text" style="font-size: 0.73rem;">Format yang didukung: PNG, JPG, atau JPEG (maks. 2 MB).</div>
                                        </div>
                                        <div class="mb-2">
                                            <label for="catatanPembayaran{{ $s->id_siswa }}" class="form-label small fw-semibold mb-1">Catatan (Opsional)</label>
                                            <input type="text"
                                                id="catatanPembayaran{{ $s->id_siswa }}"
                                                name="catatan"
                                                class="form-control form-control-sm rounded-3"
                                                placeholder="Contoh: Transfer BCA / Paket perpanjangan">
                                        </div>
                                        <div class="d-flex justify-content-end">
                                            <button type="submit" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold">
                                                <i class="bi bi-upload me-1"></i>Kirim Bukti Pembayaran
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                {{-- B-47: Daftar Jadwal Sesi Anak & Status Jadwal Pengganti --}}
                                @php
                                    $jadwalAnak = ($jadwalPerAnak ?? [])[$s->id_siswa] ?? collect();
                                @endphp
                                <div class="mt-3 p-3 rounded-3 border bg-white">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <div>
                                            <div class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">JADWAL SESI BELAJAR &amp; JADWAL PENGGANTI</div>
                                            <strong class="text-dark" style="font-size: 0.9rem;">Jadwal Kelas {{ $s->nama_panggilan ?? $s->nama_lengkap }}</strong>
                                        </div>
                                        <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            {{ $jadwalAnak->count() }} Sesi
                                        </span>
                                    </div>

                                    @if ($jadwalAnak->isNotEmpty())
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($jadwalAnak as $jdw)
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 px-3 rounded-3 border bg-light bg-opacity-50" style="font-size: 0.82rem;">
                                                    <div>
                                                        <div class="fw-bold text-dark d-flex align-items-center flex-wrap gap-2">
                                                            <span>{{ $jdw->program ?: $jdw->kelas }}</span>
                                                            @if (! empty($jdw->is_rescheduled))
                                                                <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 0.68rem;">
                                                                    <i class="bi bi-calendar2-event me-1"></i>Jadwal Pengganti
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="text-muted" style="font-size: 0.76rem;">
                                                            <i class="bi bi-calendar3 me-1"></i>{{ $jdw->formatted_tanggal ?? $jdw->tanggal }}
                                                            &bull; {{ $jdw->jam_mulai ?: $jdw->waktu_mulai }}–{{ $jdw->jam_selesai ?: $jdw->waktu_selesai }}
                                                            &bull; {{ $jdw->tutor_pengampu ?: $jdw->tutor }}
                                                            @if (! empty($jdw->lokasi))
                                                                &bull; {{ $jdw->lokasi }}
                                                            @endif
                                                        </div>
                                                        @if (! empty($jdw->is_rescheduled) && ! empty($jdw->alasan_reschedule))
                                                            <div class="text-warning-emphasis mt-1" style="font-size: 0.74rem;">
                                                                <i class="bi bi-info-circle me-1"></i>Alasan pengganti: {{ $jdw->alasan_reschedule }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                    @php
                                                        $waTutorLink = ($waTutorPerAnak[$s->id_siswa][$jdw->id]['wa_url'] ?? null);
                                                    @endphp
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        @if (! empty($waTutorLink))
                                                            <a href="{{ $waTutorLink }}" target="_blank" rel="noopener noreferrer"
                                                               class="btn btn-sm btn-success rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1"
                                                               style="font-size: 0.72rem;">
                                                                <i class="bi bi-whatsapp"></i> Hubungi Tutor (Izin/Reschedule)
                                                            </a>
                                                        @endif
                                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                            {{ $jdw->status ?: 'Terjadwal' }}
                                                        </span>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center py-3 text-muted" style="font-size: 0.82rem;">
                                            <i class="bi bi-calendar-x d-block fs-4 mb-1 opacity-50"></i>
                                            Belum ada jadwal sesi aktif untuk {{ $s->nama_panggilan ?? $s->nama_lengkap }}.
                                        </div>
                                    @endif
                                </div>

                                {{-- B-50: Riwayat Paket Kursus Anak yang Sudah Selesai --}}
                                @php
                                    $paketSelesaiAnak = ($riwayatPaketSelesaiPerAnak ?? [])[$s->id_siswa] ?? collect();
                                @endphp
                                <div class="mt-3 p-3 rounded-3 border bg-white" id="riwayatPaketSelesai{{ $s->id_siswa }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <div>
                                            <div class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">RIWAYAT PAKET KURSUS SELESAI</div>
                                            <strong class="text-dark" style="font-size: 0.9rem;">Paket Selesai {{ $s->nama_panggilan ?? $s->nama_lengkap }}</strong>
                                        </div>
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            {{ $paketSelesaiAnak->count() }} Paket Selesai
                                        </span>
                                    </div>

                                    @if ($paketSelesaiAnak->isNotEmpty())
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($paketSelesaiAnak as $pkt)
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 px-3 rounded-3 border bg-light bg-opacity-50" style="font-size: 0.82rem;">
                                                    <div>
                                                        <div class="fw-bold text-dark">{{ $pkt->program ?: 'Program Belajar' }} &middot; {{ $pkt->jenis_paket ?: 'Paket' }}</div>
                                                        <small class="text-muted">
                                                            Sesi: {{ $pkt->sesi_terpakai ?? 0 }}/{{ $pkt->total_sesi ?? 0 }}
                                                            @if (! empty($pkt->status_pembayaran))
                                                                &bull; Pembayaran: {{ $pkt->status_pembayaran }}
                                                            @endif
                                                        </small>
                                                    </div>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                        Selesai
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center py-2 text-muted" style="font-size: 0.8rem;">
                                            Belum ada riwayat paket kursus yang berstatus Selesai.
                                        </div>
                                    @endif
                                </div>

                                {{-- B-54: Daftar Topik Materi & Unduh Modul Belajar (Portal Orang Tua) --}}
                                @php
                                    $materiAnak = ($materiPerAnak ?? [])[$s->id_siswa] ?? collect();
                                @endphp
                                <div class="mt-3 p-3 rounded-3 border bg-white">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <div>
                                            <div class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">MATERI &amp; MODUL BELAJAR</div>
                                            <strong class="text-dark" style="font-size: 0.9rem;">Topik Kelas {{ $s->nama_panggilan ?? $s->nama_lengkap }}</strong>
                                        </div>
                                        <span class="badge bg-info-subtle text-info-emphasis border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            {{ $materiAnak->count() }} Materi
                                        </span>
                                    </div>

                                    @if ($materiAnak->isNotEmpty())
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($materiAnak as $mt)
                                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 p-2 px-3 rounded-3 border bg-light bg-opacity-50" style="font-size: 0.82rem;">
                                                    <div class="min-w-0">
                                                        <div class="fw-bold text-dark d-flex align-items-center flex-wrap gap-2">
                                                            <span>{{ $mt->judul_topik }}</span>
                                                            <span class="badge {{ $mt->is_tuntas ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' }} rounded-pill px-2 py-0" style="font-size: 0.68rem;">
                                                                {{ $mt->is_tuntas ? 'Tuntas' : 'Berlangsung' }}
                                                            </span>
                                                        </div>
                                                        @if (! empty($mt->deskripsi))
                                                            <div class="text-muted mt-1" style="font-size: 0.76rem;">{{ $mt->deskripsi }}</div>
                                                        @endif
                                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                            <i class="bi bi-calendar3 me-1"></i>{{ $mt->jadwal?->formatted_tanggal ?? '-' }}
                                                            @if ($mt->jadwal)
                                                                &bull; {{ $mt->jadwal->program ?: $mt->jadwal->kelas }}
                                                            @endif
                                                        </div>
                                                    </div>
                                                    @if ($mt->hasModul())
                                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                            <a href="{{ route('materi.preview', $mt->id) }}" target="_blank"
                                                                class="btn btn-sm btn-outline-primary rounded-pill py-1 px-2" style="font-size: 0.74rem;">
                                                                <i class="bi bi-eye me-1"></i>Lihat
                                                            </a>
                                                            <a href="{{ route('materi.download', $mt->id) }}"
                                                                class="btn btn-sm btn-primary rounded-pill py-1 px-3 fw-semibold" style="font-size: 0.74rem;">
                                                                <i class="bi bi-download me-1"></i>Unduh Modul
                                                            </a>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center py-3 text-muted" style="font-size: 0.82rem;">
                                            <i class="bi bi-journal-x d-block fs-4 mb-1 opacity-50"></i>
                                            Belum ada topik materi atau modul belajar yang dibagikan Tutor.
                                        </div>
                                    @endif
                                </div>

                                {{-- B-53: Rapor Rubrik Kualitatif & Catatan Ulasan Tutor (Portal Orang Tua) --}}
                                @php
                                    $raporAnak = ($raporPerAnak ?? [])[$s->id_siswa] ?? ['evaluasi_sesi' => collect(), 'rapor_akhir' => null, 'has_data' => false];
                                    $raporAkhirAnak = $raporAnak['rapor_akhir'] ?? null;
                                    $evaluasiAnak = $raporAnak['evaluasi_sesi'] ?? collect();
                                @endphp
                                <div class="mt-3 p-3 bg-white rounded-3 border" id="raporAnakSection{{ $s->id_siswa }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                        <div>
                                            <div class="text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.5px;">RAPOR RUBRIK KUALITATIF & CATATAN TUTOR</div>
                                            <strong class="text-dark" style="font-size: 0.9rem;">Perkembangan Belajar {{ $s->nama_panggilan ?? $s->nama_lengkap }}</strong>
                                        </div>
                                        @if ($raporAkhirAnak)
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                                    <i class="bi bi-patch-check-fill me-1"></i>Rapor Akhir Dipublikasikan
                                                </span>
                                                <a href="{{ route('orang-tua.anak.rapor.pdf', ['id' => $s->id_siswa, 'id_rapor' => $raporAkhirAnak->id_rapor]) }}"
                                                   class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-semibold d-inline-flex align-items-center gap-1"
                                                   style="font-size: 0.75rem;">
                                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                                    <span>Unduh E-Rapor PDF</span>
                                                </a>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($raporAkhirAnak || $evaluasiAnak->isNotEmpty())
                                        @if ($raporAkhirAnak)
                                            <div class="p-3 rounded-3 mb-3" style="background: #f0f9ff; border: 1px solid #bae6fd;">
                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-2">
                                                    <span class="fw-bold text-primary" style="font-size: 0.85rem;">
                                                        <i class="bi bi-award-fill me-1"></i>Rapor Akhir Paket ({{ $raporAkhirAnak->program }})
                                                    </span>
                                                    @if ($raporAkhirAnak->dipublikasikan_pada)
                                                        <small class="text-muted" style="font-size: 0.74rem;">
                                                            Dipublikasikan: {{ $raporAkhirAnak->dipublikasikan_pada->format('d M Y') }}
                                                        </small>
                                                    @endif
                                                </div>
                                                <div class="row g-2 mb-2">
                                                    @foreach ((array) $raporAkhirAnak->rangkuman_rubrik as $item)
                                                        <div class="col-12 col-sm-6">
                                                            <div class="p-2 bg-white rounded-2 border d-flex justify-content-between align-items-center gap-2" style="font-size: 0.8rem;">
                                                                <span class="fw-semibold text-dark">{{ $item['nama_aspek'] ?? 'Aspek' }}</span>
                                                                <span class="badge bg-primary-subtle text-primary rounded-pill">
                                                                    {{ $item['label_capaian'] ?? 'Berkembang' }} ({{ $item['rata_rata'] ?? '-' }}/4)
                                                                </span>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <div style="font-size: 0.82rem;" class="text-dark">
                                                    <strong>Kesimpulan Ulasan Tutor:</strong> {{ $raporAkhirAnak->kesimpulan_ulasan }}
                                                </div>
                                                @if (!empty($raporAkhirAnak->pesan_penyemangat))
                                                    <div class="mt-2 pt-2 border-top text-muted" style="font-size: 0.78rem;">
                                                        <i class="bi bi-stars text-warning me-1"></i><em>Pesan penyemangat: "{{ $raporAkhirAnak->pesan_penyemangat }}"</em>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        @if ($evaluasiAnak->isNotEmpty())
                                            <div class="text-muted fw-semibold mb-2" style="font-size: 0.78rem;">
                                                Riwayat Evaluasi Per Sesi ({{ $evaluasiAnak->count() }} sesi terevaluasi)
                                            </div>
                                            <div class="d-flex flex-column gap-2">
                                                @foreach ($evaluasiAnak as $ev)
                                                    <div class="p-2 p-md-3 rounded-3 bg-light border" style="font-size: 0.8rem;">
                                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                                            <strong class="text-dark">{{ $ev->jadwal?->kelas ?? $ev->jadwal?->program ?? 'Sesi Belajar' }}</strong>
                                                            <small class="text-muted">{{ $ev->jadwal?->tanggal ?? $ev->created_at?->format('Y-m-d') }}</small>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                                            @foreach ((array) $ev->nilai_rubrik as $nr)
                                                                <span class="badge bg-white text-dark border rounded-pill fw-normal px-2 py-1" style="font-size: 0.72rem;">
                                                                    {{ $nr['nama_aspek'] ?? 'Aspek' }}: <strong>{{ $nr['label_capaian'] ?? '-' }}</strong>
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                        <div class="text-dark"><strong>Catatan Tutor:</strong> {{ $ev->catatan_ulasan }}</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <div class="text-center py-3 text-muted" style="font-size: 0.82rem;">
                                            <i class="bi bi-journal-text fs-4 d-block mb-1 text-secondary"></i>
                                            Belum ada rapor tersedia untuk {{ $s->nama_panggilan ?? $s->nama_lengkap }}. Evaluasi per sesi dan rapor akhir akan muncul setelah diisi oleh Tutor.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Modals Detail Profil Anak -->
                @foreach($siswaList as $s)
                    <div class="modal fade" id="modalDetailAnak{{ $s->id_siswa ?? $s->id }}" tabindex="-1" aria-labelledby="modalDetailAnakLabel{{ $s->id_siswa ?? $s->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4 border-0 p-3">
                                <div class="modal-header border-0 pb-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="bi bi-person-badge fs-5"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">{{ $s->nama_lengkap ?? $s->nama }}</h6>
                                            <small class="text-muted" style="font-size: 0.75rem;">NISN: {{ $s->nisn ?? '-' }}</small>
                                        </div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body pt-2" style="font-size: 0.84rem;">
                                    <div class="bg-light rounded-3 p-3 mb-3">
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Jenjang & Kelas:</span>
                                                <strong>{{ $s->jenjang ?? 'SD' }} - Kelas {{ $s->kelas ?? '-' }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Tanggal Lahir:</span>
                                                <strong>{{ $s->tanggal_lahir ? \Carbon\Carbon::parse($s->tanggal_lahir)->isoFormat('D MMMM Y') : '-' }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Status Siswa:</span>
                                                <span class="badge bg-success-subtle text-success">{{ $s->status_siswa ?? 'Aktif' }}</span>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block" style="font-size: 0.72rem;">Status Pembayaran:</span>
                                                <span class="badge bg-primary-subtle text-primary">{{ $s->status_pembayaran ?? 'Lunas' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="border rounded-3 p-3 bg-white">
                                        <div class="fw-bold text-dark mb-1" style="font-size: 0.82rem;">Informasi Paket Belajar</div>
                                        <div class="text-muted mb-2" style="font-size: 0.78rem;">{{ $s->paket_belajar ?? 'Junior Robotics' }}</div>
                                        <div class="d-flex justify-content-between align-items-center" style="font-size: 0.76rem;">
                                            <span>Total Sesi: <strong>{{ $s->total_sesi ?? 12 }} Pertemuan</strong></span>
                                            <span>Sesi Terpakai: <strong>{{ $s->sesi_terpakai ?? 0 }} Sesi</strong></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-0 pt-0">
                                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                    Belum ada data siswa terdaftar di bawah keluarga ini.
                </div>
            @endif
        </div>

        <!-- Section 4: Tombol Bantuan & Logout -->
        <div class="portal-card p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h6 class="fw-bold mb-1 text-dark" style="font-size: 0.95rem;">Butuh Bantuan Administrasi atau Jadwal?</h6>
                <small class="text-muted" style="font-size: 0.8rem;">Hubungi Customer Support Racer Robotic jika ada kendala paket belajar atau presensi anak.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="https://wa.me/6281234567890?text=Halo%20Admin%20Racer,%20saya%20wali%20dari%20{{ urlencode($keluarga->nama_keluarga ?? 'Siswa') }}"
                    target="_blank" class="btn btn-outline-success rounded-pill px-3 py-2 fw-semibold d-flex align-items-center gap-1" style="font-size: 0.84rem;">
                    <i class="bi bi-whatsapp"></i> Chat Admin WA
                </a>
            </div>
        </div>

    </main>

    <!-- Modal Edit Kontak & Domisili Keluarga -->
    <div class="modal fade" id="modalEditKontakDomisili" tabindex="-1" aria-labelledby="modalEditKontakDomisiliLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 p-3 shadow-lg">
                <div class="modal-header border-0 pb-1">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="bi bi-pencil-square fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark" id="modalEditKontakDomisiliLabel">Ubah Kontak & Domisili Keluarga</h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Validasi kepemilikan sesi di server aktif</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('orang-tua.profil.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body pt-2" style="font-size: 0.85rem;">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">
                                Nomor WhatsApp Anda (Aktif) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-whatsapp text-success"></i></span>
                                <input type="text" name="nomor_whatsapp_sendiri" class="form-control"
                                    value="{{ old('nomor_whatsapp_sendiri', $orangTua->nomor_whatsapp ?? session('whatsapp_wali') ?? '') }}"
                                    placeholder="Contoh: 081298765432" required>
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Format sah: diawali 08, 62, atau +62 (9-16 digit).</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">
                                Alamat Domisili Keluarga <span class="text-danger">*</span>
                            </label>
                            <textarea name="alamat_domisili" class="form-control" rows="2"
                                placeholder="Jalan, nomor rumah, RT/RW..." required>{{ old('alamat_domisili', $keluarga->alamat_domisili ?? '') }}</textarea>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">Kota / Kabupaten</label>
                                <input type="text" name="kota_kabupaten" class="form-control form-control-sm"
                                    value="{{ old('kota_kabupaten', $keluarga->kota_kabupaten ?? '') }}" placeholder="Contoh: Jakarta Selatan">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">Kecamatan</label>
                                <input type="text" name="kecamatan" class="form-control form-control-sm"
                                    value="{{ old('kecamatan', $keluarga->kecamatan ?? '') }}" placeholder="Contoh: Tebet">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">Kelurahan</label>
                                <input type="text" name="kelurahan" class="form-control form-control-sm"
                                    value="{{ old('kelurahan', $keluarga->kelurahan ?? '') }}" placeholder="Contoh: Tebet Barat">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light rounded-pill px-3 py-1 text-secondary" data-bs-dismiss="modal" style="font-size: 0.84rem;">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-1 fw-semibold shadow-sm" style="background-color: var(--primary-blue); font-size: 0.84rem;">
                            <i class="bi bi-save me-1"></i> Simpan Kontak & Domisili
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Kelola / Tambah Secondary Parent -->
    <div class="modal fade" id="modalEditSecondaryParent" tabindex="-1" aria-labelledby="modalEditSecondaryParentLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 p-3 shadow-lg">
                <div class="modal-header border-0 pb-1">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white p-2" style="width: 40px; height: 40px; background-color: #6366f1;">
                            <i class="bi bi-people-fill fs-5"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark" id="modalEditSecondaryParentLabel">
                                {{ $secondaryParent ? 'Kelola Wali Pendamping (Secondary Parent)' : 'Tambah Wali Pendamping (Secondary Parent)' }}
                            </h6>
                            <small class="text-muted" style="font-size: 0.75rem;">Maksimal 1 orang tua pendamping per keluarga</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('orang-tua.secondary-parent.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body pt-2" style="font-size: 0.85rem;">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">
                                Nama Lengkap Wali Pendamping <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="nama_secondary_parent" class="form-control"
                                value="{{ old('nama_secondary_parent', $secondaryParent->nama_lengkap ?? '') }}"
                                placeholder="Contoh: Bpk. Bambang Pratama" required>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">
                                    Hubungan <span class="text-danger">*</span>
                                </label>
                                <select name="hubungan_secondary_parent" class="form-select form-select-sm" required>
                                    @php $currentHub = old('hubungan_secondary_parent', $secondaryParent->hubungan ?? 'Ayah'); @endphp
                                    <option value="Ayah" {{ $currentHub === 'Ayah' ? 'selected' : '' }}>Ayah</option>
                                    <option value="Ibu" {{ $currentHub === 'Ibu' ? 'selected' : '' }}>Ibu</option>
                                    <option value="Wali" {{ $currentHub === 'Wali' ? 'selected' : '' }}>Wali</option>
                                    <option value="Kakek" {{ $currentHub === 'Kakek' ? 'selected' : '' }}>Kakek</option>
                                    <option value="Nenek" {{ $currentHub === 'Nenek' ? 'selected' : '' }}>Nenek</option>
                                    <option value="Paman" {{ $currentHub === 'Paman' ? 'selected' : '' }}>Paman</option>
                                    <option value="Bibi" {{ $currentHub === 'Bibi' ? 'selected' : '' }}>Bibi</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">
                                    No. WhatsApp <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="nomor_whatsapp_secondary_parent" class="form-control form-control-sm"
                                    value="{{ old('nomor_whatsapp_secondary_parent', $secondaryParent->nomor_whatsapp ?? '') }}"
                                    placeholder="0812xxxxxxx" required>
                            </div>
                        </div>

                        @if(!$secondaryParent)
                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                <span class="fw-bold text-dark d-block mb-2" style="font-size: 0.8rem;">
                                    <i class="bi bi-shield-lock-fill text-primary me-1"></i>Kredensial Akun Login Wali Pendamping
                                </span>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="form-label text-muted mb-1" style="font-size: 0.75rem;">Username (Opsional)</label>
                                        <input type="text" name="username_secondary_parent" class="form-control form-control-sm font-monospace" placeholder="ayah.kenzo">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label text-muted mb-1" style="font-size: 0.75rem;">Password (Opsional)</label>
                                        <input type="password" name="password_secondary_parent" class="form-control form-control-sm" placeholder="Minimal 6 karakter">
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">
                                    Ganti Password Akun (Opsional)
                                </label>
                                <input type="password" name="password_secondary_parent" class="form-control form-control-sm" placeholder="Kosongkan jika tidak ingin mengubah password">
                            </div>

                            <div class="form-check p-3 bg-danger-subtle rounded-3 border border-danger-subtle">
                                <input class="form-check-input text-danger" type="checkbox" name="hapus_secondary_parent" value="1" id="checkHapusSecondary">
                                <label class="form-check-label text-danger fw-semibold" for="checkHapusSecondary" style="font-size: 0.8rem;">
                                    Hapus / Lepaskan Wali Pendamping ini dari Akun Keluarga
                                </label>
                                <small class="d-block text-muted" style="font-size: 0.72rem;">Tindakan ini akan menghapus akses login wali pendamping.</small>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer border-0 pt-0 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light rounded-pill px-3 py-1 text-secondary" data-bs-dismiss="modal" style="font-size: 0.84rem;">Batal</button>
                        <button type="submit" class="btn text-white rounded-pill px-4 py-1 fw-semibold shadow-sm" style="background-color: #6366f1; font-size: 0.84rem;">
                            <i class="bi bi-save me-1"></i> Simpan Data Secondary Parent
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ubah Kata Sandi Mandiri (B-44) -->
    <div class="modal fade" id="modalUbahPasswordMandiri" tabindex="-1" aria-labelledby="modalUbahPasswordMandiriLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
                <div class="modal-header border-0 pb-2 bg-light">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white"
                            style="width: 34px; height: 34px; background-color: #3b4b7c;">
                            <i class="bi bi-key-fill"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark" id="modalUbahPasswordMandiriLabel">Ubah Kata Sandi Mandiri</h6>
                            <small class="text-muted" style="font-size: 0.74rem;">Verifikasi kata sandi lama sebelum menyimpan sandi baru</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('orang-tua.password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Kata Sandi Lama <span class="text-danger">*</span></label>
                            <input type="password" name="password_lama" class="form-control form-control-sm" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Kata Sandi Baru (min. 8 karakter) <span class="text-danger">*</span></label>
                            <input type="password" name="password_baru" class="form-control form-control-sm" minlength="8" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Konfirmasi Kata Sandi Baru <span class="text-danger">*</span></label>
                            <input type="password" name="password_baru_confirmation" class="form-control form-control-sm" minlength="8" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light rounded-pill px-3 py-1 text-secondary" data-bs-dismiss="modal" style="font-size: 0.84rem;">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 py-1 fw-semibold" style="font-size: 0.84rem;">
                            <i class="bi bi-check-lg me-1"></i> Simpan Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Logout -->
    <div class="modal fade" id="modalLogout" tabindex="-1" aria-labelledby="modalLogoutLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
            <div class="modal-content rounded-4 border-0 shadow-lg text-center p-4">
                <div class="modal-body p-2">
                    <div class="mb-3 d-flex justify-content-center">
                        <div class="rounded-circle d-flex align-items-center justify-content-center"
                            style="width: 65px; height: 65px; background-color: #fee2e2; color: #dc2626;">
                            <i class="bi bi-box-arrow-right fs-2"></i>
                        </div>
                    </div>
                    <h5 class="fw-bold text-dark mb-2" id="modalLogoutLabel">Konfirmasi Keluar</h5>
                    <p class="text-muted mb-4" style="font-size: 0.85rem;">
                        Apakah Anda yakin ingin keluar dari Portal Orang Tua? Sesi login Anda akan ditutup secara aman.
                    </p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <div class="d-flex justify-content-center gap-2">
                            <button type="button" class="btn btn-light rounded-pill px-4 py-2 text-secondary fw-semibold"
                                data-bs-dismiss="modal" style="font-size: 0.85rem;">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-danger rounded-pill px-4 py-2 fw-semibold shadow-sm"
                                style="font-size: 0.85rem;">
                                Ya, Keluar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mencegah cache browser (bfcache) saat tombol Back ditekan
        window.addEventListener('pageshow', function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });

        // Backlog B-42: Child Switcher interaktif instan tanpa reload / login ulang
        document.addEventListener('DOMContentLoaded', function () {
            const tabButtons = document.querySelectorAll('.child-tab-btn');
            const cardPanes = document.querySelectorAll('.child-card-pane');

            tabButtons.forEach(button => {
                button.addEventListener('click', function () {
                    const targetChildId = this.getAttribute('data-child-id');
                    if (!targetChildId) return;

                    // Update styling semua tombol switcher
                    tabButtons.forEach(btn => {
                        btn.classList.remove('btn-primary', 'text-white', 'shadow-sm', 'active');
                        btn.classList.add('btn-outline-primary', 'bg-white', 'text-primary');
                        btn.setAttribute('aria-selected', 'false');

                        const avatar = btn.querySelector('.child-tab-avatar');
                        if (avatar) {
                            avatar.classList.remove('bg-white', 'text-primary');
                            avatar.classList.add('bg-primary', 'text-white');
                        }
                        const badge = btn.querySelector('.child-tab-level');
                        if (badge) {
                            badge.classList.remove('bg-white', 'text-primary');
                            badge.classList.add('bg-primary-subtle', 'text-primary');
                        }
                    });

                    // Set tombol yang diklik menjadi aktif
                    this.classList.remove('btn-outline-primary', 'bg-white', 'text-primary');
                    this.classList.add('btn-primary', 'text-white', 'shadow-sm', 'active');
                    this.setAttribute('aria-selected', 'true');

                    const activeAvatar = this.querySelector('.child-tab-avatar');
                    if (activeAvatar) {
                        activeAvatar.classList.remove('bg-primary', 'text-white');
                        activeAvatar.classList.add('bg-white', 'text-primary');
                    }
                    const activeBadge = this.querySelector('.child-tab-level');
                    if (activeBadge) {
                        activeBadge.classList.remove('bg-primary-subtle', 'text-primary');
                        activeBadge.classList.add('bg-white', 'text-primary');
                    }

                    // Tampilkan kartu profil anak yang dipilih secara instan tanpa reload halaman
                    cardPanes.forEach(pane => {
                        if (pane.getAttribute('data-child-id') === targetChildId) {
                            pane.classList.remove('d-none');
                        } else {
                            pane.classList.add('d-none');
                        }
                    });

                    // Sinkronkan parameter URL ?anak_id=... secara halus tanpa full reload
                    if (window.history && window.history.replaceState) {
                        const url = new URL(window.location);
                        url.searchParams.set('anak_id', targetChildId);
                        window.history.replaceState({}, '', url);
                    }
                });
            });
        });
    </script>
</body>

</html>
