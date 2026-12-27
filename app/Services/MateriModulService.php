<?php

namespace App\Services;

use App\Http\Controllers\OrangTuaController;
use App\Models\Jadwal;
use App\Models\MateriSesi;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Service layer untuk klaster Materi & Modul Belajar Sprint 5 (B-34, B-35, B-54, B-61).
 * Seluruh berkas modul disimpan pada disk non-public ('local') dan hanya dilayani lewat otorisasi.
 */
class MateriModulService
{
    public const STORAGE_DISK = 'local';

    public const STORAGE_DIR = 'modul-belajar';

    /**
     * @param  array{
     *     judul_topik: string,
     *     deskripsi?: ?string,
     *     is_tuntas?: bool
     * }  $data
     */
    public function simpanMateri(Jadwal $jadwal, array $data, ?UploadedFile $file, User $user): MateriSesi
    {
        $isTuntas = (bool) ($data['is_tuntas'] ?? false);

        $payload = [
            'id_jadwal' => (int) $jadwal->id,
            'judul_topik' => trim($data['judul_topik']),
            'deskripsi' => isset($data['deskripsi']) ? trim((string) $data['deskripsi']) : null,
            'is_tuntas' => $isTuntas,
            'tuntas_pada' => $isTuntas ? now() : null,
            'dibuat_oleh' => $user->id,
        ];

        if ($file !== null) {
            $storedPath = $file->store(self::STORAGE_DIR, self::STORAGE_DISK);
            $safeOriginalName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName()) ?: 'modul';

            $payload['modul_path'] = $storedPath;
            $payload['modul_nama_asli'] = substr($safeOriginalName, 0, 200);
            $payload['modul_mime'] = $file->getMimeType() ?: $file->getClientMimeType();
            $payload['modul_ukuran'] = $file->getSize() ?: 0;
        }

        return MateriSesi::query()->create($payload);
    }

    public function toggleTuntas(MateriSesi $materi, bool $isTuntas): MateriSesi
    {
        $materi->update([
            'is_tuntas' => $isTuntas,
            'tuntas_pada' => $isTuntas ? now() : null,
        ]);

        return $materi->fresh();
    }

    public function hapusMateri(MateriSesi $materi): void
    {
        if (! empty($materi->modul_path) && Storage::disk(self::STORAGE_DISK)->exists($materi->modul_path)) {
            Storage::disk(self::STORAGE_DISK)->delete($materi->modul_path);
        }

        $materi->delete();
    }

    /**
     * Ambil daftar materi untuk satu jadwal tertentu.
     *
     * @return Collection<int, MateriSesi>
     */
    public function getMateriUntukJadwal(int $idJadwal): Collection
    {
        if (! Schema::hasTable('materi_sesi')) {
            return new Collection;
        }

        return MateriSesi::query()
            ->where('id_jadwal', $idJadwal)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Ambil daftar materi untuk jadwal-jadwal yang diikuti seorang siswa (B-54 & B-61).
     *
     * @return Collection<int, MateriSesi>
     */
    public function getMateriUntukSiswa(int $idSiswa): Collection
    {
        if (! Schema::hasTable('materi_sesi') || ! Schema::hasTable('peserta_jadwal')) {
            return new Collection;
        }

        $jadwalIds = DB::table('peserta_jadwal')
            ->where('id_siswa', $idSiswa)
            ->pluck('id_jadwal')
            ->unique()
            ->values();

        if ($jadwalIds->isEmpty()) {
            return new Collection;
        }

        return MateriSesi::query()
            ->with('jadwal')
            ->whereIn('id_jadwal', $jadwalIds)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Ambil seluruh materi untuk kumpulan jadwal milik Tutor.
     *
     * @param  array<int, int>  $jadwalIds
     * @return Collection<int, MateriSesi>
     */
    public function getMateriUntukDaftarJadwal(array $jadwalIds): Collection
    {
        if (! Schema::hasTable('materi_sesi') || count($jadwalIds) === 0) {
            return new Collection;
        }

        return MateriSesi::query()
            ->with('jadwal')
            ->whereIn('id_jadwal', $jadwalIds)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Cek apakah Tutor adalah pengampu dari jadwal terkait.
     */
    public function isTutorPengampu(User $user, Jadwal $jadwal): bool
    {
        $tutorProfile = null;
        if (Schema::hasTable('pengguna') && Schema::hasTable('tutor')) {
            $pengguna = DB::table('pengguna')->where('username', $user->username)->first();
            if ($pengguna) {
                $tutorProfile = Tutor::query()->where('id_pengguna', $pengguna->id_pengguna)->first();
            }
        }

        $jadwalTutor = mb_strtolower(trim((string) ($jadwal->tutor_pengampu ?: $jadwal->tutor)));
        if ($jadwalTutor === '') {
            return false;
        }

        $allowedNames = array_filter([
            mb_strtolower(trim((string) $user->name)),
            $tutorProfile ? mb_strtolower(trim((string) $tutorProfile->nama_lengkap)) : null,
            $tutorProfile ? mb_strtolower(trim((string) $tutorProfile->nama_panggilan)) : null,
        ]);

        return in_array($jadwalTutor, $allowedNames, true);
    }

    /**
     * Otorisasi ketat akses pratinjau/unduh berkas modul belajar (anti-IDOR).
     */
    public function canAccessMateri(User $user, MateriSesi $materi): bool
    {
        $role = $user->role ?: session('role', '');

        if (strcasecmp($role, 'Admin') === 0 || (method_exists($user, 'isAdmin') && $user->isAdmin())) {
            return true;
        }

        if (strcasecmp($role, 'Tutor') === 0 || (method_exists($user, 'isTutor') && $user->isTutor())) {
            $jadwal = $materi->jadwal;

            return $jadwal !== null && $this->isTutorPengampu($user, $jadwal);
        }

        if (strcasecmp($role, 'Orang_Tua') === 0 || (method_exists($user, 'isOrangTua') && $user->isOrangTua())) {
            $idKeluarga = OrangTuaController::resolveKeluargaIdFromUser($user);
            if ($idKeluarga === null || ! Schema::hasTable('siswa') || ! Schema::hasTable('peserta_jadwal')) {
                return false;
            }

            $childIds = DB::table('siswa')
                ->where('id_keluarga', $idKeluarga)
                ->pluck('id_siswa');

            if ($childIds->isEmpty()) {
                return false;
            }

            return DB::table('peserta_jadwal')
                ->where('id_jadwal', $materi->id_jadwal)
                ->whereIn('id_siswa', $childIds)
                ->exists();
        }

        if (strcasecmp($role, 'Siswa') === 0 || (method_exists($user, 'isSiswa') && $user->isSiswa())) {
            $siswa = $this->resolveSiswaFromUser($user);
            if (! $siswa || ! Schema::hasTable('peserta_jadwal')) {
                return false;
            }

            return DB::table('peserta_jadwal')
                ->where('id_jadwal', $materi->id_jadwal)
                ->where('id_siswa', $siswa->id_siswa)
                ->exists();
        }

        return false;
    }

    /**
     * Resolusi entitas Siswa dari akun User yang sedang login.
     */
    public function resolveSiswaFromUser(User $user): ?Siswa
    {
        if (! Schema::hasTable('siswa')) {
            return null;
        }

        if (Schema::hasTable('pengguna') && ! empty($user->username)) {
            $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
            if ($idPengguna) {
                $siswa = Siswa::query()->where('id_pengguna', $idPengguna)->first();
                if ($siswa) {
                    return $siswa;
                }
            }
        }

        return Siswa::query()->where('nama_lengkap', $user->name)->first();
    }
}
