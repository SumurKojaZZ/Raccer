<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    Artisan::call('migrate');
});

/**
 * Helper untuk membuat keluarga dan akun orang tua
 */
function buatKeluargaDanOrtu($idKeluarga, $namaKeluarga, $usernameOrtu, $namaOrtu) {
    DB::table('akun_keluarga')->insert([
        'id_keluarga' => $idKeluarga,
        'nama_keluarga' => $namaKeluarga,
        'alamat_domisili' => 'Jl. Pengujian No. ' . $idKeluarga,
        'kelurahan' => 'Gambir',
        'kecamatan' => 'Gambir',
        'kota_kabupaten' => 'Jakarta Pusat',
        'dibuat_pada' => now(),
    ]);

    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => $usernameOrtu,
        'password_hash' => Hash::make('RacerWali2026!'),
        'role' => 'Orang_Tua',
        'status_aktif' => true,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    DB::table('orang_tua')->insert([
        'id_keluarga' => $idKeluarga,
        'id_pengguna' => $idPengguna,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => $namaOrtu,
        'hubungan' => 'Ayah',
        'nomor_whatsapp' => '08123456789' . $idKeluarga,
    ]);

    $user = User::factory()->make([
        'id' => $idPengguna,
        'name' => $namaOrtu,
        'username' => $usernameOrtu,
        'role' => 'Orang_Tua',
    ]);

    return ['user' => $user, 'id_pengguna' => $idPengguna, 'id_keluarga' => $idKeluarga];
}

/**
 * Helper untuk membuat siswa lengkap dengan akun pengguna
 */
function buatSiswaTest($idKeluarga, $namaLengkap, $namaPanggilan, $jenjang, $kelas = '1', $status = 'Aktif') {
    $username = strtolower(str_replace(' ', '.', $namaLengkap)) . '.' . rand(100, 9999);
    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => $username,
        'password_hash' => Hash::make('123456'),
        'role' => 'Siswa',
        'status_aktif' => true,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    return DB::table('siswa')->insertGetId([
        'id_keluarga' => $idKeluarga,
        'id_pengguna' => $idPengguna,
        'nama_lengkap' => $namaLengkap,
        'nama_panggilan' => $namaPanggilan,
        'jenjang' => $jenjang,
        'kelas' => $kelas,
        'tanggal_lahir' => '2017-05-15',
        'status_siswa' => $status,
        'total_sesi' => 12,
        'sesi_terpakai' => 2,
        'status_pembayaran' => 'Lunas',
        'dibuat_pada' => now(),
    ]);
}

test('B-42 AC-1: saat masuk ke beranda orang tua, sistem menampilkan profil anak pertama secara default', function () {
    $keluargaA = buatKeluargaDanOrtu(101, 'Keluarga Budi Multi', 'wali.budimulti', 'Budi Santoso Multi');

    // Buat 2 anak di keluarga A
    buatSiswaTest(101, 'Andi Santoso Pertama', 'Andi', 'SD', '3', 'Aktif');
    buatSiswaTest(101, 'Kenzo Pratama Kedua', 'Kenzo', 'TK', 'TK-B', 'Aktif');

    // Akses beranda orang tua tanpa parameter anak_id
    $response = $this->actingAs($keluargaA['user'])->get('/orang-tua');

    $response->assertStatus(200);
    // Verifikasi profil anak pertama tampil (nama lengkap, panggilan, jenjang TK/SD, status keaktifan)
    $response->assertSee('Andi Santoso Pertama');
    $response->assertSee('Panggilan: Andi');
    $response->assertSee('Jenjang: SD');
    $response->assertSee('Status: Aktif');
});

test('B-42 AC-2: jika keluarga memiliki lebih dari satu anak, tersedia komponen pemilih (child switcher)', function () {
    $keluargaB = buatKeluargaDanOrtu(102, 'Keluarga Hasan Multi', 'wali.hasan', 'Hasan Basri');

    buatSiswaTest(102, 'Putra Hasan', 'Putra', 'SD', '4', 'Aktif');
    buatSiswaTest(102, 'Putri Hasan', 'Putri', 'TK', 'TK-A', 'Aktif');

    $response = $this->actingAs($keluargaB['user'])->get('/orang-tua');

    $response->assertStatus(200);
    // Verifikasi ada child switcher container dan tombol tab anak
    $response->assertSee('id="childSwitcherContainer"', false);
    $response->assertSee('id="childSwitcher"', false);
    $response->assertSee('Putra');
    $response->assertSee('Putri');
    $response->assertSee('child-tab-btn');
});

