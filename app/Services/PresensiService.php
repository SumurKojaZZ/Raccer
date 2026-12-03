<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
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
}
