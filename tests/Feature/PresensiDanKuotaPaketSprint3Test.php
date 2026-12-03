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
use App\Services\KuotaPaketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new AdminController())->ensureTablesExist();
});

function buatSiswaDenganPaketDanJadwal(int $totalSesi = 4, int $sesiTerpakai = 0, string $moda = 'Online', ?string $linkKelas = 'https://meet.google.com/abc-defg-hij'): array
{
    $keluarga = AkunKeluarga::create([
        'nama_keluarga' => 'Keluarga Sprint Tiga',
        'alamat_domisili' => 'Jl. Robotika No. 3',
        'dibuat_pada' => now(),
    ]);

    $idPenggunaSiswa = DB::table('pengguna')->insertGetId([
        'username' => 'siswa.sprint3.' . uniqid(),
        'password_hash' => Hash::make('123456'),
        'role' => 'Siswa',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $siswa = Siswa::create([
        'id_keluarga' => $keluarga->id_keluarga,
        'id_pengguna' => $idPenggunaSiswa,
        'nama_lengkap' => 'Raka Pratama',
        'nama_panggilan' => 'Raka',
        'jenjang' => 'SD',
        'kelas' => '4',
        'status_siswa' => 'Aktif',
        'program' => 'Junior Robotics',
        'jenis_paket' => 'Bulanan',
        'paket_belajar' => 'Bulanan • Junior Robotics',
        'total_sesi' => $totalSesi,
        'sesi_terpakai' => $sesiTerpakai,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
    ]);

    $paket = PaketSiswa::create([
        'id_siswa' => $siswa->id_siswa,
        'program' => 'Junior Robotics',
        'jenis_paket' => 'Bulanan',
        'paket_belajar' => 'Bulanan • Junior Robotics',
        'total_sesi' => $totalSesi,
        'sesi_terpakai' => $sesiTerpakai,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
        'tanggal_aktivasi' => now(),
    ]);

    $idPenggunaTutor = DB::table('pengguna')->insertGetId([
        'username' => 'tutor.budi.' . uniqid(),
        'password_hash' => Hash::make('password123'),
        'role' => 'Tutor',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $tutor = Tutor::create([
        'id_pengguna' => $idPenggunaTutor,
        'kode_tutor' => 'TTR-099',
        'nama_lengkap' => 'Kak Budi Santoso',
        'nama_panggilan' => 'Kak Budi',
        'email' => 'budi.tutor@raccer.com',
        'username' => '@tutor.budi',
        'nomor_whatsapp' => '081234567891',
        'spesialisasi' => 'SD',
        'status' => 'Aktif',
    ]);

    $jadwal = Jadwal::create([
        'program' => 'Junior Robotics',
        'kelas' => 'Junior Robotics - Kelas A',
        'tutor' => 'Kak Budi Santoso',
        'tutor_pengampu' => 'Kak Budi Santoso',
        'tanggal' => now()->toDateString(),
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:30',
        'waktu_mulai' => '09:00',
        'waktu_selesai' => '10:30',
        'lokasi' => $moda === 'Online' ? 'Google Meet' : 'Lab Utama',
        'moda' => $moda,
        'link_kelas' => $linkKelas,
        'status' => 'Terjadwal',
    ]);

    $peserta = PesertaJadwal::create([
        'id_jadwal' => $jadwal->id,
        'id_siswa' => $siswa->id_siswa,
        'id_paket_siswa' => $paket->id_paket_siswa,
        'status_kehadiran' => 'Terdaftar',
    ]);

    return compact('keluarga', 'siswa', 'paket', 'tutor', 'jadwal', 'peserta', 'idPenggunaSiswa', 'idPenggunaTutor');
}

test('B-58 & B-59: Siswa dapat melihat kartu jadwal ramah anak dan tombol pintas Masuk Kelas Online', function () {
    $data = buatSiswaDenganPaketDanJadwal(4, 1, 'Online', 'https://meet.google.com/rac-cer1-234');
    $username = DB::table('pengguna')->where('id_pengguna', $data['idPenggunaSiswa'])->value('username');

    $userSiswa = User::factory()->make([
        'id' => $data['idPenggunaSiswa'],
        'username' => $username,
        'name' => 'Raka',
        'role' => 'Siswa',
    ]);

    $response = $this->actingAs($userSiswa)
        ->withSession([
            'role' => 'Siswa',
            'id_pengguna' => $data['idPenggunaSiswa'],
            'id_siswa' => $data['siswa']->id_siswa,
        ])
        ->get('/siswa');

    $response->assertStatus(200);
    $response->assertSee('Junior Robotics - Kelas A');
    $response->assertSee('Kak Budi Santoso');
    $response->assertSee('Masuk Kelas Online');
    $response->assertSee('https://meet.google.com/rac-cer1-234');
    $response->assertSee('Aku Hadir!');
    $response->assertSee('Pertemuan ke-2 dari 4 sesi');
});

test('B-57: Siswa menekan tombol Aku Hadir mengubah status menjadi Menunggu Konfirmasi tanpa memotong kuota', function () {
    $data = buatSiswaDenganPaketDanJadwal(4, 1);
    $username = DB::table('pengguna')->where('id_pengguna', $data['idPenggunaSiswa'])->value('username');

    $userSiswa = User::factory()->make([
        'id' => $data['idPenggunaSiswa'],
        'username' => $username,
        'name' => 'Raka',
        'role' => 'Siswa',
    ]);

    $response = $this->actingAs($userSiswa)
        ->withSession([
            'role' => 'Siswa',
            'id_pengguna' => $data['idPenggunaSiswa'],
            'id_siswa' => $data['siswa']->id_siswa,
        ])
        ->postJson("/api/siswa/jadwal/{$data['jadwal']->id}/hadir");

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status_kehadiran', 'Menunggu Konfirmasi');

    expect($data['peserta']->fresh()->status_kehadiran)->toBe('Menunggu Konfirmasi');
    expect($data['paket']->fresh()->sesi_terpakai)->toBe(1);
});

test('B-30 & B-31: Tutor mengonfirmasi presensi Hadir memotong 1 kuota, Izin/Sakit 0, dan Hangus -1', function () {
    $data = buatSiswaDenganPaketDanJadwal(4, 0);
    $usernameTutor = DB::table('pengguna')->where('id_pengguna', $data['idPenggunaTutor'])->value('username');

    $userTutor = User::factory()->make([
        'id' => $data['idPenggunaTutor'],
        'username' => $usernameTutor,
        'name' => 'Kak Budi Santoso',
        'role' => 'Tutor',
    ]);

    // 1. Tutor konfirmasi Hadir -> sesi_terpakai naik jadi 1
    $resHadir = $this->actingAs($userTutor)
        ->withSession([
            'role' => 'Tutor',
            'id_pengguna' => $data['idPenggunaTutor'],
        ])
        ->postJson("/api/tutor/jadwal/{$data['jadwal']->id}/presensi", [
            'peserta' => [
                ['id_siswa' => $data['siswa']->id_siswa, 'status_kehadiran' => 'Hadir', 'catatan' => 'Aktif merakit'],
            ],
        ]);

    $resHadir->assertStatus(200)->assertJsonPath('success', true);
    expect($data['paket']->fresh()->sesi_terpakai)->toBe(1);
    expect($data['siswa']->fresh()->sesi_terpakai)->toBe(1);

    // 2. Koreksi ke Izin -> kuota tidak terpotong (kembali ke 0)
    $this->actingAs($userTutor)
        ->withSession(['role' => 'Tutor', 'id_pengguna' => $data['idPenggunaTutor']])
        ->postJson("/api/tutor/jadwal/{$data['jadwal']->id}/presensi", [
            'peserta' => [
                ['id_siswa' => $data['siswa']->id_siswa, 'status_kehadiran' => 'Izin'],
            ],
        ])->assertStatus(200);

    expect($data['paket']->fresh()->sesi_terpakai)->toBe(0);

    // 3. Ubah ke Hangus -> memotong 1 sesi (naik ke 1)
    $this->actingAs($userTutor)
        ->withSession(['role' => 'Tutor', 'id_pengguna' => $data['idPenggunaTutor']])
        ->postJson("/api/tutor/jadwal/{$data['jadwal']->id}/presensi", [
            'peserta' => [
                ['id_siswa' => $data['siswa']->id_siswa, 'status_kehadiran' => 'Hangus'],
            ],
        ])->assertStatus(200);

    expect($data['paket']->fresh()->sesi_terpakai)->toBe(1);
});

test('B-30 Keamanan: Tutor lain ditolak (403) saat mencoba mengisi presensi jadwal bukan miliknya', function () {
    $data = buatSiswaDenganPaketDanJadwal(4, 0);

    $otherTutor = User::factory()->make([
        'id' => 9999,
        'username' => 'tutor.lain',
        'name' => 'Kak Tutor Lain',
        'role' => 'Tutor',
    ]);

    $response = $this->actingAs($otherTutor)
        ->withSession(['role' => 'Tutor', 'id_pengguna' => 9999])
        ->postJson("/api/tutor/jadwal/{$data['jadwal']->id}/presensi", [
            'peserta' => [
                ['id_siswa' => $data['siswa']->id_siswa, 'status_kehadiran' => 'Hadir'],
            ],
        ]);

    $response->assertStatus(403);
});

test('B-02 & B-32: Paket otomatis berstatus Selesai saat kuota habis (0) dan memberi peringatan saat sisa <= 2', function () {
    $data = buatSiswaDenganPaketDanJadwal(4, 3);
    $usernameTutor = DB::table('pengguna')->where('id_pengguna', $data['idPenggunaTutor'])->value('username');

    $indikatorSebelum = app(KuotaPaketService::class)->getIndikatorKuota(4, 2, 'Aktif');
    expect($indikatorSebelum['label_pertemuan'])->toBe('Pertemuan ke-3 dari 4 sesi');
    expect($indikatorSebelum['is_hampir_habis'])->toBeTrue();

    $userTutor = User::factory()->make([
        'id' => $data['idPenggunaTutor'],
        'username' => $usernameTutor,
        'name' => 'Kak Budi Santoso',
        'role' => 'Tutor',
    ]);

    $response = $this->actingAs($userTutor)
        ->withSession(['role' => 'Tutor', 'id_pengguna' => $data['idPenggunaTutor']])
        ->postJson("/api/tutor/jadwal/{$data['jadwal']->id}/presensi", [
            'peserta' => [
                ['id_siswa' => $data['siswa']->id_siswa, 'status_kehadiran' => 'Hadir'],
            ],
        ]);

    $response->assertStatus(200)
        ->assertJsonPath('data.paket_ditutup_count', 1);

    expect($data['paket']->fresh()->sesi_terpakai)->toBe(4);
    expect($data['paket']->fresh()->status_paket)->toBe('Selesai');
    expect($data['siswa']->fresh()->status_paket)->toBe('Selesai');
});

test('B-48 & B-32: Orang Tua melihat sisa kuota paket anak, label pertemuan, dan peringatan kuota <= 2', function () {
    $data = buatSiswaDenganPaketDanJadwal(4, 3);

    $idPenggunaOrtu = DB::table('pengguna')->insertGetId([
        'username' => 'ortu.sprint3.' . uniqid(),
        'password_hash' => Hash::make('RacerWali2026!'),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    OrangTua::create([
        'id_keluarga' => $data['keluarga']->id_keluarga,
        'id_pengguna' => $idPenggunaOrtu,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => 'Ibu Raka',
        'hubungan' => 'Ibu',
        'nomor_whatsapp' => '081234567899',
    ]);

    $userOrtu = User::factory()->make([
        'id' => $idPenggunaOrtu,
        'name' => 'Ibu Raka',
        'role' => 'Orang_Tua',
    ]);

    $response = $this->actingAs($userOrtu)
        ->withSession([
            'role' => 'Orang_Tua',
            'id_pengguna' => $idPenggunaOrtu,
            'id_keluarga' => $data['keluarga']->id_keluarga,
        ])
        ->get('/orang-tua');

    $response->assertStatus(200);
    $response->assertSee('Pertemuan ke-4 dari 4 sesi');
    $response->assertSee('Sisa: 1');
    $response->assertSee('Sisa kuota tinggal 1 sesi lagi');
});
