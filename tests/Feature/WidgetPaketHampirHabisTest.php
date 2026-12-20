<?php

use App\Http\Controllers\AdminController;
use App\Models\AkunKeluarga;
use App\Models\Jadwal;
use App\Models\OrangTua;
use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new AdminController())->ensureTablesExist();
});

function buatAdminWidgetTest(): User
{
    return User::factory()->make([
        'id' => 1,
        'name' => 'Admin Operasional',
        'username' => 'admin_raccer',
        'email' => 'admin@raccer.id',
        'role' => 'Admin',
    ]);
}

function buatSiswaDanPaketWidget(
    string $namaSiswa,
    int $totalSesi,
    int $sesiTerpakai,
    string $statusPaket = 'Aktif',
    string $namaWali = 'Ibu Wali',
    string $noWa = '081234567890'
): array {
    $keluarga = AkunKeluarga::create([
        'nama_keluarga' => 'Keluarga ' . $namaSiswa,
        'alamat_domisili' => 'Jl. Cempaka Putih No. 10',
        'dibuat_pada' => now(),
    ]);

    $idPenggunaWali = DB::table('pengguna')->insertGetId([
        'username' => 'wali.' . uniqid(),
        'password_hash' => Hash::make('RacerWali2026!'),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    OrangTua::create([
        'id_keluarga' => $keluarga->id_keluarga,
        'id_pengguna' => $idPenggunaWali,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => $namaWali,
        'hubungan' => 'Ibu',
        'nomor_whatsapp' => $noWa,
    ]);

    $idPenggunaSiswa = DB::table('pengguna')->insertGetId([
        'username' => 'siswa.' . uniqid(),
        'password_hash' => Hash::make('123456'),
        'role' => 'Siswa',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $siswa = Siswa::create([
        'id_keluarga' => $keluarga->id_keluarga,
        'id_pengguna' => $idPenggunaSiswa,
        'nama_lengkap' => $namaSiswa,
        'nama_panggilan' => explode(' ', $namaSiswa)[0],
        'jenjang' => 'SD',
        'kelas' => '4',
        'status_siswa' => 'Aktif',
        'program' => 'Junior Robotics',
        'jenis_paket' => $totalSesi >= 12 ? 'Semester' : 'Bulanan',
        'paket_belajar' => 'Junior Robotics · ' . ($totalSesi >= 12 ? 'Semester' : 'Bulanan'),
        'total_sesi' => $totalSesi,
        'sesi_terpakai' => $sesiTerpakai,
        'status_paket' => $statusPaket,
        'status_pembayaran' => 'Lunas',
    ]);

    $paket = PaketSiswa::create([
        'id_siswa' => $siswa->id_siswa,
        'program' => 'Junior Robotics',
        'jenis_paket' => $totalSesi >= 12 ? 'Semester' : 'Bulanan',
        'paket_belajar' => 'Junior Robotics · ' . ($totalSesi >= 12 ? 'Semester' : 'Bulanan'),
        'total_sesi' => $totalSesi,
        'sesi_terpakai' => $sesiTerpakai,
        'status_paket' => $statusPaket,
        'status_pembayaran' => 'Lunas',
        'tanggal_aktivasi' => now(),
    ]);

    return compact('keluarga', 'siswa', 'paket');
}

test('B-21 Utama: Widget dashboard dan API menampilkan paket aktif dengan sisa <= 2 sesi beserta tautan WA wali', function () {
    $admin = buatAdminWidgetTest();

    buatSiswaDanPaketWidget('Raka Kritis', 4, 3, 'Aktif', 'Ibu Raka', '081200001111'); // sisa 1
    buatSiswaDanPaketWidget('Nadia Menipis', 12, 10, 'Aktif', 'Ibu Nadia', '081300002222'); // sisa 2
    buatSiswaDanPaketWidget('Dito Aman', 4, 1, 'Aktif', 'Ibu Dito', '081400003333'); // sisa 3 (tidak masuk)
    buatSiswaDanPaketWidget('Bima Selesai', 4, 4, 'Selesai', 'Ibu Bima', '081500004444'); // sisa 0 Selesai (tidak masuk)

    $webResponse = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->get('/admin');

    $webResponse->assertStatus(200);
    $webResponse->assertSee('id="widgetPaketHampirHabis"', false);
    $webResponse->assertSee('Peringatan Kuota Hampir Habis');
    $webResponse->assertSee('Raka Kritis');
    $webResponse->assertSee('Sisa 1 sesi');
    $webResponse->assertSee('Nadia Menipis');
    $webResponse->assertSee('Sisa 2 sesi');
    $webResponse->assertSee('https://wa.me/6281200001111', false);

    $apiResponse = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->getJson('/api/admin/paket-hampir-habis');

    $apiResponse->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 2)
        ->assertJsonPath('data.0.nama_siswa', 'Raka Kritis')
        ->assertJsonPath('data.0.sisa_sesi', 1)
        ->assertJsonPath('data.1.nama_siswa', 'Nadia Menipis')
        ->assertJsonPath('data.1.sisa_sesi', 2);
});

test('B-21 Skenario Kosong: Widget menampilkan pesan aman saat seluruh paket aktif memiliki sisa > 2 sesi', function () {
    $admin = buatAdminWidgetTest();
    buatSiswaDanPaketWidget('Sari Aman', 12, 3, 'Aktif');

    $response = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->get('/admin');

    $response->assertStatus(200);
    $response->assertSee('Semua kuota paket aktif masih aman');
});

test('B-21 Integrasi B-31: Siswa otomatis masuk widget peringatan setelah presensi Hadir menurunkan sisa kuota menjadi 2', function () {
    $admin = buatAdminWidgetTest();
    $data = buatSiswaDanPaketWidget('Zaki Dinamis', 4, 1, 'Aktif', 'Ibu Zaki', '081299998888'); // sisa 3 -> belum masuk

    $sebelum = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->getJson('/api/admin/paket-hampir-habis');
    $sebelum->assertStatus(200)->assertJsonPath('total', 0);

    $idPenggunaTutor = DB::table('pengguna')->insertGetId([
        'username' => 'tutor.zaki',
        'password_hash' => Hash::make('password123'),
        'role' => 'Tutor',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    Tutor::create([
        'id_pengguna' => $idPenggunaTutor,
        'kode_tutor' => 'TTR-088',
        'nama_lengkap' => 'Kak Andi Tutor',
        'nama_panggilan' => 'Kak Andi',
        'email' => 'andi.tutor@raccer.id',
        'username' => '@tutor.zaki',
        'nomor_whatsapp' => '081277776666',
        'spesialisasi' => 'SD',
        'status' => 'Aktif',
    ]);

    $jadwal = Jadwal::create([
        'program' => 'Junior Robotics',
        'kelas' => 'Junior Robotics - Pagi',
        'tutor' => 'Kak Andi Tutor',
        'tutor_pengampu' => 'Kak Andi Tutor',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:30',
        'waktu_mulai' => '09:00',
        'waktu_selesai' => '10:30',
        'lokasi' => 'Lab A',
        'moda' => 'Offline',
        'status' => 'Terjadwal',
    ]);

    PesertaJadwal::create([
        'id_jadwal' => $jadwal->id,
        'id_siswa' => $data['siswa']->id_siswa,
        'id_paket_siswa' => $data['paket']->id_paket_siswa,
        'status_kehadiran' => 'Menunggu Konfirmasi',
    ]);

    $userTutor = User::factory()->make([
        'id' => $idPenggunaTutor,
        'username' => 'tutor.zaki',
        'name' => 'Kak Andi Tutor',
        'role' => 'Tutor',
    ]);

    $this->actingAs($userTutor)
        ->withSession(['role' => 'Tutor', 'id_pengguna' => $idPenggunaTutor])
        ->postJson("/api/tutor/jadwal/{$jadwal->id}/presensi", [
            'peserta' => [
                ['id_siswa' => $data['siswa']->id_siswa, 'status_kehadiran' => 'Hadir'],
            ],
        ])
        ->assertStatus(200);

    $sesudah = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->getJson('/api/admin/paket-hampir-habis');

    $sesudah->assertStatus(200)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.nama_siswa', 'Zaki Dinamis')
        ->assertJsonPath('data.0.sisa_sesi', 2);
});

test('B-21 Keamanan: Non-Admin ditolak 403 dan tamu ditolak 401 pada endpoint widget kuota hampir habis', function () {
    $this->getJson('/api/admin/paket-hampir-habis')->assertStatus(401);

    $tutor = User::factory()->make([
        'id' => 55,
        'username' => 'tutor.biasa',
        'name' => 'Kak Tutor',
        'role' => 'Tutor',
    ]);

    $this->actingAs($tutor)
        ->withSession(['role' => 'Tutor'])
        ->getJson('/api/admin/paket-hampir-habis')
        ->assertStatus(403);
});