test('B-42 AC-2: jika keluarga hanya memiliki 1 anak, child switcher tidak ditampilkan', function () {
    $keluargaTunggal = buatKeluargaDanOrtu(103, 'Keluarga Tunggal', 'wali.tunggal', 'Wali Tunggal');

    buatSiswaTest(103, 'Anak Tunggal Pratama', 'Pratama', 'SD', '1', 'Aktif');

    $response = $this->actingAs($keluargaTunggal['user'])->get('/orang-tua');

    $response->assertStatus(200);
    $response->assertSee('Anak Tunggal Pratama');
    // Child switcher container tidak ditampilkan jika hanya ada 1 anak
    $response->assertDontSee('id="childSwitcherContainer"', false);
});

test('B-42 AC-3: server memvalidasi kepemilikan dan menolak akses ID anak keluarga lain dengan HTTP 403', function () {
    $keluarga1 = buatKeluargaDanOrtu(104, 'Keluarga Satu', 'wali.satu', 'Wali Satu');
    $keluarga2 = buatKeluargaDanOrtu(105, 'Keluarga Dua', 'wali.dua', 'Wali Dua');

    $anakKeluarga2 = buatSiswaTest(105, 'Anak Korban IDOR', 'Korban', 'SD', '2', 'Aktif');

    // Wali Satu mencoba mengakses data anak milik Keluarga Dua via ?anak_id
    $response = $this->actingAs($keluarga1['user'])->get('/orang-tua?anak_id=' . $anakKeluarga2);

    // Harus ditolak dengan status HTTP 403 Forbidden
    $response->assertStatus(403);
});

test('B-42 AC-3: akses endpoint API anak keluarga lain ditolak dengan HTTP 403', function () {
    $keluarga1 = buatKeluargaDanOrtu(106, 'Keluarga A', 'wali.a', 'Wali A');
    $keluarga2 = buatKeluargaDanOrtu(107, 'Keluarga B', 'wali.b', 'Wali B');

    $anakKeluargaB = buatSiswaTest(107, 'Anak Keluarga B', 'Bibi', 'TK', 'TK-A', 'Aktif');

    $response = $this->actingAs($keluarga1['user'])->getJson('/orang-tua/anak/' . $anakKeluargaB);

    $response->assertStatus(403);
    $response->assertJson([
        'success' => false,
        'message' => 'Akses ditolak. Anda tidak memiliki izin untuk melihat profil anak dari keluarga lain.',
    ]);
});

test('B-42 AC-1 & AC-3: akses anak milik sendiri via API berhasil dengan HTTP 200', function () {
    $keluarga = buatKeluargaDanOrtu(108, 'Keluarga C', 'wali.c', 'Wali C');

    $anakSendiri = buatSiswaTest(108, 'Anak Sendiri C', 'Cici', 'SD', '5', 'Aktif');

    $response = $this->actingAs($keluarga['user'])->getJson('/orang-tua/anak/' . $anakSendiri);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'data' => [
            'id_siswa' => $anakSendiri,
            'nama_lengkap' => 'Anak Sendiri C',
            'nama_panggilan' => 'Cici',
        ],
    ]);
});

test('B-42: akses ke ID anak yang tidak ada menghasilkan HTTP 404', function () {
    $keluarga = buatKeluargaDanOrtu(109, 'Keluarga D', 'wali.d', 'Wali D');

    $response = $this->actingAs($keluarga['user'])->get('/orang-tua?anak_id=999999');
    $response->assertStatus(404);

    $apiResponse = $this->actingAs($keluarga['user'])->getJson('/orang-tua/anak/999999');
    $apiResponse->assertStatus(404);
});
