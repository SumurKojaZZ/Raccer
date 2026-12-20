<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Models\AkunKeluarga;
use App\Models\AturanPaketBelajar;
use App\Models\Jadwal;
use App\Models\OrangTua;
use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Pengumuman;
use App\Models\Reschedule;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Rules\ValidasiSesiPaket;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

trait ManagesOrangTuaAndKontak
{
    /**
     * Endpoint untuk menambahkan akun Secondary Parent (Wali Pendamping) opsional pada Akun Keluarga.
     * Backlog B-13b / T-01 (Muhammad Fadhil Swarigading)
     * POST /api/admin/keluarga/{id}/secondary-parent
     * POST /admin/keluarga/{id}/secondary-parent
     */
    public function storeSecondaryParent(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        // 1. Validasi keberadaan akun keluarga
        $keluarga = null;
        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = AkunKeluarga::find($id);
            if (!$keluarga) {
                $kRow = DB::table('akun_keluarga')->where('id_keluarga', $id)->first();
                if ($kRow) {
                    $keluarga = (object) (array) $kRow;
                }
            }
        }

        if (!$keluarga) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Akun Keluarga dengan ID {$id} tidak ditemukan.",
                ], 404);
            }
            return back()->with('error', "Akun Keluarga dengan ID {$id} tidak ditemukan.");
        }

        // 2. Validasi aturan bisnis: MAKSIMAL 1 SECONDARY PARENT PER KELUARGA
        $existingSecondary = null;
        if (Schema::hasTable('orang_tua')) {
            $existingSecondary = OrangTua::where('id_keluarga', $id)
                ->where('jenis_wali', 'Secondary_Parent')
                ->first();
        }

        if ($existingSecondary) {
            $msg = "Akun Keluarga ini sudah memiliki Secondary Parent ({$existingSecondary->nama_lengkap}). Maksimal 1 Secondary Parent per keluarga.";
            if ($request->expectsJson() || $request->is('api/*')) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'secondary_parent' => [$msg],
                ]);
            }
            return back()->withInput()->withErrors(['secondary_parent' => $msg]);
        }

        // 3. Validasi input
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'hubungan' => ['required', 'string', 'max:50'],
            'nomor_whatsapp' => [
                'required',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/'
            ],
            'username' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap Secondary Parent wajib diisi.',
            'hubungan.required' => 'Hubungan Secondary Parent dengan anak wajib diisi (contoh: Ayah/Ibu/Wali).',
            'nomor_whatsapp.required' => 'Nomor WhatsApp Secondary Parent wajib diisi.',
            'nomor_whatsapp.regex' => 'Nomor WhatsApp Secondary Parent tidak valid. Gunakan format diawali 08 atau +62 dengan minimal 10 digit angka.',
        ]);

        $rawName = trim((string) $validated['nama_lengkap']);
        $cleanName = trim((string) preg_replace('/^(Wali\s*:\s*|Bpk\.?\s*|Ibu\s*|Pak\s*)/i', '', $rawName)) ?: $rawName;
        $hubungan = trim((string) $validated['hubungan']);
        $nomorWhatsapp = substr(preg_replace('/[^0-9+]/', '', $validated['nomor_whatsapp']), 0, 16);

        // 4. Generate & Validasi keunikan username di tabel pengguna
        $customUsername = !empty($validated['username']) ? strtolower(ltrim(trim($validated['username']), '@')) : null;
        if ($customUsername) {
            $usernameSec = $customUsername;
            if (Schema::hasTable('pengguna') && DB::table('pengguna')->where('username', $usernameSec)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'username' => ["Username '{$usernameSec}' untuk Secondary Parent sudah dipakai akun lain."],
                ]);
            }
        } else {
            $hubunganLower = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $hubungan)) ?: 'wali';
            $firstWord = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(' ', $cleanName)[0])) ?: 'wali';
            $baseUsername = $hubunganLower . '.' . $firstWord;
            $usernameSec = $baseUsername;
            $counter = 1;
            while (Schema::hasTable('pengguna') && DB::table('pengguna')->where('username', $usernameSec)->exists()) {
                $usernameSec = $baseUsername . $counter;
                $counter++;
            }
        }

        $passwordSec = $validated['password'] ?? 'RacerWali2026!';

        // 5. Simpan transaksi pengguna dan orang_tua
        $result = DB::transaction(function () use ($id, $usernameSec, $passwordSec, $cleanName, $hubungan, $nomorWhatsapp) {
            $idPengguna = DB::table('pengguna')->insertGetId([
                'username' => $usernameSec,
                'password_hash' => Hash::make($passwordSec),
                'role' => 'Orang_Tua',
                'status_aktif' => 1,
                'jumlah_gagal_login' => 0,
                'dibuat_pada' => now(),
            ]);

            $secParent = OrangTua::create([
                'id_keluarga' => $id,
                'id_pengguna' => $idPengguna,
                'jenis_wali' => 'Secondary_Parent',
                'nama_lengkap' => $cleanName,
                'hubungan' => $hubungan,
                'nomor_whatsapp' => $nomorWhatsapp,
            ]);

            return [
                'orang_tua' => $secParent,
                'id_pengguna' => $idPengguna,
                'username' => $usernameSec,
            ];
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Akun Secondary Parent (Wali Pendamping) berhasil ditambahkan.',
                'data' => [
                    'id_orang_tua' => $result['orang_tua']->id_orang_tua,
                    'id_keluarga' => (int) $id,
                    'id_pengguna' => $result['id_pengguna'],
                    'nama_lengkap' => $cleanName,
                    'hubungan' => $hubungan,
                    'nomor_whatsapp' => $nomorWhatsapp,
                    'jenis_wali' => 'Secondary_Parent',
                    'username' => $usernameSec,
                ],
            ], 201);
        }

        return back()->with('success', 'Akun Secondary Parent (Wali Pendamping) berhasil ditambahkan!');
    }

    /**
     * Endpoint untuk mendapatkan data seluruh orang tua (Primary & Secondary) suatu keluarga.
     * Backlog B-13b (Muhammad Fadhil Swarigading)
     * GET /api/admin/keluarga/{id}/orang-tua
     */
    public function getOrangTuaKeluarga(Request $request, int $id): JsonResponse
    {
        $this->ensureTablesExist();

        $keluarga = AkunKeluarga::with(['orangTua', 'siswa'])->find($id);
        if (!$keluarga) {
            return response()->json([
                'success' => false,
                'message' => "Akun Keluarga dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $primary = $keluarga->orangTua->firstWhere('jenis_wali', 'Primary_Parent');
        $secondary = $keluarga->orangTua->firstWhere('jenis_wali', 'Secondary_Parent');

        if ($secondary && $secondary->id_pengguna && Schema::hasTable('pengguna')) {
            $u = DB::table('pengguna')->where('id_pengguna', $secondary->id_pengguna)->value('username');
            $secondary->setAttribute('username', $u);
        }
        if ($primary && $primary->id_pengguna && Schema::hasTable('pengguna')) {
            $u = DB::table('pengguna')->where('id_pengguna', $primary->id_pengguna)->value('username');
            $primary->setAttribute('username', $u);
        }

        return response()->json([
            'success' => true,
            'id_keluarga' => $keluarga->id_keluarga,
            'nama_keluarga' => $keluarga->nama_keluarga,
            'alamat_domisili' => $keluarga->alamat_domisili,
            'primary_parent' => $primary,
            'secondary_parent' => $secondary,
            'has_secondary_parent' => (bool) $secondary,
            'can_add_secondary' => !$secondary,
            'total_orang_tua' => $keluarga->orangTua->count(),
            'siswa' => $keluarga->siswa->map(fn($s) => [
                'id_siswa' => $s->id_siswa,
                'nama' => $s->nama_lengkap ?: $s->nama,
            ]),
        ]);
    }

    /**
     * Endpoint untuk menampilkan detail Akun Keluarga beserta kontak wali & domisili.
     * GET /api/admin/keluarga/{id}
     * GET /api/keluarga/{id}
     */
    public function showKeluarga(Request $request, int $id): JsonResponse
    {
        $this->ensureTablesExist();

        $keluarga = null;
        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = AkunKeluarga::with(['orangTua', 'siswa'])->find($id);
        }

        if (!$keluarga) {
            return response()->json([
                'success' => false,
                'message' => "Akun Keluarga dengan ID {$id} tidak ditemukan.",
            ], 404);
        }

        $primary = $keluarga->orangTua->firstWhere('jenis_wali', 'Primary_Parent') ?? $keluarga->orangTua->first();
        $secondary = $keluarga->orangTua->firstWhere('jenis_wali', 'Secondary_Parent');

        return response()->json([
            'success' => true,
            'data' => [
                'id_keluarga' => $keluarga->id_keluarga,
                'nama_keluarga' => $keluarga->nama_keluarga,
                'alamat_domisili' => $keluarga->alamat_domisili,
                'kelurahan' => $keluarga->kelurahan,
                'kecamatan' => $keluarga->kecamatan,
                'kota_kabupaten' => $keluarga->kota_kabupaten,
                'nomor_whatsapp' => $primary?->nomor_whatsapp,
                'nomor_whatsapp_secondary' => $secondary?->nomor_whatsapp,
                'primary_parent' => $primary ? [
                    'id_orang_tua' => $primary->id_orang_tua,
                    'nama_lengkap' => $primary->nama_lengkap,
                    'hubungan' => $primary->hubungan,
                    'nomor_whatsapp' => $primary->nomor_whatsapp,
                ] : null,
                'secondary_parent' => $secondary ? [
                    'id_orang_tua' => $secondary->id_orang_tua,
                    'nama_lengkap' => $secondary->nama_lengkap,
                    'hubungan' => $secondary->hubungan,
                    'nomor_whatsapp' => $secondary->nomor_whatsapp,
                ] : null,
                'siswa' => $keluarga->siswa->map(fn($s) => [
                    'id_siswa' => $s->id_siswa,
                    'nama' => $s->nama_lengkap ?: $s->nama,
                ]),
            ],
        ]);
    }

    /**
     * Endpoint Admin untuk memperbarui WhatsApp wali & alamat domisili Akun Keluarga beserta pencatatan log.
     * Backlog B-42: Update WhatsApp Wali & Domisili Akun Keluarga + Audit Logging (Arta Maruf Rifaa Ulwan)
     * POST /admin/keluarga/{id}/update-kontak-domisili
     * PUT  /admin/keluarga/{id}
     * POST /api/admin/keluarga/{id}/update-kontak-domisili
     * PUT  /api/admin/keluarga/{id}
     */
    public function updateKontakDomisiliKeluarga(Request $request, int $id): JsonResponse|RedirectResponse
    {
        // 1. Proteksi otorisasi khusus Admin (Guest -> 401/Login, Non-Admin -> 403)
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }
            return redirect()->route('login');
        }

        $user = Auth::user();
        $isAdmin = false;
        if ($user) {
            $isAdmin = method_exists($user, 'isAdmin') ? $user->isAdmin() : (strcasecmp((string) (session('role') ?? $user->role), 'Admin') === 0);
        }

        if (!$isAdmin) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. Akses ini khusus untuk Admin.',
                ], 403);
            }
            abort(403, 'Unauthorized. Akses ini khusus untuk Admin.');
        }

        // 2. Validasi input allowlist server-side yang ketat
        $isPatch = $request->isMethod('patch');

        // Mapping alias field jika dikirimkan format singkat
        if (!$request->has('nomor_whatsapp') && $request->has('whatsapp')) {
            $request->merge(['nomor_whatsapp' => $request->input('whatsapp')]);
        }
        if (!$request->has('nomor_whatsapp_secondary') && $request->has('whatsapp_secondary')) {
            $request->merge(['nomor_whatsapp_secondary' => $request->input('whatsapp_secondary')]);
        }
        if (!$request->has('alamat_domisili') && $request->has('alamat')) {
            $request->merge(['alamat_domisili' => $request->input('alamat')]);
        }

        $validated = $request->validate([
            'nomor_whatsapp' => [
                $isPatch ? 'sometimes' : 'required',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],
            'nomor_whatsapp_secondary' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^(\+62|62|08)[0-9\-\s]{7,15}$/',
            ],
            'alamat_domisili' => [$isPatch ? 'sometimes' : 'required', 'string', 'max:500'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kota_kabupaten' => ['nullable', 'string', 'max:100'],
            'nama_keluarga' => ['nullable', 'string', 'max:150'],
        ], [
            'nomor_whatsapp.required' => 'Nomor WhatsApp wali utama wajib diisi.',
            'nomor_whatsapp.regex' => 'Format nomor WhatsApp wali utama tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'nomor_whatsapp_secondary.regex' => 'Format nomor WhatsApp wali pendamping tidak valid. Gunakan format diawali 08, 62, atau +62 dengan 9-16 digit angka.',
            'alamat_domisili.required' => 'Alamat domisili keluarga wajib diisi.',
            'alamat_domisili.max' => 'Alamat domisili maksimal 500 karakter.',
        ]);

        $this->ensureTablesExist();

        // 3. Cari record keluarga & orang tua target
        $keluarga = null;
        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = AkunKeluarga::with('orangTua')->find($id);
        }

        if (!$keluarga) {
            $kRow = DB::table('akun_keluarga')->where('id_keluarga', $id)->first();
            if ($kRow) {
                $keluarga = (object) (array) $kRow;
            }
        }

        if (!$keluarga) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Akun Keluarga dengan ID {$id} tidak ditemukan.",
                ], 404);
            }
            return back()->with('error', "Akun Keluarga dengan ID {$id} tidak ditemukan.");
        }

        $allOrtu = collect();
        if (Schema::hasTable('orang_tua')) {
            $allOrtu = DB::table('orang_tua')->where('id_keluarga', $id)->get();
        }

        $primaryParent = $allOrtu->firstWhere('jenis_wali', 'Primary_Parent') ?? $allOrtu->first();
        $secondaryParent = $allOrtu->firstWhere('jenis_wali', 'Secondary_Parent');

        // 4. Catat data lama (old) sebelum pembaruan
        $oldData = [
            'nama_keluarga' => $keluarga->nama_keluarga ?? null,
            'alamat_domisili' => $keluarga->alamat_domisili ?? null,
            'kelurahan' => $keluarga->kelurahan ?? null,
            'kecamatan' => $keluarga->kecamatan ?? null,
            'kota_kabupaten' => $keluarga->kota_kabupaten ?? null,
            'whatsapp_primary' => $primaryParent?->nomor_whatsapp ?? null,
            'whatsapp_secondary' => $secondaryParent?->nomor_whatsapp ?? null,
        ];

        // 5. Susun data baru yang telah divalidasi
        $newNamaKeluarga = !empty($validated['nama_keluarga']) ? trim((string) $validated['nama_keluarga']) : ($keluarga->nama_keluarga ?? ('Keluarga #' . $id));
        $newAlamat = array_key_exists('alamat_domisili', $validated) ? trim((string) $validated['alamat_domisili']) : ($keluarga->alamat_domisili ?? '');
        $newKelurahan = array_key_exists('kelurahan', $validated) ? trim((string) $validated['kelurahan']) : ($keluarga->kelurahan ?? null);
        $newKecamatan = array_key_exists('kecamatan', $validated) ? trim((string) $validated['kecamatan']) : ($keluarga->kecamatan ?? null);
        $newKota = array_key_exists('kota_kabupaten', $validated) ? trim((string) $validated['kota_kabupaten']) : ($keluarga->kota_kabupaten ?? null);
        $cleanWaPrimary = array_key_exists('nomor_whatsapp', $validated) ? trim((string) $validated['nomor_whatsapp']) : ($primaryParent?->nomor_whatsapp ?? '');
        $cleanWaSecondary = array_key_exists('nomor_whatsapp_secondary', $validated)
            ? (!empty($validated['nomor_whatsapp_secondary']) ? trim((string) $validated['nomor_whatsapp_secondary']) : null)
            : ($secondaryParent?->nomor_whatsapp ?? null);

        $newData = [
            'nama_keluarga' => $newNamaKeluarga,
            'alamat_domisili' => $newAlamat,
            'kelurahan' => $newKelurahan,
            'kecamatan' => $newKecamatan,
            'kota_kabupaten' => $newKota,
            'whatsapp_primary' => $cleanWaPrimary,
            'whatsapp_secondary' => $cleanWaSecondary,
        ];

        // 6. Eksekusi pembaruan dalam database transaction
        DB::transaction(function () use ($id, $keluarga, $primaryParent, $secondaryParent, $newData, $validated) {
            // Update tabel akun_keluarga
            if ($keluarga instanceof AkunKeluarga) {
                $keluarga->update([
                    'nama_keluarga' => $newData['nama_keluarga'],
                    'alamat_domisili' => $newData['alamat_domisili'],
                    'kelurahan' => $newData['kelurahan'],
                    'kecamatan' => $newData['kecamatan'],
                    'kota_kabupaten' => $newData['kota_kabupaten'],
                ]);
            } else {
                DB::table('akun_keluarga')->where('id_keluarga', $id)->update([
                    'nama_keluarga' => $newData['nama_keluarga'],
                    'alamat_domisili' => $newData['alamat_domisili'],
                    'kelurahan' => $newData['kelurahan'],
                    'kecamatan' => $newData['kecamatan'],
                    'kota_kabupaten' => $newData['kota_kabupaten'],
                ]);
            }

            // Update nomor WhatsApp Primary Parent di tabel orang_tua
            if ($primaryParent) {
                if (array_key_exists('nomor_whatsapp', $validated)) {
                    DB::table('orang_tua')
                        ->where('id_orang_tua', $primaryParent->id_orang_tua)
                        ->update(['nomor_whatsapp' => $newData['whatsapp_primary']]);
                }
            } else if (Schema::hasTable('orang_tua') && !empty($newData['whatsapp_primary'])) {
                // Jika belum ada record orang tua, buatkan Primary Parent default
                $idPengguna = DB::table('pengguna')->where('username', 'like', 'ibu.%')->value('id_pengguna') ?? 1;
                DB::table('orang_tua')->insert([
                    'id_keluarga' => $id,
                    'id_pengguna' => $idPengguna,
                    'jenis_wali' => 'Primary_Parent',
                    'nama_lengkap' => $newData['nama_keluarga'],
                    'hubungan' => 'Wali',
                    'nomor_whatsapp' => $newData['whatsapp_primary'],
                ]);
            }

            // Update nomor WhatsApp Secondary Parent jika tersedia
            if ($secondaryParent && array_key_exists('nomor_whatsapp_secondary', $validated)) {
                DB::table('orang_tua')
                    ->where('id_orang_tua', $secondaryParent->id_orang_tua)
                    ->update(['nomor_whatsapp' => $newData['whatsapp_secondary']]);
            }

            // Sinkronkan ke tabel siswa jika memiliki kolom nomor_whatsapp atau alamat
            if (Schema::hasTable('siswa')) {
                $updateSiswa = [];
                if (Schema::hasColumn('siswa', 'nomor_whatsapp') && !empty($newData['whatsapp_primary'])) {
                    $updateSiswa['nomor_whatsapp'] = $newData['whatsapp_primary'];
                }
                if (Schema::hasColumn('siswa', 'alamat') && !empty($newData['alamat_domisili'])) {
                    $updateSiswa['alamat'] = $newData['alamat_domisili'];
                }
                if (!empty($updateSiswa)) {
                    DB::table('siswa')->where('id_keluarga', $id)->update($updateSiswa);
                }
            }
        });

        // 7. Pencatatan Audit Log terperinci via Log::info() dan tabel log_aktivitas
        $adminId = Auth::id() ?? $user?->id;
        $adminUsername = $user?->username ?? 'admin';
        $adminEmail = $user?->email ?? 'admin@raccer.com';

        $auditPayload = [
            'event' => 'audit.keluarga.update_kontak_domisili',
            'action' => 'Admin memperbarui kontak WhatsApp wali & domisili Akun Keluarga',
            'admin' => [
                'id' => $adminId,
                'username' => $adminUsername,
                'email' => $adminEmail,
            ],
            'id_keluarga' => $id,
            'nama_keluarga' => $newData['nama_keluarga'],
            'perubahan' => [
                'whatsapp_primary' => [
                    'old' => $oldData['whatsapp_primary'],
                    'new' => $newData['whatsapp_primary'],
                ],
                'whatsapp_secondary' => [
                    'old' => $oldData['whatsapp_secondary'],
                    'new' => $newData['whatsapp_secondary'],
                ],
                'alamat_domisili' => [
                    'old' => $oldData['alamat_domisili'],
                    'new' => $newData['alamat_domisili'],
                ],
                'kelurahan' => [
                    'old' => $oldData['kelurahan'],
                    'new' => $newData['kelurahan'],
                ],
                'kecamatan' => [
                    'old' => $oldData['kecamatan'],
                    'new' => $newData['kecamatan'],
                ],
                'kota_kabupaten' => [
                    'old' => $oldData['kota_kabupaten'],
                    'new' => $newData['kota_kabupaten'],
                ],
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ];

        Log::info('Admin memperbarui kontak WhatsApp wali & domisili Akun Keluarga', $auditPayload);

        // Simpan juga ke basis data log_aktivitas untuk kemudahan audit panel
        try {
            $this->ensureLogAktivitasTable();
            DB::table('log_aktivitas')->insert([
                'id_pengguna' => $adminId,
                'username' => $adminUsername,
                'role' => 'Admin',
                'aktivitas' => "Update Kontak & Domisili Keluarga #{$id}",
                'deskripsi' => "Memperbarui WhatsApp Primary: {$newData['whatsapp_primary']} dan Alamat: {$newData['alamat_domisili']}",
                'payload_lama' => json_encode($oldData),
                'payload_baru' => json_encode($newData),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'waktu' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Pencatatan log_aktivitas database dilewati: ' . $e->getMessage());
        }

        // 8. Respon JSON atau Browser Redirect
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Data kontak WhatsApp wali dan alamat domisili Akun Keluarga berhasil diperbarui.',
                'data' => [
                    'id_keluarga' => $id,
                    'nama_keluarga' => $newData['nama_keluarga'],
                    'alamat_domisili' => $newData['alamat_domisili'],
                    'kelurahan' => $newData['kelurahan'],
                    'kecamatan' => $newData['kecamatan'],
                    'kota_kabupaten' => $newData['kota_kabupaten'],
                    'nomor_whatsapp' => $newData['whatsapp_primary'],
                    'nomor_whatsapp_secondary' => $newData['whatsapp_secondary'],
                    'updated_at' => now()->toIso8601String(),
                ],
            ], 200);
        }

        $targetRedirect = $request->input('redirect_to') === 'admin'
            ? redirect()->route('admin')
            : redirect()->route('admin.keluarga');

        return $targetRedirect->with('success', "Data kontak WhatsApp wali dan alamat domisili Akun Keluarga ({$newData['nama_keluarga']}) berhasil diperbarui.");
    }

    /**
     * Hapus Secondary Parent (opsional) dari Akun Keluarga.
     * DELETE /api/admin/keluarga/{id}/secondary-parent
     * DELETE /admin/keluarga/{id}/secondary-parent
     */
    public function destroySecondaryParent(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $this->ensureTablesExist();

        $secondary = OrangTua::where('id_keluarga', $id)
            ->where('jenis_wali', 'Secondary_Parent')
            ->first();

        if (!$secondary) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => "Secondary Parent tidak ditemukan pada keluarga ID {$id}.",
                ], 404);
            }
            return back()->with('error', "Secondary Parent tidak ditemukan pada keluarga ini.");
        }

        $idPengguna = $secondary->id_pengguna;

        DB::transaction(function () use ($secondary, $idPengguna) {
            $secondary->delete();
            if ($idPengguna && Schema::hasTable('pengguna')) {
                DB::table('pengguna')->where('id_pengguna', $idPengguna)->delete();
            }
        });

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Akun Secondary Parent berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Akun Secondary Parent berhasil dihapus!');
    }
}