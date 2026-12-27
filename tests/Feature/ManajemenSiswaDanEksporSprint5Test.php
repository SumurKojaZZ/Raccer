<?php

use App\Models\Jadwal;
use App\Models\LogAuditEkspor;
use App\Models\PaketSiswa;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buatAdminSiswaEksporTest(): User
{
    return User::create([
        'name' => 'Admin Raccer',
        'username' => 'admin.b19',
        'email' => 'admin.b19@racer.test',
        'password' => Hash::make('AdminRahasia123!'),
        'role' => 'Admin',
    ]);
}

function buatSiswaDenganPaketTest(string $nama, string $jenjang = 'SD', string $statusSiswa = 'Aktif'): Siswa
{
    $idKeluarga = DB::table('akun_keluarga')->insertGetId([
        'nama_keluarga' => 'Keluarga '.$nama,
        'alamat_domisili' => 'Jl. Robotika',
        'dibuat_pada' => now(),
    ]);

    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => strtolower(str_replace(' ', '.', $nama)),
        'password_hash' => Hash::make('123456'),
        'role' => 'Siswa',
        'status_aktif' => $statusSiswa === 'Aktif' ? 1 : 0,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $siswa = Siswa::create([
        'id_keluarga' => $idKeluarga,
        'id_pengguna' => $idPengguna,
        'nama_lengkap' => $nama,
        'nama_panggilan' => explode(' ', $nama)[0],
        'jenjang' => $jenjang,
        'kelas' => $jenjang === 'TK' ? 'TK B' : '4',
        'program' => 'Junior Robotics',
        'paket_belajar' => 'Regular · Bulanan',
        'total_sesi' => 8,
        'sesi_terpakai' => 2,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
        'status_siswa' => $statusSiswa,
    ]);

    PaketSiswa::create([
        'id_siswa' => $siswa->id_siswa,
        'program' => 'Junior Robotics',
        'jenis_paket' => 'Bulanan',
        'paket_belajar' => 'Regular · Bulanan',
        'total_sesi' => 8,
        'sesi_terpakai' => 2,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
    ]);

    return $siswa;
}

