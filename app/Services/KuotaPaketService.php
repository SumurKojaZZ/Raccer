<?php

namespace App\Services;

use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use Illuminate\Support\Collection;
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

    /**
     * Ambil daftar siswa dengan paket aktif yang sisa kuotanya hampir habis (<= $threshold sesi)
     * untuk Widget Peringatan Sisa Kuota Admin (B-21).
     *
     * @return Collection<int, object>
     */
    public function getPaketHampirHabis(int $threshold = 2, ?string $search = null): Collection
    {
        $items = collect();
        $coveredSiswaIds = [];
        $searchTerm = mb_strtolower(trim((string) $search));

        if (Schema::hasTable('paket_siswa') && Schema::hasTable('siswa')) {
            $query = DB::table('paket_siswa')
                ->join('siswa', 'paket_siswa.id_siswa', '=', 'siswa.id_siswa')
                ->leftJoin('akun_keluarga', 'siswa.id_keluarga', '=', 'akun_keluarga.id_keluarga')
                ->where('paket_siswa.status_paket', 'Aktif')
                ->whereRaw('(COALESCE(paket_siswa.total_sesi, 0) - COALESCE(paket_siswa.sesi_terpakai, 0)) > 0')
                ->whereRaw('(COALESCE(paket_siswa.total_sesi, 0) - COALESCE(paket_siswa.sesi_terpakai, 0)) <= ?', [$threshold])
                ->select([
                    'paket_siswa.id_paket_siswa',
                    'paket_siswa.id_siswa',
                    'paket_siswa.program',
                    'paket_siswa.jenis_paket',
                    'paket_siswa.paket_belajar',
                    'paket_siswa.total_sesi',
                    'paket_siswa.sesi_terpakai',
                    'paket_siswa.status_paket',
                    'siswa.id_keluarga',
                    'siswa.nama_lengkap',
                    'siswa.nama_panggilan',
                    'siswa.nama',
                    'siswa.nama_wali',
                    'siswa.status_siswa',
                    'akun_keluarga.nama_keluarga',
                ])
                ->orderByRaw('(COALESCE(paket_siswa.total_sesi, 0) - COALESCE(paket_siswa.sesi_terpakai, 0)) asc')
                ->orderByDesc('paket_siswa.id_paket_siswa');

            foreach ($query->get() as $row) {
                if (isset($row->status_siswa) && strcasecmp((string) $row->status_siswa, 'Aktif') !== 0) {
                    continue;
                }
                $coveredSiswaIds[(int) $row->id_siswa] = true;
                $items->push($this->formatPaketHampirHabisItem($row));
            }
        }

        if (Schema::hasTable('siswa')) {
            $siswaRows = DB::table('siswa')
                ->leftJoin('akun_keluarga', 'siswa.id_keluarga', '=', 'akun_keluarga.id_keluarga')
                ->whereRaw('(COALESCE(siswa.total_sesi, 8) - COALESCE(siswa.sesi_terpakai, 0)) > 0')
                ->whereRaw('(COALESCE(siswa.total_sesi, 8) - COALESCE(siswa.sesi_terpakai, 0)) <= ?', [$threshold])
                ->select([
                    DB::raw('NULL as id_paket_siswa'),
                    'siswa.id_siswa',
                    'siswa.program',
                    'siswa.jenis_paket',
                    'siswa.paket_belajar',
                    'siswa.total_sesi',
                    'siswa.sesi_terpakai',
                    'siswa.status_paket',
                    'siswa.id_keluarga',
                    'siswa.nama_lengkap',
                    'siswa.nama_panggilan',
                    'siswa.nama',
                    'siswa.nama_wali',
                    'siswa.status_siswa',
                    'akun_keluarga.nama_keluarga',
                ])
                ->orderByDesc('siswa.id_siswa')
                ->get();

            foreach ($siswaRows as $row) {
                $idSiswa = (int) $row->id_siswa;
                if (isset($coveredSiswaIds[$idSiswa])) {
                    continue;
                }
                if (!empty($row->status_paket) && strcasecmp((string) $row->status_paket, 'Aktif') !== 0) {
                    continue;
                }
                if (isset($row->status_siswa) && strcasecmp((string) $row->status_siswa, 'Aktif') !== 0) {
                    continue;
                }
                $coveredSiswaIds[$idSiswa] = true;
                $items->push($this->formatPaketHampirHabisItem($row));
            }
        }

        if ($searchTerm !== '') {
            $items = $items->filter(function (object $item) use ($searchTerm): bool {
                $haystack = mb_strtolower(
                    $item->nama_siswa . ' ' .
                    $item->nama_panggilan . ' ' .
                    $item->nama_wali . ' ' .
                    $item->paket_belajar . ' ' .
                    $item->program
                );
                return str_contains($haystack, $searchTerm);
            });
        }

        return $items
            ->sortBy([
                ['sisa_sesi', 'asc'],
                ['id_siswa', 'desc'],
            ])
            ->values();
    }

    /**
     * Format item siswa & kontak wali untuk widget peringatan kuota hampir habis (B-21).
     */
    private function formatPaketHampirHabisItem(object $row): object
    {
        $totalSesi = max(1, (int) ($row->total_sesi ?? 8));
        $sesiTerpakai = max(0, (int) ($row->sesi_terpakai ?? 0));
        $indikator = $this->getIndikatorKuota($totalSesi, $sesiTerpakai, $row->status_paket ?? 'Aktif');

        $namaSiswa = $row->nama_lengkap ?: ($row->nama ?: ($row->nama_panggilan ?: 'Siswa'));
        $namaPanggilan = $row->nama_panggilan ?: $namaSiswa;
        $program = $row->program ?: 'Junior Robotics';
        $paketBelajar = $row->paket_belajar ?: ($program . ' · ' . $totalSesi . ' sesi');

        $namaWali = $row->nama_wali ?: (!empty($row->nama_keluarga) ? 'Wali ' . $row->nama_keluarga : 'Wali Siswa');
        $nomorWhatsapp = null;

        if (!empty($row->id_keluarga) && Schema::hasTable('orang_tua')) {
            $ortu = DB::table('orang_tua')
                ->where('id_keluarga', $row->id_keluarga)
                ->orderByRaw("CASE WHEN jenis_wali = 'Primary_Parent' THEN 0 ELSE 1 END")
                ->first();
            if ($ortu) {
                if (!empty($ortu->nama_lengkap)) {
                    $namaWali = $ortu->nama_lengkap;
                }
                if (!empty($ortu->nomor_whatsapp)) {
                    $nomorWhatsapp = (string) $ortu->nomor_whatsapp;
                }
            }
        }

        $whatsappUrl = null;
        if (!empty($nomorWhatsapp)) {
            $digits = preg_replace('/[^0-9]/', '', $nomorWhatsapp);
            if ($digits !== '') {
                if (str_starts_with($digits, '0')) {
                    $digits = '62' . substr($digits, 1);
                } elseif (!str_starts_with($digits, '62')) {
                    $digits = '62' . $digits;
                }
                $pesan = rawurlencode(
                    "Halo {$namaWali}, sisa kuota paket belajar {$paketBelajar} untuk {$namaSiswa} di Raccer tinggal {$indikator['sisa_sesi']} sesi lagi. Yuk segera perpanjang agar kelas tetap lancar!"
                );
                $whatsappUrl = "https://wa.me/{$digits}?text={$pesan}";
            }
        }

        return (object) [
            'id_siswa' => (int) $row->id_siswa,
            'id_paket_siswa' => $row->id_paket_siswa ? (int) $row->id_paket_siswa : null,
            'nama_siswa' => $namaSiswa,
            'nama_panggilan' => $namaPanggilan,
            'program' => $program,
            'jenis_paket' => $row->jenis_paket ?? ($totalSesi >= 12 ? 'Semester' : 'Bulanan'),
            'paket_belajar' => $paketBelajar,
            'total_sesi' => $indikator['total_sesi'],
            'sesi_terpakai' => $indikator['sesi_terpakai'],
            'sisa_sesi' => $indikator['sisa_sesi'],
            'persentase' => $indikator['persentase'],
            'label_pertemuan' => $indikator['label_pertemuan'],
            'peringatan_kuota' => $indikator['peringatan_kuota'],
            'is_kritis' => $indikator['sisa_sesi'] <= 1,
            'nama_wali' => $namaWali,
            'nomor_whatsapp' => $nomorWhatsapp,
            'whatsapp_url' => $whatsappUrl,
        ];
    }
}
