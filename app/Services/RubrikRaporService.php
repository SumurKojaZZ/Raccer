<?php

namespace App\Services;

use App\Models\EvaluasiSesi;
use App\Models\Jadwal;
use App\Models\KriteriaRubrik;
use App\Models\PesertaJadwal;
use App\Models\RaporAkhirPaket;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Service domain untuk Rubrik Capaian (B-36), Evaluasi Per Sesi (B-37),
 * Rapor Akhir Paket (B-38), Rapor Orang Tua (B-53), dan Rapor Visual Siswa (B-60).
 */
class RubrikRaporService
{
    public const DEFAULT_SKALA = [
        1 => 'Mulai Berkembang',
        2 => 'Berkembang',
        3 => 'Cakap',
        4 => 'Mahir',
    ];

    /**
     * Ambil daftar identifier nama untuk Tutor yang sedang login.
     *
     * @return array<int, string>
     */
    public function getTutorIdentifiers(User $user): array
    {
        $identifiers = [];
        if (!empty($user->name)) {
            $identifiers[] = trim($user->name);
        }
        if (!empty($user->username)) {
            $identifiers[] = trim($user->username);
        }

        if (Schema::hasTable('tutor')) {
            $tutor = null;
            if (Schema::hasTable('pengguna')) {
                $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
                if ($idPengguna) {
                    $tutor = DB::table('tutor')->where('id_pengguna', $idPengguna)->first();
                }
            }
            if (!$tutor && !empty($user->name)) {
                $tutor = DB::table('tutor')
                    ->where('nama_lengkap', $user->name)
                    ->orWhere('nama_panggilan', $user->name)
                    ->first();
            }
            if ($tutor) {
                if (!empty($tutor->nama_lengkap)) {
                    $identifiers[] = trim($tutor->nama_lengkap);
                }
                if (!empty($tutor->nama_panggilan)) {
                    $identifiers[] = trim($tutor->nama_panggilan);
                }
            }
        }

        return array_values(array_unique(array_filter($identifiers)));
    }

    /**
     * Cek apakah user adalah Admin atau Tutor pengampu dari jadwal tertentu.
     */
    public function canTutorAccessJadwal(User $user, Jadwal $jadwal): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if (!$user->isTutor()) {
            return false;
        }

        $identifiers = $this->getTutorIdentifiers($user);
        $jadwalTutor = mb_strtolower(trim((string) ($jadwal->tutor ?? '')));
        $jadwalPengampu = mb_strtolower(trim((string) ($jadwal->tutor_pengampu ?? '')));

