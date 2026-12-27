<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direktori Data Induk Siswa - RACER ROBOTIC</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/racer-logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
        }
        .dir-card {
            background: #ffffff;
            border: 1px solid #eef2f6;
            border-radius: 16px;
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        }
        .quota-bar {
            height: 6px;
            border-radius: 50rem;
            background-color: #e2e8f0;
            overflow: hidden;
            min-width: 90px;
        }
        .quota-bar-fill {
            height: 100%;
            border-radius: 50rem;
            background: linear-gradient(90deg, #1570EF, #0ea5e9);
        }
        .quota-bar-fill.low {
            background: linear-gradient(90deg, #f59e0b, #ef4444);
        }
    </style>
</head>

<body>
    <header class="bg-white border-bottom px-3 px-md-4 py-3 sticky-top">
        <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2" style="max-width: 1400px;">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('admin') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
                </a>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Direktori Data Induk Siswa</h5>
                    <small class="text-muted">Pencarian dan filter seluruh siswa, kontak wali, program, dan sisa kuota (B-16)</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.export.students', array_filter([
                    'q' => $search ?? '',
                    'jenjang' => $filterJenjang ?? '',
                    'program' => $filterProgram ?? '',
                    'status_paket' => $filterStatusPaket ?? '',
                    'status_siswa' => $filterStatusSiswa ?? '',
                ], fn ($v) => $v !== '')) }}"
                    class="btn btn-success btn-sm rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1">
                    <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    <span>Ekspor CSV</span>
                </a>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold">
                    <i class="bi bi-people-fill me-1"></i>{{ $siswaList->count() }} Siswa
                </span>
            </div>
        </div>
    </header>

    <main class="container-fluid px-3 px-md-5 py-4" style="max-width: 1400px;">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Search & Filter Bar -->
        <div class="dir-card p-3 p-md-4 mb-4">
            <form method="GET" action="{{ route('admin.siswa.direktori') }}" class="row g-2 g-md-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="inputSearchSiswa" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Cari Nama Siswa / Keluarga / Wali</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="inputSearchSiswa" name="q" class="form-control border-start-0"
                            placeholder="Ketik nama siswa, panggilan, NISN, atau keluarga..." value="{{ $search }}">
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label for="selectJenjang" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Jenjang</label>
                    <select id="selectJenjang" name="jenjang" class="form-select form-select-sm rounded-3">
                        <option value="">Semua Jenjang</option>
                        @foreach ($daftarJenjang as $j)
                            <option value="{{ $j }}" {{ $filterJenjang === $j ? 'selected' : '' }}>{{ $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="selectProgram" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Program</label>
                    <select id="selectProgram" name="program" class="form-select form-select-sm rounded-3">
                        <option value="">Semua Program</option>
                        @foreach ($daftarProgram as $prog)
                            <option value="{{ $prog }}" {{ $filterProgram === $prog ? 'selected' : '' }}>{{ $prog }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label for="selectStatusPaket" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Status Paket</label>
                    <select id="selectStatusPaket" name="status_paket" class="form-select form-select-sm rounded-3">
                        <option value="">Semua Status</option>
                        @foreach ($daftarStatusPaket as $st)
                            <option value="{{ $st }}" {{ $filterStatusPaket === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-1">
                    <label for="selectStatusSiswa" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Keaktifan</label>
                    <select id="selectStatusSiswa" name="status_siswa" class="form-select form-select-sm rounded-3">
                        <option value="">Semua</option>
                        @foreach ($daftarStatusSiswa ?? ['Aktif', 'Non-Aktif', 'Alumni'] as $ss)
                            <option value="{{ $ss }}" {{ ($filterStatusSiswa ?? '') === $ss ? 'selected' : '' }}>{{ $ss }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold flex-grow-1">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="{{ route('admin.siswa.direktori') }}" class="btn btn-light border btn-sm rounded-pill px-3">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tabel Direktori Data Induk Siswa -->
        <div class="dir-card p-3 p-md-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                        <tr>
                            <th>Nama Siswa</th>
                            <th>Jenjang</th>
                            <th>Wali &amp; WhatsApp</th>
                            <th>Program Aktif</th>
                            <th>Sisa Kuota</th>
                            <th>Status Paket</th>
                            <th>Status Siswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($siswaList as $s)
                            @php
                                $persen = $s->total_sesi > 0 ? min(100, round(($s->sesi_terpakai / $s->total_sesi) * 100)) : 0;
                                $isLow = $s->total_sesi > 0 && $s->sisa_kuota <= 2;
                                $statusLower = strtolower(trim((string) $s->status_paket));
                                $statusBayarLower = strtolower(trim((string) ($s->status_pembayaran ?? '')));
                                $isMenunggu = in_array($statusLower, ['', 'menunggu aktivasi', 'belum aktif'], true) || ($statusLower === 'aktif' && $statusBayarLower === 'belum bayar');
                                $labelStatus = $isMenunggu ? 'Menunggu Aktivasi' : $s->status_paket;
                                $badgeClass = match (true) {
                                    $isMenunggu => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    $statusLower === 'aktif' => 'bg-success-subtle text-success border border-success-subtle',
                                    $statusLower === 'selesai' => 'bg-secondary-subtle text-secondary border',
                                    $statusLower === 'belum bayar' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    default => 'bg-light text-muted border',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $s->nama_lengkap }}</div>
                                    <small class="text-muted">
                                        Panggilan: {{ $s->nama_panggilan }}
                                        @if ($s->nisn !== '-')
                                            &middot; NISN: {{ $s->nisn }}
                                        @endif
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-2 py-1">
                                        {{ $s->jenjang }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.74rem;">Kelas {{ $s->kelas }}</div>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $s->nama_wali }}</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">
                                        <i class="bi bi-whatsapp text-success me-1"></i>{{ $s->nomor_whatsapp }}
                                    </div>
                                    @if ($s->nama_keluarga !== '-')
                                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $s->nama_keluarga }}</small>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $s->program }}</div>
                                    <small class="text-muted" style="font-size: 0.74rem;">{{ str_replace(['â€¢', 'Â·'], '·', (string) $s->paket_belajar) }}</small>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1" style="font-size: 0.78rem;">
                                        <strong class="{{ $isLow ? 'text-danger' : 'text-dark' }}">Sisa {{ $s->sisa_kuota }} sesi</strong>
                                        <span class="text-muted">{{ $s->sesi_terpakai }}/{{ $s->total_sesi }}</span>
                                    </div>
                                    <div class="quota-bar">
                                        <div class="quota-bar-fill {{ $isLow ? 'low' : '' }}" style="width: {{ $persen }}%;"></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $badgeClass }} rounded-pill px-3 py-1">
                                        {{ $labelStatus }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                        @if ($statusBayarLower === 'belum bayar')
                                            Belum Bayar
                                        @else
                                            {{ $s->status_pembayaran }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.siswa.status.update', $s->id_siswa) }}" class="m-0">
                                        @csrf
                                        @method('PUT')
                                        <select name="status_siswa" class="form-select form-select-sm rounded-3" style="min-width: 118px; font-size: 0.78rem;" onchange="this.form.submit()">
                                            @foreach (['Aktif', 'Non-Aktif', 'Alumni'] as $optStatus)
                                                <option value="{{ $optStatus }}" {{ ($s->status_siswa ?? 'Aktif') === $optStatus ? 'selected' : '' }}>
                                                    {{ $optStatus }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-search fs-2 d-block mb-2 opacity-50"></i>
                                    <div class="fw-semibold text-dark mb-1">Tidak ada siswa yang cocok</div>
                                    <small>Coba ubah kata kunci pencarian atau reset kombinasi filter di atas.</small>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
