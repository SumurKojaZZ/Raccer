<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Riwayat Reschedule - RACER ROBOTIC</title>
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
        .audit-card {
            background: #ffffff;
            border: 1px solid #eef2f6;
            border-radius: 16px;
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        }
    </style>
</head>

<body>
    <header class="bg-white border-bottom px-4 py-3 sticky-top">
        <div class="container-fluid d-flex justify-content-between align-items-center" style="max-width: 1400px;">
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('admin') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Dashboard
                </a>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Log Riwayat Reschedule Kelas</h5>
                    <small class="text-muted">Catatan audit baca-saja seluruh perubahan jadwal kelas (B-25)</small>
                </div>
            </div>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold">
                {{ $riwayatList->count() }} Riwayat
            </span>
        </div>
    </header>

    <main class="container-fluid px-3 px-md-5 py-4" style="max-width: 1400px;">
        <!-- Filter Bar -->
        <div class="audit-card p-3 mb-4">
            <form method="GET" action="{{ route('admin.reschedule.riwayat') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Filter Tanggal</label>
                    <input type="date" name="tanggal" class="form-control form-control-sm rounded-3" value="{{ $filterTanggal }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.82rem;">Filter Tutor</label>
                    <input type="text" name="tutor" class="form-control form-control-sm rounded-3" list="listTutorAudit"
                        placeholder="Ketik nama tutor..." value="{{ $filterTutor }}">
                    <datalist id="listTutorAudit">
                        @foreach ($daftarTutor as $tut)
                            <option value="{{ $tut }}"></option>
                        @endforeach
                    </datalist>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                        <i class="bi bi-funnel me-1"></i>Terapkan Filter
                    </button>
                    <a href="{{ route('admin.reschedule.riwayat') }}" class="btn btn-light btn-sm rounded-pill px-3">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tabel Audit Log -->
        <div class="audit-card p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.86rem;">
                    <thead class="table-light text-muted text-uppercase" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                        <tr>
                            <th>Kelas</th>
                            <th>Tutor</th>
                            <th>Jadwal Lama</th>
                            <th>Jadwal Baru</th>
                            <th>Pelaku</th>
                            <th>Waktu Perubahan</th>
                            <th>Alasan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatList as $log)
                            <tr>
                                <td class="fw-semibold text-dark">
                                    {{ $log->kelas }}
                                    @if (! empty($log->jadwal_id))
                                        <div class="text-muted fw-normal" style="font-size: 0.72rem;">ID Jadwal: #{{ $log->jadwal_id }}</div>
                                    @endif
                                </td>
                                <td>{{ $log->tutor ?: '-' }}</td>
                                <td>
                                    <span class="badge bg-light text-secondary border fw-normal">{{ $log->jadwal_lama }}</span>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold">{{ $log->jadwal_baru }}</span>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $log->pelaku_nama ?: '-' }}</div>
                                    @if (! empty($log->pelaku_role))
                                        <small class="text-muted" style="font-size: 0.72rem;">{{ $log->pelaku_role }}</small>
                                    @endif
                                </td>
                                <td class="text-muted" style="font-size: 0.8rem;">
                                    {{ $log->created_at ? $log->created_at->translatedFormat('d M Y, H:i') : '-' }}
                                </td>
                                <td style="max-width: 260px;">{{ $log->alasan ?: '-' }}</td>
                                <td>
                                    <span class="badge {{ $log->status === 'Disetujui' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill px-2 py-1">
                                        {{ $log->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="bi bi-clock-history fs-2 d-block mb-2 opacity-50"></i>
                                    Belum ada riwayat reschedule yang sesuai dengan filter.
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
