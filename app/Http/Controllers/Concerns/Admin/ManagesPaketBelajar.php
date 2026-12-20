<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Models\AturanPaketBelajar;
use App\Models\PaketSiswa;
use App\Models\Siswa;
use App\Rules\ValidasiSesiPaket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

trait ManagesPaketBelajar
{
    /**
     * Aktivasi Paket Belajar Siswa dan Catat Status Pembayaran (Belum Bayar / Lunas).
     */
    public function aktivasiPaket(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'id_siswa' => ['required'],
            'program' => ['required', 'string', 'max:150'],
            'jenis_paket' => ['required', 'string', 'max:255'],
            'total_sesi' => ['required', 'integer', 'min:1', 'max:100', new ValidasiSesiPaket],
            'status_pembayaran' => ['required', 'in:Belum Bayar,Lunas'],
            'metode_pembayaran' => ['nullable', 'string', 'max:100'],
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'id_siswa.required' => 'Pilih siswa yang akan diaktivasi paket belajarnya.',
            'program.required' => 'Pilih program kelas.',
            'jenis_paket.required' => 'Pilih jenis paket belajar.',
            'total_sesi.required' => 'Jumlah total sesi kelas wajib diisi.',
            'total_sesi.min' => 'Jumlah sesi minimal 1 sesi.',
            'status_pembayaran.required' => 'Pilih status pembayaran (Belum Bayar atau Lunas).',
            'status_pembayaran.in' => 'Status pembayaran harus berupa Belum Bayar atau Lunas.',
            'bukti_pembayaran.mimes' => 'Bukti pembayaran harus berupa file gambar PNG atau JPG.',
            'bukti_pembayaran.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ]);

        $this->ensureTablesExist();

        $idSiswa = $validated['id_siswa'];
        $program = $validated['program'];
        $rawJenisPaket = $validated['jenis_paket'];
        $jenisPaket = $rawJenisPaket;
        $totalSesi = (int) $validated['total_sesi'];
        $statusPembayaran = $validated['status_pembayaran'];

        // Tentukan kategori jenis paket (Semester / Bulanan) untuk tampilan ringkas
        $kategoriJenis = (stripos($rawJenisPaket, 'semester') !== false || stripos($rawJenisPaket, '12') !== false) ? 'Semester' : 'Bulanan';
        $namaPaket = (str_contains($rawJenisPaket, 'â€¢') || str_contains($rawJenisPaket, 'Â·') || str_contains($rawJenisPaket, '·'))
            ? str_replace(['â€¢', 'Â·'], '·', $rawJenisPaket)
            : "{$rawJenisPaket} · {$program} ({$totalSesi} Sesi)";

        // Server Validator Tambahan (Sesuai Aturan Paket Belajar: Semester = 12 sesi, Bulanan maks = 4 sesi)
        if ($kategoriJenis === 'Semester' && $totalSesi !== 12) {
            throw ValidationException::withMessages([
                'total_sesi' => ["Paket Semester wajib memiliki tepat 12 sesi pembelajaran (input saat ini: {$totalSesi} sesi)."],
            ]);
        }

        if ($kategoriJenis === 'Bulanan' && $totalSesi > 4) {
            throw ValidationException::withMessages([
                'total_sesi' => ["Paket Bulanan maksimal 4 sesi pembelajaran per paket (input saat ini: {$totalSesi} sesi)."],
            ]);
        }

        $siswa = Siswa::find($idSiswa);

        // Cek konflik: jika siswa sudah memiliki paket berstatus Aktif pada program yang sama (Sesuai Wireframe Image 2)
        if ($siswa && $siswa->status_paket === 'Aktif' && strcasecmp(trim($siswa->program ?? ''), trim($program)) === 0 && ! $request->has('force')) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Siswa {$siswa->nama} masih memiliki paket berstatus Aktif pada program {$program}. Selesaikan atau nonaktifkan paket sebelumnya terlebih dahulu.",
                ], 422);
            }

            return ($request->input('redirect_to') === 'admin' ? redirect()->route('admin') : redirect()->route('admin.keluarga'))
                ->withInput()
                ->with('error_aktivasi', "Siswa {$siswa->nama} masih memiliki paket berstatus Aktif pada program {$program}. Selesaikan atau nonaktifkan paket sebelumnya terlebih dahulu.")
                ->with('open_modal_aktivasi', true);
        }

        $statusPaket = ($statusPembayaran === 'Lunas') ? 'Aktif' : 'Menunggu Aktivasi';
        $buktiPath = null;
        if ($request->hasFile('bukti_pembayaran')) {
            $buktiPath = Storage::disk('local')->putFile('bukti-pembayaran', $request->file('bukti_pembayaran'));
        }

        if ($siswa) {
            $updateData = [
                'program' => $program,
                'jenis_paket' => $kategoriJenis,
                'paket_belajar' => $namaPaket,
                'total_sesi' => $totalSesi,
                'sesi_terpakai' => 0,
                'status_paket' => $statusPaket,
                'status_pembayaran' => $statusPembayaran,
            ];
            if ($buktiPath !== null) {
                $updateData['bukti_pembayaran'] = $buktiPath;
            }
            $siswa->update($updateData);
            $targetNama = $siswa->nama;
            $finalIdSiswa = $siswa->id_siswa;
        } else {
            $targetNama = is_numeric($idSiswa) ? "Siswa #{$idSiswa}" : $idSiswa;
            $createData = [
                'id_keluarga' => 1,
                'nama' => $targetNama,
                'nama_lengkap' => $targetNama,
                'nama_panggilan' => explode(' ', $targetNama)[0],
                'nama_wali' => 'Wali Siswa',
                'program' => $program,
                'jenis_paket' => $kategoriJenis,
                'paket_belajar' => $namaPaket,
                'total_sesi' => $totalSesi,
                'sesi_terpakai' => 0,
                'status_paket' => $statusPaket,
                'status_pembayaran' => $statusPembayaran,
            ];
            if ($buktiPath !== null) {
                $createData['bukti_pembayaran'] = $buktiPath;
            }
            $newSiswa = Siswa::create($createData);
            $finalIdSiswa = $newSiswa->id_siswa;
        }

        // Catat ke tabel khusus paket_siswa
        $paketSiswaRecord = null;
        try {
            if (Schema::hasTable('paket_siswa')) {
                $paketSiswaRecord = PaketSiswa::create([
                    'id_siswa' => $finalIdSiswa,
                    'program' => $program,
                    'jenis_paket' => $kategoriJenis,
                    'paket_belajar' => $namaPaket,
                    'total_sesi' => $totalSesi,
                    'sesi_terpakai' => 0,
                    'status_paket' => $statusPaket,
                    'status_pembayaran' => $statusPembayaran,
                    'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
                    'bukti_pembayaran' => $buktiPath ?? $siswa?->bukti_pembayaran,
                    'catatan' => $validated['catatan'] ?? null,
                    'tanggal_aktivasi' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Lanjut jika tabel paket_siswa belum termigrasi
        }

        $badgeMsg = ($statusPembayaran === 'Lunas') ? 'Lunas (Paket Aktif)' : 'Belum Bayar (Menunggu Aktivasi)';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => "Paket {$jenisPaket} ({$program}) berhasil disimpan untuk {$targetNama}! Status Pembayaran: {$badgeMsg}.",
                'data' => [
                    'id_siswa' => $finalIdSiswa,
                    'nama_siswa' => $targetNama,
                    'program' => $program,
                    'jenis_paket' => $kategoriJenis,
                    'paket_belajar' => $namaPaket,
                    'total_sesi' => $totalSesi,
                    'status_paket' => $statusPaket,
                    'status_pembayaran' => $statusPembayaran,
                    'paket_siswa' => $paketSiswaRecord,
                ],
            ], 201);
        }

        $targetRedirect = $request->input('redirect_to') === 'admin'
            ? redirect()->route('admin')
            : redirect()->route('admin.keluarga');

        return $targetRedirect->with('success', "Paket {$jenisPaket} ({$program}) berhasil disimpan untuk {$targetNama}! Status Pembayaran: {$badgeMsg}.");
    }

    /**
     * Endpoint Penambahan Paket Perpanjangan (Renewal) dengan Isolasi Riwayat Paket Sebelumnya.
     * Backlog B-03 (Backend: Muhammad Fadhil Swarigading).
     *
     * Keputusan Bisnis Klien (Sprint 2, Format 4 No. 3):
     * Admin dapat menginput paket perpanjangan kapan saja; paket baru disimpan terpisah
     * dari riwayat paket lama dan menjadi paket aktif untuk periode berikutnya.
     */
    public function renewalPaket(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        $idSiswa = $id ?? $request->input('id_siswa');

        $validated = $request->validate([
            'id_siswa' => [$id ? 'nullable' : 'required'],
            'program' => ['required', 'string', 'max:150'],
            'jenis_paket' => ['required', 'string', 'max:255'],
            'total_sesi' => ['required', 'integer', 'min:1', 'max:100', new ValidasiSesiPaket],
            'status_pembayaran' => ['required', 'in:Belum Bayar,Lunas'],
            'metode_pembayaran' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'id_siswa.required' => 'Pilih siswa yang akan diperpanjang paket belajarnya.',
            'program.required' => 'Pilih program kelas perpanjangan.',
            'jenis_paket.required' => 'Pilih jenis paket perpanjangan.',
            'total_sesi.required' => 'Jumlah total sesi kelas perpanjangan wajib diisi.',
            'total_sesi.min' => 'Jumlah sesi minimal 1 sesi.',
            'status_pembayaran.required' => 'Pilih status pembayaran (Belum Bayar atau Lunas).',
            'status_pembayaran.in' => 'Status pembayaran harus berupa Belum Bayar atau Lunas.',
        ]);

        $this->ensureTablesExist();

        $program = $validated['program'];
        $rawJenisPaket = $validated['jenis_paket'];
        $totalSesi = (int) $validated['total_sesi'];
        $statusPembayaran = $validated['status_pembayaran'];

        $kategoriJenis = (stripos($rawJenisPaket, 'semester') !== false || stripos($rawJenisPaket, '12') !== false) ? 'Semester' : 'Bulanan';
        $namaPaket = (str_contains($rawJenisPaket, 'â€¢') || str_contains($rawJenisPaket, 'Â·') || str_contains($rawJenisPaket, '·'))
            ? str_replace(['â€¢', 'Â·'], '·', $rawJenisPaket)
            : "{$rawJenisPaket} · {$program} ({$totalSesi} Sesi)";

        // Validasi Aturan Kuota (Semester = 12 sesi, Bulanan maks = 4 sesi)
        if ($kategoriJenis === 'Semester' && $totalSesi !== 12) {
            throw ValidationException::withMessages([
                'total_sesi' => ["Paket Semester perpanjangan wajib memiliki tepat 12 sesi pembelajaran (input saat ini: {$totalSesi} sesi)."],
            ]);
        }

        if ($kategoriJenis === 'Bulanan' && $totalSesi > 4) {
            throw ValidationException::withMessages([
                'total_sesi' => ["Paket Bulanan perpanjangan maksimal 4 sesi pembelajaran per paket (input saat ini: {$totalSesi} sesi)."],
            ]);
        }

        $siswa = Siswa::find($idSiswa);
        if (! $siswa && is_numeric($idSiswa)) {
            // Cek jika ID yang dikirim merupakan ID paket siswa
            $pkt = PaketSiswa::find($idSiswa);
            if ($pkt) {
                $siswa = Siswa::find($pkt->id_siswa);
            }
        }

        if (! $siswa) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan untuk perpanjangan paket.',
                ], 404);
            }

            return redirect()->route('admin.keluarga')
                ->withInput()
                ->with('error_aktivasi', 'Data siswa tidak ditemukan untuk perpanjangan paket.');
        }

        // 1. ISOLASI RIWAYAT: Arsipkan seluruh paket aktif sebelumnya milik siswa
        $previousActivePackages = collect();
        if (Schema::hasTable('paket_siswa')) {
            $previousActivePackages = PaketSiswa::where('id_siswa', $siswa->id_siswa)
                ->where('status_paket', 'Aktif')
                ->get();

            foreach ($previousActivePackages as $prevPkg) {
                $newStatus = ($prevPkg->sesi_terpakai >= $prevPkg->total_sesi) ? 'Selesai' : 'Diperpanjang';
                $arsipNote = trim(($prevPkg->catatan ? $prevPkg->catatan.' | ' : '').'Diarsipkan saat renewal pada '.now()->format('d M Y H:i'));

                $prevPkg->update([
                    'status_paket' => $newStatus,
                    'catatan' => $arsipNote,
                ]);
            }
        }

        // Jika siswa memiliki paket aktif di tabel siswa tapi belum tercatat di paket_siswa, buat arsipnya
        if ($previousActivePackages->isEmpty() && $siswa->status_paket === 'Aktif' && $siswa->total_sesi > 0) {
            try {
                if (Schema::hasTable('paket_siswa')) {
                    $prevStatus = ($siswa->sesi_terpakai >= $siswa->total_sesi) ? 'Selesai' : 'Diperpanjang';
                    $archivedLegacy = PaketSiswa::create([
                        'id_siswa' => $siswa->id_siswa,
                        'program' => $siswa->program ?? 'Junior Robotics',
                        'jenis_paket' => $siswa->jenis_paket ?? 'Semester',
                        'paket_belajar' => $siswa->paket_belajar ?? 'Semester · Junior Robotics (12 Sesi)',
                        'total_sesi' => $siswa->total_sesi,
                        'sesi_terpakai' => $siswa->sesi_terpakai,
                        'status_paket' => $prevStatus,
                        'status_pembayaran' => $siswa->status_pembayaran ?? 'Lunas',
                        'catatan' => 'Arsip paket periode sebelumnya (Otomatis saat Renewal)',
                        'tanggal_aktivasi' => $siswa->created_at ?? now()->subMonths(1),
                    ]);
                    $previousActivePackages->push($archivedLegacy);
                }
            } catch (\Throwable $e) {
            }
        }

        // 2. PENAMBAHAN PAKET BARU HASIL PERPANJANGAN (RENEWAL)
        $newPaketRecord = null;
        try {
            if (Schema::hasTable('paket_siswa')) {
                $newPaketRecord = PaketSiswa::create([
                    'id_siswa' => $siswa->id_siswa,
                    'program' => $program,
                    'jenis_paket' => $kategoriJenis,
                    'paket_belajar' => $namaPaket,
                    'total_sesi' => $totalSesi,
                    'sesi_terpakai' => 0, // Reset kuota terpakai menjadi 0 untuk paket baru
                    'status_paket' => 'Aktif',
                    'status_pembayaran' => $statusPembayaran,
                    'metode_pembayaran' => $validated['metode_pembayaran'] ?? null,
                    'catatan' => $validated['catatan'] ?? 'Paket Perpanjangan (Renewal)',
                    'tanggal_aktivasi' => now(),
                ]);
            }
        } catch (\Throwable $e) {
        }

        // 3. UPDATE DATA INDUK SISWA (Paket Aktif Baru)
        $siswa->update([
            'program' => $program,
            'jenis_paket' => $kategoriJenis,
            'paket_belajar' => $namaPaket,
            'total_sesi' => $totalSesi,
            'sesi_terpakai' => 0,
            'status_paket' => 'Aktif',
            'status_pembayaran' => $statusPembayaran,
        ]);

        $badgeMsg = ($statusPembayaran === 'Lunas') ? 'Lunas (Akses Aktif)' : 'Belum Bayar (Menunggu Konfirmasi)';

        if ($request->expectsJson() || $request->is('api/*')) {
            // Ambil daftar riwayat paket lengkap yang terisolasi
            $riwayatPaket = PaketSiswa::where('id_siswa', $siswa->id_siswa)
                ->where('id_paket_siswa', '!=', $newPaketRecord?->id_paket_siswa ?? 0)
                ->orderBy('id_paket_siswa', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => "Paket perpanjangan (renewal) {$kategoriJenis} ({$program}) berhasil ditambahkan untuk {$siswa->nama}! Riwayat paket sebelumnya telah diisolasi. Status Pembayaran: {$badgeMsg}.",
                'data' => [
                    'id_siswa' => $siswa->id_siswa,
                    'nama_siswa' => $siswa->nama,
                    'paket_aktif' => [
                        'id_paket_siswa' => $newPaketRecord?->id_paket_siswa,
                        'program' => $program,
                        'jenis_paket' => $kategoriJenis,
                        'paket_belajar' => $namaPaket,
                        'total_sesi' => $totalSesi,
                        'sesi_terpakai' => 0,
                        'sisa_sesi' => $totalSesi,
                        'status_paket' => 'Aktif',
                        'status_pembayaran' => $statusPembayaran,
                        'catatan' => $newPaketRecord?->catatan,
                        'tanggal_aktivasi' => $newPaketRecord?->tanggal_aktivasi,
                    ],
                    'riwayat_paket_sebelumnya' => $riwayatPaket,
                    'total_riwayat_paket' => $riwayatPaket->count(),
                ],
            ], 201);
        }

        return redirect()->route('admin.keluarga')->with(
            'success',
            "Paket perpanjangan (renewal) {$kategoriJenis} ({$program}) berhasil ditambahkan untuk {$siswa->nama}! Riwayat paket sebelumnya telah diarsipkan secara terpisah. Status Pembayaran: {$badgeMsg}."
        );
    }

    /**
     * Endpoint API: Riwayat Paket Lengkap Siswa dengan Isolasi Paket Aktif & Paket Sebelumnya.
     * Backlog B-03 (Backend: Muhammad Fadhil Swarigading).
     */
    public function riwayatPaketSiswa(Request $request, int $id): JsonResponse
    {
        $this->ensureTablesExist();

        $siswa = Siswa::find($id);
        if (! $siswa) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $semuaPaket = PaketSiswa::where('id_siswa', $id)
            ->orderBy('id_paket_siswa', 'desc')
            ->get();

        $paketAktif = $semuaPaket->firstWhere('status_paket', 'Aktif');
        if (! $paketAktif && ! empty($siswa->paket_belajar)) {
            $paketAktif = (object) [
                'id_paket_siswa' => 0,
                'id_siswa' => $siswa->id_siswa,
                'program' => $siswa->program,
                'jenis_paket' => $siswa->jenis_paket,
                'paket_belajar' => $siswa->paket_belajar,
                'total_sesi' => $siswa->total_sesi,
                'sesi_terpakai' => $siswa->sesi_terpakai,
                'status_paket' => $siswa->status_paket ?? 'Aktif',
                'status_pembayaran' => $siswa->status_pembayaran ?? 'Lunas',
                'tanggal_aktivasi' => $siswa->dibuat_pada ?? now()->toDateString(),
            ];
        }
        $riwayatPaket = $semuaPaket->where('status_paket', '!=', 'Aktif')->values();

        return response()->json([
            'success' => true,
            'message' => "Riwayat paket belajar untuk siswa {$siswa->nama} berhasil diambil.",
            'data' => [
                'id_siswa' => $siswa->id_siswa,
                'nama_siswa' => $siswa->nama,
                'paket_aktif' => $paketAktif,
                'riwayat_paket_sebelumnya' => $riwayatPaket,
                'total_paket_tercatat' => $semuaPaket->count(),
            ],
        ], 200);
    }

    /**
     * Endpoint API: Daftar Riwayat Paket Siswa.
     */
    public function indexPaketSiswa(Request $request): JsonResponse
    {
        $this->ensureTablesExist();

        $query = PaketSiswa::query();

        if ($request->filled('id_siswa')) {
            $query->where('id_siswa', $request->input('id_siswa'));
        }

        if ($request->filled('status_pembayaran')) {
            $query->where('status_pembayaran', $request->input('status_pembayaran'));
        }

        if ($request->filled('status_paket')) {
            $query->where('status_paket', $request->input('status_paket'));
        }

        $data = $query->orderBy('id_paket_siswa', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar paket siswa berhasil diambil.',
            'data' => $data,
        ], 200);
    }

    /**
     * Endpoint API: Daftar Aturan Paket Belajar (Semester=12 sesi, Bulanan maks=4 sesi).
     */
    public function indexAturanPaket(Request $request): JsonResponse
    {
        $this->ensureTablesExist();

        $data = AturanPaketBelajar::where('status_aktif', true)->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar aturan paket belajar berhasil diambil.',
            'data' => $data,
        ], 200);
    }

    /**
     * Ubah Cepat Status Pembayaran Siswa (Toggle Belum Bayar <-> Lunas).
     */
    public function togglePembayaran(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        $siswa = Siswa::find($id);
        if ($siswa) {
            $current = $siswa->status_pembayaran ?? 'Lunas';
            $newStatus = ($current === 'Lunas') ? 'Belum Bayar' : 'Lunas';
            $newStatusPaket = $siswa->status_paket;
            if ($newStatus === 'Lunas' && strtolower((string) $siswa->status_paket) === 'menunggu aktivasi') {
                $newStatusPaket = 'Aktif';
            } elseif ($newStatus === 'Belum Bayar' && strtolower((string) $siswa->status_paket) === 'aktif' && (int) $siswa->sesi_terpakai === 0) {
                $newStatusPaket = 'Menunggu Aktivasi';
            }
            $siswa->update([
                'status_pembayaran' => $newStatus,
                'status_paket' => $newStatusPaket,
            ]);

            // Sinkronkan status pembayaran & status paket di tabel paket_siswa terbaru
            try {
                if (Schema::hasTable('paket_siswa')) {
                    $latestPaket = PaketSiswa::where('id_siswa', $siswa->id_siswa)
                        ->latest('id_paket_siswa')
                        ->first();
                    if ($latestPaket) {
                        $latestPaket->update([
                            'status_pembayaran' => $newStatus,
                            'status_paket' => $newStatusPaket,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => "Status pembayaran untuk {$siswa->nama} berhasil diubah menjadi: {$newStatus}!",
                    'data' => [
                        'id_siswa' => $siswa->id_siswa,
                        'nama' => $siswa->nama,
                        'status_pembayaran' => $newStatus,
                    ],
                ]);
            }

            $targetRedirect = $request->input('redirect_to') === 'admin'
                ? redirect()->route('admin')
                : redirect()->route('admin.keluarga');

            return $targetRedirect->with('success', "Status pembayaran untuk {$siswa->nama} berhasil diubah menjadi: {$newStatus}!");
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => 'Data siswa tidak ditemukan.',
            ], 404);
        }

        $targetRedirect = $request->input('redirect_to') === 'admin'
            ? redirect()->route('admin')
            : redirect()->route('admin.keluarga');

        return $targetRedirect->with('error', 'Data siswa tidak ditemukan.');
    }

    /**
     * Tambah Akun Keluarga & Siswa Baru.
     */
}
