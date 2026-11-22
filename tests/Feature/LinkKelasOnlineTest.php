<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Artisan::call('migrate');
});

/**
 * Helper untuk membuat Tutor lengkap dengan User dan record tutor
 */
function buatTutorTest($username, $namaLengkap, $namaPanggilan) {
    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => $username,
        'password_hash' => Hash::make('password123'),
        'role' => 'Tutor',
        'status_aktif' => true,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $idTutor = DB::table('tutor')->insertGetId([
        'id_pengguna' => $idPengguna,
        'nama_lengkap' => $namaLengkap,
        'nama_panggilan' => $namaPanggilan,
        'nomor_whatsapp' => '0812' . rand(10000000, 99999999),
        'spesialisasi' => 'SD',
        'dibuat_pada' => now(),
    ]);

    $user = User::factory()->make([
        'id' => $idPengguna,
        'name' => $namaLengkap,
        'username' => $username,
        'role' => 'Tutor',
    ]);

    return [
        'user' => $user,
        'id_pengguna' => $idPengguna,
        'id_tutor' => $idTutor,
        'nama_lengkap' => $namaLengkap,
        'nama_panggilan' => $namaPanggilan,
    ];
}

/**
 * Helper untuk membuat Admin
 */
function buatAdminTest() {
    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => 'admin_' . rand(100, 999),
        'password_hash' => Hash::make('admin123'),
        'role' => 'Admin',
        'status_aktif' => true,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    return User::factory()->make([
        'id' => $idPengguna,
        'name' => 'Admin Operasional',
        'username' => 'admin_test',
        'role' => 'Admin',
    ]);
}

test('B-29 AC-1: Tutor pengampu dapat memasukkan dan memperbarui URL ruang rapat pada kelas Online', function () {
    $tutor = buatTutorTest('tutor.arta', 'Arta Maruf', 'Kak Arta');

    // Buat jadwal kelas bermoda Online diampu oleh Kak Arta
    $jadwal = Jadwal::create([
        'program' => 'Python for Kids',
        'kelas' => 'Python Online Explorer',
        'lokasi' => 'Google Meet',
        'tutor' => 'Kak Arta',
        'tutor_pengampu' => 'Kak Arta',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:30',
        'moda' => 'Online',
        'status' => 'Terjadwal',
    ]);

    // 1. Masukkan URL ruang rapat Google Meet
    $urlMeet = 'https://meet.google.com/abc-defg-hij';
    $response = $this->actingAs($tutor['user'])->postJson("/api/tutor/jadwal/{$jadwal->id}/link", [
        'link_kelas' => $urlMeet,
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
        'data' => [
            'id' => $jadwal->id,
            'link_kelas' => $urlMeet,
            'moda' => 'Online',
        ],
    ]);

    $jadwal->refresh();
    expect($jadwal->link_kelas)->toBe($urlMeet);

    // 2. Perbarui dengan URL Zoom
    $urlZoom = 'https://us05web.zoom.us/j/1234567890?pwd=secretpassword';
    $responseUpdate = $this->actingAs($tutor['user'])->putJson("/api/tutor/jadwal/{$jadwal->id}/link", [
        'link_kelas' => $urlZoom,
    ]);

    $responseUpdate->assertStatus(200);
    $jadwal->refresh();
    expect($jadwal->link_kelas)->toBe($urlZoom);
});

test('B-29 AC-1: Admin juga dapat memasukkan dan memperbarui tautan kelas online', function () {
    $admin = buatAdminTest();
    buatTutorTest('tutor.dina', 'Dina Pratiwi', 'Kak Dina');

    $jadwal = Jadwal::create([
        'program' => 'Robotics Online',
        'kelas' => 'Junior Robotics Online',
        'lokasi' => 'Zoom',
        'tutor' => 'Kak Dina',
        'tutor_pengampu' => 'Kak Dina',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '13:00',
        'jam_selesai' => '14:30',
        'moda' => 'Online',
        'status' => 'Terjadwal',
    ]);

    $url = 'https://zoom.us/j/987654321';
    $response = $this->actingAs($admin)->postJson("/api/jadwal/{$jadwal->id}/link", [
        'link_kelas' => $url,
    ]);

    $response->assertStatus(200);
    $jadwal->refresh();
    expect($jadwal->link_kelas)->toBe($url);
});

