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

trait EnsuresAdminSchema
{
    /**
     * Normalisasi input tanggal lahir (Y-m-d, d/m/Y, d-m-Y) ke format Y-m-d untuk MySQL DATE.
     */
    protected function normalizeTanggalLahir(?string $raw): ?string
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'] as $format) {
            try {
                $parsed = \Carbon\Carbon::createFromFormat($format, $value);
                if ($parsed !== false && $parsed->format($format) === $value) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Throwable $e) {
            }
        }

        return $value;
    }

    /**
     * Memastikan tabel log_aktivitas tersedia di basis data.
     */
    protected function ensureLogAktivitasTable(): void
    {
        if (Schema::hasTable('log_aktivitas')) {
            return;
        }

        try {
            Schema::create('log_aktivitas', function (Blueprint $table) {
                $table->increments('id_log');
                $table->unsignedInteger('id_pengguna')->nullable();
                $table->string('username', 100)->nullable();
                $table->string('role', 50)->nullable();
                $table->string('aktivitas', 255);
                $table->text('deskripsi')->nullable();
                $table->json('payload_lama')->nullable();
                $table->json('payload_baru')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->dateTime('waktu')->useCurrent();
            });
        } catch (\Throwable $e) {}
    }

    /**
     * Endpoint untuk menghapus Secondary Parent dari Akun Keluarga.
     * Backlog B-13b (Muhammad Fadhil Swarigading)

    /**
     * Helper untuk membuat tabel otomatis dan mengisi data awal jika kosong.
     */
    public function ensureTablesExist(): void
    {
        try {
            // 0.0 Tabel Users (Auth Laravel)
            if (!Schema::hasTable('users')) {
                Schema::create('users', function (Blueprint $table) {
                    $table->id();
                    $table->string('name')->nullable();
                    $table->string('username')->nullable()->unique();
                    $table->string('email')->nullable();
                    $table->timestamp('email_verified_at')->nullable();
                    $table->string('password')->nullable();
                    $table->string('role', 50)->nullable();
                    $table->rememberToken();
                    $table->timestamps();
                });
            }

            // 0.1 Tabel Pengguna
            if (!Schema::hasTable('pengguna')) {
                Schema::create('pengguna', function (Blueprint $table) {
                    $table->increments('id_pengguna');
                    $table->string('username', 100)->unique('uq_pengguna_username');
                    $table->string('password_hash', 255);
                    $table->string('role', 50)->default('Orang_Tua');
                    $table->boolean('status_aktif')->default(true);
                    $table->unsignedInteger('jumlah_gagal_login')->default(0);
                    $table->dateTime('terkunci_sampai')->nullable();
                    $table->dateTime('dibuat_pada')->useCurrent();
                });
            }

            // 0.2 Tabel Akun Keluarga
            if (!Schema::hasTable('akun_keluarga')) {
                Schema::create('akun_keluarga', function (Blueprint $table) {
                    $table->increments('id_keluarga');
                    $table->string('nama_keluarga', 150);
                    $table->text('alamat_domisili')->nullable();
                    $table->string('kelurahan', 100)->nullable();
                    $table->string('kecamatan', 100)->nullable();
                    $table->string('kota_kabupaten', 100)->nullable();
                    $table->dateTime('dibuat_pada')->useCurrent();
                });
            }

            // 0.3 Tabel Orang Tua (Mendukung Primary & Secondary Parent Maksimal 1 Per Keluarga)
            if (!Schema::hasTable('orang_tua')) {
                Schema::create('orang_tua', function (Blueprint $table) {
                    $table->increments('id_orang_tua');
                    $table->unsignedInteger('id_keluarga')->index();
                    $table->unsignedInteger('id_pengguna')->unique('uq_orang_tua_pengguna');
                    $table->string('jenis_wali', 50)->default('Primary_Parent');
                    $table->string('nama_lengkap', 150);
                    $table->string('hubungan', 50);
                    $table->string('nomor_whatsapp', 25);

                    $table->unique(['id_keluarga', 'jenis_wali'], 'uq_keluarga_jenis_wali');
                });
            }

            // 1. Tabel Jadwal
            if (!Schema::hasTable('jadwal')) {
                Schema::create('jadwal', function (Blueprint $table) {
                    $table->id();
                    $table->string('program')->nullable();
                    $table->string('kelas')->nullable();
                    $table->string('lokasi')->nullable();
                    $table->string('tutor')->nullable();
                    $table->string('tutor_pengampu')->nullable();
                    $table->date('tanggal')->nullable();
                    $table->string('jam_mulai')->nullable();
                    $table->string('jam_selesai')->nullable();
                    $table->string('waktu_mulai')->nullable();
                    $table->string('waktu_selesai')->nullable();
                    $table->string('moda')->default('Offline');
                    $table->string('tipe_kelas')->nullable()->default('Reguler');
                    $table->string('status')->default('Terjadwal');
                    $table->timestamps();
                });

                // Seed data awal
                Jadwal::insert([
                    ['program' => 'Junior Robotics', 'kelas' => 'Junior Robotics', 'lokasi' => 'Lab STEM 1', 'tutor' => 'Kak Dimas', 'tutor_pengampu' => 'Kak Dimas', 'tanggal' => now()->toDateString(), 'jam_mulai' => '09.00', 'jam_selesai' => '10.00 WIB', 'waktu_mulai' => '09.00', 'waktu_selesai' => '10.00 WIB', 'moda' => 'Offline', 'status' => 'Selesai', 'created_at' => now(), 'updated_at' => now()],
                    ['program' => 'Python for Kids', 'kelas' => 'Python for Kids', 'lokasi' => 'Lab Komputer A', 'tutor' => 'Kak Sarah', 'tutor_pengampu' => 'Kak Sarah', 'tanggal' => now()->toDateString(), 'jam_mulai' => '10.30', 'jam_selesai' => '11.30 WIB', 'waktu_mulai' => '10.30', 'waktu_selesai' => '11.30 WIB', 'moda' => 'Offline', 'status' => 'Selesai', 'created_at' => now(), 'updated_at' => now()],
                    ['program' => 'Arduino Explorer', 'kelas' => 'Arduino Explorer', 'lokasi' => 'Lab Maker', 'tutor' => 'Kak Reza', 'tutor_pengampu' => 'Kak Reza', 'tanggal' => now()->toDateString(), 'jam_mulai' => '13.00', 'jam_selesai' => '14.00 WIB', 'waktu_mulai' => '13.00', 'waktu_selesai' => '14.00 WIB', 'moda' => 'Offline', 'status' => 'Berlangsung', 'created_at' => now(), 'updated_at' => now()],
                    ['program' => 'Robotic Scratch', 'kelas' => 'Robotic Scratch', 'lokasi' => 'Ruang Teori 2', 'tutor' => 'Kak Budi', 'tutor_pengampu' => 'Kak Budi', 'tanggal' => now()->toDateString(), 'jam_mulai' => '14.30', 'jam_selesai' => '15.30 WIB', 'waktu_mulai' => '14.30', 'waktu_selesai' => '15.30 WIB', 'moda' => 'Offline', 'status' => 'Terjadwal', 'created_at' => now(), 'updated_at' => now()],
                    ['program' => 'AI Builder', 'kelas' => 'AI Builder', 'lokasi' => 'Lab Robotika', 'tutor' => 'Kak Nita', 'tutor_pengampu' => 'Kak Nita', 'tanggal' => now()->toDateString(), 'jam_mulai' => '16.00', 'jam_selesai' => '17.00 WIB', 'waktu_mulai' => '16.00', 'waktu_selesai' => '17.00 WIB', 'moda' => 'Offline', 'status' => 'Terjadwal', 'created_at' => now(), 'updated_at' => now()],
                    ['program' => 'IoT Smart Home', 'kelas' => 'IoT Smart Home', 'lokasi' => 'Lab Inovasi', 'tutor' => 'Kak Fajar', 'tutor_pengampu' => 'Kak Fajar', 'tanggal' => now()->toDateString(), 'jam_mulai' => '17.00', 'jam_selesai' => '18.00 WIB', 'waktu_mulai' => '17.00', 'waktu_selesai' => '18.00 WIB', 'moda' => 'Offline', 'status' => 'Terjadwal', 'created_at' => now(), 'updated_at' => now()],
                ]);
            } else {
                Schema::table('jadwal', function (Blueprint $table) {
                    if (!Schema::hasColumn('jadwal', 'program')) {
                        $table->string('program')->nullable();
                    }
                    if (!Schema::hasColumn('jadwal', 'tutor_pengampu')) {
                        $table->string('tutor_pengampu')->nullable();
                    }
                    if (!Schema::hasColumn('jadwal', 'jam_mulai')) {
                        $table->string('jam_mulai')->nullable();
                    }
                    if (!Schema::hasColumn('jadwal', 'jam_selesai')) {
                        $table->string('jam_selesai')->nullable();
                    }
                    if (!Schema::hasColumn('jadwal', 'moda')) {
                        $table->string('moda')->default('Offline');
                    }
                    if (!Schema::hasColumn('jadwal', 'tipe_kelas')) {
                        $table->string('tipe_kelas')->nullable()->default('Reguler');
                    }
                    if (!Schema::hasColumn('jadwal', 'link_kelas')) {
                        $table->string('link_kelas', 2048)->nullable();
                    }
                });
            }

            // 2. Tabel Siswa
            if (!Schema::hasTable('siswa')) {
                Schema::create('siswa', function (Blueprint $table) {
                    $table->increments('id_siswa');
                    $table->unsignedInteger('id_keluarga')->default(1);
                    $table->unsignedInteger('id_pengguna')->nullable();
                    $table->string('nisn', 20)->nullable();
                    $table->string('nama_lengkap', 150)->nullable();
                    $table->string('nama_panggilan', 50)->nullable();
                    $table->string('jenjang', 10)->default('SD');
                    $table->string('kelas', 20)->default('1');
                    $table->date('tanggal_lahir')->default('2018-01-01');
                    $table->string('status_siswa', 30)->default('Aktif');
                    $table->string('pin_hash', 255)->nullable();
                    $table->dateTime('dibuat_pada')->useCurrent();
                    $table->string('nama')->nullable();
                    $table->string('nama_wali')->nullable();
                    $table->string('program')->nullable()->default('Junior Robotics');
                    $table->string('jenis_paket')->nullable()->default('Semester');
                    $table->string('paket_belajar')->nullable();
                    $table->integer('total_sesi')->default(8);
                    $table->integer('sesi_terpakai')->default(0);
                    $table->string('status_paket')->default('Aktif');
                    $table->string('status_pembayaran')->default('Lunas');
                    $table->timestamps();
                });

                Siswa::insert([
                    ['id_keluarga' => 1, 'id_pengguna' => 1, 'nama_lengkap' => 'Alya Putri', 'nama_panggilan' => 'Alya', 'jenjang' => 'SD', 'kelas' => '3', 'tanggal_lahir' => '2017-05-12', 'status_siswa' => 'Aktif', 'nama' => 'Alya Putri', 'nama_wali' => 'Wali: Ibu Ratna', 'program' => 'Junior Robotics', 'jenis_paket' => 'Semester', 'paket_belajar' => 'Semester â€¢ Junior Robotics (12 Sesi)', 'total_sesi' => 12, 'sesi_terpakai' => 0, 'status_paket' => 'Aktif', 'status_pembayaran' => 'Belum Bayar', 'created_at' => now(), 'updated_at' => now()],
                    ['id_keluarga' => 1, 'id_pengguna' => 2, 'nama_lengkap' => 'Bima Aditya', 'nama_panggilan' => 'Bima', 'jenjang' => 'SD', 'kelas' => '4', 'tanggal_lahir' => '2016-08-20', 'status_siswa' => 'Aktif', 'nama' => 'Bima Aditya', 'nama_wali' => 'Wali: Bpk. Dimas', 'program' => 'Python for Kids', 'jenis_paket' => 'Bulanan', 'paket_belajar' => 'Bulanan â€¢ Python for Kids (4 Sesi)', 'total_sesi' => 4, 'sesi_terpakai' => 0, 'status_paket' => 'Aktif', 'status_pembayaran' => 'Lunas', 'created_at' => now(), 'updated_at' => now()],
                    ['id_keluarga' => 1, 'id_pengguna' => 3, 'nama_lengkap' => 'Citra Maharani', 'nama_panggilan' => 'Citra', 'jenjang' => 'SD', 'kelas' => '5', 'tanggal_lahir' => '2015-11-10', 'status_siswa' => 'Aktif', 'nama' => 'Citra Maharani', 'nama_wali' => 'Wali: Ibu Maya', 'program' => 'Junior Robotics', 'jenis_paket' => 'Semester', 'paket_belajar' => 'Semester â€¢ Junior Robotics (12 Sesi)', 'total_sesi' => 12, 'sesi_terpakai' => 11, 'status_paket' => 'Aktif', 'status_pembayaran' => 'Lunas', 'created_at' => now(), 'updated_at' => now()],
                ]);
            } else {
                $siswaColumns = [
                    'nisn' => fn (Blueprint $table) => $table->string('nisn', 20)->nullable(),
                    'nama' => fn (Blueprint $table) => $table->string('nama')->nullable(),
                    'nama_wali' => fn (Blueprint $table) => $table->string('nama_wali')->nullable(),
                    'program' => fn (Blueprint $table) => $table->string('program', 100)->nullable()->default('Junior Robotics'),
                    'jenis_paket' => fn (Blueprint $table) => $table->string('jenis_paket', 50)->nullable()->default('Semester'),
                    'paket_belajar' => fn (Blueprint $table) => $table->string('paket_belajar')->nullable()->default('Semester â€¢ Junior Robotics (12 Sesi)'),
                    'total_sesi' => fn (Blueprint $table) => $table->integer('total_sesi')->default(8),
                    'sesi_terpakai' => fn (Blueprint $table) => $table->integer('sesi_terpakai')->default(0),
                    'status_paket' => fn (Blueprint $table) => $table->string('status_paket')->default('Aktif'),
                    'status_pembayaran' => fn (Blueprint $table) => $table->string('status_pembayaran', 50)->default('Lunas'),
                    'pin_hash' => fn (Blueprint $table) => $table->string('pin_hash', 255)->nullable(),
                    'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
                    'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
                ];

                foreach ($siswaColumns as $col => $fn) {
                    if (!Schema::hasColumn('siswa', $col)) {
                        try {
                            Schema::table('siswa', $fn);
                        } catch (\Throwable $e) {
                        }
                    }
                }

                // Sinkronkan baris siswa lama yang kolom nama/paketnya masih kosong
                try {
                    $existingRows = DB::table('siswa')->whereNull('nama')->orWhere('nama', '')->get();
                    foreach ($existingRows as $row) {
                        $waliText = 'Wali Siswa';
                        if (!empty($row->id_keluarga) && Schema::hasTable('orang_tua')) {
                            $ortu = DB::table('orang_tua')->where('id_keluarga', $row->id_keluarga)->orderBy('jenis_wali', 'asc')->first();
                            if ($ortu && !empty($ortu->nama_lengkap)) {
                                $waliText = 'Wali: ' . $ortu->nama_lengkap;
                            }
                        }
                        DB::table('siswa')
                            ->where('id_siswa', $row->id_siswa)
                            ->update([
                                'nama' => $row->nama_lengkap ?? $row->nama_panggilan ?? 'Siswa',
                                'nama_wali' => $row->nama_wali ?: $waliText,
                                'paket_belajar' => $row->paket_belajar ?: 'Gold Â· 8 sesi',
                                'total_sesi' => $row->total_sesi ?? 8,
                                'sesi_terpakai' => $row->sesi_terpakai ?? 0,
                                'status_paket' => $row->status_paket ?: 'Aktif',
                            ]);
                    }

                    // Sinkronkan data awal sesuai wireframe penugasan
                    DB::table('siswa')
                        ->where(function ($q) {
                            $q->where('nama', 'like', '%Alya%')
                              ->orWhere('nama_lengkap', 'like', '%Alya%');
                        })
                        ->update([
                            'status_pembayaran' => 'Belum Bayar',
                            'paket_belajar' => 'Semester â€¢ Junior Robotics (12 Sesi)',
                            'program' => 'Junior Robotics',
                            'jenis_paket' => 'Semester',
                            'total_sesi' => 12,
                            'sesi_terpakai' => 0,
                            'status_paket' => 'Aktif',
                        ]);

                    DB::table('siswa')
                        ->where(function ($q) {
                            $q->where('nama', 'like', '%Bima%')
                              ->orWhere('nama_lengkap', 'like', '%Bima%');
                        })
                        ->update([
                            'status_pembayaran' => 'Lunas',
                            'paket_belajar' => 'Bulanan â€¢ Python for Kids (4 Sesi)',
                            'program' => 'Python for Kids',
                            'jenis_paket' => 'Bulanan',
                            'total_sesi' => 4,
                            'sesi_terpakai' => 0,
                            'status_paket' => 'Aktif',
                        ]);
                } catch (\Throwable $e) {
                }
            }

            // 2.5 Tabel Paket Siswa (Riwayat Aktivasi Paket & Pembayaran)
            if (!Schema::hasTable('paket_siswa')) {
                Schema::create('paket_siswa', function (Blueprint $table) {
                    $table->increments('id_paket_siswa');
                    $table->unsignedInteger('id_siswa')->index();
                    $table->string('program', 150)->default('Junior Robotics');
                    $table->string('jenis_paket', 100)->default('Semester');
                    $table->string('paket_belajar', 255)->default('Semester â€¢ Junior Robotics (12 Sesi)');
                    $table->integer('total_sesi')->default(12);
                    $table->integer('sesi_terpakai')->default(0);
                    $table->string('status_paket', 50)->default('Aktif');
                    $table->string('status_pembayaran', 50)->default('Belum Bayar');
                    $table->string('metode_pembayaran', 100)->nullable();
                    $table->string('catatan', 255)->nullable();
                    $table->dateTime('tanggal_aktivasi')->useCurrent();
                    $table->timestamps();
                });

                // Seed data awal paket siswa dari siswa yang ada
                try {
                    $alya = DB::table('siswa')->where('nama', 'like', '%Alya%')->first();
                    if ($alya) {
                        DB::table('paket_siswa')->insert([
                            'id_siswa' => $alya->id_siswa,
                            'program' => 'Junior Robotics',
                            'jenis_paket' => 'Semester',
                            'paket_belajar' => 'Semester â€¢ Junior Robotics (12 Sesi)',
                            'total_sesi' => 12,
                            'sesi_terpakai' => 0,
                            'status_paket' => 'Aktif',
                            'status_pembayaran' => 'Belum Bayar',
                            'metode_pembayaran' => 'Transfer Bank',
                            'catatan' => 'Pendaftaran Semester Baru',
                            'tanggal_aktivasi' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $bima = DB::table('siswa')->where('nama', 'like', '%Bima%')->first();
                    if ($bima) {
                        DB::table('paket_siswa')->insert([
                            'id_siswa' => $bima->id_siswa,
                            'program' => 'Python for Kids',
                            'jenis_paket' => 'Bulanan',
                            'paket_belajar' => 'Bulanan â€¢ Python for Kids (4 Sesi)',
                            'total_sesi' => 4,
                            'sesi_terpakai' => 0,
                            'status_paket' => 'Aktif',
                            'status_pembayaran' => 'Lunas',
                            'metode_pembayaran' => 'Virtual Account',
                            'catatan' => 'Lunas via Virtual Account Mandiri',
                            'tanggal_aktivasi' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                } catch (\Throwable $e) {}
            }

            // Tabel Aturan Paket Belajar (Semester=12 sesi, Bulanan maks=4 sesi)
            if (!Schema::hasTable('aturan_paket_belajar')) {
                Schema::create('aturan_paket_belajar', function (Blueprint $table) {
                    $table->increments('id_aturan_paket');
                    $table->string('jenis_paket', 50)->unique('uq_aturan_jenis_paket');
                    $table->string('nama_aturan', 150);
                    $table->integer('min_sesi')->default(1);
                    $table->integer('maks_sesi')->default(12);
                    $table->integer('sesi_default')->default(12);
                    $table->string('deskripsi', 255)->nullable();
                    $table->boolean('status_aktif')->default(true);
                    $table->timestamps();
                });

                DB::table('aturan_paket_belajar')->insert([
                    [
                        'jenis_paket' => 'Semester',
                        'nama_aturan' => 'Aturan Paket Semester',
                        'min_sesi' => 12,
                        'maks_sesi' => 12,
                        'sesi_default' => 12,
                        'deskripsi' => 'Paket Semester wajib memiliki tepat 12 sesi pembelajaran.',
                        'status_aktif' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'jenis_paket' => 'Bulanan',
                        'nama_aturan' => 'Aturan Paket Bulanan',
                        'min_sesi' => 1,
                        'maks_sesi' => 4,
                        'sesi_default' => 4,
                        'deskripsi' => 'Paket Bulanan memiliki kuota maksimal 4 sesi pembelajaran per paket.',
                        'status_aktif' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]);
            }

            // 2.7 Tabel Peserta Jadwal (Backlog B-11 - Muhammad Fadhil Swarigading)
            if (!Schema::hasTable('peserta_jadwal')) {
                Schema::create('peserta_jadwal', function (Blueprint $table) {
                    $table->increments('id_peserta_jadwal');
                    $table->unsignedBigInteger('id_jadwal')->index();
                    $table->unsignedInteger('id_siswa')->index();
                    $table->unsignedInteger('id_paket_siswa')->nullable()->index();
                    $table->string('status_kehadiran', 50)->default('Terdaftar');
                    $table->string('catatan', 255)->nullable();
                    $table->timestamps();

                    $table->unique(['id_jadwal', 'id_siswa'], 'uq_jadwal_siswa');
                });
            }

            // 3. Tabel Reschedule
            if (!Schema::hasTable('reschedule')) {
                Schema::create('reschedule', function (Blueprint $table) {
                    $table->id();
                    $table->string('nama_siswa');
                    $table->string('inisial')->nullable();
                    $table->string('kelas');
                    $table->string('jadwal_lama');
                    $table->string('jadwal_baru');
                    $table->string('status')->default('Menunggu');
                    $table->timestamps();
                });

                Reschedule::insert([
                    ['nama_siswa' => 'Alya Putri', 'inisial' => 'AP', 'kelas' => 'Junior Robotics', 'jadwal_lama' => '28 Okt', 'jadwal_baru' => '30 Okt', 'status' => 'Menunggu', 'created_at' => now(), 'updated_at' => now()],
                    ['nama_siswa' => 'Raka Kurniawan', 'inisial' => 'RK', 'kelas' => 'Python for Kids', 'jadwal_lama' => '29 Okt', 'jadwal_baru' => '31 Okt', 'status' => 'Menunggu', 'created_at' => now(), 'updated_at' => now()],
                ]);
            }

            // 4. Tabel Pengumuman
            if (!Schema::hasTable('pengumuman')) {
                Schema::create('pengumuman', function (Blueprint $table) {
                    $table->id();
                    $table->string('judul');
                    $table->text('konten')->nullable();
                    $table->string('kategori')->default('Umum');
                    $table->boolean('is_penting')->default(false);
                    $table->string('tanggal')->nullable();
                    $table->timestamps();
                });

                Pengumuman::insert([
                    ['judul' => 'Pengumuman Penting', 'konten' => 'Jadwal ujian sertifikasi robotika semester ganjil dimulai pekan depan.', 'kategori' => 'PENTING', 'is_penting' => true, 'tanggal' => '26 Okt 2026', 'created_at' => now(), 'updated_at' => now()],
                    ['judul' => 'Pengumuman Kelas', 'konten' => 'Penambahan modul baru AI Builder di lab robotika.', 'kategori' => 'Akademik', 'is_penting' => false, 'tanggal' => '24 Okt 2026', 'created_at' => now(), 'updated_at' => now()],
                ]);
            }

            // 5. Tabel Tutor
            if (!Schema::hasTable('tutor')) {
                Schema::create('tutor', function (Blueprint $table) {
                    $table->increments('id_tutor');
                    $table->unsignedInteger('id_pengguna')->nullable();
                    $table->string('kode_tutor')->nullable();
                    $table->string('nama_lengkap', 150)->nullable();
                    $table->string('nama_gelar', 150)->nullable();
                    $table->string('nama_panggilan', 50)->nullable();
                    $table->string('nomor_whatsapp', 50)->nullable();
                    $table->string('whatsapp', 50)->nullable();
                    $table->string('email', 150)->nullable();
                    $table->string('username', 100)->nullable();
                    $table->string('spesialisasi', 50)->nullable()->default('SD');
                    $table->string('jenjang_modul', 100)->nullable();
                    $table->string('penempatan', 150)->nullable();
                    $table->string('tautan_meeting', 255)->nullable();
                    $table->string('max_kelas_minggu', 100)->nullable();
                    $table->string('preferensi_mengajar', 150)->nullable();
                    $table->string('status', 50)->default('Aktif');
                    $table->dateTime('dibuat_pada')->useCurrent();
                });
            } else {
                // Pastikan kolom-kolom pendukung tersedia jika tabel sudah ada dari migrasi
                $columns = [
                    'kode_tutor' => fn(Blueprint $table) => $table->string('kode_tutor')->nullable(),
                    'nama_gelar' => fn(Blueprint $table) => $table->string('nama_gelar', 150)->nullable(),
                    'whatsapp' => fn(Blueprint $table) => $table->string('whatsapp', 50)->nullable(),
                    'email' => fn(Blueprint $table) => $table->string('email', 150)->nullable(),
                    'username' => fn(Blueprint $table) => $table->string('username', 100)->nullable(),
                    'jenjang_modul' => fn(Blueprint $table) => $table->string('jenjang_modul', 100)->nullable(),
                    'penempatan' => fn(Blueprint $table) => $table->string('penempatan', 150)->nullable(),
                    'tautan_meeting' => fn(Blueprint $table) => $table->string('tautan_meeting', 255)->nullable(),
                    'max_kelas_minggu' => fn(Blueprint $table) => $table->string('max_kelas_minggu', 100)->nullable(),
                    'preferensi_mengajar' => fn(Blueprint $table) => $table->string('preferensi_mengajar', 150)->nullable(),
                    'status' => fn(Blueprint $table) => $table->string('status', 50)->default('Aktif'),
                ];
                foreach ($columns as $col => $fn) {
                    if (!Schema::hasColumn('tutor', $col)) {
                        try {
                            Schema::table('tutor', $fn);
                        } catch (\Throwable $e) {}
                    }
                }
            }

            // Seed data awal Tutor jika belum ada data Budi, Dina, Rizky
            try {
                // 1. TTR-001 (Budi Santoso) - update tutor 1 yang ada atau buat baru
                // 1. TTR-001 (Budi Santoso) - buat atau isi jika belum ada
                if (!Tutor::where('kode_tutor', 'TTR-001')->orWhere('nama_lengkap', 'like', '%Budi Santoso%')->exists()) {
                    $tutor1 = Tutor::find(1);
                    if ($tutor1) {
                        $tutor1->update([
                            'kode_tutor' => 'TTR-001',
                            'nama_lengkap' => 'Budi Santoso, S.T.',
                            'nama_gelar' => 'Budi Santoso, S.T.',
                            'nama_panggilan' => 'Kak Budi',
                            'nomor_whatsapp' => '0812-3456-7890',
                            'whatsapp' => '0812-3456-7890',
                            'email' => 'budi.santoso@racer.id',
                            'username' => '@budi.santoso',
                            'spesialisasi' => 'SD',
                            'jenjang_modul' => 'Level 1: Building (TK/SD)',
                            'penempatan' => 'Lab A â€¢ Jakarta Pusat',
                            'tautan_meeting' => 'https://meet.google.com/rcr-budi',
                            'max_kelas_minggu' => '10 Sesi Kelas / Minggu',
                            'preferensi_mengajar' => 'Pagi + Siang Hari',
                            'status' => 'Aktif',
                        ]);
                    } else {
                    $idPenggunaBudi = null;
                    if (Schema::hasTable('pengguna')) {
                        $idPenggunaBudi = DB::table('pengguna')->where('username', 'tutor.budi')->value('id_pengguna');
                        if (!$idPenggunaBudi) {
                            $idPenggunaBudi = DB::table('pengguna')->insertGetId([
                                'username' => 'tutor.budi',
                                'password_hash' => Hash::make('RacerTutor2026!'),
                                'role' => 'Tutor',
                                'status_aktif' => 1,
                                'jumlah_gagal_login' => 0,
                                'dibuat_pada' => now(),
                            ]);
                        }
                    }

                    Tutor::create([
                        'id_pengguna' => $idPenggunaBudi,
                        'kode_tutor' => 'TTR-001',
                        'nama_lengkap' => 'Budi Santoso, S.T.',
                        'nama_gelar' => 'Budi Santoso, S.T.',
                        'nama_panggilan' => 'Kak Budi',
                        'nomor_whatsapp' => '0812-3456-7890',
                        'whatsapp' => '0812-3456-7890',
                        'email' => 'budi.santoso@racer.id',
                        'username' => '@budi.santoso',
                        'spesialisasi' => 'SD',
                        'jenjang_modul' => 'Level 1: Building (TK/SD)',
                        'penempatan' => 'Lab A â€¢ Jakarta Pusat',
                        'tautan_meeting' => 'https://meet.google.com/rcr-budi',
                        'max_kelas_minggu' => '10 Sesi Kelas / Minggu',
                        'preferensi_mengajar' => 'Pagi + Siang Hari',
                        'status' => 'Aktif',
                        'dibuat_pada' => now(),
                    ]);
                }
                }

                // 2. TTR-002 (Dina Pratiwi)
                if (!Tutor::where('kode_tutor', 'TTR-002')->orWhere('nama_lengkap', 'like', '%Dina Pratiwi%')->exists()) {
                    $idPenggunaDina = null;
                    if (Schema::hasTable('pengguna')) {
                        $idPenggunaDina = DB::table('pengguna')->where('username', 'tutor.dina')->value('id_pengguna');
                        if (!$idPenggunaDina) {
                            $idPenggunaDina = DB::table('pengguna')->insertGetId([
                                'username' => 'tutor.dina',
                                'password_hash' => Hash::make('RacerTutor2026!'),
                                'role' => 'Tutor',
                                'status_aktif' => 1,
                                'jumlah_gagal_login' => 0,
                                'dibuat_pada' => now(),
                            ]);
                        }
                    }

                    Tutor::create([
                        'id_pengguna' => $idPenggunaDina,
                        'kode_tutor' => 'TTR-002',
                        'nama_lengkap' => 'Dina Pratiwi, S.Kom.',
                        'nama_gelar' => 'Dina Pratiwi, S.Kom.',
                        'nama_panggilan' => 'Kak Dina',
                        'nomor_whatsapp' => '0813-9876-5432',
                        'whatsapp' => '0813-9876-5432',
                        'email' => 'dina.pratiwi@racer.id',
                        'username' => '@dina.pratiwi',
                        'spesialisasi' => 'SD',
                        'jenjang_modul' => 'Level 2: Sensor (SD/SMP)',
                        'penempatan' => 'Daring â€¢ Google Meet',
                        'tautan_meeting' => 'https://meet.google.com/rcr-dina',
                        'max_kelas_minggu' => '8 Sesi Kelas / Minggu',
                        'preferensi_mengajar' => 'Sore Hari (Daring)',
                        'status' => 'Aktif',
                        'dibuat_pada' => now(),
                    ]);
                }

                // 3. TTR-003 (Rizky Pratama)
                if (!Tutor::where('kode_tutor', 'TTR-003')->orWhere('nama_lengkap', 'like', '%Rizky Pratama%')->exists()) {
                    $idPenggunaRizky = null;
                    if (Schema::hasTable('pengguna')) {
                        $idPenggunaRizky = DB::table('pengguna')->where('username', 'tutor.rizky')->value('id_pengguna');
                        if (!$idPenggunaRizky) {
                            $idPenggunaRizky = DB::table('pengguna')->insertGetId([
                                'username' => 'tutor.rizky',
                                'password_hash' => Hash::make('RacerTutor2026!'),
                                'role' => 'Tutor',
                                'status_aktif' => 1,
                                'jumlah_gagal_login' => 0,
                                'dibuat_pada' => now(),
                            ]);
                        }
                    }

                    Tutor::create([
                        'id_pengguna' => $idPenggunaRizky,
                        'kode_tutor' => 'TTR-003',
                        'nama_lengkap' => 'Rizky Pratama, M.T.',
                        'nama_gelar' => 'Rizky Pratama, M.T.',
                        'nama_panggilan' => 'Kak Rizky',
                        'nomor_whatsapp' => '0819-2233-4455',
                        'whatsapp' => '0819-2233-4455',
                        'email' => 'rizky.pratama@racer.id',
                        'username' => '@rizky.pratama',
                        'spesialisasi' => 'SD',
                        'jenjang_modul' => 'Level 3: Controller (SMP/SMA)',
                        'penempatan' => 'Lab B â€¢ Jakarta Pusat',
                        'tautan_meeting' => 'https://meet.google.com/rcr-rizky',
                        'max_kelas_minggu' => '12 Sesi Kelas / Minggu',
                        'preferensi_mengajar' => 'Akhir Pekan + Sore Hari',
                        'status' => 'Aktif',
                        'dibuat_pada' => now(),
                    ]);
                }
            } catch (\Throwable $e) {
                // Abaikan jika terjadi kendala database
            }
        } catch (\Throwable $e) {
            // Lanjut jika terjadi kendala sementara
        }
    }
}