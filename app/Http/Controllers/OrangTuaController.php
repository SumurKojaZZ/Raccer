<?php

namespace App\Http\Controllers;

use App\Models\AkunKeluarga;
use App\Models\LogResetKredensial;
use App\Models\OrangTua;
use App\Models\PaketSiswa;
use App\Models\Siswa;
use App\Models\User;
use App\Services\RescheduleJadwalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller untuk Portal dan Layanan API Orang Tua / Wali Siswa.
 * Menangani akses daftar anak per keluarga dan detail profil anak
 * dengan proteksi validasi kepemilikan sesi di server (BOLA / IDOR Defense).
 *
 * Penanggung Jawab: Muhammad Fadhil Swarigading
 */
class OrangTuaController extends Controller
{
    /**
     * Resolusi ID Keluarga dari sesi pengguna yang sedang terautentikasi.
     * Mengambil secara berurutan dari:
     * 1. Session aktif ('id_keluarga')
     * 2. Model User jika memiliki atribut id_keluarga
     * 3. Tabel orang_tua berdasarkan id_pengguna atau nama_lengkap
     * 4. Tabel siswa jika pengguna yang masuk adalah akun siswa itu sendiri
     */
    public static function resolveKeluargaIdFromUser(?User $user): ?int
    {
        if (! $user) {
            return null;
        }

        // 1. Cek dari Session aktif
        if (session()->has('id_keluarga') && is_numeric(session('id_keluarga'))) {
            return (int) session('id_keluarga');
        }

        // 2. Cek atribut langsung pada model User
        if (! empty($user->id_keluarga) && is_numeric($user->id_keluarga)) {
            return (int) $user->id_keluarga;
        }

        $userId = $user->id_pengguna ?? $user->id;

        // 3. Cek dari tabel orang_tua berdasarkan id_pengguna
        if (Schema::hasTable('orang_tua') && $userId) {
            $idKeluarga = DB::table('orang_tua')
                ->where('id_pengguna', $userId)
                ->value('id_keluarga');

            if ($idKeluarga) {
                return (int) $idKeluarga;
            }
        }

        // 4. Cek dari tabel orang_tua berdasarkan nama_lengkap
        if (Schema::hasTable('orang_tua') && ! empty($user->name)) {
            $idKeluarga = DB::table('orang_tua')
                ->where('nama_lengkap', $user->name)
                ->value('id_keluarga');

            if ($idKeluarga) {
                return (int) $idKeluarga;
            }
        }

        // 5. Cek dari tabel siswa jika yang login adalah Siswa
        if (Schema::hasTable('siswa') && $userId) {
            $idKeluarga = DB::table('siswa')
                ->where('id_pengguna', $userId)
                ->value('id_keluarga');

            if ($idKeluarga) {
                return (int) $idKeluarga;
            }
        }

        return null;
    }

    /**
     * Memeriksa apakah pengguna memiliki hak akses terhadap Akun Keluarga tertentu.
     * Aturan:
     * - Admin memiliki akses penuh (true).
     * - Orang_Tua hanya boleh mengakses keluarga miliknya sendiri (sesi cocok).
     * - Siswa hanya boleh mengakses keluarga miliknya sendiri.
     * - Role lain ditolak (false).
     */
    public static function authorizeKeluargaAccess(?User $user, int $targetKeluargaId): bool
    {
        if (! $user) {
            return false;
        }

        $role = session('role') ?? $user->role ?? null;
        $roleNormalized = strtolower((string) $role);

        // 1. Admin memiliki hak akses manajemen ke semua keluarga
        if (in_array($roleNormalized, ['admin', 'superadmin', 'administrator'])) {
            return true;
        }

        // 2. Orang Tua / Wali wajib memiliki kesesuaian ID Keluarga sesi
        if (in_array($roleNormalized, ['orang_tua', 'orang tua', 'wali', 'parent'])) {
            $userKeluargaId = self::resolveKeluargaIdFromUser($user);

            return $userKeluargaId !== null && $userKeluargaId === $targetKeluargaId;
        }

        // 3. Siswa hanya boleh jika keluarga sesuai
        if (in_array($roleNormalized, ['siswa', 'student'])) {
            $userKeluargaId = self::resolveKeluargaIdFromUser($user);

            return $userKeluargaId !== null && $userKeluargaId === $targetKeluargaId;
        }

        return false;
    }

    /**
     * Memeriksa apakah pengguna memiliki hak akses terhadap profil Siswa tertentu.
     */
    public static function authorizeSiswaAccess(?User $user, Siswa $siswa): bool
    {
        if (! $user) {
            return false;
        }

        $role = session('role') ?? $user->role ?? null;
        $roleNormalized = strtolower((string) $role);

        // 1. Admin selalu diizinkan
        if (in_array($roleNormalized, ['admin', 'superadmin', 'administrator'])) {
            return true;
        }

        // 2. Orang Tua: Anak wajib terdaftar di bawah ID Keluarga yang sama dengan sesi orang tua
        if (in_array($roleNormalized, ['orang_tua', 'orang tua', 'wali', 'parent'])) {
            $userKeluargaId = self::resolveKeluargaIdFromUser($user);

            return $userKeluargaId !== null && (int) $siswa->id_keluarga === (int) $userKeluargaId;
        }

        // 3. Siswa: Hanya boleh melihat profil miliknya sendiri
        if (in_array($roleNormalized, ['siswa', 'student'])) {
            $userId = $user->id_pengguna ?? $user->id;

            return $siswa->id_pengguna && (int) $siswa->id_pengguna === (int) $userId;
        }

        return false;
    }

