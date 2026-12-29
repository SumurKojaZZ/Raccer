<?php

use App\Models\Jadwal;
use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Reschedule;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buatKeluargaDanAnakFitur7(string $suffix): array
{
    $idKeluarga = DB::table('akun_keluarga')->insertGetId([
        'nama_keluarga' => 'Keluarga '.$suffix,
        'alamat_domisili' => 'Jl. Robotika '.$suffix,
        'dibuat_pada' => now(),
    ]);

    $ortuUser = User::create([
        'name' => 'Wali '.$suffix,
        'username' => 'wali.'.strtolower($suffix),
        'email' => 'wali.'.strtolower($suffix).'@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
    ]);

    $idPenggunaOrtu = DB::table('pengguna')->insertGetId([
        'username' => $ortuUser->username,
        'password_hash' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    DB::table('orang_tua')->insert([
        'id_keluarga' => $idKeluarga,
        'id_pengguna' => $idPenggunaOrtu,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => $ortuUser->name,
        'hubungan' => 'Ibu',
        'nomor_whatsapp' => '081234567890',
    ]);

    $siswa = Siswa::create([
        'id_keluarga' => $idKeluarga,
        'nama_lengkap' => 'Siswa '.$suffix,
        'nama_panggilan' => 'Anak'.$suffix,
        'jenjang' => 'SD',
        'kelas' => '4',
        'program' => 'Junior Robotics',
        'status_siswa' => 'Aktif',
    ]);

    return compact('idKeluarga', 'ortuUser', 'siswa');
}

function buatTutorFitur7(string $namaPanggilan, string $namaLengkap, string $wa = '081299001122'): array
{
    $username = 'tutor.'.strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $namaPanggilan));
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

    $tutor = Tutor::create([
        'id_pengguna' => $idPengguna,
        'nama_lengkap' => $namaLengkap,
        'nama_panggilan' => $namaPanggilan,
        'nomor_whatsapp' => $wa,
        'spesialisasi' => 'SD',
        'status' => 'Aktif',
        'dibuat_pada' => now(),
    ]);

    return compact('user', 'tutor', 'idPengguna');
}

test('B-50: Orang Tua dapat melihat riwayat paket kursus anak yang sudah Selesai dengan anti-IDOR', function () {
    $kelA = buatKeluargaDanAnakFitur7('Alpha');
    $kelB = buatKeluargaDanAnakFitur7('Beta');

    PaketSiswa::create([
        'id_siswa' => $kelA['siswa']->id_siswa,
        'program' => 'Robotic Scratch',
        'jenis_paket' => 'Bulanan',
        'paket_belajar' => 'Regular · Bulanan',
        'total_sesi' => 4,
        'sesi_terpakai' => 4,
        'status_paket' => 'Selesai',
        'status_pembayaran' => 'Lunas',
    ]);

    PaketSiswa::create([
        'id_siswa' => $kelA['siswa']->id_siswa,
        'program' => 'Junior Robotics',
        'jenis_paket' => 'Semester',
        'paket_belajar' => 'Regular · Semester',
        'total_sesi' => 12,
        'sesi_terpakai' => 2,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
    ]);

    $portalRes = $this->actingAs($kelA['ortuUser'])->get('/orang-tua');
    $portalRes->assertStatus(200);
    $portalRes->assertSee('RIWAYAT PAKET KURSUS SELESAI');
    $portalRes->assertSee('Paket Selesai AnakAlpha');
    $portalRes->assertSee('Robotic Scratch');

    $apiRes = $this->actingAs($kelA['ortuUser'])
        ->getJson(route('api.orang-tua.anak.riwayat-paket', ['id' => $kelA['siswa']->id_siswa]));

    $apiRes->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.program', 'Robotic Scratch')
        ->assertJsonPath('data.0.status_paket', 'Selesai');

    $this->actingAs($kelA['ortuUser'])
        ->getJson(route('api.orang-tua.anak.riwayat-paket', ['id' => $kelB['siswa']->id_siswa]))
        ->assertStatus(403);
});

