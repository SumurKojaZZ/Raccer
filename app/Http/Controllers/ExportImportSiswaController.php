<?php

namespace App\Http\Controllers;

use App\Models\LogAuditEkspor;
use App\Services\CsvSecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller ekspor data induk siswa terproteksi dan validasi/sanitasi impor CSV (S-03).
 */
class ExportImportSiswaController extends Controller
{
    /**
     * Ekspor data induk siswa sebagai berkas CSV yang di-stream dari disk privat (non-public),
     * disanitasi dari formula injection, dan dicatat dalam audit log.
     */
    public function exportStudents(
        Request $request,
        AdminController $adminController,
        CsvSecurityService $csvSecurity
    ): StreamedResponse {
        $search = trim((string) $request->input('q', ''));
        $filterJenjang = trim((string) $request->input('jenjang', ''));
        $filterProgram = trim((string) $request->input('program', ''));
        $filterStatusPaket = trim((string) $request->input('status_paket', ''));
        $filterStatusSiswa = trim((string) $request->input('status_siswa', ''));

        $dataset = $adminController->getFilteredDirektoriSiswaData(
            $search,
            $filterJenjang,
            $filterProgram,
            $filterStatusPaket,
            $filterStatusSiswa
        );

        $headers = [
            'ID Siswa',
            'NISN',
            'Nama Lengkap',
            'Nama Panggilan',
            'Jenjang',
            'Kelas',
            'Nama Keluarga',
            'Nama Wali',
            'Nomor WhatsApp',
            'Program',
            'Paket Belajar',
            'Total Sesi',
            'Sesi Terpakai',
            'Sisa Kuota',
            'Status Paket',
            'Status Siswa',
            'Status Pembayaran',
        ];

        $rows = [];
        foreach ($dataset['siswaList'] as $s) {
            $rows[] = [
                $s->id_siswa,
                $s->nisn,
                $s->nama_lengkap,
                $s->nama_panggilan,
                $s->jenjang,
                $s->kelas,
                $s->nama_keluarga,
                $s->nama_wali,
                $s->nomor_whatsapp,
                $s->program,
                str_replace(['â€¢', 'Â·'], '·', (string) $s->paket_belajar),
                $s->total_sesi,
                $s->sesi_terpakai,
                $s->sisa_kuota,
                $s->status_paket,
                $s->status_siswa,
                $s->status_pembayaran,
            ];
        }

        $csvContent = $csvSecurity->buildCsvContent($headers, $rows);
        $storagePath = $csvSecurity->writeExportToPrivateDisk('exports', $csvContent, 'csv');
        $downloadName = 'data-induk-siswa-'.now()->format('Ymd-His').'.csv';

        $activeFilters = array_filter([
            'q' => $search,
            'jenjang' => $filterJenjang,
            'program' => $filterProgram,
            'status_paket' => $filterStatusPaket,
            'status_siswa' => $filterStatusSiswa,
        ], fn (string $val): bool => $val !== '');

        $this->recordExportAuditLog($request, 'data_induk_siswa', $downloadName, count($rows), $activeFilters);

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
     * Validasi MIME asli (maks. 5 MB) serta parse & sanitasi formula berbahaya dari berkas impor CSV/XLSX.
     */
    public function validateImport(Request $request, CsvSecurityService $csvSecurity): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file'],
        ], [
            'file.required' => 'Berkas impor CSV atau XLSX wajib dipilih.',
            'file.file' => 'Input unggahan harus berupa berkas yang valid.',
        ]);

        try {
            $result = $csvSecurity->parseAndSanitizeCsvFile($request->file('file'));
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Validasi berkas impor gagal.',
                'errors' => $e->errors(),
            ], 422);
        }

        $message = $result['parsed']
            ? 'Berkas CSV valid dan seluruh sel telah disanitasi dari formula berbahaya.'
            : 'Berkas XLSX lolos validasi format, MIME, dan ukuran (maks. 5 MB).';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $result,
        ], 200);
    }

    /**
     * Daftar riwayat audit log ekspor data (khusus Admin).
     */
    public function indexAuditLogs(Request $request): JsonResponse
    {
        if (! Schema::hasTable('log_audit_ekspor')) {
            return response()->json([
                'success' => true,
                'total' => 0,
                'data' => [],
            ]);
        }

        $query = LogAuditEkspor::query()->orderByDesc('id');
        if ($request->filled('jenis_ekspor')) {
            $query->where('jenis_ekspor', trim((string) $request->input('jenis_ekspor')));
        }

        $logs = $query->limit(50)->get();

        return response()->json([
            'success' => true,
            'total' => $logs->count(),
            'data' => $logs,
        ]);
    }

    /**
     * Catat identitas admin, IP address, dan timestamp ekspor tanpa kredensial rahasia.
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

        Log::info('Audit ekspor data siswa oleh Admin', [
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