    /**
     * Endpoint: Daftar Anak per ID Keluarga
     * GET /api/keluarga/{id}/anak
     * GET /api/keluarga/{id}/siswa
     * GET /api/admin/keluarga/{id}/siswa
     */
    public function getAnakPerKeluarga(Request $request, int $id): JsonResponse
    {
        // 1. Verifikasi Autentikasi Pengguna
        $user = Auth::user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        // 2. Cek Keberadaan Akun Keluarga di Database
        $keluarga = null;
        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = AkunKeluarga::find($id);
        }

        // Fallback jika akun_keluarga tidak ada tapi ada record siswa
        $hasSiswa = Schema::hasTable('siswa') && Siswa::where('id_keluarga', $id)->exists();
        if (! $keluarga && ! $hasSiswa) {
            return response()->json([
                'success' => false,
                'message' => "Akun Keluarga dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        // 3. Validasi Kepemilikan Sesi di Server (Session Ownership Verification)
        if (! self::authorizeKeluargaAccess($user, $id)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Akses ditolak (HTTP 403). Anda hanya dapat mengakses daftar anak pada keluarga Anda sendiri.',
            ], 403);
        }

        // 4. Query Data Anak (Siswa) Terhubung
        $siswaQuery = Siswa::where('id_keluarga', $id);
        $siswaList = $siswaQuery->get();

        $namaKeluarga = $keluarga?->nama_keluarga;
        if (! $namaKeluarga && $siswaList->isNotEmpty()) {
            $firstSiswa = $siswaList->first();
            $namaKeluarga = $firstSiswa->nama_wali ? "Keluarga {$firstSiswa->nama_wali}" : "Keluarga #{$id}";
        }

        return response()->json([
            'success' => true,
            'id_keluarga' => (int) $id,
            'nama_keluarga' => $namaKeluarga,
            'total' => $siswaList->count(),
            'data' => $siswaList->map(function ($s) {
                $username = null;
                if ($s->id_pengguna && Schema::hasTable('pengguna')) {
                    $u = DB::table('pengguna')->where('id_pengguna', $s->id_pengguna)->first();
                    $username = $u->username ?? null;
                }

                $totalSesi = (int) ($s->total_sesi ?? 12);
                $sesiTerpakai = (int) ($s->sesi_terpakai ?? 0);
                $sisaSesi = max(0, $totalSesi - $sesiTerpakai);

                return [
                    'id_siswa' => $s->id_siswa ?? $s->id,
                    'id_keluarga' => (int) $s->id_keluarga,
                    'id_pengguna' => $s->id_pengguna ? (int) $s->id_pengguna : null,
                    'nisn' => $s->nisn,
                    'nama_lengkap' => $s->nama_lengkap ?: $s->nama,
                    'nama_panggilan' => $s->nama_panggilan,
                    'jenjang' => $s->jenjang,
                    'kelas' => $s->kelas,
                    'tanggal_lahir' => $s->tanggal_lahir,
                    'status_siswa' => $s->status_siswa ?? 'Aktif',
                    'username' => $username,
                    'paket_belajar' => $s->paket_belajar ?? 'Regular',
                    'program' => $s->program,
                    'total_sesi' => $totalSesi,
                    'sesi_terpakai' => $sesiTerpakai,
                    'sisa_sesi' => $sisaSesi,
                    'status_paket' => $s->status_paket ?? 'Aktif',
                    'status_pembayaran' => $s->status_pembayaran ?? 'Lunas',
                    'dibuat_pada' => $s->dibuat_pada ?? $s->created_at,
                ];
            }),
        ], 200);
    }