test('B-51: Orang Tua dapat menghubungi Tutor via tautan wa.me untuk izin dan permintaan reschedule', function () {
    $kelA = buatKeluargaDanAnakFitur7('Gamma');
    $kelB = buatKeluargaDanAnakFitur7('Delta');
    $tutorInfo = buatTutorFitur7('Kak Rina', 'Rina Maharani', '081377889900');

    $jadwal = Jadwal::create([
        'kelas' => 'Junior Robotics',
        'program' => 'Junior Robotics',
        'tanggal' => now()->addDays(1)->toDateString(),
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:30',
        'waktu_mulai' => '09.00',
        'waktu_selesai' => '10.30 WIB',
        'lokasi' => 'Lab STEM 1',
        'tutor' => 'Kak Rina',
        'tutor_pengampu' => 'Kak Rina',
        'status' => 'Terjadwal',
    ]);

    PesertaJadwal::create([
        'id_jadwal' => $jadwal->id,
        'id_siswa' => $kelA['siswa']->id_siswa,
        'status_kehadiran' => 'Terdaftar',
    ]);

    $portalRes = $this->actingAs($kelA['ortuUser'])->get('/orang-tua');
    $portalRes->assertStatus(200);
    $portalRes->assertSee('Hubungi Tutor (Izin/Reschedule)');
    $portalRes->assertSee('https://wa.me/6281377889900?text=');

    $apiRes = $this->actingAs($kelA['ortuUser'])
        ->getJson(route('api.orang-tua.anak.hubungi-tutor', ['id' => $kelA['siswa']->id_siswa]));

    $apiRes->assertStatus(200)
        ->assertJsonPath('success', true);
    expect($apiRes->json('data.0.wa_url'))->toStartWith('https://wa.me/6281377889900?text=');
    expect($apiRes->json('data.0.pesan_template'))->toContain('Junior Robotics');

    $this->actingAs($kelA['ortuUser'])
        ->getJson(route('api.orang-tua.anak.hubungi-tutor', ['id' => $kelB['siswa']->id_siswa]))
        ->assertStatus(403);
});

test('B-40: Tutor hanya melihat log riwayat reschedule untuk kelas yang diampu sendiri', function () {
    $tutorA = buatTutorFitur7('Kak Rina', 'Rina Maharani', '081211112222');
    $tutorB = buatTutorFitur7('Kak Dimas', 'Dimas Pratama', '081233334444');
    $kel = buatKeluargaDanAnakFitur7('Epsilon');

    $jadwalA = Jadwal::create([
        'kelas' => 'Junior Robotics A',
        'program' => 'Junior Robotics',
        'tanggal' => now()->addDays(2)->toDateString(),
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:30',
        'waktu_mulai' => '10.00',
        'waktu_selesai' => '11.30 WIB',
        'lokasi' => 'Lab 1',
        'tutor' => 'Kak Rina',
        'tutor_pengampu' => 'Kak Rina',
        'status' => 'Terjadwal',
    ]);

    $jadwalB = Jadwal::create([
        'kelas' => 'Python for Kids B',
        'program' => 'Python for Kids',
        'tanggal' => now()->addDays(3)->toDateString(),
        'jam_mulai' => '13:00',
        'jam_selesai' => '14:30',
        'waktu_mulai' => '13.00',
        'waktu_selesai' => '14.30 WIB',
        'lokasi' => 'Lab 2',
        'tutor' => 'Kak Dimas',
        'tutor_pengampu' => 'Kak Dimas',
        'status' => 'Terjadwal',
    ]);

    Reschedule::create([
        'jadwal_id' => $jadwalA->id,
        'nama_siswa' => 'Peserta Kelas',
        'inisial' => 'PK',
        'kelas' => 'Junior Robotics A',
        'tutor' => 'Kak Rina',
        'jadwal_lama' => '09:00 - 10:30',
        'tanggal_lama' => now()->toDateString(),
        'jadwal_baru' => '10:00 - 11:30',
        'tanggal_baru' => now()->addDays(2)->toDateString(),
        'alasan' => 'Penyesuaian ruang lab Kak Rina',
        'status' => 'Disetujui',
    ]);

    Reschedule::create([
        'jadwal_id' => $jadwalB->id,
        'nama_siswa' => 'Peserta Kelas',
        'inisial' => 'PK',
        'kelas' => 'Python for Kids B',
        'tutor' => 'Kak Dimas',
        'jadwal_lama' => '11:00 - 12:30',
        'tanggal_lama' => now()->toDateString(),
        'jadwal_baru' => '13:00 - 14:30',
        'tanggal_baru' => now()->addDays(3)->toDateString(),
        'alasan' => 'Penyesuaian jadwal Kak Dimas',
        'status' => 'Disetujui',
    ]);

    $tutorView = $this->actingAs($tutorA['user'])->get('/tutor');
    $tutorView->assertStatus(200);
    $tutorView->assertSee('Log Riwayat Reschedule Kelas Saya');
    $tutorView->assertSee('Penyesuaian ruang lab Kak Rina');
    $tutorView->assertDontSee('Penyesuaian jadwal Kak Dimas');

    $apiRes = $this->actingAs($tutorA['user'])->getJson(route('api.tutor.reschedule.riwayat'));
    $apiRes->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.kelas', 'Junior Robotics A');

    $this->actingAs($kel['ortuUser'])
        ->getJson(route('api.tutor.reschedule.riwayat'))
        ->assertStatus(403);
});