        foreach ($identifiers as $ident) {
            $needle = mb_strtolower($ident);
            if ($needle === '') {
                continue;
            }
            if ($jadwalTutor === $needle || $jadwalPengampu === $needle) {
                return true;
            }
            if (($jadwalTutor !== '' && str_contains($jadwalTutor, $needle))
                || ($jadwalPengampu !== '' && str_contains($jadwalPengampu, $needle))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ambil kriteria rubrik aktif untuk suatu program (fallback ke semua kriteria aktif jika program spesifik belum ada).
     *
     * @return Collection<int, KriteriaRubrik>
     */
    public function getKriteriaAktif(?string $program = null): Collection
    {
        if (!Schema::hasTable('kriteria_rubrik')) {
            return collect();
        }

        $query = KriteriaRubrik::where('is_aktif', true)->orderBy('urutan')->orderBy('id_kriteria');
        if (!empty($program)) {
            $specific = (clone $query)->where('program', $program)->get();
            if ($specific->isNotEmpty()) {
                return $specific;
            }
        }

        return $query->get();
    }

    /**
     * Simpan atau perbarui evaluasi rubrik per sesi untuk seorang siswa (B-37).
     *
     * @param  array<int|string, int|string>  $nilaiMap  Map [id_kriteria => tingkat (1..4)]
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function simpanEvaluasiSesi(
        User $actor,
        Jadwal $jadwal,
        int $idSiswa,
        array $nilaiMap,
        string $catatanUlasan,
        ?string $pesanPenyemangat = null
    ): EvaluasiSesi {
        if (!$this->canTutorAccessJadwal($actor, $jadwal)) {
            throw new AuthorizationException('Anda tidak memiliki izin mengevaluasi sesi kelas milik Tutor lain.');
        }

        $peserta = PesertaJadwal::where('id_jadwal', $jadwal->id)
            ->where('id_siswa', $idSiswa)
            ->first();

        if (!$peserta) {
            throw ValidationException::withMessages([
                'id_siswa' => ['Siswa tidak terdaftar sebagai peserta pada sesi kelas ini.'],
            ]);
        }

        if (strcasecmp((string) $peserta->status_kehadiran, 'Hadir') !== 0) {
            throw ValidationException::withMessages([
                'status_kehadiran' => ['Evaluasi per sesi hanya dapat diisi untuk siswa yang berstatus Hadir.'],
            ]);
        }

        $catatanClean = trim($catatanUlasan);
        if ($catatanClean === '') {
            throw ValidationException::withMessages([
                'catatan_ulasan' => ['Catatan ulasan perkembangan wajib diisi.'],
            ]);
        }
        if (mb_strlen($catatanClean) > 1000) {
            throw ValidationException::withMessages([
                'catatan_ulasan' => ['Catatan ulasan maksimal 1000 karakter.'],
            ]);
        }

        $kriteriaAktif = $this->getKriteriaAktif($jadwal->program);
        if ($kriteriaAktif->isEmpty()) {
            throw ValidationException::withMessages([
                'nilai_rubrik' => ['Belum ada kriteria rubrik aktif. Buat kriteria rubrik terlebih dahulu.'],
            ]);
        }

        $structuredNilai = [];
        foreach ($kriteriaAktif as $kriteria) {
            $rawVal = $nilaiMap[$kriteria->id_kriteria] ?? $nilaiMap[(string) $kriteria->id_kriteria] ?? null;
            if ($rawVal === null || $rawVal === '') {
                throw ValidationException::withMessages([
                    'nilai_rubrik' => ["Tingkat capaian untuk kriteria '{$kriteria->nama_aspek}' wajib dipilih."],
                ]);
            }

            $tingkat = (int) $rawVal;
            if ($tingkat < 1 || $tingkat > 4) {
                throw ValidationException::withMessages([
                    'nilai_rubrik' => ["Tingkat capaian untuk kriteria '{$kriteria->nama_aspek}' harus antara 1 sampai 4."],
                ]);
            }

            $structuredNilai[] = [
                'id_kriteria' => $kriteria->id_kriteria,
                'nama_aspek' => $kriteria->nama_aspek,
                'tingkat_capaian' => $tingkat,
                'label_capaian' => $kriteria->labelUntukTingkat($tingkat),
            ];
        }

        return EvaluasiSesi::updateOrCreate(
            [
                'id_jadwal' => $jadwal->id,
                'id_siswa' => $idSiswa,
            ],
            [
                'id_paket_siswa' => $peserta->id_paket_siswa,
                'id_tutor' => $actor->id,
                'nilai_rubrik' => $structuredNilai,
                'catatan_ulasan' => $catatanClean,
                'pesan_penyemangat' => $pesanPenyemangat !== null ? trim($pesanPenyemangat) : null,
            ]
        );
    }

    /**
     * Hitung rangkuman capaian rubrik otomatis dari seluruh evaluasi sesi seorang siswa (B-38).
     *
     * @return array<int, array{id_kriteria: int, nama_aspek: string, rata_rata: float, bintang: int, label_capaian: string, jumlah_sesi: int}>
     */
    public function hitungRangkumanRubrik(int $idSiswa, ?int $idPaketSiswa = null): array
    {
        if (!Schema::hasTable('evaluasi_sesi')) {
            return [];
        }

        $query = EvaluasiSesi::where('id_siswa', $idSiswa);
        if ($idPaketSiswa !== null) {
            $query->where('id_paket_siswa', $idPaketSiswa);
        }
        $evaluasiList = $query->orderBy('created_at', 'asc')->get();

        if ($evaluasiList->isEmpty()) {
            return [];
        }

        $buckets = [];
        foreach ($evaluasiList as $eval) {
            foreach ((array) $eval->nilai_rubrik as $item) {
                $key = (int) ($item['id_kriteria'] ?? 0);
                $nama = (string) ($item['nama_aspek'] ?? 'Aspek');
                $skor = (int) ($item['tingkat_capaian'] ?? 0);
                if ($skor < 1 || $skor > 4) {
                    continue;
                }
                if (!isset($buckets[$key])) {
                    $buckets[$key] = [
                        'id_kriteria' => $key,
                        'nama_aspek' => $nama,
                        'total' => 0,
                        'count' => 0,
                    ];
                }
                $buckets[$key]['total'] += $skor;
                $buckets[$key]['count'] += 1;
            }
        }

        $kriteriaById = Schema::hasTable('kriteria_rubrik')
            ? KriteriaRubrik::whereIn('id_kriteria', array_keys($buckets))->get()->keyBy('id_kriteria')
            : collect();

        $summary = [];
        foreach ($buckets as $key => $b) {
            $avg = round($b['total'] / max(1, $b['count']), 2);
            $bintang = (int) max(1, min(4, round($avg)));
            $kriteria = $kriteriaById->get($key);
            $label = $kriteria
                ? $kriteria->labelUntukTingkat($bintang)
                : (self::DEFAULT_SKALA[$bintang] ?? 'Berkembang');

            $summary[] = [
                'id_kriteria' => $b['id_kriteria'],
                'nama_aspek' => $b['nama_aspek'],
                'rata_rata' => $avg,
                'bintang' => $bintang,
                'label_capaian' => $label,
                'jumlah_sesi' => $b['count'],
            ];
        }

        return $summary;
    }

    /**
     * Susun & publikasikan rapor akhir paket untuk seorang siswa (B-38).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function simpanRaporAkhir(
        User $actor,
        int $idSiswa,
        ?int $idPaketSiswa,
        string $kesimpulanUlasan,
        ?string $pesanPenyemangat = null,
        bool $publikasikan = true
    ): RaporAkhirPaket {
        if (!$actor->isAdmin() && !$actor->isTutor()) {
            throw new AuthorizationException('Hanya Tutor atau Admin yang dapat menyusun dan mempublikasikan rapor akhir paket.');
        }

        $siswa = Siswa::find($idSiswa);
        if (!$siswa) {
            throw ValidationException::withMessages([
                'id_siswa' => ['Data siswa tidak ditemukan.'],
            ]);
        }

        $kesimpulanClean = trim($kesimpulanUlasan);
        if ($kesimpulanClean === '') {
            throw ValidationException::withMessages([
                'kesimpulan_ulasan' => ['Kesimpulan ulasan rapor akhir paket wajib diisi.'],
            ]);
        }

        $rangkuman = $this->hitungRangkumanRubrik($idSiswa, $idPaketSiswa);
        if (empty($rangkuman)) {
            throw ValidationException::withMessages([
                'evaluasi' => ['Belum ada evaluasi sesi untuk siswa/paket ini. Isi minimal 1 evaluasi sesi sebelum mempublikasikan rapor.'],
            ]);
        }

        $status = $publikasikan ? 'Dipublikasikan' : 'Draft';

        $rapor = RaporAkhirPaket::updateOrCreate(
            [
                'id_siswa' => $idSiswa,
                'id_paket_siswa' => $idPaketSiswa,
            ],
            [
                'program' => $siswa->program ?: 'Junior Robotics',
                'rangkuman_rubrik' => $rangkuman,
                'kesimpulan_ulasan' => $kesimpulanClean,
                'pesan_penyemangat' => $pesanPenyemangat !== null && trim($pesanPenyemangat) !== ''
                    ? trim($pesanPenyemangat)
                    : 'Hebat! Terus semangat merakit robot dan berkreasi di setiap pertemuan ya!',
                'status_rapor' => $status,
                'dipublikasikan_pada' => $publikasikan ? now() : null,
                'dibuat_oleh' => $actor->id,
            ]
        );

        return $rapor->fresh();
    }

    /**
     * Ambil paket data rapor (evaluasi per sesi + rapor akhir dipublikasikan) untuk portal Orang Tua (B-53) & Siswa (B-60).
     *
     * @return array{
     *     evaluasi_sesi: Collection<int, EvaluasiSesi>,
     *     rapor_akhir: ?RaporAkhirPaket,
     *     rapor_akhir_list: Collection<int, RaporAkhirPaket>,
     *     has_data: bool
     * }
     */
    public function getRaporUntukSiswa(?int $idSiswa): array
    {
        if (!$idSiswa) {
            return [
                'evaluasi_sesi' => collect(),
                'rapor_akhir' => null,
                'rapor_akhir_list' => collect(),
                'has_data' => false,
            ];
        }

        $evaluasiSesi = Schema::hasTable('evaluasi_sesi')
            ? EvaluasiSesi::with('jadwal')
                ->where('id_siswa', $idSiswa)
                ->orderBy('created_at', 'desc')
                ->get()
            : collect();

        $raporAkhirList = Schema::hasTable('rapor_akhir_paket')
            ? RaporAkhirPaket::where('id_siswa', $idSiswa)
                ->where('status_rapor', 'Dipublikasikan')
                ->orderBy('dipublikasikan_pada', 'desc')
                ->orderBy('id_rapor', 'desc')
                ->get()
            : collect();

        $raporAkhir = $raporAkhirList->first();

        return [
            'evaluasi_sesi' => $evaluasiSesi,
            'rapor_akhir' => $raporAkhir,
            'rapor_akhir_list' => $raporAkhirList,
            'has_data' => $evaluasiSesi->isNotEmpty() || $raporAkhir !== null,
        ];
    }
}
