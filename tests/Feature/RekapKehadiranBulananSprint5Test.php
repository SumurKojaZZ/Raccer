<?php

use App\Models\Jadwal;
use App\Models\LogAuditEkspor;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buatTutorRekap(string $suffix, string $namaLengkap): User
{
    $username = 'tutor.rekap.'.strtolower($suffix);

    $user = User::create([
        'name' => $namaLengkap,
        'username' => $username,
        'email' => $username.'@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Tutor',
    ]);

    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => $username,
        'password_hash' => Hash::make('Password123!'),
        'role' => 'Tutor',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    Tutor::create([
        'id_pengguna' => $idPengguna,
        'nama_lengkap' => $namaLengkap,
        'nama_panggilan' => 'Kak '.$suffix,
        'nomor_whatsapp' => '081234567890',
        'spesialisasi' => 'SD',
        'status' => 'Aktif',
        'dibuat_pada' => now(),
    ]);

    return $user;
}

function buatSiswaRekap(string $nama, string $jenjang = 'SD'): Siswa
{
    $idKeluarga = DB::table('akun_keluarga')->insertGetId([
        'nama_keluarga' => 'Keluarga '.preg_replace('/[^a-zA-Z0-9 ]/', '', $nama),
        'alamat_domisili' => 'Jl. Robotika',
        'dibuat_pada' => now(),
    ]);

    return Siswa::create([
        'id_keluarga' => $idKeluarga,
        'nama_lengkap' => $nama,
        'nama_panggilan' => 'Anak',
        'jenjang' => $jenjang,
        'kelas' => '4',
        'program' => 'Junior Robotics',
        'paket_belajar' => 'Regular · Bulanan',
        'total_sesi' => 8,
        'sesi_terpakai' => 0,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
        'status_siswa' => 'Aktif',
    ]);
}

function buatJadwalRekap(string $tutorName, string $tanggal, string $kelas = 'Junior Robotics A', string $status = 'Selesai'): Jadwal
{
    return Jadwal::create([
        'program' => 'Junior Robotics',
        'kelas' => $kelas,
        'tutor' => $tutorName,
        'tutor_pengampu' => $tutorName,
        'tanggal' => $tanggal,
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:30',
        'waktu_mulai' => '09:00',
        'waktu_selesai' => '10:30',
        'moda' => 'Offline',
        'lokasi' => 'Lab 1',
        'status' => $status,
    ]);
}

it('menampilkan rekap kehadiran bulanan khusus kelas yang diampu tutor dan mengisolasi tutor lain (B-33)', function () {
    $tutorA = buatTutorRekap('Alpha', 'Tutor Alpha');
    $tutorB = buatTutorRekap('Beta', 'Tutor Beta');

    $siswa1 = buatSiswaRekap('Budi Santoso');
    $siswa2 = buatSiswaRekap('Siti Aminah');
    $siswa3 = buatSiswaRekap('Doni Pratama');

    $jadwalA = buatJadwalRekap('Tutor Alpha', '2026-12-05', 'Kelas Alpha 1', 'Selesai');
    $jadwalB = buatJadwalRekap('Tutor Beta', '2026-12-06', 'Kelas Beta 1', 'Selesai');
    $jadwalBatal = buatJadwalRekap('Tutor Alpha', '2026-12-10', 'Kelas Batal', 'Dibatalkan');
    $jadwalBulanLain = buatJadwalRekap('Tutor Alpha', '2026-11-15', 'Kelas November', 'Selesai');

    PesertaJadwal::create(['id_jadwal' => $jadwalA->id, 'id_siswa' => $siswa1->id_siswa, 'status_kehadiran' => 'Hadir']);
    PesertaJadwal::create(['id_jadwal' => $jadwalA->id, 'id_siswa' => $siswa2->id_siswa, 'status_kehadiran' => 'Izin']);
    PesertaJadwal::create(['id_jadwal' => $jadwalA->id, 'id_siswa' => $siswa3->id_siswa, 'status_kehadiran' => 'Hangus']);

    // Milik Tutor B (tidak boleh ikut terhitung di Tutor A)
    PesertaJadwal::create(['id_jadwal' => $jadwalB->id, 'id_siswa' => $siswa1->id_siswa, 'status_kehadiran' => 'Hadir']);
    // Dibatalkan (tidak boleh terhitung)
    PesertaJadwal::create(['id_jadwal' => $jadwalBatal->id, 'id_siswa' => $siswa1->id_siswa, 'status_kehadiran' => 'Hadir']);
    // Bulan lain (tidak boleh terhitung)
    PesertaJadwal::create(['id_jadwal' => $jadwalBulanLain->id, 'id_siswa' => $siswa1->id_siswa, 'status_kehadiran' => 'Sakit']);

    $response = $this->actingAs($tutorA)
        ->getJson('/api/tutor/rekap-kehadiran?bulan=12&tahun=2026');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.summary.total_sesi', 1)
        ->assertJsonPath('data.summary.hadir', 1)
        ->assertJsonPath('data.summary.izin_sakit', 1)
        ->assertJsonPath('data.summary.hangus', 1)
        ->assertJsonCount(1, 'data.per_kelas')
        ->assertJsonPath('data.per_kelas.0.kelas', 'Kelas Alpha 1');

    // Portal Tutor juga merender bagian rekap kehadiran bulanan
    $this->actingAs($tutorA)
        ->withSession(['role' => 'Tutor'])
        ->get('/tutor?bulan_rekap=12&tahun_rekap=2026')
        ->assertOk()
        ->assertSee('Rekap Kehadiran Bulanan')
        ->assertSee('Kelas Alpha 1')
        ->assertDontSee('Kelas Beta 1');

    // Tutor B hanya melihat miliknya sendiri
    $this->actingAs($tutorB)
        ->getJson('/api/tutor/rekap-kehadiran?bulan=12&tahun=2026')
        ->assertOk()
        ->assertJsonPath('data.summary.total_sesi', 1)
        ->assertJsonPath('data.summary.hadir', 1)
        ->assertJsonPath('data.per_kelas.0.kelas', 'Kelas Beta 1');
});

