<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Http\Controllers\TutorController;
use App\Models\Jadwal;
use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Services\BentrokJadwalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

trait ManagesJadwalAndPeserta
{
    public function penjadwalan(Request $request): View
    {
        $this->ensureTablesExist();

        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'Semua Status');
        $moda = $request->input('moda', 'Semua Moda');
        $tanggal = $request->input('tanggal', '');

        $query = Jadwal::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('program', 'like', "%{$search}%")
                    ->orWhere('kelas', 'like', "%{$search}%")
                    ->orWhere('tutor', 'like', "%{$search}%")
                    ->orWhere('tutor_pengampu', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        if (! empty($status) && $status !== 'Semua Status') {
            $query->where('status', $status);
        }

        if (! empty($moda) && $moda !== 'Semua Moda') {
            $query->where('moda', $moda);
        }

        if (! empty($tanggal)) {
            $query->whereDate('tanggal', $tanggal);
        }

        $jadwalList = $query->orderBy('tanggal', 'desc')->orderBy('waktu_mulai', 'asc')->get();

        // Statistik Penjadwalan
        $totalJadwal = Jadwal::count();
        $totalTerjadwal = Jadwal::where('status', 'Terjadwal')->count();
        $totalBerlangsung = Jadwal::where('status', 'Berlangsung')->count();
        $totalSelesai = Jadwal::where('status', 'Selesai')->count();

        $activeTutors = Tutor::where('status', 'Aktif')->orderBy('nama_lengkap')->get();

        return view('penjadwalan', compact(
            'jadwalList',
            'totalJadwal',
            'totalTerjadwal',
            'totalBerlangsung',
            'totalSelesai',
            'activeTutors',
            'search',
            'status',
            'moda',
            'tanggal'
        ));
    }

    /**
     * Endpoint Daftar Jadwal Kelas (Khusus Admin).
     */
    public function indexJadwal(Request $request): JsonResponse
    {
        $this->ensureTablesExist();

        $query = Jadwal::query();

        // Filter berdasarkan tanggal
        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal', $request->input('tanggal'));
        }

        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter berdasarkan moda
        if ($request->filled('moda')) {
            $query->where('moda', $request->input('moda'));
        }

        // Filter pencarian teks
        if ($request->filled('q') || $request->filled('search')) {
            $search = trim($request->input('q') ?? $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('program', 'like', "%{$search}%")
                    ->orWhere('kelas', 'like', "%{$search}%")
                    ->orWhere('tutor', 'like', "%{$search}%")
                    ->orWhere('tutor_pengampu', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $jadwalList = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar jadwal kelas berhasil diambil.',
            'data' => $jadwalList,
        ], 200);
    }

