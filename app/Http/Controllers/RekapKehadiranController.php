<?php

namespace App\Http\Controllers;

use App\Models\LogAuditEkspor;
use App\Services\CsvSecurityService;
use App\Services\RekapKehadiranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller Rekap & Ekspor Kehadiran Bulanan (Sprint 5: B-33 & B-26, terproteksi S-03).
 */
class RekapKehadiranController extends Controller
{
    public function __construct(
        private readonly RekapKehadiranService $rekapService
    ) {}

    /**
     * B-33: Rekap kehadiran bulanan khusus kelas yang diampu Tutor (anti-IDOR).
     */
    public function rekapTutor(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $isTutor = method_exists($user, 'isTutor') && $user->isTutor();
        $isAdmin = method_exists($user, 'isAdmin') && $user->isAdmin();

        if (! $isTutor && ! $isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Fitur rekap kehadiran khusus Tutor atau Admin.',
            ], 403);
        }

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        $data = $isAdmin && ! $isTutor
            ? $this->rekapService->rekapSeluruhSiswa($bulan, $tahun)
            : $this->rekapService->rekapUntukTutor($user, $bulan, $tahun);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * B-26: Rekap kehadiran bulanan seluruh siswa (API Admin, dilindungi EnsureAdminStrict / S-03).
     */
    public function rekapAdmin(Request $request): JsonResponse
    {
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $program = $request->query('program');

        $data = $this->rekapService->rekapSeluruhSiswa(
            $bulan,
            $tahun,
            is_string($program) && trim($program) !== '' ? trim($program) : null
        );

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * B-26 & S-03: Unduh rekap kehadiran bulanan seluruh siswa ke CSV yang disanitasi dari formula injection.
     */
    public function exportAdmin(Request $request, CsvSecurityService $csvSecurity): StreamedResponse
    {
        $bulan = max(1, min(12, (int) $request->query('bulan', now()->month)));
        $tahun = max(2020, min(2100, (int) $request->query('tahun', now()->year)));
        $program = trim((string) $request->query('program', ''));

        $rekap = $this->rekapService->rekapSeluruhSiswa(
            $bulan,
            $tahun,
            $program !== '' ? $program : null
        );

        $headers = [
            'ID Siswa',
            'Nama Lengkap',
            'Jenjang',
            'Program',
            'Kelas',
            'Hadir',
            'Izin',
            'Sakit',
            'Total Izin/Sakit',
            'Hangus',
            'Total Sesi',
        ];

        $rows = [];
        foreach ($rekap['rows'] as $row) {
            $rows[] = [
                $row['id_siswa'],
                $row['nama_lengkap'],
                $row['jenjang'],
                $row['program'],
                $row['kelas'],
                $row['hadir'],
                $row['izin'],
                $row['sakit'],
                $row['izin_sakit'],
                $row['hangus'],
                $row['total_sesi'],
            ];
        }

        $csvContent = $csvSecurity->buildCsvContent($headers, $rows);
        $storagePath = $csvSecurity->writeExportToPrivateDisk('exports', $csvContent, 'csv');
        $downloadName = sprintf('rekap-kehadiran-%04d-%02d-%s.csv', $tahun, $bulan, now()->format('His'));

        $activeFilters = array_filter([
            'bulan' => sprintf('%02d', $bulan),
            'tahun' => (string) $tahun,
            'program' => $program,
        ], static fn (string $val): bool => $val !== '');

        $this->recordExportAuditLog($request, 'rekap_kehadiran_bulanan', $downloadName, count($rows), $activeFilters);

        $downloadResponse = Storage::disk('local')->download($storagePath, $downloadName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $originalCallback = $downloadResponse->getCallback();
        $downloadResponse->setCallback(static function () use ($originalCallback, $storagePath): void {
            try {
                if (is_callable($originalCallback)) {
                    $originalCallback();
                }
            } finally {
                if (Storage::disk('local')->exists($storagePath)) {
                    Storage::disk('local')->delete($storagePath);
                }
            }
        });

        return $downloadResponse;
    }

    /**
     * Catat identitas admin, IP address, dan timestamp ekspor rekap kehadiran.
     *
     * @param  array<string, string>  $activeFilters
     */
    private function recordExportAuditLog(
        Request $request,
        string $jenisEkspor,
        string $downloadName,
        int $jumlahBaris,
        array $activeFilters
    ): void {
        $admin = Auth::user();
        $adminId = $admin?->id ?? null;
        $adminUsername = $admin?->username ?? null;
        $adminNama = (string) ($admin?->name ?? 'Admin');
        $ipAddress = $request->ip();
        $userAgent = mb_substr((string) $request->userAgent(), 0, 255);

        if (Schema::hasTable('log_audit_ekspor')) {
            LogAuditEkspor::create([
                'jenis_ekspor' => $jenisEkspor,
                'nama_berkas' => $downloadName,
                'jumlah_baris' => $jumlahBaris,
                'filter_aktif' => empty($activeFilters) ? null : $activeFilters,
                'admin_id' => $adminId,
                'admin_username' => $adminUsername,
                'admin_nama' => $adminNama,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent !== '' ? $userAgent : null,
            ]);
        }

        Log::info('Audit ekspor rekap kehadiran bulanan oleh Admin', [
            'jenis_ekspor' => $jenisEkspor,
            'nama_berkas' => $downloadName,
            'jumlah_baris' => $jumlahBaris,
            'filter_aktif' => $activeFilters,
            'admin_id' => $adminId,
            'admin_username' => $adminUsername,
            'ip_address' => $ipAddress,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
