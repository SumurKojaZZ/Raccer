<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Services\PresensiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class KoreksiPresensiController extends Controller
{
    public function __construct(
        private readonly PresensiService $presensiService
    ) {
    }

    /**
     * Koreksi (override) status presensi peserta oleh Admin (B-24).
     */
    public function override(Request $request, Jadwal $jadwal, int $idSiswa): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status_kehadiran' => ['required', Rule::in(PresensiService::STATUS_FINAL_TUTOR)],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'status_kehadiran.required' => 'Status kehadiran baru wajib dipilih.',
            'status_kehadiran.in' => 'Status kehadiran tidak valid.',
            'alasan.required' => 'Alasan koreksi presensi wajib diisi.',
            'alasan.min' => 'Alasan koreksi presensi minimal 5 karakter.',
        ]);

        $admin = Auth::user();
        $result = $this->presensiService->koreksiPresensiAdmin(
            $jadwal,
            $idSiswa,
            $validated['status_kehadiran'],
            $validated['alasan'],
            $admin
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => "Status presensi berhasil dikoreksi dari {$result['status_lama']} menjadi {$result['status_baru']}.",
                'data' => [
                    'peserta' => $result['peserta'],
                    'status_lama' => $result['status_lama'],
                    'status_baru' => $result['status_baru'],
                    'delta_sesi' => $result['delta_sesi'],
                    'paket_ditutup' => $result['paket_ditutup'],
                    'indikator' => $result['indikator'],
                    'log' => $result['log'],
                ],
            ]);
        }

        return back()->with('success', "Status presensi berhasil dikoreksi menjadi {$result['status_baru']}.");
    }

    /**
     * Daftar audit log koreksi presensi Admin (B-24).
     */
    public function riwayat(Request $request): JsonResponse
    {
        $idJadwal = $request->query('id_jadwal');
        $idSiswa = $request->query('id_siswa');

        $logs = $this->presensiService->getLogKoreksi(
            is_numeric($idJadwal) ? (int) $idJadwal : null,
            is_numeric($idSiswa) ? (int) $idSiswa : null
        );

        return response()->json([
            'success' => true,
            'data' => $logs,
        ]);
    }
}
