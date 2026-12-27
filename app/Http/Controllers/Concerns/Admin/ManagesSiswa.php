<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Models\AkunKeluarga;
use App\Models\Siswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

trait ManagesSiswa
{
    /**
     * Endpoint untuk menambahkan akun Anak (Siswa) dengan username dan PIN angka 6 digit di bawah Akun Keluarga.
     * Backlog B-14 / T-04 (Muhammad Fadhil Swarigading)
     * POST /admin/keluarga/{id}/siswa
     * POST /admin/siswa
     * POST /api/admin/keluarga/{id}/siswa
     * POST /api/keluarga/{id}/siswa
     * POST /api/admin/siswa
     * POST /api/siswa
     */
    public function storeSiswa(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        // 1. Tentukan ID Keluarga dari URL parameter atau request body
        $idKeluarga = $id ?? (int) $request->input('id_keluarga');

        if (! $idKeluarga) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID Akun Keluarga wajib disertakan.',
                ], 422);
            }

            return back()->withInput()->withErrors(['id_keluarga' => 'ID Akun Keluarga wajib disertakan.']);
        }

        // 2. Validasi keberadaan akun keluarga
        $keluarga = null;
        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = AkunKeluarga::find($idKeluarga);
            if (! $keluarga) {
                $kRow = DB::table('akun_keluarga')->where('id_keluarga', $idKeluarga)->first();
                if ($kRow) {
                    $keluarga = (object) (array) $kRow;
                }
            }
        }

        if (! $keluarga) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Akun Keluarga dengan ID {$idKeluarga} tidak ditemukan.",
                ], 404);
            }

            return back()->with('error', "Akun Keluarga dengan ID {$idKeluarga} tidak ditemukan.");
        }

        if ($request->has('tanggal_lahir')) {
            $request->merge([
                'tanggal_lahir' => $this->normalizeTanggalLahir($request->input('tanggal_lahir')),
            ]);
        }

        // 3. Validasi input siswa sesuai Acceptance Criteria PBI B-14
        $validated = $request->validate([
            'nama' => ['required_without:nama_lengkap', 'nullable', 'string', 'max:150', 'regex:/^[\p{L}\s]+$/u'],
            'nama_lengkap' => ['required_without:nama', 'nullable', 'string', 'max:150', 'regex:/^[\p{L}\s]+$/u'],
            'nama_panggilan' => ['nullable', 'string', 'max:50', 'regex:/^[\p{L}\s]+$/u'],
            'jenjang' => ['required', 'in:TK,SD'],
            'kelas' => ['nullable', 'string', 'max:20'],
            'tanggal_lahir' => ['nullable', 'date'],
            'nisn' => ['nullable', 'string', 'regex:/^[0-9]{10}$/', 'unique:siswa,nisn'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9._]+$/',
                'unique:pengguna,username',
            ],
            'pin' => [
                'required',
                'regex:/^[0-9]{6}$/',
            ],
            'paket_belajar' => ['nullable', 'string', 'max:255'],
            'program' => ['nullable', 'string', 'max:100'],
            'jenis_paket' => ['nullable', 'string', 'max:50'],
            'total_sesi' => ['nullable', 'integer', 'min:1'],
        ], [
            'nama.required_without' => 'Nama lengkap siswa wajib diisi.',
            'nama.regex' => 'Nama lengkap siswa hanya boleh berisi huruf dan tanda baca nama (tanpa angka).',
            'nama_lengkap.required_without' => 'Nama lengkap siswa wajib diisi.',
            'nama_lengkap.regex' => 'Nama lengkap siswa hanya boleh berisi huruf dan tanda baca nama (tanpa angka).',
            'nama_panggilan.regex' => 'Nama panggilan tidak boleh mengandung angka.',
            'jenjang.required' => 'Jenjang pendidikan (TK/SD) wajib dipilih.',
            'jenjang.in' => 'Jenjang pendidikan harus berupa TK atau SD.',
            'nisn.regex' => 'NISN harus terdiri dari tepat 10 digit angka.',
            'username.required' => 'Username anak wajib diisi.',
            'username.unique' => "Username ':input' sudah digunakan akun lain.",
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, dan garis bawah.',
            'pin.required' => 'PIN siswa wajib diisi.',
            'pin.regex' => 'PIN harus berupa angka tepat 6 digit (hanya angka 0-9).',
        ]);

        $namaLengkap = trim((string) ($validated['nama_lengkap'] ?? $validated['nama']));
        $firstWord = explode(' ', $namaLengkap)[0] ?: $namaLengkap;
        $namaPanggilan = substr(trim((string) ($validated['nama_panggilan'] ?? $firstWord)), 0, 50);
        $jenjang = $validated['jenjang'];
        $kelas = substr(trim((string) ($validated['kelas'] ?? ($jenjang === 'TK' ? 'TK A' : '1'))), 0, 20);
        $tanggalLahir = ! empty($validated['tanggal_lahir']) ? $validated['tanggal_lahir'] : '2018-01-01';
        $nisn = ! empty($validated['nisn']) ? trim((string) $validated['nisn']) : null;
        $usernameSiswa = strtolower(ltrim(trim((string) $validated['username']), '@'));
        $pin = (string) $validated['pin'];
        $hashedPin = Hash::make($pin);

        // Cari data wali murid dari akun keluarga jika ada
        $namaWali = 'Wali Siswa';
        if (Schema::hasTable('orang_tua')) {
            $ortu = DB::table('orang_tua')
                ->where('id_keluarga', $idKeluarga)
                ->orderBy('jenis_wali', 'asc')
                ->first();
            if ($ortu && ! empty($ortu->nama_lengkap)) {
                $namaWali = 'Wali: '.$ortu->nama_lengkap;
            }
        } elseif (isset($keluarga->nama_keluarga)) {
            $namaWali = 'Wali: '.$keluarga->nama_keluarga;
        }

        $paketBelajar = $validated['paket_belajar'] ?? 'Regular - Gold (1 Orang) Ã‚Â· Per Bulan (4x Pertemuan)';
        $program = $validated['program'] ?? 'Junior Robotics';
        $jenisPaket = $validated['jenis_paket'] ?? 'Bulanan';
        $totalSesi = isset($validated['total_sesi']) ? (int) $validated['total_sesi'] : 4;

        // 4. Eksekusi penyimpanan dalam transaksi DB
        $newSiswa = DB::transaction(function () use (
            $idKeluarga,
            $usernameSiswa,
            $hashedPin,
            $namaLengkap,
            $namaPanggilan,
            $jenjang,
            $kelas,
            $tanggalLahir,
            $nisn,
            $namaWali,
            $paketBelajar,
            $program,
            $jenisPaket,
            $totalSesi
        ) {
            // A. Simpan akun pengguna siswa
            $idPenggunaSiswa = null;
            if (Schema::hasTable('pengguna')) {
                $idPenggunaSiswa = DB::table('pengguna')->insertGetId([
                    'username' => $usernameSiswa,
                    'password_hash' => $hashedPin,
                    'role' => 'Siswa',
                    'status_aktif' => 1,
                    'jumlah_gagal_login' => 0,
                    'dibuat_pada' => now(),
                ]);
            }

            // B. Simpan data siswa berstatus Aktif
            $siswa = Siswa::create([
                'id_keluarga' => $idKeluarga,
                'id_pengguna' => $idPenggunaSiswa ?? 1,
                'nisn' => $nisn,
                'nama_lengkap' => $namaLengkap,
                'nama_panggilan' => $namaPanggilan,
                'jenjang' => $jenjang,
                'kelas' => $kelas,
                'tanggal_lahir' => $tanggalLahir,
                'status_siswa' => 'Aktif',
                'pin_hash' => $hashedPin,
                'dibuat_pada' => now(),
                'nama' => $namaLengkap,
                'nama_wali' => $namaWali,
                'program' => $program,
                'jenis_paket' => $jenisPaket,
                'paket_belajar' => $paketBelajar,
                'total_sesi' => $totalSesi,
                'sesi_terpakai' => 0,
                'status_paket' => 'Menunggu Aktivasi',
                'status_pembayaran' => 'Belum Bayar',
            ]);

            // C. Simpan entri riwayat paket siswa jika tabel tersedia
            try {
                if (Schema::hasTable('paket_siswa')) {
                    DB::table('paket_siswa')->insert([
                        'id_siswa' => $siswa->id_siswa,
                        'program' => $program,
                        'jenis_paket' => $jenisPaket,
                        'paket_belajar' => $paketBelajar,
                        'total_sesi' => $totalSesi,
                        'sesi_terpakai' => 0,
                        'status_paket' => 'Menunggu Aktivasi',
                        'status_pembayaran' => 'Belum Bayar',
                        'catatan' => 'Pendaftaran akun anak baru (B-14)',
                        'tanggal_aktivasi' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
            }

            return $siswa;
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Akun Anak (Siswa) berhasil ditambahkan.',
                'data' => [
                    'id_siswa' => $newSiswa->id_siswa,
                    'id_keluarga' => (int) $idKeluarga,
                    'id_pengguna' => $newSiswa->id_pengguna,
                    'nama_lengkap' => $namaLengkap,
                    'nama_panggilan' => $namaPanggilan,
                    'jenjang' => $jenjang,
                    'kelas' => $kelas,
                    'status_siswa' => 'Aktif',
                    'username' => $usernameSiswa,
                    'pin_terhash' => true,
                ],
            ], 201);
        }

        return back()->with('success', "Akun Anak (Siswa) {$namaLengkap} berhasil ditambahkan!");
    }

    /**
     * Endpoint untuk mendapatkan daftar anak (siswa) di bawah suatu Akun Keluarga.
     * GET /api/admin/keluarga/{id}/siswa
     * GET /api/keluarga/{id}/siswa
     */
    public function getSiswaKeluarga(Request $request, int $id): JsonResponse
    {
        $this->ensureTablesExist();

        $siswaList = Siswa::where('id_keluarga', $id)->get();

        return response()->json([
            'success' => true,
            'id_keluarga' => (int) $id,
            'total' => $siswaList->count(),
            'data' => $siswaList->map(function ($s) {
                $username = null;
                if ($s->id_pengguna && Schema::hasTable('pengguna')) {
                    $u = DB::table('pengguna')->where('id_pengguna', $s->id_pengguna)->first();
                    $username = $u->username ?? null;
                }

                return [
                    'id_siswa' => $s->id_siswa,
                    'id_keluarga' => $s->id_keluarga,
                    'nama_lengkap' => $s->nama_lengkap ?: $s->nama,
                    'nama_panggilan' => $s->nama_panggilan,
                    'jenjang' => $s->jenjang,
                    'kelas' => $s->kelas,
                    'status_siswa' => $s->status_siswa,
                    'username' => $username,
                    'paket_belajar' => $s->paket_belajar,
                    'total_sesi' => $s->total_sesi,
                    'sesi_terpakai' => $s->sesi_terpakai,
                ];
            }),
        ]);
    }

    public function toggleStatusSiswa(int $id): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        $siswa = DB::table('siswa')->where('id_siswa', $id)->first();
        if ($siswa && isset($siswa->id_pengguna) && Schema::hasTable('pengguna')) {
            $pengguna = DB::table('pengguna')->where('id_pengguna', $siswa->id_pengguna)->first();
            $newStatus = ($pengguna && $pengguna->status_aktif) ? 0 : 1;
            DB::table('pengguna')->where('id_pengguna', $siswa->id_pengguna)->update(['status_aktif' => $newStatus]);

            $labelStatus = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
            if (request()->expectsJson() || request()->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => "Akun siswa {$siswa->nama_lengkap} berhasil {$labelStatus}.",
                    'status_aktif' => $newStatus,
                ]);
            }

            return back()->with('success', "Akun siswa {$siswa->nama_lengkap} berhasil {$labelStatus}.");
        }

        if (request()->expectsJson() || request()->is('api/*')) {
            return response()->json(['success' => false, 'message' => 'Siswa tidak ditemukan.'], 404);
        }

        return back()->with('error', 'Siswa tidak ditemukan.');
    }

    /**
     * B-19: Ubah status keaktifan siswa menjadi Aktif / Non-Aktif / Alumni (histori utuh, diblokir dari jadwal baru).
     */
    public function updateStatusSiswa(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
            }
            abort(403, 'Akses ditolak. Khusus Admin.');
        }

        $this->ensureTablesExist();

        $siswa = Siswa::find($id);
        if (! $siswa) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Data siswa tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Data siswa tidak ditemukan.');
        }

        $validated = $request->validate([
            'status_siswa' => ['required', 'in:Aktif,Non-Aktif,Alumni'],
        ], [
            'status_siswa.required' => 'Status siswa wajib dipilih.',
            'status_siswa.in' => 'Status siswa harus berupa Aktif, Non-Aktif, atau Alumni.',
        ]);

        $statusBaru = (string) $validated['status_siswa'];
        $siswa->update(['status_siswa' => $statusBaru]);

        if ($siswa->id_pengguna && Schema::hasTable('pengguna')) {
            DB::table('pengguna')
                ->where('id_pengguna', $siswa->id_pengguna)
                ->update(['status_aktif' => $statusBaru === 'Aktif' ? 1 : 0]);
        }

        $namaTampil = $siswa->nama_lengkap ?: ($siswa->nama ?: 'Siswa');
        $msg = "Status keaktifan {$namaTampil} berhasil diubah menjadi {$statusBaru}.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => [
                    'id_siswa' => $siswa->id_siswa,
                    'status_siswa' => $statusBaru,
                ],
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * B-16: Direktori Data Induk Siswa dengan filter (jenjang, program, status paket) & pencarian nama/keluarga.
     * GET /admin/siswa | GET /admin/direktori-siswa | GET /api/admin/siswa | GET /api/admin/siswa/direktori
     */
    public function direktoriSiswa(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('q', ''));
        $filterJenjang = trim((string) $request->input('jenjang', ''));
        $filterProgram = trim((string) $request->input('program', ''));
        $filterStatusPaket = trim((string) $request->input('status_paket', ''));
        $filterStatusSiswa = trim((string) $request->input('status_siswa', ''));

        $dataset = $this->getFilteredDirektoriSiswaData(
            $search,
            $filterJenjang,
            $filterProgram,
            $filterStatusPaket,
            $filterStatusSiswa
        );

        $siswaList = $dataset['siswaList'];
        $daftarJenjang = $dataset['daftarJenjang'];
        $daftarProgram = $dataset['daftarProgram'];
        $daftarStatusPaket = $dataset['daftarStatusPaket'];
        $daftarStatusSiswa = $dataset['daftarStatusSiswa'];

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'total' => $siswaList->count(),
                'filters' => [
                    'q' => $search,
                    'jenjang' => $filterJenjang,
                    'program' => $filterProgram,
                    'status_paket' => $filterStatusPaket,
                    'status_siswa' => $filterStatusSiswa,
                ],
                'data' => $siswaList->values(),
            ]);
        }

        return view('admin-direktori-siswa', compact(
            'siswaList',
            'search',
            'filterJenjang',
            'filterProgram',
            'filterStatusPaket',
            'filterStatusSiswa',
            'daftarJenjang',
            'daftarProgram',
            'daftarStatusPaket',
            'daftarStatusSiswa'
        ));
    }

    /**
     * Ambil dataset direktori data induk siswa beserta opsi dropdown filter untuk tampilan dan ekspor (B-16, S-03).
     *
     * @return array{
     *     siswaList: Collection<int, object>,
     *     daftarJenjang: Collection<int, string>,
     *     daftarProgram: Collection<int, string>,
     *     daftarStatusPaket: Collection<int, string>
     * }
     */
    public function getFilteredDirektoriSiswaData(
        string $search = '',
        string $filterJenjang = '',
        string $filterProgram = '',
        string $filterStatusPaket = '',
        string $filterStatusSiswa = ''
    ): array {
        if (! Schema::hasTable('siswa')) {
            $this->ensureTablesExist();
        }

        $query = Siswa::query()->orderBy('id_siswa', 'desc');

        $hasKeluargaTable = Schema::hasTable('akun_keluarga');
        $matchingKeluargaIds = [];
        if ($search !== '' && $hasKeluargaTable) {
            $matchingKeluargaIds = DB::table('akun_keluarga')
                ->where('nama_keluarga', 'like', '%'.$search.'%')
                ->pluck('id_keluarga')
                ->all();
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like, $matchingKeluargaIds) {
                $q->where('nama_lengkap', 'like', $like)
                    ->orWhere('nama_panggilan', 'like', $like)
                    ->orWhere('nama', 'like', $like)
                    ->orWhere('nisn', 'like', $like)
                    ->orWhere('nama_wali', 'like', $like);

                if (! empty($matchingKeluargaIds)) {
                    $q->orWhereIn('id_keluarga', $matchingKeluargaIds);
                }
            });
        }

        if ($filterJenjang !== '') {
            $query->where('jenjang', $filterJenjang);
        }

        if ($filterProgram !== '') {
            $query->where(function ($q) use ($filterProgram) {
                $q->where('program', $filterProgram)
                    ->orWhere('paket_belajar', 'like', '%'.$filterProgram.'%');
            });
        }

        if ($filterStatusPaket !== '') {
            $query->where('status_paket', $filterStatusPaket);
        }

        if ($filterStatusSiswa !== '') {
            $query->where('status_siswa', $filterStatusSiswa);
        }

        $siswaModels = $query->get();

        // Batch fetch keluarga & wali (Primary Parent) untuk menghindari N+1
        $keluargaIds = $siswaModels->pluck('id_keluarga')->filter()->unique()->values()->all();
        $keluargaMap = ($hasKeluargaTable && ! empty($keluargaIds))
            ? DB::table('akun_keluarga')->whereIn('id_keluarga', $keluargaIds)->get()->keyBy('id_keluarga')
            : collect();

        $waliMap = (Schema::hasTable('orang_tua') && ! empty($keluargaIds))
            ? DB::table('orang_tua')
                ->whereIn('id_keluarga', $keluargaIds)
                ->orderByRaw("CASE WHEN jenis_wali = 'Primary_Parent' THEN 0 ELSE 1 END")
                ->get()
                ->groupBy('id_keluarga')
                ->map(fn ($group) => $group->first())
            : collect();

        $siswaList = $siswaModels->map(function (Siswa $s) use ($keluargaMap, $waliMap): object {
            $keluarga = $keluargaMap->get($s->id_keluarga);
            $wali = $waliMap->get($s->id_keluarga);
            $totalSesi = (int) ($s->total_sesi ?? 0);
            $sesiTerpakai = (int) ($s->sesi_terpakai ?? 0);
            $sisaKuota = max(0, $totalSesi - $sesiTerpakai);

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
                'sisa_kuota' => $sisaKuota,
                'status_paket' => $s->status_paket ?: 'Belum Aktif',
                'status_siswa' => $s->status_siswa ?: 'Aktif',
                'status_pembayaran' => $s->status_pembayaran ?: 'Belum Bayar',
            ];
        });

        // Pilihan dropdown filter dari data existing + opsi default
        $allSiswa = Siswa::query()->select(['jenjang', 'program', 'status_paket'])->get();
        $daftarJenjang = collect(['TK', 'SD', 'SMP'])
            ->merge($allSiswa->pluck('jenjang')->filter())
            ->unique()->values();
        $daftarProgram = collect(['Junior Robotics', 'Robotic Scratch', 'Python for Kids', 'Arduino Explorer', 'AI Builder', 'IoT Smart Home'])
            ->merge($allSiswa->pluck('program')->filter())
            ->unique()->sort()->values();
        $daftarStatusPaket = collect(['Aktif', 'Menunggu Aktivasi', 'Selesai', 'Belum Bayar', 'Belum Aktif'])
            ->merge($allSiswa->pluck('status_paket')->filter())
            ->unique()->values();
        $daftarStatusSiswa = collect(['Aktif', 'Non-Aktif', 'Alumni']);

        return [
            'siswaList' => $siswaList,
            'daftarJenjang' => $daftarJenjang,
            'daftarProgram' => $daftarProgram,
            'daftarStatusPaket' => $daftarStatusPaket,
            'daftarStatusSiswa' => $daftarStatusSiswa,
        ];
    }
}
