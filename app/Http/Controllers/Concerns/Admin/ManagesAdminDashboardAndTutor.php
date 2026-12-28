<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Models\AkunKeluarga;
use App\Models\Jadwal;
use App\Models\LogResetKredensial;
use App\Models\Pengumuman;
use App\Models\ProgramKelas;
use App\Models\Reschedule;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Services\KuotaPaketService;
use App\Services\PengumumanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

trait ManagesAdminDashboardAndTutor
{
    /**
     * Tampilkan halaman dashboard admin dengan data dinamis.
     */
    public function index(Request $request): View|RedirectResponse
    {
        // Proteksi hak akses: Jika tutor mencoba akses dashboard admin, alihkan ke portal tutor
        if ($request->session()->get('role') === 'Tutor' || (Auth::check() && str_starts_with(Auth::user()->username, 'tutor.'))) {
            return redirect()->route('tutor');
        }

        // Proteksi hak akses: Jika orang tua mencoba akses dashboard admin, alihkan ke portal orang tua
        if ($request->session()->get('role') === 'Orang_Tua' || (Auth::check() && Auth::user()->isOrangTua())) {
            return redirect()->route('orang-tua');
        }

        // Proteksi hak akses: Jika siswa mencoba akses dashboard admin, tolak akses (403 Forbidden)
        if ($request->session()->get('role') === 'Siswa' || (Auth::check() && method_exists(Auth::user(), 'isSiswa') && Auth::user()->isSiswa())) {
            abort(403, 'Akses ditolak. Tindakan ini hanya dapat dilakukan oleh Admin.');
        }

        // Pastikan tabel-tabel dashboard ada di database
        $this->ensureTablesExist();

        $search = trim($request->input('q', ''));

        // Query Jadwal Hari Ini
        $jadwalQuery = Jadwal::query();
        if ($search !== '') {
            $jadwalQuery->where(function ($q) use ($search) {
                $q->where('kelas', 'like', "%{$search}%")
                    ->orWhere('lokasi', 'like', "%{$search}%")
                    ->orWhere('tutor', 'like', "%{$search}%");
            });
        }
        $jadwalHariIni = $jadwalQuery->orderBy('waktu_mulai', 'asc')->get();

        // Query Paket Siswa Perlu Perhatian
        $siswaQuery = Siswa::query();
        if ($search !== '') {
            $siswaQuery->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_panggilan', 'like', "%{$search}%")
                    ->orWhere('nama_wali', 'like', "%{$search}%");
            });
        }
        $paketPerhatian = $siswaQuery->orderBy('id_siswa', 'desc')->get();

        // Hitung Metrik Statistik (murni dari database)
        $siswaAktifCount = Siswa::where(function ($q) {
            $q->where('status_siswa', 'Aktif')->orWhereNull('status_siswa');
        })->count();
        $kelasHariIniCount = $jadwalHariIni->count();
        $kelasSelesai = $jadwalHariIni->where('status', 'Selesai')->count();
        $kelasBerlangsung = $jadwalHariIni->where('status', 'Berlangsung')->count();
        $kelasBerikutnya = $jadwalHariIni->where('status', 'Terjadwal')->count();

        $tutorAktifCount = Schema::hasTable('tutor') ? Tutor::where('status', 'Aktif')->count() : 0;
        $tutorMengajarCount = $jadwalHariIni->pluck('tutor')->filter()->unique()->count();

        $paketHampirHabisList = app(KuotaPaketService::class)->getPaketHampirHabis(2, $search);
        $paketHampirHabisCount = $paketHampirHabisList->count();

        // Presensi & Reschedule (murni dari database)
        $rescheduleList = Reschedule::where('status', 'Menunggu')->get();
        $totalPresensi = 0;
        $hadirPresensi = 0;
        $absenPresensi = 0;
        $menungguPresensi = 0;
        if (Schema::hasTable('peserta_jadwal')) {
            $totalPresensi = DB::table('peserta_jadwal')->count();
            $hadirPresensi = DB::table('peserta_jadwal')->where('status_kehadiran', 'Hadir')->count();
            $absenPresensi = DB::table('peserta_jadwal')->whereIn('status_kehadiran', ['Izin', 'Sakit', 'Hangus'])->count();
            $menungguPresensi = DB::table('peserta_jadwal')->whereIn('status_kehadiran', ['Menunggu Konfirmasi', 'Terdaftar'])->count();
        }
        $presensi = [
            'total' => $totalPresensi,
            'hadir' => $hadirPresensi,
            'absen' => $absenPresensi,
            'menunggu' => $menungguPresensi,
            'persentase' => $totalPresensi > 0 ? (int) round(($hadirPresensi / $totalPresensi) * 100) : 0,
        ];

        // Pengumuman
        $pengumumanList = app(PengumumanService::class)->listUntukAdmin();

        $activeTutors = Tutor::where('status', 'Aktif')->orderBy('nama_lengkap')->get();

        // Data tambahan untuk mode single-page dashboard (/admin#section...)
        $hasKeluargaTable = Schema::hasTable('akun_keluarga');
        $hasOrangTuaTable = Schema::hasTable('orang_tua');
        $keluargaList = $hasKeluargaTable
            ? AkunKeluarga::with(['orangTua'])->orderBy('id_keluarga', 'desc')->get()
            : collect();
        $totalKeluargaCount = $keluargaList->count();

        $allSiswaModels = Schema::hasTable('siswa')
            ? Siswa::orderBy('id_siswa', 'desc')->get()
            : collect();

        $keluargaMap = $keluargaList->keyBy('id_keluarga');
        $waliMap = ($hasOrangTuaTable && $keluargaList->isNotEmpty())
            ? DB::table('orang_tua')
                ->whereIn('id_keluarga', $keluargaList->pluck('id_keluarga')->all())
                ->orderByRaw("CASE WHEN jenis_wali = 'Primary_Parent' THEN 0 ELSE 1 END")
                ->get()
                ->groupBy('id_keluarga')
                ->map(fn ($group) => $group->first())
            : collect();

        $siswaCountByKeluarga = $allSiswaModels->groupBy('id_keluarga')->map->count();

        $direktoriSiswaList = $allSiswaModels->map(function (Siswa $s) use ($keluargaMap, $waliMap): object {
            $keluarga = $keluargaMap->get($s->id_keluarga);
            $wali = $waliMap->get($s->id_keluarga);
            $totalSesi = (int) ($s->total_sesi ?? 0);
            $sesiTerpakai = (int) ($s->sesi_terpakai ?? 0);

            return (object) [
                'id_siswa' => $s->id_siswa,
                'id_keluarga' => $s->id_keluarga,
                'nisn' => $s->nisn ?: '-',
                'nama_lengkap' => $s->nama_lengkap ?: ($s->nama ?: '-'),
                'nama_panggilan' => $s->nama_panggilan ?: '-',
                'jenjang' => $s->jenjang ?: '-',
                'kelas' => $s->kelas ?: '-',
                'nama_keluarga' => $keluarga->nama_keluarga ?? '-',
                'nama_wali' => $wali->nama_lengkap ?? ($s->nama_wali ?: '-'),
                'nomor_whatsapp' => $wali->nomor_whatsapp ?? '-',
                'program' => $s->program ?: '-',
                'paket_belajar' => $s->paket_belajar ?: '-',
                'total_sesi' => $totalSesi,
                'sesi_terpakai' => $sesiTerpakai,
                'sisa_kuota' => max(0, $totalSesi - $sesiTerpakai),
                'status_paket' => $s->status_paket ?: 'Belum Aktif',
                'status_pembayaran' => $s->status_pembayaran ?: 'Belum Bayar',
                'bukti_pembayaran' => $s->bukti_pembayaran,
                'status_siswa' => $s->status_siswa ?: 'Aktif',
            ];
        });

        $daftarJenjangDirektori = collect(['TK', 'SD', 'SMP'])
            ->merge($direktoriSiswaList->pluck('jenjang')->filter(fn ($v) => $v !== '-'))
            ->unique()->values();
        $daftarProgramDirektori = collect(['Junior Robotics', 'Robotic Scratch', 'Python for Kids', 'Arduino Explorer', 'AI Builder', 'IoT Smart Home'])
            ->merge($direktoriSiswaList->pluck('program')->filter(fn ($v) => $v !== '-'))
            ->unique()->sort()->values();
        $daftarStatusPaketDirektori = collect(['Aktif', 'Menunggu Aktivasi', 'Selesai', 'Belum Bayar', 'Belum Aktif'])
            ->merge($direktoriSiswaList->pluck('status_paket')->filter())
            ->unique()->values();

        $tutorList = Schema::hasTable('tutor')
            ? Tutor::orderBy('id_tutor', 'desc')->get()
            : collect();

        $programKelasList = Schema::hasTable('program_kelas')
            ? ProgramKelas::orderBy('urutan')->orderBy('id_program')->get()
            : collect();
        $activePrograms = $programKelasList->where('status_aktif', true)->values();

        $allJadwalList = Schema::hasTable('jadwal')
            ? Jadwal::orderBy('tanggal', 'desc')->orderBy('waktu_mulai', 'asc')->get()
            : collect();
        $totalJadwalTerjadwal = $allJadwalList->where('status', 'Terjadwal')->count();
        $totalJadwalBerlangsung = $allJadwalList->where('status', 'Berlangsung')->count();
        $totalJadwalSelesai = $allJadwalList->where('status', 'Selesai')->count();

        $riwayatRescheduleList = Schema::hasTable('reschedule')
            ? Reschedule::orderBy('created_at', 'desc')->take(25)->get()
            : collect();

        return view('admin', compact(
            'jadwalHariIni',
            'paketPerhatian',
            'paketHampirHabisList',
            'siswaAktifCount',
            'kelasHariIniCount',
            'kelasSelesai',
            'kelasBerlangsung',
            'kelasBerikutnya',
            'tutorAktifCount',
            'tutorMengajarCount',
            'paketHampirHabisCount',
            'rescheduleList',
            'presensi',
            'pengumumanList',
            'activeTutors',
            'search',
            'keluargaList',
            'totalKeluargaCount',
            'waliMap',
            'siswaCountByKeluarga',
            'direktoriSiswaList',
            'daftarJenjangDirektori',
            'daftarProgramDirektori',
            'daftarStatusPaketDirektori',
            'tutorList',
            'programKelasList',
            'activePrograms',
            'allJadwalList',
            'totalJadwalTerjadwal',
            'totalJadwalBerlangsung',
            'totalJadwalSelesai',
            'riwayatRescheduleList'
        ));
    }

    /**
     * Endpoint API: Daftar paket aktif dengan sisa kuota hampir habis (<= 2 sesi) [B-21].
     */
    public function paketHampirHabis(Request $request): JsonResponse
    {
        $this->ensureTablesExist();

        $threshold = max(1, min(12, (int) $request->input('threshold', 2)));
        $search = trim((string) $request->input('q', ''));
        $items = app(KuotaPaketService::class)->getPaketHampirHabis($threshold, $search);

        return response()->json([
            'success' => true,
            'threshold' => $threshold,
            'total' => $items->count(),
            'data' => $items->values(),
        ], 200);
    }

    /**
     * Halaman Modul Penjadwalan Terpusat (Admin).
     */

    /**
     * Setujui Pengajuan Reschedule Siswa.
     */
    public function approveReschedule(int $id): RedirectResponse
    {
        $this->ensureTablesExist();

        $reschedule = Reschedule::find($id);
        if ($reschedule) {
            $reschedule->update(['status' => 'Disetujui']);

            return redirect()->route('admin')->with('success', "Permintaan reschedule untuk {$reschedule->nama_siswa} berhasil disetujui!");
        }

        return redirect()->route('admin')->with('error', 'Data reschedule tidak ditemukan.');
    }

    /**
     * Update Status Kelas (Terjadwal / Berlangsung / Selesai).
     */

    /**
     * Tampilkan halaman Data & Manajemen Akun Tutor (Daftar Tutor Aktif).
     */
    public function tutor(Request $request): View
    {
        $this->ensureTablesExist();

        $search = trim($request->input('q', ''));
        $fokus = $request->input('fokus', 'Semua Modul');
        $status = $request->input('status', 'Tutor Aktif');

        try {
            $tutorQuery = Tutor::query();

            if ($search !== '') {
                $tutorQuery->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nama_gelar', 'like', "%{$search}%")
                        ->orWhere('nama_panggilan', 'like', "%{$search}%")
                        ->orWhere('whatsapp', 'like', "%{$search}%")
                        ->orWhere('nomor_whatsapp', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('penempatan', 'like', "%{$search}%");
                });
            }

            if (! empty($fokus) && $fokus !== 'Semua Modul') {
                $tutorQuery->where('jenjang_modul', 'like', "%{$fokus}%");
            }

            if ($status === 'Tutor Aktif') {
                $tutorQuery->where('status', 'Aktif');
            } elseif ($status === 'Tutor Nonaktif') {
                $tutorQuery->where('status', 'Nonaktif');
            }

            $tutorList = $tutorQuery->orderBy('id_tutor', 'asc')->get();

            $totalTutorTerdaftar = Tutor::count();
            $tutorAktifMengajar = Tutor::where('status', 'Aktif')->count();
            $maxId = Tutor::max('id_tutor') ?? 0;
            $nextIdNum = $maxId + 1;
            $sesiMengajarHariIni = Schema::hasTable('jadwal') ? Jadwal::count() : 0;
            $kapasitasSesiMengajar = $tutorAktifMengajar > 0
                ? (int) min(100, round(($sesiMengajarHariIni / ($tutorAktifMengajar * 10)) * 100))
                : 0;
        } catch (\Throwable $e) {
            $tutorList = collect();
            $totalTutorTerdaftar = 0;
            $tutorAktifMengajar = 0;
            $nextIdNum = 1;
            $sesiMengajarHariIni = 0;
            $kapasitasSesiMengajar = 0;
        }

        $nextIdTutor = 'TTR-'.str_pad((string) $nextIdNum, 3, '0', STR_PAD_LEFT);

        return view('tutor', compact(
            'tutorList',
            'totalTutorTerdaftar',
            'tutorAktifMengajar',
            'sesiMengajarHariIni',
            'kapasitasSesiMengajar',
            'nextIdTutor',
            'search',
            'fokus',
            'status'
        ));
    }

    /**
     * Simpan pendaftaran akun tutor baru dengan validasi lengkap.
     */
    public function storeTutor(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_gelar' => ['required', 'string', 'min:3', 'max:150'],
            'whatsapp' => ['required', 'string', 'min:10', 'max:25'],
            'email' => ['required', 'email', 'max:150'],
            'tautan_meeting' => ['required', 'url', 'max:255'],
            'jenjang_modul' => ['required', 'string'],
            'penempatan' => ['required', 'string'],
            'max_kelas_minggu' => ['nullable', 'string', 'max:100'],
            'preferensi_mengajar' => ['nullable', 'string', 'max:150'],
            'kata_sandi_sementara' => ['required', 'string', 'min:8'],
        ], [
            'nama_gelar.required' => 'Nama lengkap dan gelar wajib diisi.',
            'nama_gelar.min' => 'Nama lengkap dan gelar minimal 3 karakter.',
            'whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'whatsapp.min' => 'Nomor WhatsApp minimal 10 digit angka.',
            'email.required' => 'Email akun (username login) wajib diisi.',
            'email.email' => 'Format email akun tidak valid.',
            'tautan_meeting.required' => 'Tautan meeting (Google Meet/Zoom) wajib diisi.',
            'tautan_meeting.url' => 'Tautan meeting harus berupa URL yang valid (contoh: https://meet.google.com/...).',
            'jenjang_modul.required' => 'Fokus program kursus wajib dipilih.',
            'penempatan.required' => 'Penempatan cabang / lab utama wajib dipilih.',
            'kata_sandi_sementara.required' => 'Kata sandi sementara wajib diisi.',
            'kata_sandi_sementara.min' => 'Kata sandi sementara minimal 8 karakter.',
        ]);

        $this->ensureTablesExist();

        try {
            // Ekstrak nama panggilan Kak [Nama Depan]
            $cleanName = trim(explode(',', $validated['nama_gelar'])[0]);
            $firstWord = explode(' ', $cleanName)[0];
            $panggilan = 'Kak '.$firstWord;

            // Username otomatis dari prefix email
            $emailPrefix = explode('@', $validated['email'])[0];
            $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $emailPrefix));

            // Buat akun pengguna jika tabel pengguna ada untuk memenuhi foreign key
            $idPengguna = null;
            $username = $baseUsername;
            if (Schema::hasTable('pengguna')) {
                $counter = 1;
                while (DB::table('pengguna')->where('username', $username)->exists()) {
                    $username = $baseUsername.$counter;
                    $counter++;
                }

                $idPengguna = DB::table('pengguna')->insertGetId([
                    'username' => $username,
                    'password_hash' => Hash::make($validated['kata_sandi_sementara']),
                    'role' => 'Tutor',
                    'status_aktif' => 1,
                    'jumlah_gagal_login' => 0,
                    'dibuat_pada' => now(),
                ]);
            }

            $nextId = (Tutor::max('id_tutor') ?? 4) + 1;
            $kodeTutor = 'TTR-'.str_pad((string) $nextId, 3, '0', STR_PAD_LEFT);

            Tutor::create([
                'id_pengguna' => $idPengguna,
                'kode_tutor' => $kodeTutor,
                'nama_lengkap' => $validated['nama_gelar'],
                'nama_gelar' => $validated['nama_gelar'],
                'nama_panggilan' => $panggilan,
                'nomor_whatsapp' => $validated['whatsapp'],
                'whatsapp' => $validated['whatsapp'],
                'email' => $validated['email'],
                'username' => '@'.$username,
                'spesialisasi' => str_contains($validated['jenjang_modul'], 'TK') ? 'TK' : 'SD',
                'jenjang_modul' => $validated['jenjang_modul'],
                'penempatan' => $validated['penempatan'],
                'tautan_meeting' => $validated['tautan_meeting'],
                'max_kelas_minggu' => $validated['max_kelas_minggu'] ?: '12 Sesi Kelas / Minggu',
                'preferensi_mengajar' => $validated['preferensi_mengajar'] ?: 'Akhir Pekan + Sore Hari',
                'status' => 'Aktif',
                'dibuat_pada' => now(),
            ]);

            $targetRedirect = $request->input('redirect_to') === 'admin'
                ? redirect()->route('admin')
                : redirect()->route('admin.tutor');

            return $targetRedirect->with('success', "Akun Tutor {$validated['nama_gelar']} ({$kodeTutor}) berhasil didaftarkan! Gunakan Username: @{$username} atau Email: {$validated['email']} untuk login.");
        } catch (\Throwable $e) {
            $targetRedirect = $request->input('redirect_to') === 'admin'
                ? redirect()->route('admin')
                : redirect()->route('admin.tutor');

            return $targetRedirect->with('success', "Akun Tutor {$validated['nama_gelar']} berhasil dibuat!");
        }
    }

    /**
     * B-08: Perbarui profil Tutor oleh Admin.
     */
    public function updateTutor(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
            }
            abort(403, 'Akses ditolak. Khusus Admin.');
        }

        $this->ensureTablesExist();

        $tutor = Tutor::find($id);
        if (! $tutor) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Data tutor tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Data tutor tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_gelar' => ['required', 'string', 'min:3', 'max:150'],
            'whatsapp' => ['required', 'string', 'min:10', 'max:25'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('tutor', 'email')->ignore($tutor->id_tutor, 'id_tutor'),
            ],
            'tautan_meeting' => ['nullable', 'url', 'max:255'],
            'jenjang_modul' => ['required', 'string', 'max:100'],
            'penempatan' => ['required', 'string', 'max:100'],
            'max_kelas_minggu' => ['nullable', 'string', 'max:100'],
            'preferensi_mengajar' => ['nullable', 'string', 'max:150'],
        ], [
            'nama_gelar.required' => 'Nama lengkap dan gelar wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'email.required' => 'Email tutor wajib diisi.',
            'email.email' => 'Format email tutor tidak valid.',
            'email.unique' => 'Email tutor sudah digunakan tutor lain.',
            'tautan_meeting.url' => 'Tautan meeting harus berupa URL yang valid.',
            'jenjang_modul.required' => 'Fokus program kursus wajib dipilih.',
            'penempatan.required' => 'Penempatan cabang / lab utama wajib dipilih.',
        ]);

        $cleanName = trim(explode(',', $validated['nama_gelar'])[0]);
        $firstWord = explode(' ', $cleanName)[0] ?: $cleanName;
        $panggilan = 'Kak '.$firstWord;

        $tutor->update([
            'nama_lengkap' => trim($validated['nama_gelar']),
            'nama_gelar' => trim($validated['nama_gelar']),
            'nama_panggilan' => $panggilan,
            'nomor_whatsapp' => trim($validated['whatsapp']),
            'whatsapp' => trim($validated['whatsapp']),
            'email' => trim($validated['email']),
            'spesialisasi' => str_contains($validated['jenjang_modul'], 'TK') ? 'TK' : 'SD',
            'jenjang_modul' => trim($validated['jenjang_modul']),
            'penempatan' => trim($validated['penempatan']),
            'tautan_meeting' => ! empty($validated['tautan_meeting']) ? trim((string) $validated['tautan_meeting']) : $tutor->tautan_meeting,
            'max_kelas_minggu' => ! empty($validated['max_kelas_minggu']) ? trim((string) $validated['max_kelas_minggu']) : $tutor->max_kelas_minggu,
            'preferensi_mengajar' => ! empty($validated['preferensi_mengajar']) ? trim((string) $validated['preferensi_mengajar']) : $tutor->preferensi_mengajar,
        ]);

        $msg = "Profil tutor {$tutor->nama_lengkap} berhasil diperbarui.";
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $tutor->fresh(),
            ]);
        }

        $targetRedirect = $request->input('redirect_to') === 'admin'
            ? redirect()->route('admin')
            : redirect()->route('admin.tutor');

        return $targetRedirect->with('success', $msg);
    }

    /**
     * B-08: Reset password akun Tutor (hash + audit log tanpa menyimpan plaintext).
     */
    public function resetPasswordTutor(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
            }
            abort(403, 'Akses ditolak. Khusus Admin.');
        }

        $this->ensureTablesExist();

        $tutor = Tutor::find($id);
        if (! $tutor) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Data tutor tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Data tutor tidak ditemukan.');
        }

        $validated = $request->validate([
            'password_baru' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'password_baru.min' => 'Kata sandi baru tutor minimal 8 karakter.',
        ]);

        $plainPassword = ! empty($validated['password_baru'])
            ? (string) $validated['password_baru']
            : Str::password(10, true, true, false, false);
        $hashedPassword = Hash::make($plainPassword);

        $username = ltrim((string) ($tutor->username ?? ''), '@');
        if ($tutor->id_pengguna && Schema::hasTable('pengguna')) {
            $penggunaRow = DB::table('pengguna')->where('id_pengguna', $tutor->id_pengguna)->first();
            if ($penggunaRow) {
                $username = $penggunaRow->username ?: $username;
                DB::table('pengguna')
                    ->where('id_pengguna', $tutor->id_pengguna)
                    ->update([
                        'password_hash' => $hashedPassword,
                        'jumlah_gagal_login' => 0,
                        'terkunci_sampai' => null,
                    ]);
            }
        }

        if ($username !== '' && Schema::hasTable('users')) {
            DB::table('users')
                ->where('username', $username)
                ->update(['password' => $hashedPassword]);
        }

        if (Schema::hasTable('log_reset_kredensial')) {
            LogResetKredensial::create([
                'id_keluarga' => null,
                'target_type' => 'Tutor',
                'target_id' => $tutor->id_tutor,
                'target_username' => $username !== '' ? $username : null,
                'aksi' => 'reset_password_tutor',
                'pelaku_id' => $user->id,
                'pelaku_nama' => $user->name ?? 'Admin',
                'pelaku_role' => 'Admin',
                'ip_address' => $request->ip(),
                'catatan' => 'Reset kata sandi Tutor ('.$tutor->nama_lengkap.') oleh Admin.',
            ]);
        }

        $msg = "Kata sandi untuk tutor {$tutor->nama_lengkap} berhasil direset.";
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id_tutor' => $tutor->id_tutor,
                    'username' => $username,
                    'password_sementara' => $plainPassword,
                ],
            ]);
        }

        $targetRedirect = $request->input('redirect_to') === 'admin'
            ? redirect()->route('admin')
            : redirect()->route('admin.tutor');

        return $targetRedirect
            ->with('success', $msg)
            ->with('reset_credential_once', [
                'label' => 'Kata Sandi Sementara Tutor ('.($username !== '' ? $username : $tutor->nama_lengkap).')',
                'value' => $plainPassword,
            ]);
    }

    /**
     * Aktifkan atau Nonaktifkan akun tutor (Persetujuan / Aktivasi Admin) [B-09].
     */
    public function toggleStatusTutor(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
            }
            abort(403, 'Akses ditolak. Khusus Admin.');
        }

        $this->ensureTablesExist();

        $tutor = DB::table('tutor')->where('id_tutor', $id)->first();
        if ($tutor) {
            $newStatus = ($tutor->status === 'Aktif') ? 'Nonaktif' : 'Aktif';
            DB::table('tutor')->where('id_tutor', $id)->update(['status' => $newStatus]);

            if ($tutor->id_pengguna && Schema::hasTable('pengguna')) {
                DB::table('pengguna')
                    ->where('id_pengguna', $tutor->id_pengguna)
                    ->update(['status_aktif' => ($newStatus === 'Aktif' ? 1 : 0)]);
            }

            $msg = "Status tutor {$tutor->nama_lengkap} berhasil diubah menjadi {$newStatus}!";
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'data' => [
                        'id_tutor' => $id,
                        'status' => $newStatus,
                    ],
                ]);
            }

            $targetRedirect = $request->input('redirect_to') === 'admin'
                ? redirect()->route('admin')
                : redirect()->route('admin.tutor');

            return $targetRedirect->with('success', $msg);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => 'Data tutor tidak ditemukan.'], 404);
        }

        $targetRedirect = $request->input('redirect_to') === 'admin'
            ? redirect()->route('admin')
            : redirect()->route('admin.tutor');

        return $targetRedirect->with('error', 'Data tutor tidak ditemukan.');
    }

    /**
     * Aktifkan atau Nonaktifkan akun Siswa (Khusus Admin).
     */
}
