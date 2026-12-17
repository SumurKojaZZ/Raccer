<?php

namespace App\Http\Controllers\Concerns\Auth;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

trait SeedsSampleAuthAccounts
{
    /**
     * Memastikan akun contoh Siswa Aktif dan Siswa Non-Aktif / Alumni tersedia untuk kemudahan pengujian B-56.
     */
    protected function ensureSampleSiswaExist(): void
    {
        try {
            if (!Schema::hasTable('pengguna') || !Schema::hasTable('siswa')) {
                return;
            }

            $idKeluarga = 1;

            // 1. Sample Siswa Aktif: kenzo.robot (PIN: 123456)
            $siswaAktif = DB::table('pengguna')->where('username', 'kenzo.robot')->first();
            if (!$siswaAktif) {
                $idPenggunaAktif = DB::table('pengguna')->insertGetId([
                    'username' => 'kenzo.robot',
                    'password_hash' => Hash::make('123456'),
                    'role' => 'Siswa',
                    'status_aktif' => 1,
                    'jumlah_gagal_login' => 0,
                    'dibuat_pada' => now(),
                ]);

                DB::table('siswa')->insert([
                    'id_keluarga' => $idKeluarga,
                    'id_pengguna' => $idPenggunaAktif,
                    'nisn' => '0012345678',
                    'nama_lengkap' => 'Kenzo Pratama',
                    'nama_panggilan' => 'Kenzo',
                    'jenjang' => 'SD',
                    'kelas' => '3',
                    'tanggal_lahir' => '2016-04-12',
                    'status_siswa' => 'Aktif',
                    'pin_hash' => Hash::make('123456'),
                    'nama' => 'Kenzo Pratama',
                    'nama_wali' => 'Wali: Ibu Ratna',
                    'program' => 'Junior Robotics',
                    'jenis_paket' => 'Semester',
                    'paket_belajar' => 'Junior Robotics · Semester (12 Sesi)',
                    'total_sesi' => 12,
                    'sesi_terpakai' => 3,
                    'status_paket' => 'Aktif',
                    'status_pembayaran' => 'Lunas',
                    'dibuat_pada' => now(),
                ]);
            }

            // Pastikan akun contoh kenzo.robot punya minimal 1 jadwal terdaftar agar tombol "Aku Hadir!" (B-57) tampil
            if (Schema::hasTable('jadwal') && Schema::hasTable('peserta_jadwal')) {
                $idPenggunaKenzo = DB::table('pengguna')->where('username', 'kenzo.robot')->value('id_pengguna');
                $kenzo = $idPenggunaKenzo ? DB::table('siswa')->where('id_pengguna', $idPenggunaKenzo)->first() : null;
                if ($kenzo && !DB::table('peserta_jadwal')->where('id_siswa', $kenzo->id_siswa)->exists()) {
                    $jadwalId = DB::table('jadwal')->insertGetId([
                        'program' => 'Junior Robotics',
                        'kelas' => 'Junior Robotics · Sesi Praktik Sensor',
                        'lokasi' => 'Robotics Hub Lab A',
                        'tutor' => 'Kak Dimas',
                        'tutor_pengampu' => 'Kak Dimas',
                        'tanggal' => now()->toDateString(),
                        'jam_mulai' => '09:00',
                        'jam_selesai' => '10:30',
                        'waktu_mulai' => '09:00',
                        'waktu_selesai' => '10:30',
                        'moda' => 'Online',
                        'link_kelas' => 'https://meet.google.com/racer-junior-robotics',
                        'status' => 'Terjadwal',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('peserta_jadwal')->insert([
                        'id_jadwal' => $jadwalId,
                        'id_siswa' => $kenzo->id_siswa,
                        'status_kehadiran' => 'Terdaftar',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // 2. Sample Siswa Non-Aktif / Alumni: budi.alumni (PIN: 654321)
            $siswaAlumni = DB::table('pengguna')->where('username', 'budi.alumni')->first();
            if (!$siswaAlumni) {
                $idPenggunaAlumni = DB::table('pengguna')->insertGetId([
                    'username' => 'budi.alumni',
                    'password_hash' => Hash::make('654321'),
                    'role' => 'Siswa',
                    'status_aktif' => 1,
                    'jumlah_gagal_login' => 0,
                    'dibuat_pada' => now(),
                ]);

                DB::table('siswa')->insert([
                    'id_keluarga' => $idKeluarga,
                    'id_pengguna' => $idPenggunaAlumni,
                    'nisn' => '0098765432',
                    'nama_lengkap' => 'Budi Alumni Wijaya',
                    'nama_panggilan' => 'Budi',
                    'jenjang' => 'SD',
                    'kelas' => '6',
                    'tanggal_lahir' => '2013-08-20',
                    'status_siswa' => 'Non_Aktif_Alumni',
                    'pin_hash' => Hash::make('654321'),
                    'nama' => 'Budi Alumni Wijaya',
                    'nama_wali' => 'Wali: Bpk. Arif Wibowo',
                    'program' => 'Robotic Scratch',
                    'jenis_paket' => 'Semester',
                    'paket_belajar' => 'Robotic Scratch Â· Semester (12 Sesi)',
                    'total_sesi' => 12,
                    'sesi_terpakai' => 12,
                    'status_paket' => 'Selesai',
                    'status_pembayaran' => 'Lunas',
                    'dibuat_pada' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            // Abaikan jika terjadi race condition
        }
    }

    /**
     * Memastikan akun contoh Primary Parent dan Secondary Parent tersedia untuk kemudahan pengujian login.
     */
    protected function ensureSampleParentsExist(): void
    {
        try {
            if (!Schema::hasTable('pengguna') || !Schema::hasTable('orang_tua')) {
                return;
            }

            // 1. Pastikan Akun Keluarga ID 1 ada
            $idKeluarga = 1;
            if (Schema::hasTable('akun_keluarga')) {
                $famExists = DB::table('akun_keluarga')->where('id_keluarga', $idKeluarga)->exists();
                if (!$famExists) {
                    DB::table('akun_keluarga')->insert([
                        'id_keluarga' => 1,
                        'nama_keluarga' => 'Keluarga Ratna & Arif',
                        'alamat_domisili' => 'Jl. Menteng Raya No. 12',
                        'kelurahan' => 'Menteng',
                        'kecamatan' => 'Menteng',
                        'kota_kabupaten' => 'Jakarta Pusat',
                        'dibuat_pada' => now(),
                    ]);
                }
            }

            // 2. Sample Primary Parent: ibu.ratna (081234567890)
            $primaryOrtu = DB::table('orang_tua')->where('id_keluarga', $idKeluarga)->where('jenis_wali', 'Primary_Parent')->first();
            if (!$primaryOrtu) {
                $idPenggunaPrimary = DB::table('pengguna')->where('username', 'ibu.ratna')->value('id_pengguna');
                if (!$idPenggunaPrimary) {
                    $idPenggunaPrimary = DB::table('pengguna')->insertGetId([
                        'username' => 'ibu.ratna',
                        'password_hash' => Hash::make('RacerWali2026!'),
                        'role' => 'Orang_Tua',
                        'status_aktif' => 1,
                        'jumlah_gagal_login' => 0,
                        'dibuat_pada' => now(),
                    ]);
                }
                DB::table('orang_tua')->insert([
                    'id_keluarga' => $idKeluarga,
                    'id_pengguna' => $idPenggunaPrimary,
                    'jenis_wali' => 'Primary_Parent',
                    'nama_lengkap' => 'Ibu Ratna',
                    'hubungan' => 'Ibu',
                    'nomor_whatsapp' => '081234567890',
                ]);
            }

            // 3. Sample Secondary Parent: ayah.arif (081399998888)
            $secondaryOrtu = DB::table('orang_tua')->where('id_keluarga', $idKeluarga)->where('jenis_wali', 'Secondary_Parent')->first();
            if (!$secondaryOrtu) {
                $idPenggunaSec = DB::table('pengguna')->where('username', 'ayah.arif')->value('id_pengguna');
                if (!$idPenggunaSec) {
                    $idPenggunaSec = DB::table('pengguna')->insertGetId([
                        'username' => 'ayah.arif',
                        'password_hash' => Hash::make('RacerWali2026!'),
                        'role' => 'Orang_Tua',
                        'status_aktif' => 1,
                        'jumlah_gagal_login' => 0,
                        'dibuat_pada' => now(),
                    ]);
                }
                DB::table('orang_tua')->insert([
                    'id_keluarga' => $idKeluarga,
                    'id_pengguna' => $idPenggunaSec,
                    'jenis_wali' => 'Secondary_Parent',
                    'nama_lengkap' => 'Bpk. Arif Wibowo',
                    'hubungan' => 'Ayah',
                    'nomor_whatsapp' => '081399998888',
                ]);
            }
        } catch (\Throwable $e) {
            // Abaikan jika terjadi race condition
        }
    }

    /**
     * Kunci identifikasi unik untuk pembatasan rate limiter (kombinasi username & alamat IP).
     */
}