test('B-19: Admin dapat mengubah status siswa menjadi Aktif / Non-Aktif / Alumni dengan histori utuh', function () {
    $admin = buatAdminSiswaEksporTest();
    $siswa = buatSiswaDenganPaketTest('Bima Sakti');

    $jadwalLama = Jadwal::create([
        'kelas' => 'Junior Robotics',
        'program' => 'Junior Robotics',
        'tanggal' => now()->subDays(3)->toDateString(),
        'jam_mulai' => '09:00',
        'jam_selesai' => '10:30',
        'waktu_mulai' => '09.00',
        'waktu_selesai' => '10.30 WIB',
        'lokasi' => 'Lab 1',
        'tutor' => 'Kak Rina',
        'status' => 'Selesai',
    ]);

    $histori = PesertaJadwal::create([
        'id_jadwal' => $jadwalLama->id,
        'id_siswa' => $siswa->id_siswa,
        'status_kehadiran' => 'Hadir',
    ]);

    $this->actingAs($admin)
        ->putJson(route('api.admin.siswa.status.update', ['id' => $siswa->id_siswa]), [
            'status_siswa' => 'Alumni',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status_siswa', 'Alumni');

    $siswa->refresh();
    expect($siswa->status_siswa)->toBe('Alumni');
    expect(DB::table('pengguna')->where('id_pengguna', $siswa->id_pengguna)->value('status_aktif'))->toBe(0);
    expect(PesertaJadwal::find($histori->id_peserta_jadwal)?->status_kehadiran)->toBe('Hadir');

    $this->actingAs($admin)
        ->putJson(route('api.admin.siswa.status.update', ['id' => $siswa->id_siswa]), [
            'status_siswa' => 'StatusNgawur',
        ])
        ->assertStatus(422);
});

test('B-19: Siswa berstatus Non-Aktif atau Alumni diblokir dari penjadwalan kelas baru', function () {
    $admin = buatAdminSiswaEksporTest();
    $siswaNonAktif = buatSiswaDenganPaketTest('Citra NonAktif', 'SD', 'Non-Aktif');
    $siswaAlumni = buatSiswaDenganPaketTest('Dani Alumni', 'SD', 'Alumni');
    $siswaAktif = buatSiswaDenganPaketTest('Eka Aktif', 'SD', 'Aktif');

    $jadwalBaru = Jadwal::create([
        'kelas' => 'Junior Robotics',
        'program' => 'Junior Robotics',
        'tanggal' => now()->addDays(2)->toDateString(),
        'jam_mulai' => '10:00',
        'jam_selesai' => '11:30',
        'waktu_mulai' => '10.00',
        'waktu_selesai' => '11.30 WIB',
        'lokasi' => 'Lab 1',
        'tutor' => 'Kak Rina',
        'status' => 'Terjadwal',
    ]);

    $this->actingAs($admin)
        ->postJson(route('api.admin.jadwal.peserta.store', ['id' => $jadwalBaru->id]), [
            'id_siswa' => $siswaNonAktif->id_siswa,
        ])
        ->assertStatus(422);

    $this->actingAs($admin)
        ->postJson(route('api.admin.jadwal.peserta.store', ['id' => $jadwalBaru->id]), [
            'id_siswa' => $siswaAlumni->id_siswa,
        ])
        ->assertStatus(422);

    $calonIds = collect(
        $this->actingAs($admin)
            ->getJson(route('api.admin.siswa.pilih-peserta', ['id_jadwal' => $jadwalBaru->id, 'program' => 'Junior Robotics']))
            ->assertStatus(200)
            ->json('data')
    )->pluck('id_siswa')->all();

    expect($calonIds)->toContain($siswaAktif->id_siswa);
    expect($calonIds)->not->toContain($siswaNonAktif->id_siswa);
    expect($calonIds)->not->toContain($siswaAlumni->id_siswa);
});

test('B-19 RBAC: Role non-Admin ditolak 403 saat mengubah status siswa', function () {
    $siswa = buatSiswaDenganPaketTest('Fani Siswa');
    $ortu = User::create([
        'name' => 'Wali Fani',
        'username' => 'wali.fani',
        'email' => 'wali.fani@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
    ]);

    $this->actingAs($ortu)
        ->putJson(route('api.admin.siswa.status.update', ['id' => $siswa->id_siswa]), [
            'status_siswa' => 'Non-Aktif',
        ])
        ->assertStatus(403);
});

test('B-20: Admin dapat mengekspor data induk siswa CSV sesuai filter aktif dan tercatat di audit log', function () {
    $admin = buatAdminSiswaEksporTest();
    buatSiswaDenganPaketTest('Gita Alumni SD', 'SD', 'Alumni');
    buatSiswaDenganPaketTest('Hadi Aktif SD', 'SD', 'Aktif');
    buatSiswaDenganPaketTest('Ira Alumni TK', 'TK', 'Alumni');

    $dirResponse = $this->actingAs($admin)->get(route('admin.siswa.direktori', [
        'jenjang' => 'SD',
        'status_siswa' => 'Alumni',
    ]));
    $dirResponse->assertStatus(200);
    $dirResponse->assertSee('Ekspor CSV');
    $dirResponse->assertSee('Gita Alumni SD');
    $dirResponse->assertDontSee('Hadi Aktif SD');

    $exportResponse = $this->actingAs($admin)->get(route('admin.export.students', [
        'jenjang' => 'SD',
        'status_siswa' => 'Alumni',
    ]));

    $exportResponse->assertStatus(200);
    expect((string) $exportResponse->headers->get('Content-Type'))->toContain('text/csv');

    $csvContent = $exportResponse->streamedContent();
    expect($csvContent)->toContain('Gita Alumni SD');
    expect($csvContent)->not->toContain('Hadi Aktif SD');
    expect($csvContent)->not->toContain('Ira Alumni TK');

    $audit = LogAuditEkspor::latest('id')->first();
    expect($audit)->not->toBeNull();
    expect($audit->jumlah_baris)->toBe(1);
    expect($audit->filter_aktif)->toMatchArray([
        'jenjang' => 'SD',
        'status_siswa' => 'Alumni',
    ]);
});
