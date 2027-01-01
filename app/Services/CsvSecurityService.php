<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Helper keamanan ekspor/impor CSV dan XLSX (S-03):
 * - Sanitasi karakter pemicu CSV/Formula Injection (=, +, -, @, tab, CR)
 * - Validasi MIME-type asli sisi server, ekstensi allowlist, dan ukuran maks. 5 MB
 * - Penyimpanan ekspor sementara pada disk privat non-public
 */
class CsvSecurityService
{
    public const MAX_IMPORT_BYTES = 5 * 1024 * 1024;

    /**
     * @var array<int, string>
     */
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /**
     * @var array<int, string>
     */
    private const ALLOWED_EXTENSIONS = ['csv', 'xlsx'];

    /**
     * @var array<int, string>
     */
    private const ALLOWED_CSV_MIMES = [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/x-csv',
        'text/x-csv',
        'application/vnd.ms-excel',
    ];

    /**
     * @var array<int, string>
     */
    private const ALLOWED_XLSX_MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
    ];

    /**
     * Netralkan nilai sel teks yang diawali karakter formula berbahaya dengan tanda kutip tunggal.
     */
    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $text = (string) $value;
        if ($text === '') {
            return '';
        }

        $firstChar = $text[0];
        $trimmedLeft = ltrim($text, ' ');
        $trimmedFirstChar = $trimmedLeft !== '' ? $trimmedLeft[0] : '';

        if (in_array($firstChar, self::FORMULA_PREFIXES, true)
            || in_array($trimmedFirstChar, self::FORMULA_PREFIXES, true)) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Sanitasi seluruh sel pada satu baris CSV/Excel.
     *
     * @param  array<int|string, mixed>  $row
     * @return array<int|string, string>
     */
    public function sanitizeRow(array $row): array
    {
        $sanitized = [];
        foreach ($row as $key => $value) {
            $sanitized[$key] = $this->sanitizeCell($value);
        }

        return $sanitized;
    }

    /**
     * Bangun isi berkas CSV RFC 4180 yang seluruh selnya sudah disanitasi dari formula injection.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int|string, mixed>>  $rows
     */
    public function buildCsvContent(array $headers, iterable $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Gagal membuka stream memori untuk ekspor CSV.');
        }

        fputcsv($stream, $this->sanitizeRow($headers), ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($stream, $this->sanitizeRow($row), ',', '"', '');
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        if ($content === false || $content === '') {
            return '';
        }

        // Prefix UTF-8 BOM agar Excel membaca karakter Unicode (·, —, dsb.) dengan benar
        return "\xEF\xBB\xBF".$content;
    }

    /**
     * Simpan berkas ekspor ke disk privat non-public dengan nama UUID.
     */
    public function writeExportToPrivateDisk(string $directory, string $content, string $extension = 'csv'): string
    {
        $cleanDirectory = trim($directory, '/\\');
        $cleanExtension = ltrim(strtolower($extension), '.');
        $path = $cleanDirectory.'/'.Str::uuid()->toString().'.'.$cleanExtension;

        Storage::disk('local')->put($path, $content);

        return $path;
    }

    /**
     * Validasi berkas impor CSV/XLSX berdasarkan ukuran maks. 5 MB, ekstensi, dan MIME asli server.
     *
     * @return array{extension: string, mime_type: string, size_bytes: int}
     *
     * @throws ValidationException
     */
    public function validateImportFile(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => ['Berkas unggahan tidak valid atau gagal diterima server.'],
            ]);
        }

        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0) {
            throw ValidationException::withMessages([
                'file' => ['Berkas impor tidak boleh kosong.'],
            ]);
        }

        if ($sizeBytes > self::MAX_IMPORT_BYTES) {
            throw ValidationException::withMessages([
                'file' => ['Ukuran berkas impor melebihi batas maksimal 5 MB.'],
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'file' => ['Format berkas tidak diizinkan. Gunakan hanya berkas CSV atau XLSX.'],
            ]);
        }

        $realPath = $file->getRealPath();
        $realMime = $this->detectRealMimeType($file, $realPath ?: null);

        if ($extension === 'csv') {
            if (! in_array($realMime, self::ALLOWED_CSV_MIMES, true)) {
                throw ValidationException::withMessages([
                    'file' => ['Tipe MIME berkas CSV tidak valid.'],
                ]);
            }

            if ($realPath && $this->containsDisallowedSignature($realPath)) {
                throw ValidationException::withMessages([
                    'file' => ['Isi berkas impor mengandung tanda tangan skrip atau biner yang dilarang.'],
                ]);
            }
        }

        if ($extension === 'xlsx') {
            if (! in_array($realMime, self::ALLOWED_XLSX_MIMES, true)) {
                throw ValidationException::withMessages([
                    'file' => ['Tipe MIME berkas XLSX tidak valid.'],
                ]);
            }

            if (! $realPath || ! $this->isValidXlsxArchive($realPath)) {
                throw ValidationException::withMessages([
                    'file' => ['Struktur berkas XLSX tidak valid atau rusak.'],
                ]);
            }
        }

        return [
            'extension' => $extension,
            'mime_type' => $realMime,
            'size_bytes' => $sizeBytes,
        ];
    }

    /**
     * Validasi dan parse berkas impor CSV dengan sanitasi otomatis formula berbahaya.
     *
     * @return array{
     *     extension: string,
     *     mime_type: string,
     *     size_bytes: int,
     *     headers: array<int, string>,
     *     rows: array<int, array<int|string, string>>,
     *     total_rows: int,
     *     sanitized_count: int,
     *     parsed: bool
     * }
     *
     * @throws ValidationException
     */
    public function parseAndSanitizeCsvFile(UploadedFile $file): array
    {
        $meta = $this->validateImportFile($file);

        if ($meta['extension'] !== 'csv') {
            return [
                ...$meta,
                'headers' => [],
                'rows' => [],
                'total_rows' => 0,
                'sanitized_count' => 0,
                'parsed' => false,
            ];
        }

        $realPath = $file->getRealPath();
        if (! $realPath) {
            throw ValidationException::withMessages([
                'file' => ['Berkas CSV tidak dapat dibaca oleh server.'],
            ]);
        }

        $handle = fopen($realPath, 'rb');
        if ($handle === false) {
            throw ValidationException::withMessages([
                'file' => ['Berkas CSV tidak dapat dibuka oleh server.'],
            ]);
        }

        $rawHeaders = fgetcsv($handle, 0, ',', '"', '');
        if ($rawHeaders === false || empty($rawHeaders)) {
            fclose($handle);

            throw ValidationException::withMessages([
                'file' => ['Berkas CSV tidak memiliki baris header yang valid.'],
            ]);
        }

        if (isset($rawHeaders[0]) && is_string($rawHeaders[0])) {
            $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', $rawHeaders[0]) ?? $rawHeaders[0];
        }

        $sanitizedCount = 0;
        $headers = [];
        foreach ($rawHeaders as $headerCell) {
            $raw = (string) ($headerCell ?? '');
            $clean = $this->sanitizeCell(trim($raw));
            if ($clean !== trim($raw)) {
                $sanitizedCount++;
            }
            $headers[] = $clean;
        }

        $rows = [];
        while (($rawRow = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($rawRow === [null] || $rawRow === []) {
                continue;
            }

            $mappedRow = [];
            foreach ($headers as $index => $headerName) {
                $rawCell = (string) ($rawRow[$index] ?? '');
                $cleanCell = $this->sanitizeCell($rawCell);
                if ($cleanCell !== $rawCell) {
                    $sanitizedCount++;
                }

                $columnKey = $headerName !== '' ? $headerName : 'kolom_'.($index + 1);
                $mappedRow[$columnKey] = $cleanCell;
            }

            $rows[] = $mappedRow;
        }

        fclose($handle);

        return [
            ...$meta,
            'headers' => $headers,
            'rows' => $rows,
            'total_rows' => count($rows),
            'sanitized_count' => $sanitizedCount,
            'parsed' => true,
        ];
    }

    /**
     * Deteksi MIME-type asli dari isi file menggunakan finfo.
     */
    private function detectRealMimeType(UploadedFile $file, ?string $realPath): string
    {
        if ($realPath && is_readable($realPath) && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $realPath);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return strtolower(trim($detected));
                }
            }
        }

        return strtolower(trim((string) $file->getMimeType()));
    }

    /**
     * Periksa tanda tangan skrip/biner berbahaya pada awal isi berkas CSV.
     */
    private function containsDisallowedSignature(string $realPath): bool
    {
        $handle = fopen($realPath, 'rb');
        if ($handle === false) {
            return true;
        }

        $head = fread($handle, 512);
        fclose($handle);

        if ($head === false) {
            return true;
        }

        $trimmed = ltrim($head);
        $lower = strtolower($trimmed);

        return str_starts_with($lower, '<?php')
            || str_starts_with($lower, '<?=')
            || str_starts_with($head, 'MZ')
            || str_starts_with($head, "\x7FELF");
    }

    /**
     * Pastikan berkas XLSX benar-benar arsip OpenXML yang memiliki xl/workbook.xml.
     */
    private function isValidXlsxArchive(string $realPath): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $zip = new ZipArchive;
        if ($zip->open($realPath) !== true) {
            return false;
        }

        $hasWorkbook = $zip->locateName('xl/workbook.xml') !== false;
        $zip->close();

        return $hasWorkbook;
    }
}
