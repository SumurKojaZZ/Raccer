<?php

namespace App\Services;

use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Service untuk mengelola perhitungan, pemotongan otomatis, indikator,
 * dan penutupan otomatis kuota paket belajar siswa (B-31, B-32, B-02, B-48).
 */
class KuotaPaketService
{
    /**
     * Status kehadiran yang memotong 1 kuota sesi pertemuan.
     */
    private const STATUS_POTONG_KUOTA = ['Hadir', 'Hangus'];

    /**
     * Hitung perubahan pemakaian sesi berdasarkan status kehadiran.
     * Hadir / Hangus memotong 1 sesi; Izin / Sakit / lainnya = 0.
     */
    public function apakahMemotongKuota(?string $statusKehadiran): bool
    {
        if ($statusKehadiran === null) {
            return false;
        }

        foreach (self::STATUS_POTONG_KUOTA as $status) {
            if (strcasecmp(trim($statusKehadiran), $status) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Terapkan perubahan status kehadiran pada peserta jadwal beserta
     * pemotongan/penyesuaian kuota otomatis dan penutupan paket (B-31 & B-02).
     *
     * @return array{
     *     peserta: PesertaJadwal,
     *     delta_sesi: int,
     *     paket_ditutup: bool,
     *     indikator: array<string, mixed>
     * }
     */
    public function terapkanPerubahanKuota(
        PesertaJadwal $peserta,
        string $statusBaru,
        ?string $catatan = null
    ): array {
        return DB::transaction(function () use ($peserta, $statusBaru, $catatan): array {
            $statusLama = $peserta->status_kehadiran;
            $potongLama = $this->apakahMemotongKuota($statusLama) ? 1 : 0;
            $potongBaru = $this->apakahMemotongKuota($statusBaru) ? 1 : 0;
            $deltaSesi = $potongBaru - $potongLama;

            $peserta->status_kehadiran = $statusBaru;
            if ($catatan !== null) {
                $peserta->catatan = trim($catatan);
            }
            $peserta->save();

            $paket = $this->resolvePaketSiswa($peserta);
            $siswa = Siswa::find($peserta->id_siswa);

            $paketDitutup = false;
            $totalSesi = 12;
            $sesiTerpakai = 0;
            $statusPaket = 'Aktif';

            if ($paket) {
                $totalSesi = max(1, (int) $paket->total_sesi);
                $sesiBaru = max(0, min($totalSesi, (int) $paket->sesi_terpakai + $deltaSesi));
                $sisaSesi = max(0, $totalSesi - $sesiBaru);

                if ($sisaSesi === 0) {
                    $statusPaket = 'Selesai';
                    $paketDitutup = true;
                } elseif ($paket->status_paket === 'Selesai' && $sisaSesi > 0) {
                    $statusPaket = 'Aktif';
                } else {
                    $statusPaket = $paket->status_paket ?? 'Aktif';
                }

                $paket->sesi_terpakai = $sesiBaru;
                $paket->status_paket = $statusPaket;
                $paket->save();

                $sesiTerpakai = $sesiBaru;
            }

            if ($siswa) {
                if ($paket) {
                    $siswa->sesi_terpakai = $sesiTerpakai;
                    $siswa->total_sesi = $totalSesi;
                    $siswa->status_paket = $statusPaket;
                } else {
                    $totalSesi = max(1, (int) ($siswa->total_sesi ?? 8));
                    $sesiTerpakai = max(0, min($totalSesi, (int) ($siswa->sesi_terpakai ?? 0) + $deltaSesi));
                    $sisaSesi = max(0, $totalSesi - $sesiTerpakai);

                    if ($sisaSesi === 0) {
                        $statusPaket = 'Selesai';
                        $paketDitutup = true;
                    } elseif (($siswa->status_paket ?? 'Aktif') === 'Selesai' && $sisaSesi > 0) {
                        $statusPaket = 'Aktif';
                    } else {
                        $statusPaket = $siswa->status_paket ?? 'Aktif';
                    }

                    $siswa->sesi_terpakai = $sesiTerpakai;
                    $siswa->status_paket = $statusPaket;
                }

                $siswa->save();
            }

            return [
                'peserta' => $peserta->fresh(),
                'delta_sesi' => $deltaSesi,
                'paket_ditutup' => $paketDitutup,
                'indikator' => $this->getIndikatorKuota($totalSesi, $sesiTerpakai, $statusPaket),
            ];
        });
    }

    /**
     * Hitung indikator pertemuan ke-X dari Y sesi dan peringatan sisa kuota <= 2 (B-32, B-02).
     *
     * @return array{
     *     pertemuan_ke: int,
     *     total_sesi: int,
     *     sesi_terpakai: int,
     *     sisa_sesi: int,
     *     persentase: float,
     *     label_pertemuan: string,
     *     is_hampir_habis: bool,
     *     is_habis: bool,
     *     status_paket: string,
     *     peringatan_kuota: ?string
     * }
     */
    public function getIndikatorKuota(int $totalSesi, int $sesiTerpakai, ?string $statusPaket = null): array
    {
        $total = max(0, $totalSesi);
        $terpakai = max(0, min($total > 0 ? $total : $sesiTerpakai, $sesiTerpakai));
        $sisa = max(0, $total - $terpakai);
        $pertemuanKe = $total > 0 ? ($sisa === 0 ? $total : min($total, $terpakai + 1)) : 0;
        $persentase = $total > 0 ? min(100, round(($terpakai / $total) * 100, 1)) : 0.0;

        $isHabis = $total > 0 && $sisa === 0;
        $isHampirHabis = !$isHabis && $sisa > 0 && $sisa <= 2;
        $resolvedStatus = $isHabis ? 'Selesai' : ($statusPaket ?: 'Aktif');

        $peringatan = null;
        if ($isHabis) {
            $peringatan = 'Kuota sesi paket telah habis (0 sisa). Paket otomatis berstatus Selesai.';
        } elseif ($isHampirHabis) {
            $peringatan = "Perhatian: Sisa kuota tinggal {$sisa} sesi lagi. Segera lakukan perpanjangan paket.";
        }

        return [
            'pertemuan_ke' => $pertemuanKe,
            'total_sesi' => $total,
            'sesi_terpakai' => $terpakai,
            'sisa_sesi' => $sisa,
            'persentase' => $persentase,
            'label_pertemuan' => $total > 0 ? "Pertemuan ke-{$pertemuanKe} dari {$total} sesi" : 'Belum ada paket aktif',
            'is_hampir_habis' => $isHampirHabis,
            'is_habis' => $isHabis,
            'status_paket' => $resolvedStatus,
            'peringatan_kuota' => $peringatan,
        ];
    }

    /**
     * Resolusi record PaketSiswa yang terkait dengan PesertaJadwal.
     */
    private function resolvePaketSiswa(PesertaJadwal $peserta): ?PaketSiswa
    {
        if (!Schema::hasTable('paket_siswa')) {
            return null;
        }

        if (!empty($peserta->id_paket_siswa)) {
            $paket = PaketSiswa::find($peserta->id_paket_siswa);
            if ($paket) {
                return $paket;
            }
        }

        $paketAktif = PaketSiswa::where('id_siswa', $peserta->id_siswa)
            ->where('status_paket', 'Aktif')
            ->latest('id_paket_siswa')
            ->first();

        if ($paketAktif) {
            $peserta->id_paket_siswa = $paketAktif->id_paket_siswa;
            $peserta->save();
            return $paketAktif;
        }

        return PaketSiswa::where('id_siswa', $peserta->id_siswa)
            ->latest('id_paket_siswa')
            ->first();
    }
}
