<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Rapor Akhir Paket - {{ $siswa->nama_lengkap }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 16mm 15mm 18mm 15mm;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10pt;
            color: #1e293b;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 3px solid #3b4b7c;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: middle;
        }
        .logo-img {
            height: 36px;
            width: auto;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h1 {
            margin: 0;
            font-size: 14pt;
            color: #3b4b7c;
            letter-spacing: 0.4px;
        }
        .doc-title p {
            margin: 2px 0 0 0;
            font-size: 8.5pt;
            color: #64748b;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .info-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9.2pt;
        }
        .info-table tr:last-child td {
            border-bottom: none;
        }
        .info-label {
            width: 22%;
            font-weight: bold;
            color: #334155;
            background-color: #f1f5f9;
        }
        .section-title {
            font-size: 11pt;
            font-weight: bold;
            color: #3b4b7c;
            margin: 14px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1.5px solid #e2e8f0;
        }
        .rubrik-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 9pt;
        }
        .rubrik-table th {
            background-color: #3b4b7c;
            color: #ffffff;
            text-align: left;
            padding: 7px 8px;
            font-weight: bold;
            border: 1px solid #3b4b7c;
        }
        .rubrik-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }
        .rubrik-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }
        .stars {
            color: #d97706;
            font-size: 10pt;
            letter-spacing: 1px;
        }
        .badge-capaian {
            display: inline-block;
            background-color: #eef2ff;
            color: #3b4b7c;
            border: 1px solid #c7d2fe;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 8.2pt;
            font-weight: bold;
        }
        .box-ulasan {
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-left: 4px solid #3b4b7c;
            padding: 10px 12px;
            margin-bottom: 12px;
            font-size: 9.4pt;
        }
        .box-penyemangat {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 4px solid #d97706;
            padding: 9px 12px;
            margin-bottom: 14px;
            font-size: 9.2pt;
            font-style: italic;
        }
        .sesi-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.4pt;
            margin-bottom: 14px;
        }
        .sesi-table th {
            background-color: #f1f5f9;
            color: #334155;
            padding: 5px 7px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }
        .sesi-table td {
            padding: 5px 7px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }
        .footer-sign {
            margin-top: 22px;
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        .footer-sign td {
            vertical-align: top;
        }
        .text-muted {
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 50%;">
                    @if (!empty($logoDataUri))
                        <img src="{{ $logoDataUri }}" alt="RACER Robotic & Coding Academy" class="logo-img">
                    @else
                        <strong style="font-size: 13pt; color: #3b4b7c;">RACER ROBOTIC &amp; CODING ACADEMY</strong>
                    @endif
                </td>
                <td class="doc-title" style="width: 50%;">
                    <h1>E-RAPOR AKHIR PAKET</h1>
                    <p>Laporan Perkembangan Belajar Siswa (A4)</p>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Nama Lengkap</td>
            <td style="width: 32%;">{{ $siswa->nama_lengkap }}</td>
            <td class="info-label">Program Belajar</td>
            <td>{{ $rapor->program ?: ($siswa->program ?? '-') }}</td>
        </tr>
        <tr>
            <td class="info-label">Nama Panggilan</td>
            <td>{{ $siswa->nama_panggilan ?? '-' }}</td>
            <td class="info-label">Jenjang / Kelas</td>
            <td>{{ $siswa->jenjang ?? '-' }} / Kelas {{ $siswa->kelas ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">Akun Keluarga</td>
            <td>{{ $keluarga?->nama_keluarga ?? '-' }}</td>
            <td class="info-label">Dipublikasikan</td>
            <td>{{ $rapor->dipublikasikan_pada ? $rapor->dipublikasikan_pada->format('d M Y') : '-' }}</td>
        </tr>
    </table>

    <div class="section-title">Rangkuman Capaian Rubrik</div>
    <table class="rubrik-table">
        <thead>
            <tr>
                <th style="width: 36%;">Aspek Penilaian</th>
                <th style="width: 14%; text-align: center;">Jumlah Sesi</th>
                <th style="width: 14%; text-align: center;">Rata-rata</th>
                <th style="width: 36%;">Tingkat Capaian</th>
            </tr>
        </thead>
        <tbody>
            @forelse ((array) $rapor->rangkuman_rubrik as $item)
                @php
                    $bintang = (int) max(1, min(4, (int) ($item['bintang'] ?? 1)));
                    $starsText = str_repeat('★', $bintang) . str_repeat('☆', 4 - $bintang);
                @endphp
                <tr>
                    <td><strong>{{ $item['nama_aspek'] ?? 'Aspek' }}</strong></td>
                    <td style="text-align: center;">{{ $item['jumlah_sesi'] ?? 1 }} sesi</td>
                    <td style="text-align: center;">{{ $item['rata_rata'] ?? $bintang }} / 4</td>
                    <td>
                        <span class="stars">{{ $starsText }}</span>
                        <span class="badge-capaian">{{ $item['label_capaian'] ?? 'Berkembang' }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-muted" style="text-align: center;">Belum ada rincian rubrik.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Kesimpulan Ulasan Tutor</div>
    <div class="box-ulasan">
        {{ $rapor->kesimpulan_ulasan }}
    </div>

    @if (!empty($rapor->pesan_penyemangat))
        <div class="box-penyemangat">
            <strong>Pesan Penyemangat:</strong> "{{ $rapor->pesan_penyemangat }}"
        </div>
    @endif

    @if ($evaluasiSesi->isNotEmpty())
        <div class="section-title">Riwayat Evaluasi Per Sesi</div>
        <table class="sesi-table">
            <thead>
                <tr>
                    <th style="width: 28%;">Kelas / Jadwal</th>
                    <th style="width: 18%;">Tanggal</th>
                    <th style="width: 54%;">Catatan Ulasan Tutor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($evaluasiSesi as $eval)
                    <tr>
                        <td>{{ $eval->jadwal?->nama_kelas ?? ('Sesi #' . $eval->id_jadwal) }}</td>
                        <td>{{ $eval->jadwal?->tanggal ? \Carbon\Carbon::parse($eval->jadwal->tanggal)->format('d M Y') : '-' }}</td>
                        <td>{{ $eval->catatan_ulasan }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="footer-sign">
        <tr>
            <td style="width: 60%;" class="text-muted">
                Dokumen ini diterbitkan secara resmi melalui Portal Orang Tua RACER Robotic &amp; Coding Academy.<br>
                Dicetak pada: {{ now()->format('d M Y H:i') }}
            </td>
            <td style="width: 40%; text-align: right;">
                <strong>RACER Robotic &amp; Coding Academy</strong><br>
                <span class="text-muted">Tim Akademik &amp; Tutor Pembimbing</span>
            </td>
        </tr>
    </table>
</body>
</html>