it('menolak akses rekap kehadiran tutor untuk orang tua dan guest (B-33)', function () {
    $this->getJson('/api/tutor/rekap-kehadiran?bulan=12&tahun=2026')
        ->assertUnauthorized();

    $ortu = User::create([
        'name' => 'Ortu Test',
        'username' => 'ortu.rekap',
        'email' => 'ortu.rekap@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
    ]);

    $this->actingAs($ortu)
        ->getJson('/api/tutor/rekap-kehadiran?bulan=12&tahun=2026')
        ->assertForbidden();
});

it('mengizinkan admin ekspor rekap kehadiran bulanan CSV terproteksi S-03 dengan sanitasi formula dan audit log (B-26)', function () {
    $admin = User::create([
        'name' => 'Admin Rekap',
        'username' => 'admin.rekap',
        'email' => 'admin.rekap@racer.test',
        'password' => Hash::make('AdminRahasia123!'),
        'role' => 'Admin',
    ]);

    $siswaAman = buatSiswaRekap('Alya Putri');
    $siswaFormula = buatSiswaRekap("=CMD|' /C calc'!A0");

    $jadwal1 = buatJadwalRekap('Tutor Alpha', '2026-12-03', 'Junior Robotics A', 'Selesai');
    $jadwal2 = buatJadwalRekap('Tutor Beta', '2026-12-12', 'Junior Robotics B', 'Selesai');

    PesertaJadwal::create(['id_jadwal' => $jadwal1->id, 'id_siswa' => $siswaAman->id_siswa, 'status_kehadiran' => 'Hadir']);
    PesertaJadwal::create(['id_jadwal' => $jadwal2->id, 'id_siswa' => $siswaAman->id_siswa, 'status_kehadiran' => 'Sakit']);
    PesertaJadwal::create(['id_jadwal' => $jadwal1->id, 'id_siswa' => $siswaFormula->id_siswa, 'status_kehadiran' => 'Hangus']);

    $response = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->get('/admin/export/rekap-kehadiran?bulan=12&tahun=2026');

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    expect($response->headers->get('x-content-type-options'))->toBe('nosniff');

    $csv = $response->streamedContent();
    expect($csv)->toContain('"ID Siswa","Nama Lengkap",Jenjang,Program,Kelas,Hadir,Izin,Sakit,"Total Izin/Sakit",Hangus,"Total Sesi"');
    expect($csv)->toContain('Alya Putri');
    // Formula injection harus dinetralkan dengan tanda kutip tunggal di awal
    expect($csv)->toContain("'=CMD|' /C calc'!A0");

    // Audit log S-03 harus tercatat
    $audit = LogAuditEkspor::where('jenis_ekspor', 'rekap_kehadiran_bulanan')->latest('id')->first();
    expect($audit)->not->toBeNull();
    expect($audit->jumlah_baris)->toBe(2);
    expect($audit->admin_username)->toBe('admin.rekap');
});

it('menolak ekspor rekap kehadiran bulanan CSV bagi non-admin dengan HTTP 403 (B-26 & S-03)', function () {
    $tutor = buatTutorRekap('Gamma', 'Tutor Gamma');
    $ortu = User::create([
        'name' => 'Ortu Blok',
        'username' => 'ortu.blok',
        'email' => 'ortu.blok@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
    ]);

    $this->actingAs($tutor)
        ->get('/admin/export/rekap-kehadiran?bulan=12&tahun=2026')
        ->assertForbidden();

    $this->actingAs($ortu)
        ->get('/api/admin/export/rekap-kehadiran?bulan=12&tahun=2026')
        ->assertForbidden();

    $this->actingAs($tutor)
        ->getJson('/api/admin/rekap-kehadiran?bulan=12&tahun=2026')
        ->assertForbidden();
});
