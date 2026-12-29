<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Services\RescheduleJadwalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class RescheduleController extends Controller
{
    public function __construct(
        private readonly RescheduleJadwalService $rescheduleService
    ) {}

    /**
     * Reschedule jadwal kelas ke slot pengganti (B-39: Admin atau Tutor pengampu).
     */
    public function rescheduleJadwal(Request $request, Jadwal $jadwal): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $role = $user->role ?: session('role', '');
        $isAdmin = strcasecmp($role, 'Admin') === 0 || (method_exists($user, 'isAdmin') && $user->isAdmin());
        $isTutor = strcasecmp($role, 'Tutor') === 0 || (method_exists($user, 'isTutor') && $user->isTutor());

        if (! $isAdmin && ! $isTutor) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Hanya Admin atau Tutor pengampu yang dapat melakukan reschedule.',
                ], 403);
            }
            abort(403, 'Akses ditolak.');
        }

        // Anti-IDOR untuk Tutor: hanya boleh reschedule jadwal miliknya sendiri
        if (! $isAdmin && $isTutor) {
            $tutorProfile = null;
            if (Schema::hasTable('pengguna') && Schema::hasTable('tutor')) {
                $pengguna = DB::table('pengguna')->where('username', $user->username)->first();
                if ($pengguna) {
                    $tutorProfile = Tutor::where('id_pengguna', $pengguna->id_pengguna)->first();
                }
            }

            $jadwalTutor = mb_strtolower(trim((string) ($jadwal->tutor_pengampu ?: $jadwal->tutor)));
            $allowedNames = array_filter([
                mb_strtolower(trim((string) $user->name)),
                $tutorProfile ? mb_strtolower(trim((string) $tutorProfile->nama_lengkap)) : null,
                $tutorProfile ? mb_strtolower(trim((string) $tutorProfile->nama_panggilan)) : null,
            ]);

            if ($jadwalTutor === '' || ! in_array($jadwalTutor, $allowedNames, true)) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk mengubah jadwal milik tutor lain.',
                    ], 403);
                }
                abort(403, 'Anda tidak memiliki akses untuk mengubah jadwal milik tutor lain.');
            }
        }

        $validated = $request->validate([
            'tanggal_baru' => ['required', 'date'],
            'jam_mulai_baru' => ['required', 'string', 'max:20'],
            'jam_selesai_baru' => ['required', 'string', 'max:20'],
            'lokasi_baru' => ['nullable', 'string', 'max:255'],
            'moda_baru' => ['nullable', 'string', 'max:50'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan reschedule wajib diisi.',
            'alasan.min' => 'Alasan reschedule minimal 5 karakter.',
        ]);

        $result = $this->rescheduleService->reschedule($jadwal, $validated, $user);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Jadwal kelas berhasil dipindahkan ke slot pengganti tanpa memotong kuota ganda.',
                'data' => $result['jadwal'],
                'log' => $result['log'],
            ]);
        }

        return back()->with('success', 'Jadwal kelas berhasil di-reschedule ke slot pengganti tanpa memotong kuota ganda.');
    }

    /**
     * Halaman & API Audit Log Riwayat Reschedule (B-25: Admin baca-saja dengan filter tanggal & tutor).
     */
    public function riwayatAdmin(Request $request): View|JsonResponse
    {
        $tanggal = $request->query('tanggal');
        $tutor = $request->query('tutor');

        $riwayatList = $this->rescheduleService->getRiwayat(
            is_string($tanggal) ? $tanggal : null,
            is_string($tutor) ? $tutor : null
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => $riwayatList,
            ]);
        }

        $daftarTutor = Schema::hasTable('reschedule') && Schema::hasColumn('reschedule', 'tutor')
            ? DB::table('reschedule')->whereNotNull('tutor')->where('tutor', '!=', '')->distinct()->pluck('tutor')
            : collect();

        return view('admin-reschedule-riwayat', [
            'riwayatList' => $riwayatList,
            'daftarTutor' => $daftarTutor,
            'filterTanggal' => $tanggal ?? '',
            'filterTutor' => $tutor ?? '',
        ]);
    }

    /**
     * Daftar jadwal sesi anak & status jadwal pengganti untuk Orang Tua (B-47: anti-IDOR keluarga_id).
     */
    public function jadwalAnakOrangTua(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $idKeluarga = OrangTuaController::resolveKeluargaIdFromUser($user);
        $siswa = Siswa::find($id);

        if (! $siswa || $idKeluarga === null || (int) $siswa->id_keluarga !== (int) $idKeluarga) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Data jadwal ini bukan milik keluarga Anda.',
            ], 403);
        }

        $jadwalList = $this->rescheduleService->getJadwalUntukSiswa((int) ($siswa->id_siswa ?? $siswa->id));

        return response()->json([
            'success' => true,
            'data' => $jadwalList,
        ]);
    }

    /**
     * B-40: Log riwayat reschedule khusus kelas yang diampu oleh Tutor.
     */
    public function riwayatTutor(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Khusus Tutor atau Admin.',
            ], 403);
        }

        $tanggal = $request->query('tanggal');
        $riwayat = $user->isAdmin()
            ? $this->rescheduleService->getRiwayat($tanggal)
            : $this->rescheduleService->getRiwayatUntukTutor($user, $tanggal);

        return response()->json([
            'success' => true,
            'total' => $riwayat->count(),
            'data' => $riwayat->values(),
        ]);
    }
}
