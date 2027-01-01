<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\PesertaJadwal;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rekap kehadiran bulanan untuk Tutor (B-33) dan Admin (B-26).
 */
class RekapKehadiranService
{
    /**
     * Ambil daftar identifier nama tutor yang sah milik pengguna (anti-IDOR).
     *
     * @return array<int, string>
     */
    public function resolveTutorIdentifiers(User $user): array
    {
        $identifiers = [];

        if (! empty($user->name)) {
            $identifiers[] = mb_strtolower(trim((string) $user->name));
        }

        if (Schema::hasTable('pengguna') && Schema::hasTable('tutor') && ! empty($user->username)) {
            $pengguna = DB::table('pengguna')->where('username', $user->username)->first();
            if ($pengguna) {
                $tutorProfile = Tutor::where('id_pengguna', $pengguna->id_pengguna)->first();
                if ($tutorProfile) {
                    foreach (['nama_lengkap', 'nama_panggilan', 'nama_gelar'] as $field) {
                        $val = trim((string) ($tutorProfile->{$field} ?? ''));
                        if ($val !== '') {
                            $identifiers[] = mb_strtolower($val);
                        }
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($identifiers)));
    }

    /**
     * B-33: Rekap kehadiran bulanan khusus kelas yang diampu oleh Tutor login.
     *
     * @return array{
     *     bulan: int,
     *     tahun: int,
     *     periode_label: string,
     *     summary: array{total_sesi: int, hadir: int, izin_sakit: int, hangus: int, total_presensi: int},
     *     per_kelas: array<int, array{
     *         id_jadwal: int,
     *         tanggal: string,
     *         program: string,
     *         kelas: string,
     *         tutor: string,
     *         hadir: int,
     *         izin_sakit: int,
     *         hangus: int,
     *         total_peserta: int
     *     }>
     * }
     */
    public function rekapUntukTutor(User $user, int $bulan, int $tahun): array
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $periode = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $periodeLabel = $periode->locale('id')->isoFormat('MMMM Y');

        $emptyResult = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $periodeLabel,
            'summary' => [
                'total_sesi' => 0,
                'hadir' => 0,
                'izin_sakit' => 0,
                'hangus' => 0,
                'total_presensi' => 0,
            ],
            'per_kelas' => [],
        ];

        if (! Schema::hasTable('jadwal') || ! Schema::hasTable('peserta_jadwal')) {
            return $emptyResult;
        }

        $identifiers = $this->resolveTutorIdentifiers($user);
        if (empty($identifiers)) {
            return $emptyResult;
        }

        $jadwalList = Jadwal::query()
            ->with(['pesertaJadwal'])
            ->whereYear('tanggal', $tahun)
            ->whereMonth('tanggal', $bulan)
            ->orderBy('tanggal', 'asc')
            ->get()
            ->filter(function (Jadwal $jadwal) use ($identifiers): bool {
                $status = mb_strtolower(trim((string) ($jadwal->status ?? '')));
                if ($status === 'dibatalkan') {
                    return false;
                }

                $jadwalTutor = mb_strtolower(trim((string) ($jadwal->tutor_pengampu ?: $jadwal->tutor)));

                return $jadwalTutor !== '' && in_array($jadwalTutor, $identifiers, true);
            })
            ->values();

        $totalHadir = 0;
        $totalIzinSakit = 0;
        $totalHangus = 0;
        $totalPresensi = 0;
        $perKelas = [];

        foreach ($jadwalList as $jadwal) {
            $hadir = 0;
            $izinSakit = 0;
            $hangus = 0;

            foreach ($jadwal->pesertaJadwal as $peserta) {
                $status = $this->normalizeStatus($peserta->status_kehadiran);
                if ($status === 'hadir') {
                    $hadir++;
                } elseif ($status === 'izin_sakit') {
                    $izinSakit++;
                } elseif ($status === 'hangus') {
                    $hangus++;
                }
            }

            $totalPeserta = $jadwal->pesertaJadwal->count();
            $totalHadir += $hadir;
            $totalIzinSakit += $izinSakit;
            $totalHangus += $hangus;
            $totalPresensi += ($hadir + $izinSakit + $hangus);

            $perKelas[] = [
                'id_jadwal' => (int) $jadwal->id,
                'tanggal' => (string) ($jadwal->tanggal ?? ''),
                'program' => (string) ($jadwal->program ?? '-'),
                'kelas' => (string) ($jadwal->kelas ?? $jadwal->program ?? '-'),
                'tutor' => (string) ($jadwal->tutor_pengampu ?: $jadwal->tutor ?: '-'),
                'hadir' => $hadir,
                'izin_sakit' => $izinSakit,
                'hangus' => $hangus,
                'total_peserta' => $totalPeserta,
            ];
        }

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $periodeLabel,
            'summary' => [
                'total_sesi' => $jadwalList->count(),
                'hadir' => $totalHadir,
                'izin_sakit' => $totalIzinSakit,
                'hangus' => $totalHangus,
                'total_presensi' => $totalPresensi,
            ],
            'per_kelas' => $perKelas,
        ];
    }

    /**
     * B-26: Rekap kehadiran bulanan seluruh siswa untuk Admin & ekspor CSV.
     *
     * @return array{
     *     bulan: int,
     *     tahun: int,
     *     periode_label: string,
     *     summary: array{total_siswa: int, hadir: int, izin: int, sakit: int, izin_sakit: int, hangus: int, total_sesi: int},
     *     rows: array<int, array{
     *         id_siswa: int,
     *         nama_lengkap: string,
     *         jenjang: string,
     *         kelas: string,
     *         program: string,
     *         hadir: int,
     *         izin: int,
     *         sakit: int,
     *         izin_sakit: int,
     *         hangus: int,
     *         total_sesi: int
     *     }>
     * }
     */
    public function rekapSeluruhSiswa(int $bulan, int $tahun, ?string $program = null): array
    {
        $bulan = max(1, min(12, $bulan));
        $tahun = max(2020, min(2100, $tahun));
        $periode = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
        $periodeLabel = $periode->locale('id')->isoFormat('MMMM Y');

        $emptyResult = [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $periodeLabel,
            'summary' => [
                'total_siswa' => 0,
                'hadir' => 0,
                'izin' => 0,
                'sakit' => 0,
                'izin_sakit' => 0,
                'hangus' => 0,
                'total_sesi' => 0,
            ],
            'rows' => [],
        ];

        if (! Schema::hasTable('jadwal') || ! Schema::hasTable('peserta_jadwal') || ! Schema::hasTable('siswa')) {
            return $emptyResult;
        }

        $query = PesertaJadwal::query()
            ->with(['siswa', 'jadwal'])
            ->whereHas('jadwal', function ($q) use ($bulan, $tahun, $program): void {
                $q->whereYear('tanggal', $tahun)
                    ->whereMonth('tanggal', $bulan);

                if (Schema::hasColumn('jadwal', 'status')) {
                    $q->where(function ($sub): void {
                        $sub->whereNull('status')
                            ->orWhereRaw('LOWER(status) != ?', ['dibatalkan']);
                    });
                }

                if ($program !== null && trim($program) !== '') {
                    $trimmed = trim($program);
                    $q->where(function ($sub) use ($trimmed): void {
                        $sub->where('program', $trimmed)
                            ->orWhere('kelas', 'like', "%{$trimmed}%");
                    });
                }
            });

        $records = $query->get();

        $grouped = [];
        $totalHadir = 0;
        $totalIzin = 0;
        $totalSakit = 0;
        $totalHangus = 0;

        foreach ($records as $record) {
            $siswa = $record->siswa;
            if (! $siswa) {
                continue;
            }

            $siswaId = (int) ($siswa->id_siswa ?? $record->id_siswa);
            if (! isset($grouped[$siswaId])) {
                $grouped[$siswaId] = [
                    'id_siswa' => $siswaId,
                    'nama_lengkap' => (string) ($siswa->nama_lengkap ?? $siswa->nama_panggilan ?? 'Siswa #'.$siswaId),
                    'jenjang' => (string) ($siswa->jenjang ?? '-'),
                    'kelas' => (string) ($record->jadwal?->kelas ?? $siswa->kelas ?? '-'),
                    'program' => (string) ($record->jadwal?->program ?? $siswa->program ?? '-'),
                    'hadir' => 0,
                    'izin' => 0,
                    'sakit' => 0,
                    'izin_sakit' => 0,
                    'hangus' => 0,
                    'total_sesi' => 0,
                ];
            }

            $rawStatus = mb_strtolower(trim((string) ($record->status_kehadiran ?? '')));
            if ($rawStatus === 'hadir') {
                $grouped[$siswaId]['hadir']++;
                $totalHadir++;
            } elseif ($rawStatus === 'izin') {
                $grouped[$siswaId]['izin']++;
                $grouped[$siswaId]['izin_sakit']++;
                $totalIzin++;
            } elseif ($rawStatus === 'sakit') {
                $grouped[$siswaId]['sakit']++;
                $grouped[$siswaId]['izin_sakit']++;
                $totalSakit++;
            } elseif ($rawStatus === 'hangus') {
                $grouped[$siswaId]['hangus']++;
                $totalHangus++;
            }

            $grouped[$siswaId]['total_sesi']++;
        }

        usort($grouped, static fn (array $a, array $b): int => strcasecmp($a['nama_lengkap'], $b['nama_lengkap']));

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'periode_label' => $periodeLabel,
            'summary' => [
                'total_siswa' => count($grouped),
                'hadir' => $totalHadir,
                'izin' => $totalIzin,
                'sakit' => $totalSakit,
                'izin_sakit' => $totalIzin + $totalSakit,
                'hangus' => $totalHangus,
                'total_sesi' => $records->count(),
            ],
            'rows' => array_values($grouped),
        ];
    }

    /**
     * Normalisasi status presensi ke kelompok B-33: hadir, izin_sakit, hangus, atau lain.
     */
    private function normalizeStatus(?string $status): string
    {
        $normalized = mb_strtolower(trim((string) $status));

        if ($normalized === 'hadir') {
            return 'hadir';
        }

        if (in_array($normalized, ['izin', 'sakit'], true)) {
            return 'izin_sakit';
        }

        if ($normalized === 'hangus') {
            return 'hangus';
        }

        return 'lain';
    }
}