test('B-29 AC-2: Sistem menolak jika tautan bukan URL sah atau tidak berprotokol https://', function () {
    $tutor = buatTutorTest('tutor.budi', 'Budi Santoso', 'Kak Budi');

    $jadwal = Jadwal::create([
        'program' => 'Scratch Coding',
        'kelas' => 'Scratch Online',
        'lokasi' => 'Online',
        'tutor' => 'Kak Budi',
        'tutor_pengampu' => 'Kak Budi',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:00',
        'moda' => 'Online',
        'status' => 'Terjadwal',
    ]);

    // Test 1: String acak bukan URL
    $res1 = $this->actingAs($tutor['user'])->postJson("/api/tutor/jadwal/{$jadwal->id}/link", [
        'link_kelas' => 'ini-bukan-url-rapat',
    ]);
    $res1->assertStatus(422);
    $res1->assertJsonValidationErrors(['link_kelas']);

    // Test 2: URL tidak menggunakan https:// (hanya http://)
    $res2 = $this->actingAs($tutor['user'])->postJson("/api/tutor/jadwal/{$jadwal->id}/link", [
        'link_kelas' => 'http://insecure-meet.example.com/room',
    ]);
    $res2->assertStatus(422);

    // Test 3: Protokol lain (ftp://, javascript:)
    $res3 = $this->actingAs($tutor['user'])->postJson("/api/tutor/jadwal/{$jadwal->id}/link", [
        'link_kelas' => 'ftp://files.example.com/meeting',
    ]);
    $res3->assertStatus(422);
});

test('B-29 AC-2: Percobaan mengisi link pada kelas bermoda Offline ditolak dengan HTTP 422', function () {
    $tutor = buatTutorTest('tutor.reza', 'Reza Kurnia', 'Kak Reza');

    // Jadwal kelas bermoda Offline (Tatap Muka di Lab)
    $jadwalOffline = Jadwal::create([
        'program' => 'Arduino Explorer',
        'kelas' => 'Arduino Lab STEM',
        'lokasi' => 'Lab Maker 1',
        'tutor' => 'Kak Reza',
        'tutor_pengampu' => 'Kak Reza',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '14:00',
        'jam_selesai' => '15:30',
        'moda' => 'Offline', // MODA OFFLINE
        'status' => 'Terjadwal',
    ]);

    // Tutor mencoba menautkan link online pada kelas offline
    $response = $this->actingAs($tutor['user'])->postJson("/api/tutor/jadwal/{$jadwalOffline->id}/link", [
        'link_kelas' => 'https://meet.google.com/xyz-offl-ine',
    ]);

    // Harus ditolak dengan status HTTP 422
    $response->assertStatus(422);
    $response->assertJson([
        'success' => false,
    ]);
    $response->assertJsonValidationErrors(['link_kelas']);

    // Pastikan link tidak tersimpan
    $jadwalOffline->refresh();
    expect($jadwalOffline->link_kelas)->toBeNull();
});

test('B-29 AC-3: Tutor ditolak oleh server (HTTP 403) jika mencoba mengubah tautan pada jadwal milik Tutor lain', function () {
    $tutor1 = buatTutorTest('tutor.pengampu', 'Kak Tutor Asli', 'Kak Asli');
    $tutor2 = buatTutorTest('tutor.hacker', 'Kak Tutor Lain', 'Kak Lain');

    // Jadwal dimiliki oleh Kak Asli
    $jadwal = Jadwal::create([
        'program' => 'AI Builder',
        'kelas' => 'AI Online Explorers',
        'lokasi' => 'Online Meet',
        'tutor' => 'Kak Asli',
        'tutor_pengampu' => 'Kak Asli',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '16:00',
        'jam_selesai' => '17:30',
        'moda' => 'Online',
        'status' => 'Terjadwal',
    ]);

    // Tutor Lain (tutor2) mencoba mengubah link kelas milik Kak Asli (tutor1)
    $response = $this->actingAs($tutor2['user'])->postJson("/api/tutor/jadwal/{$jadwal->id}/link", [
        'link_kelas' => 'https://meet.google.com/malicious-link',
    ]);

    // Wajib ditolak dengan HTTP 403 Forbidden
    $response->assertStatus(403);
    $response->assertJson([
        'success' => false,
        'message' => 'Unauthorized. Akses ditolak (HTTP 403). Anda tidak memiliki izin untuk mengubah tautan kelas online pada jadwal milik Tutor lain.',
    ]);

    // Nilai link di basis data tidak boleh berubah
    $jadwal->refresh();
    expect($jadwal->link_kelas)->toBeNull();
});

test('B-29: Mengubah link pada jadwal yang tidak ditemukan menghasilkan HTTP 404', function () {
    $tutor = buatTutorTest('tutor.fajar', 'Fajar Pratama', 'Kak Fajar');

    $response = $this->actingAs($tutor['user'])->postJson("/api/tutor/jadwal/999999/link", [
        'link_kelas' => 'https://meet.google.com/test-room',
    ]);

    $response->assertStatus(404);
});
