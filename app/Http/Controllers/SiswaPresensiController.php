<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Services\PresensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Controller untuk aksi presensi mandiri oleh Siswa ("Aku Hadir!") [B-57].
 */
class SiswaPresensiController extends Controller
{
    public function __construct(
        private readonly PresensiService $presensiService,
    ) {
    }

    /**
     * Tandai kehadiran mandiri siswa pada jadwal kelas ("Aku Hadir!").
     */
    public function tandaiHadir(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login');
        }

        $siswa = $this->resolveLoggedInSiswa($user);
        if (!$siswa) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Profil siswa tidak ditemukan.'], 404);
            }
            return back()->withErrors(['presensi' => 'Profil siswa tidak ditemukan.']);
        }

        try {
            $peserta = $this->presensiService->tandaiHadirMandiriSiswa($siswa, $id);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first() ?? 'Gagal mencatat presensi.';
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $firstMessage,
                    'errors' => $e->errors(),
                ], 422);
            }
            return back()->withErrors($e->errors());
        }

        $pesan = 'Keren! Kehadiranmu sudah dicatat (Menunggu Konfirmasi Tutor).';
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $pesan,
                'data' => [
                    'id_jadwal' => $id,
                    'id_siswa' => $siswa->id_siswa,
                    'status_kehadiran' => $peserta->status_kehadiran,
                ],
            ], 200);
        }

        return redirect()->route('siswa.beranda')->with('success', $pesan);
    }

    /**
     * Resolusi model Siswa dari user atau session yang sedang login.
     */
    private function resolveLoggedInSiswa(\App\Models\User $user): ?Siswa
    {
        if (!Schema::hasTable('siswa')) {
            return null;
        }

        $idPengguna = session('id_pengguna');
        if (!$idPengguna && Schema::hasTable('pengguna')) {
            $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
        }

        if ($idPengguna) {
            $siswa = Siswa::where('id_pengguna', $idPengguna)->first();
            if ($siswa) {
                return $siswa;
            }
        }

        if (session('id_siswa')) {
            $siswa = Siswa::find(session('id_siswa'));
            if ($siswa) {
                return $siswa;
            }
        }

        return Siswa::where('nama_lengkap', $user->name)
            ->orWhere('nama_panggilan', $user->name)
            ->first();
    }
}
