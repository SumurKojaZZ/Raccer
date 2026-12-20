<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\LogKoreksiPresensi;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Service untuk mengelola alur presensi dua arah:
 * 1. Presensi mandiri oleh Siswa ("Aku Hadir!" -> Menunggu Konfirmasi) [B-57]
 * 2. Konfirmasi presensi final oleh Tutor (Hadir/Izin/Sakit/Hangus) [B-30]
 */
class PresensiService
{
    public const STATUS_FINAL_TUTOR = ['Hadir', 'Izin', 'Sakit', 'Hangus'];

    public function __construct(
        private readonly KuotaPaketService $kuotaPaketService,
    ) {
    }

    /**
     * Siswa menekan tombol "Aku Hadir!" pada jadwal kelasnya (B-57).
     * Status berubah menjadi "Menunggu Konfirmasi" dan belum memotong kuota sesi.
     *
     * @throws ValidationException
     */
    public function tandaiHadirMandiriSiswa(Siswa $siswa, int $idJadwal): PesertaJadwal
    {
        $peserta = PesertaJadwal::where('id_jadwal', $idJadwal)
            ->where('id_siswa', $siswa->id_siswa)
            ->first();

        if (!$peserta) {
            throw ValidationException::withMessages([
                'id_jadwal' => ['Kamu belum terdaftar sebagai peserta pada jadwal kelas ini.'],
            ]);
        }

        if (in_array($peserta->status_kehadiran, self::STATUS_FINAL_TUTOR, true)) {
            throw ValidationException::withMessages([
                'status_kehadiran' => ["Presensi kamu untuk sesi ini sudah dikonfirmasi Tutor ({$peserta->status_kehadiran})."],
            ]);
        }

        $peserta->status_kehadiran = 'Menunggu Konfirmasi';
        $peserta->save();

        return $peserta->fresh();
    }

    /**
     * Tutor menyimpan dan mengonfirmasi presensi final peserta pada suatu jadwal (B-30, B-31, B-02).
     *
     * @param  array<int, array{id_siswa: int, status_kehadiran: string, catatan?: ?string}>  $items
     * @return array{
     *     total_diproses: int,
     *     paket_ditutup_count: int,
     *     hasil: array<int, array<string, mixed>>
     * }
     *
     * @throws ValidationException
     */
    public function simpanPresensiTutor(Jadwal $jadwal, array $items): array
    {
        return DB::transaction(function () use ($jadwal, $items): array {
            $hasil = [];
            $paketDitutupCount = 0;

            foreach ($items as $item) {
                $idSiswa = (int) ($item['id_siswa'] ?? 0);
                $status = trim((string) ($item['status_kehadiran'] ?? ''));
                $catatan = isset($item['catatan']) ? (string) $item['catatan'] : null;

                if (!in_array($status, self::STATUS_FINAL_TUTOR, true)) {
                    throw ValidationException::withMessages([
                        'presensi' => ["Status kehadiran '{$status}' tidak valid. Gunakan: Hadir, Izin, Sakit, atau Hangus."],
                    ]);
                }

                $peserta = PesertaJadwal::where('id_jadwal', $jadwal->id)
                    ->where('id_siswa', $idSiswa)
                    ->first();

                if (!$peserta) {
                    continue;
                }

                $update = $this->kuotaPaketService->terapkanPerubahanKuota($peserta, $status, $catatan);
                if ($update['paket_ditutup']) {
                    $paketDitutupCount++;
                }

                $hasil[] = [
                    'id_siswa' => $idSiswa,
                    'status_kehadiran' => $update['peserta']->status_kehadiran,
                    'delta_sesi' => $update['delta_sesi'],
                    'paket_ditutup' => $update['paket_ditutup'],
                    'indikator' => $update['indikator'],
                ];
            }

            if ($jadwal->status === 'Terjadwal' && count($hasil) > 0) {
                $jadwal->status = 'Selesai';
                $jadwal->save();
            }

            return [
                'total_diproses' => count($hasil),
                'paket_ditutup_count' => $paketDitutupCount,
                'hasil' => $hasil,
            ];
        });
    }