    /**
     * Tambah Jadwal Kelas Baru (Khusus Admin).
     * Parameter: program, tutor pengampu, tanggal, jam mulai-selesai, moda.
     * Validasi: jam_selesai > jam_mulai & Tutor berstatus Aktif.
     */
    public function storeJadwal(Request $request): JsonResponse|RedirectResponse
    {
        // Proteksi otorisasi khusus Admin
        $user = Auth::user();
        if ($user && method_exists($user, 'isAdmin') && ! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Akses ini khusus untuk Admin.',
                ], 403);
            }
            abort(403, 'Akses ditolak. Tindakan ini hanya dapat dilakukan oleh Admin.');
        }

        $request->validate([
            'program' => ['required_without:kelas', 'nullable', 'string', 'max:255'],
            'kelas' => ['required_without:program', 'nullable', 'string', 'max:255'],
            'tutor_pengampu' => ['required_without:tutor', 'nullable', 'string', 'max:255'],
            'tutor' => ['required_without:tutor_pengampu', 'nullable', 'string', 'max:255'],
            'tanggal' => ['nullable', 'date'],
            'jam_mulai' => ['required_without:waktu_mulai', 'nullable', 'string', 'max:50'],
            'waktu_mulai' => ['required_without:jam_mulai', 'nullable', 'string', 'max:50'],
            'jam_selesai' => ['required_without:waktu_selesai', 'nullable', 'string', 'max:50'],
            'waktu_selesai' => ['required_without:jam_selesai', 'nullable', 'string', 'max:50'],
            'moda' => ['nullable', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'tipe_kelas' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'string', 'max:50'],
        ]);

        $this->ensureTablesExist();

        $program = $request->input('program') ?? $request->input('kelas');
        $tutor = $request->input('tutor_pengampu') ?? $request->input('tutor');
        $tanggal = $request->input('tanggal') ?? now()->toDateString();
        $jamMulai = $request->input('jam_mulai') ?? $request->input('waktu_mulai');
        $jamSelesai = $request->input('jam_selesai') ?? $request->input('waktu_selesai');
        $moda = $request->input('moda') ?? 'Offline';
        $lokasiInput = trim((string) $request->input('lokasi', ''));
        $lokasi = $lokasiInput !== '' ? $lokasiInput : ($moda === 'Online' ? 'Daring / Google Meet' : 'Lab Robotika 1');
        $status = $request->input('status') ?? 'Terjadwal';
        $tipeKelas = $request->input('tipe_kelas');
        if (empty($tipeKelas)) {
            $tipeKelas = (stripos((string) $program, 'Privat') !== false || stripos((string) $program, 'Private') !== false) ? 'Privat' : 'Reguler';
        }

        // 1. Validasi: jam selesai harus lebih besar dari jam mulai (jam_selesai > jam_mulai)
        $startMinutes = $this->parseTimeToMinutes((string) $jamMulai);
        $endMinutes = $this->parseTimeToMinutes((string) $jamSelesai);
        if ($startMinutes !== null && $endMinutes !== null && $endMinutes <= $startMinutes) {
            throw ValidationException::withMessages([
                'jam_selesai' => ['Jam selesai harus lebih besar dari jam mulai.'],
            ]);
        }

        // 2. Validasi: Tutor berstatus Aktif
        $tutorRecord = Tutor::where(function ($q) use ($tutor) {
            $q->where('nama_lengkap', $tutor)
                ->orWhere('nama_panggilan', $tutor);

            if (is_numeric($tutor)) {
                $q->orWhere('id_tutor', (int) $tutor);
            }
        })->first();

        if ($tutorRecord && strcasecmp((string) $tutorRecord->status, 'Aktif') !== 0) {
            throw ValidationException::withMessages([
                'tutor_pengampu' => ['Tutor yang dipilih harus berstatus Aktif.'],
            ]);
        }

        // 3. B-12: Deteksi bentrok jadwal Tutor (mengecualikan status Dibatalkan/Diganti)
        $bentrokService = app(BentrokJadwalService::class);
        $bentrokTutor = $bentrokService->cekBentrokTutor(
            (string) $tutor,
            (string) $tanggal,
            (string) $jamMulai,
            (string) $jamSelesai
        );

        if ($bentrokTutor !== null) {
            $pesanBentrok = $bentrokService->formatPesanBentrokTutor((string) $tutor, $bentrokTutor);

            throw ValidationException::withMessages([
                'jadwal_bentrok' => [$pesanBentrok],
                'tutor_pengampu' => [$pesanBentrok],
            ]);
        }

        // 4. B-12: Deteksi bentrok Ruangan/Lokasi untuk kelas Offline/Hybrid
        $bentrokLokasi = $bentrokService->cekBentrokLokasi(
            (string) $lokasi,
            (string) $moda,
            (string) $tanggal,
            (string) $jamMulai,
            (string) $jamSelesai
        );

        if ($bentrokLokasi !== null) {
            $pesanBentrok = $bentrokService->formatPesanBentrokLokasi((string) $lokasi, $bentrokLokasi);

            throw ValidationException::withMessages([
                'jadwal_bentrok' => [$pesanBentrok],
                'lokasi' => [$pesanBentrok],
            ]);
        }

        $jadwal = Jadwal::create([
            'program' => $program,
            'kelas' => $program,
            'tipe_kelas' => $tipeKelas,
            'tutor' => $tutor,
            'tutor_pengampu' => $tutor,
            'tanggal' => $tanggal,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'waktu_mulai' => $jamMulai,
            'waktu_selesai' => $jamSelesai,
            'moda' => $moda,
            'lokasi' => $lokasi,
            'status' => $status,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Jadwal kelas berhasil dibuat.',
                'data' => $jadwal,
            ], 201);
        }

        return redirect()->route('admin')->with('success', 'Jadwal kelas berhasil ditambahkan!');
    }

    /**
     * API pengecekan bentrok jadwal Tutor/Siswa secara real-time (B-12).
     * POST /api/admin/jadwal/cek-bentrok
     */
    public function cekBentrokJadwal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tutor_pengampu' => ['nullable', 'string', 'max:255'],
            'tutor' => ['nullable', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:255'],
            'moda' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'string', 'max:50'],
            'jam_selesai' => ['required', 'string', 'max:50'],
            'id_siswa' => ['nullable', 'integer'],
            'exclude_jadwal_id' => ['nullable', 'integer'],
        ]);

        $bentrokService = app(BentrokJadwalService::class);
        $tutor = trim((string) ($validated['tutor_pengampu'] ?? $validated['tutor'] ?? ''));
        $excludeId = isset($validated['exclude_jadwal_id']) ? (int) $validated['exclude_jadwal_id'] : null;

        $warnings = [];

        if ($tutor !== '') {
            $bentrokTutor = $bentrokService->cekBentrokTutor(
                $tutor,
                $validated['tanggal'],
                $validated['jam_mulai'],
                $validated['jam_selesai'],
                $excludeId
            );

            if ($bentrokTutor !== null) {
                $warnings[] = [
                    'tipe' => 'tutor',
                    'message' => $bentrokService->formatPesanBentrokTutor($tutor, $bentrokTutor),
                    'jadwal_id' => $bentrokTutor->id,
                ];
            }
        }

        if (! empty($validated['lokasi'])) {
            $bentrokLokasi = $bentrokService->cekBentrokLokasi(
                (string) $validated['lokasi'],
                (string) ($validated['moda'] ?? 'Offline'),
                $validated['tanggal'],
                $validated['jam_mulai'],
                $validated['jam_selesai'],
                $excludeId
            );

            if ($bentrokLokasi !== null) {
                $warnings[] = [
                    'tipe' => 'lokasi',
                    'message' => $bentrokService->formatPesanBentrokLokasi((string) $validated['lokasi'], $bentrokLokasi),
                    'jadwal_id' => $bentrokLokasi->id,
                ];
            }
        }

        if (! empty($validated['id_siswa'])) {
            $siswa = Siswa::find((int) $validated['id_siswa']);
            $bentrokSiswa = $bentrokService->cekBentrokSiswa(
                (int) $validated['id_siswa'],
                $validated['tanggal'],
                $validated['jam_mulai'],
                $validated['jam_selesai'],
                $excludeId
            );

            if ($bentrokSiswa !== null) {
                $namaSiswa = $siswa ? ($siswa->nama_lengkap ?: $siswa->nama) : "Siswa #{$validated['id_siswa']}";
                $warnings[] = [
                    'tipe' => 'siswa',
                    'message' => $bentrokService->formatPesanBentrokSiswa($namaSiswa, $bentrokSiswa),
                    'jadwal_id' => $bentrokSiswa->id,
                ];
            }
        }

        return response()->json([
            'bentrok' => count($warnings) > 0,
            'warnings' => $warnings,
        ]);
    }

    /**
     * Konversi string jam/waktu ke total menit untuk validasi perbandingan waktu.
     */
    protected function parseTimeToMinutes(string $timeStr): ?int
    {
        $clean = trim(preg_replace('/[^0-9:\.]/', '', $timeStr));
        if ($clean === '') {
            return null;
        }

        $parts = preg_split('/[:\.]/', $clean);
        if (count($parts) >= 2) {
            return ((int) $parts[0] * 60) + (int) $parts[1];
        }

        $timestamp = strtotime($clean);
        if ($timestamp !== false) {
            return ((int) date('H', $timestamp) * 60) + (int) date('i', $timestamp);
        }

        return null;
    }

    /**
     * Tampilkan halaman Akun Keluarga & Siswa (Panel Admin).
     */
    public function updateStatusJadwal(Request $request, int $id): RedirectResponse
    {
        $this->ensureTablesExist();

        $jadwal = Jadwal::find($id);
        if ($jadwal) {
            $jadwal->update(['status' => $request->input('status', 'Selesai')]);

            return redirect()->route('admin')->with('success', 'Status jadwal kelas berhasil diperbarui!');
        }

        return redirect()->route('admin')->with('error', 'Jadwal tidak ditemukan.');
    }

    /**
     * Endpoint untuk memilih peserta sesuai jenis program dan paket aktif (Backlog B-11 - Muhammad Fadhil Swarigading)
     * GET /api/admin/siswa/pilih-peserta
     */
    public function pilihPeserta(Request $request): JsonResponse
    {
        $this->ensureTablesExist();

        $idJadwal = $request->input('id_jadwal');
        $jadwal = null;
        if ($idJadwal) {
            $jadwal = Jadwal::find($idJadwal);
        }

        $program = $request->input('program');
        if (empty($program) && $jadwal && ! empty($jadwal->program)) {
            $program = $jadwal->program;
        }

        $search = trim($request->input('q', $request->input('search', '')));
        $hanyaSisaSesi = $request->boolean('hanya_sisa_sesi', true);
        $statusPaketFilter = $request->input('status_paket', 'Aktif');

        // Siswa yang sudah terdaftar di jadwal ini (jika id_jadwal diberikan)
        $terdaftarIds = [];
        if ($idJadwal) {
            $terdaftarIds = PesertaJadwal::where('id_jadwal', $idJadwal)->pluck('id_siswa')->toArray();
        }

        $query = Siswa::query()->with(['activePaket'])->where(function ($q) {
            $q->whereNull('status_siswa')->orWhereNotIn('status_siswa', ['Non-Aktif', 'Alumni', 'Non_Aktif_Alumni']);
        });

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nama_wali', 'like', "%{$search}%");
            });
        }

        $siswaList = $query->orderBy('nama_lengkap', 'asc')->get();

        $result = $siswaList->filter(function ($siswa) use ($program, $hanyaSisaSesi, $statusPaketFilter) {
            // Ambil paket aktif siswa dari relasi atau dari kolom siswa sendiri
            $activePkg = $siswa->activePaket;

            $siswaProgram = $activePkg?->program ?: $siswa->program;
            $siswaStatusPaket = $activePkg?->status_paket ?: $siswa->status_paket;
            $totalSesi = $activePkg ? (int) $activePkg->total_sesi : (int) $siswa->total_sesi;
            $sesiTerpakai = $activePkg ? (int) $activePkg->sesi_terpakai : (int) $siswa->sesi_terpakai;
            $sisaSesi = max(0, $totalSesi - $sesiTerpakai);

            // Filter status paket (default: Aktif)
            if ($statusPaketFilter && strcasecmp((string) $siswaStatusPaket, (string) $statusPaketFilter) !== 0) {
                return false;
            }

            // Filter program jika dispesifikasikan
            if (! empty($program)) {
                $matchProgram = (strcasecmp(trim((string) $siswaProgram), trim((string) $program)) === 0)
                    || (strcasecmp(trim((string) $siswa->program), trim((string) $program)) === 0)
                    || (stripos((string) ($siswa->paket_belajar ?? ''), (string) $program) !== false);
                if (! $matchProgram) {
                    return false;
                }
            }

            // Filter sisa sesi aktif > 0
            if ($hanyaSisaSesi && $sisaSesi <= 0) {
                return false;
            }

            return true;
        })->map(function ($siswa) use ($terdaftarIds) {
            $activePkg = $siswa->activePaket;
            $totalSesi = $activePkg ? (int) $activePkg->total_sesi : (int) $siswa->total_sesi;
            $sesiTerpakai = $activePkg ? (int) $activePkg->sesi_terpakai : (int) $siswa->sesi_terpakai;
            $sisaSesi = max(0, $totalSesi - $sesiTerpakai);

            return [
                'id_siswa' => (int) $siswa->id_siswa,
                'nama' => $siswa->nama_lengkap ?: $siswa->nama,
                'nama_lengkap' => $siswa->nama_lengkap ?: $siswa->nama,
                'nama_panggilan' => $siswa->nama_panggilan,
                'nisn' => $siswa->nisn,
                'program' => $activePkg?->program ?: $siswa->program,
                'jenis_paket' => $activePkg?->jenis_paket ?: $siswa->jenis_paket,
                'paket_belajar' => $activePkg?->paket_belajar ?: $siswa->paket_belajar,
                'total_sesi' => $totalSesi,
                'sesi_terpakai' => $sesiTerpakai,
                'sisa_sesi' => $sisaSesi,
                'status_paket' => $activePkg?->status_paket ?: $siswa->status_paket,
                'status_pembayaran' => $activePkg?->status_pembayaran ?: $siswa->status_pembayaran,
                'id_paket_siswa' => $activePkg?->id_paket_siswa,
                'sudah_terdaftar' => in_array((int) $siswa->id_siswa, $terdaftarIds, true),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Daftar peserta sesuai program dan paket aktif berhasil dimuat.',
            'filter' => [
                'program' => $program,
                'id_jadwal' => $idJadwal ? (int) $idJadwal : null,
                'status_paket' => $statusPaketFilter,
                'hanya_sisa_sesi' => $hanyaSesi ?? $hanyaSisaSesi,
            ],
            'total' => $result->count(),
            'data' => $result,
        ]);
    }

    /**
     * Endpoint untuk mendaftarkan peserta ke jadwal kelas tertentu (Backlog B-11 - Muhammad Fadhil Swarigading)
     * POST /api/admin/jadwal/{id}/peserta
     */
    public function storePesertaJadwal(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        $jadwal = Jadwal::find($id);
        if (! $jadwal) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Jadwal dengan ID {$id} tidak ditemukan.",
                ], 404);
            }

            return back()->with('error', "Jadwal dengan ID {$id} tidak ditemukan.");
        }

        // Validasi input: mendukung single id_siswa atau array id_siswa[]
        $validated = $request->validate([
            'id_siswa' => ['required'],
            'id_paket_siswa' => ['nullable', 'integer'],
            'status_kehadiran' => ['nullable', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'id_siswa.required' => 'Pilih setidaknya satu siswa untuk ditambahkan ke jadwal kelas.',
        ]);

        $rawSiswa = $validated['id_siswa'];
        $siswaIds = is_array($rawSiswa) ? $rawSiswa : [$rawSiswa];
        $statusKehadiran = $validated['status_kehadiran'] ?? 'Terdaftar';
        $catatan = $validated['catatan'] ?? null;
        $idPaketReq = $validated['id_paket_siswa'] ?? null;

        // Validasi Batas Kuota Peserta: Privat (1) dan Reguler (maks. 8)
        $tipeKelas = $jadwal->tipe_kelas;
        $isPrivat = (strcasecmp((string) $tipeKelas, 'Privat') === 0 || strcasecmp((string) $tipeKelas, 'Private') === 0);
        $maxKapasitas = $isPrivat ? 1 : 8;
        $namaTipe = $isPrivat ? 'Privat' : 'Reguler';

        $currentCount = PesertaJadwal::where('id_jadwal', $jadwal->id)->count();

        if ($currentCount >= $maxKapasitas) {
            $pesan = $isPrivat
                ? 'Kelas Privat telah penuh (maksimal 1 peserta).'
                : 'Kelas Reguler telah mencapai batas kuota (maksimal 8 peserta).';

            throw ValidationException::withMessages([
                'id_siswa' => [$pesan],
            ]);
        }

        if ($currentCount + count($siswaIds) > $maxKapasitas) {
            $sisaSlot = max(0, $maxKapasitas - $currentCount);
            $pesan = $isPrivat
                ? 'Kelas Privat hanya dapat menampung maksimal 1 peserta.'
                : "Kapasitas kelas Reguler tidak mencukupi (Maksimal 8 peserta, tersisa {$sisaSlot} slot).";

            throw ValidationException::withMessages([
                'id_siswa' => [$pesan],
            ]);
        }

        $createdPeserta = [];

        foreach ($siswaIds as $sid) {
            $siswa = Siswa::with('activePaket')->find($sid);
            if (! $siswa) {
                throw ValidationException::withMessages([
                    'id_siswa' => ["Siswa dengan ID {$sid} tidak ditemukan."],
                ]);
            }

            // 0. B-19: Blokir siswa berstatus Non-Aktif atau Alumni dari penjadwalan kelas baru
            $statusSiswa = trim((string) ($siswa->status_siswa ?? 'Aktif'));
            if (in_array($statusSiswa, ['Non-Aktif', 'Alumni', 'Non_Aktif_Alumni'], true)) {
                $namaTampil = $siswa->nama_lengkap ?: $siswa->nama;
                throw ValidationException::withMessages([
                    'id_siswa' => [
                        "Siswa {$namaTampil} berstatus {$statusSiswa} sehingga tidak dapat didaftarkan ke jadwal kelas baru.",
                    ],
                ]);
            }

            // 1. Validasi kecocokan program jika jadwal memiliki program tertentu
            $activePkg = $siswa->activePaket;
            $siswaProgram = $activePkg?->program ?: $siswa->program;

            if (! empty($jadwal->program) && ! empty($siswaProgram)) {
                $isMatch = (strcasecmp(trim((string) $siswaProgram), trim((string) $jadwal->program)) === 0)
                    || (strcasecmp(trim((string) $siswa->program), trim((string) $jadwal->program)) === 0)
                    || (stripos((string) ($siswa->paket_belajar ?? ''), (string) $jadwal->program) !== false);

                if (! $isMatch) {
                    $namaTampil = $siswa->nama_lengkap ?: $siswa->nama;
                    throw ValidationException::withMessages([
                        'id_siswa' => [
                            "Program siswa {$namaTampil} ({$siswaProgram}) tidak sesuai dengan program jadwal kelas ({$jadwal->program}).",
                        ],
                    ]);
                }
            }

            // 2. Validasi status paket aktif dan kuota sisa sesi > 0
            $activePkg = $siswa->activePaket;
            if ($activePkg) {
                $statusPaket = $activePkg->status_paket;
                $totalSesi = (int) $activePkg->total_sesi;
                $sesiTerpakai = (int) $activePkg->sesi_terpakai;
            } else {
                $latestPkg = PaketSiswa::where('id_siswa', $siswa->id_siswa)->latest('id_paket_siswa')->first();
                if ($latestPkg) {
                    $statusPaket = $latestPkg->status_paket;
                    $totalSesi = (int) $latestPkg->total_sesi;
                    $sesiTerpakai = (int) $latestPkg->sesi_terpakai;
                } else {
                    $statusPaket = $siswa->status_paket;
                    $totalSesi = (int) $siswa->total_sesi;
                    $sesiTerpakai = (int) $siswa->sesi_terpakai;
                }
            }
            $sisaSesi = max(0, $totalSesi - $sesiTerpakai);

            if (strcasecmp((string) $statusPaket, 'Aktif') !== 0 || $sisaSesi <= 0) {
                $namaTampil = $siswa->nama_lengkap ?: $siswa->nama;
                throw ValidationException::withMessages([
                    'id_siswa' => [
                        "Siswa {$namaTampil} tidak memiliki paket aktif atau sisa kuota sesi telah habis (Sisa sesi: {$sisaSesi}).",
                    ],
                ]);
            }

            // 3. B-12: Deteksi bentrok jadwal Siswa (mengecualikan jadwal dibatalkan/diganti)
            $bentrokService = app(BentrokJadwalService::class);
            $jamMulaiJadwal = (string) ($jadwal->jam_mulai ?: $jadwal->waktu_mulai);
            $jamSelesaiJadwal = (string) ($jadwal->jam_selesai ?: $jadwal->waktu_selesai);
            if (! empty($jadwal->tanggal) && $jamMulaiJadwal !== '' && $jamSelesaiJadwal !== '') {
                $bentrokSiswa = $bentrokService->cekBentrokSiswa(
                    (int) ($siswa->id_siswa ?? $siswa->id),
                    (string) $jadwal->tanggal,
                    $jamMulaiJadwal,
                    $jamSelesaiJadwal,
                    (int) $jadwal->id
                );

                if ($bentrokSiswa !== null) {
                    $namaTampil = $siswa->nama_lengkap ?: $siswa->nama;
                    $pesanBentrok = $bentrokService->formatPesanBentrokSiswa($namaTampil, $bentrokSiswa);

                    throw ValidationException::withMessages([
                        'id_siswa' => [$pesanBentrok],
                        'jadwal_bentrok' => [$pesanBentrok],
                    ]);
                }
            }

            // 3. Validasi pencegahan duplikasi pendaftaran siswa di jadwal yang sama
            $exists = PesertaJadwal::where('id_jadwal', $jadwal->id)
                ->where('id_siswa', $siswa->id_siswa)
                ->exists();

            if ($exists) {
                $namaTampil = $siswa->nama_lengkap ?: $siswa->nama;
                throw ValidationException::withMessages([
                    'id_siswa' => [
                        "Siswa {$namaTampil} sudah terdaftar pada jadwal kelas ini.",
                    ],
                ]);
            }

            // Simpan peserta jadwal
            $idPaketToAssign = $idPaketReq ?: ($activePkg?->id_paket_siswa);

            $peserta = PesertaJadwal::create([
                'id_jadwal' => $jadwal->id,
                'id_siswa' => $siswa->id_siswa,
                'id_paket_siswa' => $idPaketToAssign,
                'status_kehadiran' => $statusKehadiran,
                'catatan' => $catatan,
            ]);

            $peserta->load(['siswa', 'paketSiswa']);
            $createdPeserta[] = $peserta;
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => count($createdPeserta).' peserta berhasil ditambahkan ke jadwal kelas.',
                'jadwal' => [
                    'id' => $jadwal->id,
                    'program' => $jadwal->program,
                    'kelas' => $jadwal->kelas,
                    'tanggal' => $jadwal->tanggal,
                ],
                'data' => count($createdPeserta) === 1 ? $createdPeserta[0] : $createdPeserta,
            ], 201);
        }

        return back()->with('success', count($createdPeserta).' peserta berhasil didaftarkan ke kelas!');
    }

    /**
     * Endpoint untuk mendapatkan daftar peserta pada suatu jadwal (Backlog B-11 - Muhammad Fadhil Swarigading)
     * GET /api/admin/jadwal/{id}/peserta
     */
    public function getPesertaJadwal(Request $request, int $id): JsonResponse
    {
        $this->ensureTablesExist();

        $jadwal = Jadwal::find($id);
        if (! $jadwal) {
            return response()->json([
                'success' => false,
                'message' => "Jadwal dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        // Verifikasi hak akses: Admin atau Tutor pengampu jadwal (tolak peran lain atau Tutor lain dengan HTTP 403)
        $user = Auth::user();
        if ($user) {
            $isAdmin = method_exists($user, 'isAdmin') ? $user->isAdmin() : (strcasecmp((string) (session('role') ?? $user->role), 'Admin') === 0);
            $isTutor = method_exists($user, 'isTutor') ? $user->isTutor() : (strcasecmp((string) (session('role') ?? $user->role), 'Tutor') === 0);

            if (! $isAdmin && ! $isTutor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Akses ini khusus untuk Admin dan Tutor pengampu.',
                ], 403);
            }

            if ($isTutor && ! $isAdmin) {
                $tutorController = new TutorController;
                if (! $tutorController->authorizeJadwalBelongsToTutor($jadwal, $user)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unauthorized. Akses ditolak (HTTP 403). Anda tidak memiliki izin untuk melihat jadwal Tutor lain.',
                    ], 403);
                }
            }
        }

        $pesertaList = PesertaJadwal::with(['siswa', 'paketSiswa'])
            ->where('id_jadwal', $id)
            ->orderBy('id_peserta_jadwal', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'jadwal' => [
                'id' => $jadwal->id,
                'program' => $jadwal->program,
                'kelas' => $jadwal->kelas,
                'lokasi' => $jadwal->lokasi,
                'tutor' => $jadwal->tutor,
                'tanggal' => $jadwal->tanggal,
                'jam_mulai' => $jadwal->jam_mulai,
                'jam_selesai' => $jadwal->jam_selesai,
            ],
            'total_peserta' => $pesertaList->count(),
            'data' => $pesertaList,
        ]);
    }

    /**
     * Endpoint untuk menghapus peserta dari suatu jadwal kelas (Backlog B-11 - Muhammad Fadhil Swarigading)
     * DELETE /api/admin/jadwal/{id}/peserta/{id_siswa}
     */
    public function destroyPesertaJadwal(Request $request, int $id, int $id_siswa): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        $peserta = PesertaJadwal::where('id_jadwal', $id)
            ->where('id_siswa', $id_siswa)
            ->first();

        if (! $peserta) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Peserta tidak ditemukan pada jadwal ini.',
                ], 404);
            }

            return back()->with('error', 'Peserta tidak ditemukan pada jadwal ini.');
        }

        $peserta->delete();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Peserta berhasil dihapus dari jadwal kelas.',
            ]);
        }

        return back()->with('success', 'Peserta berhasil dihapus dari jadwal kelas.');
    }
}