    /**
     * Endpoint: Detail Profil Anak Berdasarkan ID Siswa
     * GET /api/siswa/{id}
     * GET /api/anak/{id}
     * GET /api/keluarga/{id_keluarga}/anak/{id_siswa}
     * GET /api/keluarga/{id_keluarga}/siswa/{id_siswa}
     */
    public function getDetailAnak(Request $request, int $id, ?int $id_siswa = null): JsonResponse
    {
        // 1. Verifikasi Autentikasi Pengguna
        $user = Auth::user();
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
            ], 401);
        }

        // Handle routing jika format URL adalah /keluarga/{id_keluarga}/anak/{id_siswa}
        $targetSiswaId = $id_siswa !== null ? $id_siswa : $id;
        $expectedKeluargaId = $id_siswa !== null ? $id : null;

        // 2. Cari Data Siswa di Basis Data
        $siswa = Siswa::where('id_siswa', $targetSiswaId)
            ->orWhere('id', $targetSiswaId)
            ->first();

        if (! $siswa) {
            return response()->json([
                'success' => false,
                'message' => "Data anak/siswa dengan ID {$targetSiswaId} tidak ditemukan.",
            ], 404);
        }

        // Jika URL menyertakan id_keluarga, pastikan anak memang anggota keluarga tersebut
        if ($expectedKeluargaId !== null && (int) $siswa->id_keluarga !== (int) $expectedKeluargaId) {
            return response()->json([
                'success' => false,
                'message' => "Siswa dengan ID {$targetSiswaId} bukan merupakan anggota dari Keluarga ID {$expectedKeluargaId}.",
            ], 404);
        }

        // 3. Validasi Kepemilikan Sesi di Server (Session Ownership Verification)
        if (! self::authorizeSiswaAccess($user, $siswa)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Akses ditolak (HTTP 403). Anda hanya dapat melihat detail profil anak dari keluarga Anda sendiri.',
            ], 403);
        }

        // 4. Ambil Username Akun Anak
        $username = null;
        if ($siswa->id_pengguna && Schema::hasTable('pengguna')) {
            $u = DB::table('pengguna')->where('id_pengguna', $siswa->id_pengguna)->first();
            $username = $u->username ?? null;
        }

        // 5. Ambil Informasi Keluarga & Orang Tua (Wali) Terkait
        $keluarga = null;
        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = AkunKeluarga::find($siswa->id_keluarga);
        }

        $waliList = collect();
        if (Schema::hasTable('orang_tua')) {
            $waliList = OrangTua::where('id_keluarga', $siswa->id_keluarga)->get()->map(function ($w) {
                return [
                    'id_orang_tua' => (int) $w->id_orang_tua,
                    'nama_lengkap' => $w->nama_lengkap,
                    'hubungan' => $w->hubungan,
                    'jenis_wali' => $w->jenis_wali,
                    'nomor_whatsapp' => $w->nomor_whatsapp,
                ];
            });
        }

        $totalSesi = (int) ($siswa->total_sesi ?? 12);
        $sesiTerpakai = (int) ($siswa->sesi_terpakai ?? 0);
        $sisaSesi = max(0, $totalSesi - $sesiTerpakai);

        return response()->json([
            'success' => true,
            'message' => 'Detail profil anak berhasil dimuat.',
            'data' => [
                'id_siswa' => $siswa->id_siswa ?? $siswa->id,
                'id_keluarga' => (int) $siswa->id_keluarga,
                'id_pengguna' => $siswa->id_pengguna ? (int) $siswa->id_pengguna : null,
                'nisn' => $siswa->nisn,
                'nama_lengkap' => $siswa->nama_lengkap ?: $siswa->nama,
                'nama_panggilan' => $siswa->nama_panggilan,
                'jenjang' => $siswa->jenjang,
                'kelas' => $siswa->kelas,
                'tanggal_lahir' => $siswa->tanggal_lahir,
                'status_siswa' => $siswa->status_siswa ?? 'Aktif',
                'username' => $username,
                'paket_belajar' => $siswa->paket_belajar ?? 'Regular',
                'program' => $siswa->program,
                'total_sesi' => $totalSesi,
                'sesi_terpakai' => $sesiTerpakai,
                'sisa_sesi' => $sisaSesi,
                'status_paket' => $siswa->status_paket ?? 'Aktif',
                'status_pembayaran' => $siswa->status_pembayaran ?? 'Lunas',
                'dibuat_pada' => $siswa->dibuat_pada ?? $siswa->created_at,
                'keluarga' => [
                    'id_keluarga' => (int) $siswa->id_keluarga,
                    'nama_keluarga' => $keluarga?->nama_keluarga ?? ($siswa->nama_wali ? "Keluarga {$siswa->nama_wali}" : "Keluarga #{$siswa->id_keluarga}"),
                    'alamat_domisili' => $keluarga?->alamat_domisili,
                    'kelurahan' => $keluarga?->kelurahan,
                    'kecamatan' => $keluarga?->kecamatan,
                    'kota_kabupaten' => $keluarga?->kota_kabupaten,
                    'wali' => $waliList,
                ],
            ],
        ], 200);
    }

    /**
     * Endpoint PUT / PATCH: Pembaruan WhatsApp Sendiri, Alamat Domisili, dan Data Secondary Parent.
     * Backlog Pembaruan Data Kontak & Profil Keluarga oleh Orang Tua.
     *
     * Validasi Kepemilikan Sesi di Server:
     * - Tamu (unauthenticated) -> 401 Unauthenticated
     * - Non-Orang Tua / Non-Admin -> 403 Unauthorized
     * - Orang Tua mencoba update keluarga lain -> 403 Forbidden (BOLA / IDOR Defense)
     * - Nomor WhatsApp wajib diawali 08, 62, atau +62 dengan 9-16 digit angka
     * - Maksimal 1 Secondary Parent per keluarga
     *
     * Route:
     * PUT/PATCH /api/orang-tua/profil
     * PUT/PATCH /api/orang-tua/kontak-domisili
     * PUT/PATCH /api/keluarga/{id}/orang-tua
     * PUT/PATCH /api/keluarga/{id}/profil
     * PUT/PATCH /orang-tua/profil
     */
    public function updateProfilDanKeluarga(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        // 1. Verifikasi Autentikasi Pengguna
        $user = Auth::user();
        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login');
        }

        // 2. Verifikasi Peran Pengguna (Khusus Orang Tua atau Admin)
        $role = session('role') ?? $user->role ?? null;
        $roleNorm = strtolower((string) $role);
        $isOrangTua = in_array($roleNorm, ['orang_tua', 'orang tua', 'wali', 'parent']);
        $isAdmin = in_array($roleNorm, ['admin', 'superadmin', 'administrator']);

        if (! $isOrangTua && ! $isAdmin) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Akses ini khusus untuk Orang Tua / Wali Siswa.',
                ], 403);
            }
            abort(403, 'Unauthorized. Akses ini khusus untuk Orang Tua / Wali Siswa.');
        }

        // 3. Validasi Kepemilikan Sesi di Server (Session Ownership Verification - BOLA / IDOR Defense)
        $sessionKeluargaId = self::resolveKeluargaIdFromUser($user);
        $targetKeluargaId = $id !== null ? (int) $id : $sessionKeluargaId;

        if (! $isAdmin) {
            if ($sessionKeluargaId === null || $targetKeluargaId !== $sessionKeluargaId) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized. Akses ditolak (HTTP 403). Anda hanya berhak memperbarui data profil keluarga Anda sendiri.',
                    ], 403);
                }
                abort(403, 'Unauthorized. Akses ditolak (HTTP 403). Anda hanya berhak memperbarui data profil keluarga Anda sendiri.');
            }
        }

        // 4. Validasi Input Server-Side (Allowlist Validation)
        $validated = $request->validate([
            // 4a. Nomor WhatsApp Sendiri
            'nomor_whatsapp' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],
            'nomor_whatsapp_sendiri' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],

            // 4b. Alamat Domisili Keluarga
            'alamat_domisili' => ['nullable', 'string', 'max:500'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kota_kabupaten' => ['nullable', 'string', 'max:100'],
            'nama_keluarga' => ['nullable', 'string', 'max:150'],

            // 4c. Secondary Parent (Objek bersarang)
            'secondary_parent' => ['nullable', 'array'],
            'secondary_parent.nama_lengkap' => ['nullable', 'string', 'max:150'],
            'secondary_parent.hubungan' => ['nullable', 'string', 'max:50'],
            'secondary_parent.nomor_whatsapp' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],
            'secondary_parent.username' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_\.\-]+$/'],
            'secondary_parent.password' => ['nullable', 'string', 'min:6'],

            // 4d. Secondary Parent (Flat Fields)
            'nama_secondary_parent' => ['nullable', 'string', 'max:150'],
            'hubungan_secondary_parent' => ['nullable', 'string', 'max:50'],
            'nomor_whatsapp_secondary_parent' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],
            'nomor_whatsapp_secondary' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],
            'username_secondary_parent' => ['nullable', 'string', 'min:3', 'max:50', 'regex:/^[a-zA-Z0-9_\.\-]+$/'],
            'password_secondary_parent' => ['nullable', 'string', 'min:6'],
            'hapus_secondary_parent' => ['nullable', 'boolean'],
            'remove_secondary_parent' => ['nullable', 'boolean'],
        ], [
            'nomor_whatsapp.regex' => 'Format nomor WhatsApp tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'nomor_whatsapp_sendiri.regex' => 'Format nomor WhatsApp tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'secondary_parent.nomor_whatsapp.regex' => 'Format nomor WhatsApp Secondary Parent tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'nomor_whatsapp_secondary_parent.regex' => 'Format nomor WhatsApp Secondary Parent tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'nomor_whatsapp_secondary.regex' => 'Format nomor WhatsApp Secondary Parent tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'secondary_parent.username.regex' => 'Username Secondary Parent hanya boleh berisi huruf, angka, titik, strip, dan underscore.',
            'username_secondary_parent.regex' => 'Username Secondary Parent hanya boleh berisi huruf, angka, titik, strip, dan underscore.',
        ]);

        // 5. Eksekusi Pembaruan dalam Database Transaction
        $result = DB::transaction(function () use ($request, $user, $targetKeluargaId) {
            $keluarga = null;
            if (Schema::hasTable('akun_keluarga')) {
                $keluarga = AkunKeluarga::find($targetKeluargaId);
            }

            // 5a. Update Alamat Domisili Keluarga
            $keluargaUpdates = [];
            if ($request->has('alamat_domisili')) {
                $keluargaUpdates['alamat_domisili'] = trim((string) $request->input('alamat_domisili'));
            }
            if ($request->has('kelurahan')) {
                $keluargaUpdates['kelurahan'] = trim((string) $request->input('kelurahan'));
            }
            if ($request->has('kecamatan')) {
                $keluargaUpdates['kecamatan'] = trim((string) $request->input('kecamatan'));
            }
            if ($request->has('kota_kabupaten')) {
                $keluargaUpdates['kota_kabupaten'] = trim((string) $request->input('kota_kabupaten'));
            }
            if ($request->has('nama_keluarga')) {
                $keluargaUpdates['nama_keluarga'] = trim((string) $request->input('nama_keluarga'));
            }

            if (! empty($keluargaUpdates) && $keluarga) {
                $keluarga->update($keluargaUpdates);
            }

            // Sinkronkan ke tabel siswa jika memiliki kolom alamat
            if (Schema::hasTable('siswa') && ! empty($keluargaUpdates['alamat_domisili']) && Schema::hasColumn('siswa', 'alamat')) {
                DB::table('siswa')->where('id_keluarga', $targetKeluargaId)->update([
                    'alamat' => $keluargaUpdates['alamat_domisili'],
                ]);
            }

            // 5b. Update WhatsApp Sendiri
            $newMyWa = $request->input('nomor_whatsapp_sendiri') ?? $request->input('nomor_whatsapp');
            $myOrtu = null;
            if ($newMyWa !== null && $newMyWa !== '') {
                $cleanMyWa = trim((string) $newMyWa);
                $userId = $user->id_pengguna ?? $user->id;

                if (Schema::hasTable('orang_tua')) {
                    if ($userId) {
                        $myOrtu = OrangTua::where('id_keluarga', $targetKeluargaId)
                            ->where('id_pengguna', $userId)
                            ->first();
                    }
                    if (! $myOrtu && ! empty($user->name)) {
                        $myOrtu = OrangTua::where('id_keluarga', $targetKeluargaId)
                            ->where('nama_lengkap', $user->name)
                            ->first();
                    }
                    if (! $myOrtu) {
                        $myOrtu = OrangTua::where('id_keluarga', $targetKeluargaId)
                            ->where('jenis_wali', 'Primary_Parent')
                            ->first();
                    }

                    if ($myOrtu) {
                        $myOrtu->update(['nomor_whatsapp' => $cleanMyWa]);
                    } else {
                        $myOrtu = OrangTua::create([
                            'id_keluarga' => $targetKeluargaId,
                            'id_pengguna' => $userId ?: 1,
                            'jenis_wali' => 'Primary_Parent',
                            'nama_lengkap' => $user->name ?? 'Orang Tua',
                            'hubungan' => 'Wali',
                            'nomor_whatsapp' => $cleanMyWa,
                        ]);
                    }
                }
                session(['whatsapp_wali' => $cleanMyWa]);
            }

            // 5c. Kelola Secondary Parent (Wali Pendamping)
            $existingSecondary = null;
            if (Schema::hasTable('orang_tua')) {
                $existingSecondary = OrangTua::where('id_keluarga', $targetKeluargaId)
                    ->where('jenis_wali', 'Secondary_Parent')
                    ->first();
            }

            $shouldRemoveSec = $request->boolean('hapus_secondary_parent') || $request->boolean('remove_secondary_parent');

            if ($shouldRemoveSec) {
                if ($existingSecondary) {
                    $secPenggunaId = $existingSecondary->id_pengguna;
                    $existingSecondary->delete();
                    if ($secPenggunaId && Schema::hasTable('pengguna')) {
                        DB::table('pengguna')->where('id_pengguna', $secPenggunaId)->delete();
                    }
                    $existingSecondary = null;
                }
            } else {
                $secNama = $request->input('secondary_parent.nama_lengkap') ?? $request->input('nama_secondary_parent');
                $secHubungan = $request->input('secondary_parent.hubungan') ?? $request->input('hubungan_secondary_parent');
                $secWa = $request->input('secondary_parent.nomor_whatsapp') ?? $request->input('nomor_whatsapp_secondary_parent') ?? $request->input('nomor_whatsapp_secondary');
                $secUsername = $request->input('secondary_parent.username') ?? $request->input('username_secondary_parent');
                $secPassword = $request->input('secondary_parent.password') ?? $request->input('password_secondary_parent');

                if ($secNama !== null || $secHubungan !== null || $secWa !== null || $secUsername !== null || $secPassword !== null) {
                    if ($existingSecondary) {
                        $secUpdates = [];
                        if ($secNama !== null && $secNama !== '') {
                            $secUpdates['nama_lengkap'] = trim((string) $secNama);
                        }
                        if ($secHubungan !== null && $secHubungan !== '') {
                            $secUpdates['hubungan'] = trim((string) $secHubungan);
                        }
                        if ($secWa !== null && $secWa !== '') {
                            $secUpdates['nomor_whatsapp'] = trim((string) $secWa);
                        }

                        if (! empty($secUpdates)) {
                            $existingSecondary->update($secUpdates);
                        }

                        if ($secPassword !== null && $secPassword !== '' && $existingSecondary->id_pengguna && Schema::hasTable('pengguna')) {
                            DB::table('pengguna')->where('id_pengguna', $existingSecondary->id_pengguna)->update([
                                'password_hash' => Hash::make($secPassword),
                            ]);
                        }
                    } else {
                        // Daftarkan Secondary Parent baru
                        if ($secUsername && Schema::hasTable('pengguna')) {
                            $isDuplicate = DB::table('pengguna')->where('username', $secUsername)->exists();
                            if ($isDuplicate) {
                                throw ValidationException::withMessages([
                                    'username' => ['Username sudah dipakai oleh pengguna lain.'],
                                    'username_secondary_parent' => ['Username sudah dipakai oleh pengguna lain.'],
                                ]);
                            }
                        }

                        $cleanSecNama = ! empty($secNama) ? trim((string) $secNama) : 'Secondary Parent';
                        $cleanSecHubungan = ! empty($secHubungan) ? trim((string) $secHubungan) : 'Wali Pendamping';
                        $cleanSecWa = ! empty($secWa) ? trim((string) $secWa) : ($cleanMyWa ?? '081234567890');
                        $cleanSecUsername = ! empty($secUsername) ? trim((string) $secUsername) : ('wali.'.strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cleanSecNama)).rand(100, 999));

                        $secPenggunaId = null;
                        if (Schema::hasTable('pengguna')) {
                            $secPenggunaId = DB::table('pengguna')->insertGetId([
                                'username' => $cleanSecUsername,
                                'password_hash' => Hash::make($secPassword ?: 'RacerWali2026!'),
                                'role' => 'Orang_Tua',
                                'status_aktif' => 1,
                                'dibuat_pada' => now(),
                            ]);
                        }

                        if (Schema::hasTable('orang_tua')) {
                            $existingSecondary = OrangTua::create([
                                'id_keluarga' => $targetKeluargaId,
                                'id_pengguna' => $secPenggunaId ?: rand(5000, 9999),
                                'jenis_wali' => 'Secondary_Parent',
                                'nama_lengkap' => $cleanSecNama,
                                'hubungan' => $cleanSecHubungan,
                                'nomor_whatsapp' => $cleanSecWa,
                            ]);
                        }
                    }
                }
            }

            return [
                'keluarga' => $keluarga ? $keluarga->fresh() : null,
                'myOrtu' => $myOrtu ? $myOrtu->fresh() : null,
                'secondary' => $existingSecondary ? $existingSecondary->fresh() : null,
            ];
        });

        // 6. Siapkan Payload Respons JSON
        $freshKeluarga = $result['keluarga'] ?? (Schema::hasTable('akun_keluarga') ? AkunKeluarga::find($targetKeluargaId) : null);
        $freshMyOrtu = $result['myOrtu'] ?? null;
        $freshSecondary = $result['secondary'] ?? (Schema::hasTable('orang_tua') ? OrangTua::where('id_keluarga', $targetKeluargaId)->where('jenis_wali', 'Secondary_Parent')->first() : null);

        $responseData = [
            'success' => true,
            'message' => 'Pembaruan nomor WhatsApp, domisili, dan data Secondary Parent berhasil disimpan.',
            'data' => [
                'id_keluarga' => $targetKeluargaId,
                'nama_keluarga' => $freshKeluarga?->nama_keluarga,
                'alamat_domisili' => $freshKeluarga?->alamat_domisili,
                'kelurahan' => $freshKeluarga?->kelurahan,
                'kecamatan' => $freshKeluarga?->kecamatan,
                'kota_kabupaten' => $freshKeluarga?->kota_kabupaten,
                'whatsapp_sendiri' => $freshMyOrtu?->nomor_whatsapp ?? $request->input('nomor_whatsapp') ?? $request->input('nomor_whatsapp_sendiri'),
                'secondary_parent' => $freshSecondary ? [
                    'id_orang_tua' => $freshSecondary->id_orang_tua,
                    'nama_lengkap' => $freshSecondary->nama_lengkap,
                    'hubungan' => $freshSecondary->hubungan,
                    'nomor_whatsapp' => $freshSecondary->nomor_whatsapp,
                    'jenis_wali' => $freshSecondary->jenis_wali,
                ] : null,
            ],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json($responseData, 200);
        }

        return back()->with('success', 'Data profil kontak dan domisili keluarga berhasil diperbarui!');
    }

    /**
     * Endpoint khusus pembaruan Secondary Parent untuk Orang Tua.
     */
    public function updateSecondaryParentOrangTua(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        return $this->updateProfilDanKeluarga($request, $id);
    }

    /**
     * Endpoint khusus penghapusan Secondary Parent untuk Orang Tua.
     */
    public function destroySecondaryParentOrangTua(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        $request->merge(['hapus_secondary_parent' => true]);

        return $this->updateProfilDanKeluarga($request, $id);
    }

    /**
     * Menampilkan Halaman Khusus Ubah Kontak WhatsApp & Secondary Parent di Portal Orang Tua.
     * Front-end: Fahriel Aziz Satrio.
     */
    public function editKontakKeluarga(Request $request)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        $idPengguna = session('id_pengguna');
        if (! $idPengguna && Schema::hasTable('pengguna')) {
            $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
        }

        $orangTua = null;
        if (Schema::hasTable('orang_tua')) {
            if ($idPengguna) {
                $orangTua = DB::table('orang_tua')->where('id_pengguna', $idPengguna)->first();
            }
            if (! $orangTua) {
                $orangTua = DB::table('orang_tua')->where('nama_lengkap', $user->name)->first();
            }
        }

        $idKeluarga = self::resolveKeluargaIdFromUser($user) ?? $orangTua->id_keluarga ?? session('id_keluarga') ?? 1;
        $jenisWali = $orangTua->jenis_wali ?? session('jenis_wali') ?? 'Primary_Parent';
        $hubungan = $orangTua->hubungan ?? session('hubungan_wali') ?? 'Orang Tua';

        $keluarga = null;
        $primaryParent = null;
        $secondaryParent = null;

        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = DB::table('akun_keluarga')->where('id_keluarga', $idKeluarga)->first();
        }

        if (Schema::hasTable('orang_tua')) {
            $allOrtu = DB::table('orang_tua')->where('id_keluarga', $idKeluarga)->get();
            $primaryParent = $allOrtu->firstWhere('jenis_wali', 'Primary_Parent');
            $secondaryParent = $allOrtu->firstWhere('jenis_wali', 'Secondary_Parent');
        }

        return view('portal-orang-tua-edit-kontak', compact(
            'user',
            'orangTua',
            'jenisWali',
            'hubungan',
            'keluarga',
            'primaryParent',
            'secondaryParent'
        ));
    }

    /**
     * Unggah file bukti pembayaran (PNG/JPG) dari Portal Orang Tua untuk anak milik keluarga terkait.
     */
    public function uploadBuktiPembayaran(Request $request, int $id): JsonResponse|RedirectResponse
    {
        if (! Auth::check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login');
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan.',
                ], 404);
            }

            return back()->with('error', 'Data siswa tidak ditemukan.');
        }

        if (! self::authorizeSiswaAccess(Auth::user(), $siswa)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak (HTTP 403). Anda tidak berhak mengunggah bukti pembayaran untuk siswa keluarga lain.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk siswa ini.');
        }

        $validated = $request->validate([
            'bukti_pembayaran' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'bukti_pembayaran.required' => 'File bukti pembayaran (PNG atau JPG) wajib dipilih.',
            'bukti_pembayaran.mimes' => 'Bukti pembayaran harus berupa file gambar PNG atau JPG.',
            'bukti_pembayaran.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ]);

        if (! Schema::hasColumn('siswa', 'bukti_pembayaran')) {
            try {
                Schema::table('siswa', function ($table) {
                    $table->string('bukti_pembayaran', 255)->nullable();
                });
            } catch (\Throwable $e) {
            }
        }

        $oldPath = $siswa->bukti_pembayaran;
        $newPath = Storage::disk('local')->putFile('bukti-pembayaran', $request->file('bukti_pembayaran'));

        $siswa->update([
            'bukti_pembayaran' => $newPath,
        ]);

        if (! empty($oldPath) && $oldPath !== $newPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        try {
            if (Schema::hasTable('paket_siswa')) {
                if (! Schema::hasColumn('paket_siswa', 'bukti_pembayaran')) {
                    Schema::table('paket_siswa', function ($table) {
                        $table->string('bukti_pembayaran', 255)->nullable();
                    });
                }

                $latestPaket = PaketSiswa::where('id_siswa', $siswa->id_siswa)
                    ->latest('id_paket_siswa')
                    ->first();

                if ($latestPaket) {
                    $paketUpdate = ['bukti_pembayaran' => $newPath];
                    if (! empty($validated['catatan'])) {
                        $paketUpdate['catatan'] = $validated['catatan'];
                    }
                    $latestPaket->update($paketUpdate);
                }
            }
        } catch (\Throwable $e) {
        }

        $namaAnak = $siswa->nama_lengkap ?? $siswa->nama ?? 'Siswa';
        $msg = "Bukti pembayaran untuk {$namaAnak} berhasil dikirim dan siap diperiksa oleh Admin.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id_siswa' => $siswa->id_siswa,
                    'bukti_pembayaran' => $newPath,
                ],
            ], 200);
        }

        return back()->with('success', $msg);
    }

    /**
     * Menampilkan file gambar bukti pembayaran secara aman (hanya Admin atau Orang Tua pemilik anak).
     */
    public function showBuktiPembayaran(Request $request, int $id): StreamedResponse|JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            abort(404, 'Data siswa tidak ditemukan.');
        }

        if (! self::authorizeSiswaAccess(Auth::user(), $siswa)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk melihat bukti pembayaran ini.');
        }

        $path = $siswa->bukti_pembayaran;
        if (empty($path) && Schema::hasTable('paket_siswa')) {
            $path = PaketSiswa::where('id_siswa', $siswa->id_siswa)
                ->whereNotNull('bukti_pembayaran')
                ->latest('id_paket_siswa')
                ->value('bukti_pembayaran');
        }

        if (empty($path) || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Bukti pembayaran belum tersedia.');
        }

        return Storage::disk('local')->response($path);
    }

    /**
     * B-44: Ubah kata sandi mandiri oleh Orang Tua dengan verifikasi kata sandi lama.
     */
    public function updatePasswordMandiri(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isOrangTua()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Orang Tua.'], 403);
            }
            abort(403, 'Akses ditolak. Khusus Orang Tua.');
        }

        $validated = $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'max:100', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required' => 'Kata sandi lama wajib diisi.',
            'password_baru.required' => 'Kata sandi baru wajib diisi.',
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password_baru.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
        ]);

        $idPengguna = session('id_pengguna');
        $pengguna = null;
        if (Schema::hasTable('pengguna')) {
            if ($idPengguna) {
                $pengguna = DB::table('pengguna')->where('id_pengguna', $idPengguna)->first();
            }
            if (! $pengguna && ! empty($user->username)) {
                $pengguna = DB::table('pengguna')->where('username', $user->username)->first();
            }
        }

        $currentHash = $pengguna?->password_hash ?? $user->password;
        if (empty($currentHash) || ! Hash::check((string) $validated['password_lama'], (string) $currentHash)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                throw ValidationException::withMessages([
                    'password_lama' => ['Kata sandi lama tidak sesuai.'],
                ]);
            }

            return back()->withErrors(['password_lama' => 'Kata sandi lama tidak sesuai.'])->withInput($request->except(['password_lama', 'password_baru', 'password_baru_confirmation']));
        }

        $newHash = Hash::make((string) $validated['password_baru']);

        if ($pengguna && Schema::hasTable('pengguna')) {
            DB::table('pengguna')
                ->where('id_pengguna', $pengguna->id_pengguna)
                ->update(['password_hash' => $newHash]);
        }

        $user->password = $newHash;
        $user->save();

        $idKeluarga = self::resolveKeluargaIdFromUser($user);
        if (Schema::hasTable('log_reset_kredensial')) {
            LogResetKredensial::create([
                'id_keluarga' => $idKeluarga,
                'target_type' => 'Orang_Tua',
                'target_id' => $pengguna?->id_pengguna ?? $user->id,
                'target_username' => $pengguna?->username ?? $user->username,
                'aksi' => 'ubah_password_mandiri',
                'pelaku_id' => $user->id,
                'pelaku_nama' => $user->name,
                'pelaku_role' => 'Orang_Tua',
                'ip_address' => $request->ip(),
                'catatan' => 'Orang Tua mengubah kata sandi secara mandiri.',
            ]);
        }

        $msg = 'Kata sandi Anda berhasil diperbarui.';
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    /**
     * B-45: Melihat struktur Akun Keluarga serta username & PIN anak (dimasking, anti-IDOR).
     */
    public function getStrukturKeluarga(Request $request, ?int $id = null): JsonResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isOrangTua()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Orang Tua.'], 403);
        }

        $idKeluargaUser = self::resolveKeluargaIdFromUser($user);
        if (! $idKeluargaUser) {
            return response()->json(['success' => false, 'message' => 'Akun Keluarga tidak ditemukan.'], 404);
        }

        if ($id !== null && (int) $id !== (int) $idKeluargaUser) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Anda tidak berhak melihat struktur Akun Keluarga lain.',
            ], 403);
        }

        $keluarga = Schema::hasTable('akun_keluarga')
            ? DB::table('akun_keluarga')->where('id_keluarga', $idKeluargaUser)->first()
            : null;

        $ortuRows = Schema::hasTable('orang_tua')
            ? DB::table('orang_tua')->where('id_keluarga', $idKeluargaUser)->orderBy('jenis_wali')->get()
            : collect();

        $orangTuaData = $ortuRows->map(function ($ot) {
            $username = (! empty($ot->id_pengguna) && Schema::hasTable('pengguna'))
                ? DB::table('pengguna')->where('id_pengguna', $ot->id_pengguna)->value('username')
                : null;

            return [
                'id_orang_tua' => $ot->id_orang_tua,
                'jenis_wali' => $ot->jenis_wali,
                'nama_lengkap' => $ot->nama_lengkap,
                'hubungan' => $ot->hubungan,
                'username' => $username,
                'nomor_whatsapp' => $ot->nomor_whatsapp,
            ];
        })->values();

        $siswaRows = Schema::hasTable('siswa')
            ? DB::table('siswa')->where('id_keluarga', $idKeluargaUser)->orderBy('id_siswa')->get()
            : collect();

        $anakData = $siswaRows->map(function ($s) {
            $pengguna = (! empty($s->id_pengguna) && Schema::hasTable('pengguna'))
                ? DB::table('pengguna')->where('id_pengguna', $s->id_pengguna)->first(['username', 'password_hash'])
                : null;

            $hasPin = ! empty($s->pin_hash) || ! empty($pengguna?->password_hash);

            return [
                'id_siswa' => $s->id_siswa,
                'nama_lengkap' => $s->nama_lengkap ?? $s->nama,
                'nama_panggilan' => $s->nama_panggilan,
                'program' => $s->program,
                'jenjang' => $s->jenjang,
                'kelas' => $s->kelas,
                'username' => $pengguna?->username,
                'pin_masked' => $hasPin ? '••••••' : 'Belum diatur',
                'has_pin' => $hasPin,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'keluarga' => $keluarga ? [
                    'id_keluarga' => $keluarga->id_keluarga,
                    'nama_keluarga' => $keluarga->nama_keluarga,
                    'alamat_domisili' => $keluarga->alamat_domisili,
                    'kota_kabupaten' => $keluarga->kota_kabupaten ?? null,
                ] : null,
                'orang_tua' => $orangTuaData,
                'anak' => $anakData,
            ],
        ]);
    }

    /**
     * B-50: Melihat riwayat paket kursus anak yang sudah Selesai (anti-IDOR keluarga_id).
     */
    public function riwayatPaketAnak(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isOrangTua() && ! $user->isAdmin())) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        if ($user->isOrangTua()) {
            $idKeluargaUser = self::resolveKeluargaIdFromUser($user);
            if (! $idKeluargaUser || (int) $siswa->id_keluarga !== (int) $idKeluargaUser) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat melihat riwayat paket anak dalam Akun Keluarga Anda sendiri.'], 403);
            }
        }

        $riwayat = Schema::hasTable('paket_siswa')
            ? PaketSiswa::where('id_siswa', $siswa->id_siswa)
                ->where('status_paket', 'Selesai')
                ->orderByDesc('id_paket_siswa')
                ->get()
            : collect();

        return response()->json([
            'success' => true,
            'siswa' => [
                'id_siswa' => $siswa->id_siswa,
                'nama_lengkap' => $siswa->nama_lengkap ?? $siswa->nama,
                'nama_panggilan' => $siswa->nama_panggilan,
            ],
            'total' => $riwayat->count(),
            'data' => $riwayat->values(),
        ]);
    }

    /**
     * B-51: Menghasilkan tautan WhatsApp (wa.me) untuk menghubungi Tutor terkait izin / permintaan reschedule.
     */
    public function hubungiTutorJadwal(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isOrangTua() && ! $user->isAdmin())) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        if ($user->isOrangTua()) {
            $idKeluargaUser = self::resolveKeluargaIdFromUser($user);
            if (! $idKeluargaUser || (int) $siswa->id_keluarga !== (int) $idKeluargaUser) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat menghubungi tutor untuk anak dalam Akun Keluarga Anda sendiri.'], 403);
            }
        }

        $jadwalList = app(RescheduleJadwalService::class)->getJadwalUntukSiswa($siswa->id_siswa);
        $links = self::buildWaTutorLinksForSchedules($jadwalList, $siswa, $user->name ?? 'Wali Murid');

        $items = $jadwalList->map(function ($jdw) use ($links): array {
            $info = $links[$jdw->id] ?? null;

            return [
                'id_jadwal' => $jdw->id,
                'program' => $jdw->program ?: $jdw->kelas,
                'tanggal' => $jdw->tanggal ? (string) $jdw->tanggal : null,
                'jam' => trim(($jdw->jam_mulai ?: $jdw->waktu_mulai).' - '.($jdw->jam_selesai ?: $jdw->waktu_selesai)),
                'tutor_nama' => $jdw->tutor_pengampu ?: $jdw->tutor,
                'wa_url' => $info['wa_url'] ?? null,
                'pesan_template' => $info['pesan'] ?? null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'siswa' => [
                'id_siswa' => $siswa->id_siswa,
                'nama_lengkap' => $siswa->nama_lengkap ?? $siswa->nama,
            ],
            'data' => $items,
        ]);
    }

    /**
     * Helper: Bangun tautan wa.me ke Tutor untuk daftar jadwal siswa (B-51).
     *
     * @param  Collection<int, mixed>  $jadwalList
     * @return array<int, array{wa_url: string, pesan: string, nomor_wa: string}>
     */
    public static function buildWaTutorLinksForSchedules($jadwalList, object $siswa, string $namaWali): array
    {
        if (! Schema::hasTable('tutor') || $jadwalList->isEmpty()) {
            return [];
        }

        $tutors = DB::table('tutor')->get();
        $result = [];
        $namaAnak = $siswa->nama_lengkap ?? $siswa->nama_panggilan ?? $siswa->nama ?? 'Anak';

        foreach ($jadwalList as $jdw) {
            $tutorName = trim((string) ($jdw->tutor_pengampu ?: ($jdw->tutor ?? '')));
            if ($tutorName === '') {
                continue;
            }

            $matchedTutor = $tutors->first(function ($t) use ($tutorName): bool {
                $needle = mb_strtolower($tutorName);
                foreach (['nama_panggilan', 'nama_lengkap', 'nama_gelar'] as $col) {
                    $val = mb_strtolower(trim((string) ($t->{$col} ?? '')));
                    if ($val !== '' && ($val === $needle || str_contains($val, $needle) || str_contains($needle, $val))) {
                        return true;
                    }
                }

                return false;
            });

            $rawWa = (string) ($matchedTutor?->nomor_whatsapp ?: ($matchedTutor?->whatsapp ?? ''));
            $digits = preg_replace('/[^0-9]/', '', $rawWa) ?? '';
            if ($digits === '') {
                continue;
            }
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif (! str_starts_with($digits, '62')) {
                $digits = '62'.$digits;
            }
            if (strlen($digits) < 10) {
                continue;
            }

            $namaKelas = $jdw->program ?: ($jdw->kelas ?: 'Kelas Robotika');
            $tgl = $jdw->formatted_tanggal ?? ($jdw->tanggal ? (string) $jdw->tanggal : '-');
            $jam = trim(($jdw->jam_mulai ?: ($jdw->waktu_mulai ?? '')).' - '.($jdw->jam_selesai ?: ($jdw->waktu_selesai ?? '')), ' -');

            $pesan = "Halo {$tutorName}, saya {$namaWali} (wali dari {$namaAnak}). Izin menyampaikan konfirmasi kehadiran / permintaan reschedule untuk kelas {$namaKelas} pada {$tgl} ({$jam}). Terima kasih.";

            $result[(int) $jdw->id] = [
                'nomor_wa' => $digits,
                'pesan' => $pesan,
                'wa_url' => 'https://wa.me/'.$digits.'?text='.rawurlencode($pesan),
            ];
        }

        return $result;
    }
}