    /**
     * Koreksi (override) status presensi oleh Admin secara atomik (B-24).
     * Menyelaraskan sisa kuota paket melalui KuotaPaketService dan mencatat audit log.
     *
     * @return array{
     *     peserta: PesertaJadwal,
     *     status_lama: ?string,
     *     status_baru: string,
     *     delta_sesi: int,
     *     paket_ditutup: bool,
     *     indikator: array<string, mixed>,
     *     log: LogKoreksiPresensi
     * }
     *
     * @throws ValidationException
     */
    public function koreksiPresensiAdmin(
        Jadwal $jadwal,
        int $idSiswa,
        string $statusBaru,
        string $alasan,
        User $admin
    ): array {
        $statusClean = trim($statusBaru);
        $alasanClean = trim($alasan);

        if (! in_array($statusClean, self::STATUS_FINAL_TUTOR, true)) {
            throw ValidationException::withMessages([
                'status_kehadiran' => ["Status kehadiran '{$statusClean}' tidak valid. Gunakan: Hadir, Izin, Sakit, atau Hangus."],
            ]);
        }

        if (mb_strlen($alasanClean) < 5) {
            throw ValidationException::withMessages([
                'alasan' => ['Alasan koreksi presensi wajib diisi minimal 5 karakter.'],
            ]);
        }

        return DB::transaction(function () use ($jadwal, $idSiswa, $statusClean, $alasanClean, $admin): array {
            $peserta = PesertaJadwal::query()
                ->where('id_jadwal', $jadwal->id)
                ->where('id_siswa', $idSiswa)
                ->lockForUpdate()
                ->first();

            if (! $peserta) {
                throw ValidationException::withMessages([
                    'id_siswa' => ['Peserta siswa tidak ditemukan pada jadwal kelas ini.'],
                ]);
            }

            $statusLama = $peserta->status_kehadiran;
            $catatanOverride = "[Koreksi Admin: {$admin->name}] {$alasanClean}";

            $update = $this->kuotaPaketService->terapkanPerubahanKuota($peserta, $statusClean, $catatanOverride);

            $log = LogKoreksiPresensi::query()->create([
                'id_jadwal' => (int) $jadwal->id,
                'id_siswa' => $idSiswa,
                'id_peserta_jadwal' => $peserta->id ?? $peserta->id_peserta_jadwal ?? null,
                'status_lama' => $statusLama,
                'status_baru' => $statusClean,
                'delta_sesi' => (int) $update['delta_sesi'],
                'alasan' => $alasanClean,
                'pelaku_id' => $admin->id,
                'pelaku_nama' => $admin->name,
                'pelaku_role' => $admin->role ?: 'Admin',
            ]);

            return [
                'peserta' => $update['peserta'],
                'status_lama' => $statusLama,
                'status_baru' => $statusClean,
                'delta_sesi' => (int) $update['delta_sesi'],
                'paket_ditutup' => (bool) $update['paket_ditutup'],
                'indikator' => $update['indikator'],
                'log' => $log,
            ];
        });
    }

    /**
     * Ambil daftar audit log koreksi presensi Admin (B-24).
     *
     * @return Collection<int, LogKoreksiPresensi>
     */
    public function getLogKoreksi(?int $idJadwal = null, ?int $idSiswa = null): Collection
    {
        if (! Schema::hasTable('log_koreksi_presensi')) {
            return new Collection();
        }

        return LogKoreksiPresensi::query()
            ->when($idJadwal !== null, fn ($q) => $q->where('id_jadwal', $idJadwal))
            ->when($idSiswa !== null, fn ($q) => $q->where('id_siswa', $idSiswa))
            ->orderByDesc('id')
            ->get();
    }
}
