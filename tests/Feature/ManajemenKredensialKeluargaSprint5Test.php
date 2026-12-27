<?php

use App\Models\LogResetKredensial;
use App\Models\OrangTua;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buatAdminTest(): User
{
    return User::create([
        'name' => 'Admin Raccer',
        'username' => 'admin.test',
        'email' => 'admin.test@racer.test',
        'password' => Hash::make('AdminRahasia123!'),
        'role' => 'Admin',
    ]);
}

function buatKeluargaLengkapTest(string $suffix, string $wa = '081234567890'): array
{
    $idKeluarga = DB::table('akun_keluarga')->insertGetId([
        'nama_keluarga' => 'Keluarga '.$suffix,
        'alamat_domisili' => 'Jl. Robotika No. '.$suffix,
        'kota_kabupaten' => 'Jakarta',
        'dibuat_pada' => now(),
    ]);

    $passwordWali = 'SandiLama123!';
    $usernameWali = 'wali.'.strtolower($suffix);
    $ortuUser = User::create([
        'name' => 'Wali '.$suffix,
        'username' => $usernameWali,
        'email' => $usernameWali.'@racer.test',
        'password' => Hash::make($passwordWali),
        'role' => 'Orang_Tua',
    ]);

    $idPenggunaOrtu = DB::table('pengguna')->insertGetId([
        'username' => $usernameWali,
        'password_hash' => Hash::make($passwordWali),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $orangTua = OrangTua::create([
        'id_keluarga' => $idKeluarga,
        'id_pengguna' => $idPenggunaOrtu,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => 'Wali '.$suffix,
        'hubungan' => 'Ibu',
        'nomor_whatsapp' => $wa,
    ]);

    $pinAnak = '749283';
    $usernameAnak = 'anak.'.strtolower($suffix);
    $idPenggunaAnak = DB::table('pengguna')->insertGetId([
        'username' => $usernameAnak,
        'password_hash' => Hash::make($pinAnak),
        'role' => 'Siswa',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    $siswa = Siswa::create([
        'id_keluarga' => $idKeluarga,
        'id_pengguna' => $idPenggunaAnak,
        'nama_lengkap' => 'Siswa '.$suffix,
        'nama_panggilan' => 'Anak'.$suffix,
        'jenjang' => 'SD',
        'kelas' => '4',
        'program' => 'Junior Robotics',
        'status_siswa' => 'Aktif',
        'pin_hash' => Hash::make($pinAnak),
    ]);

    return compact('idKeluarga', 'ortuUser', 'orangTua', 'idPenggunaOrtu', 'passwordWali', 'siswa', 'idPenggunaAnak', 'usernameAnak', 'pinAnak');
}

test('B-17: Admin dapat membuat tautan wa.me kredensial Akun Keluarga tanpa password plaintext lama', function () {
    $admin = buatAdminTest();
    $kel = buatKeluargaLengkapTest('Alpha', '081299887766');

    $response = $this->actingAs($admin)
        ->postJson(route('api.admin.keluarga.kirim-whatsapp', ['id' => $kel['idKeluarga']]));

    $response->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.whatsapp_target', '6281299887766');

    $waUrl = $response->json('data.wa_url');
    $preview = $response->json('data.message_preview');

    expect($waUrl)->toStartWith('https://wa.me/6281299887766?text=');
    expect($preview)->toContain('wali.alpha');
    expect($preview)->toContain('anak.alpha');
    expect($preview)->not->toContain($kel['passwordWali']);
    expect($preview)->not->toContain($kel['pinAnak']);

    expect(LogResetKredensial::where('aksi', 'kirim_wa_kredensial')->where('id_keluarga', $kel['idKeluarga'])->exists())->toBeTrue();
});

test('B-18: Admin dapat mereset kata sandi Orang Tua dan PIN 6 digit Anak dengan hash dan audit log', function () {
    $admin = buatAdminTest();
    $kel = buatKeluargaLengkapTest('Beta');

    $resOrtu = $this->actingAs($admin)
        ->postJson(route('api.admin.orang-tua.reset-password', ['id' => $kel['orangTua']->id_orang_tua]), [
            'password_baru' => 'SandiBaru99!',
        ]);

    $resOrtu->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.password_sementara', 'SandiBaru99!');

    $newOrtuHash = DB::table('pengguna')->where('id_pengguna', $kel['idPenggunaOrtu'])->value('password_hash');
    expect(Hash::check('SandiBaru99!', $newOrtuHash))->toBeTrue();

    $logOrtu = LogResetKredensial::where('aksi', 'reset_password_orang_tua')
        ->where('target_id', $kel['orangTua']->id_orang_tua)
        ->first();
    expect($logOrtu)->not->toBeNull();
    expect($logOrtu->catatan)->not->toContain('SandiBaru99!');

    $resPin = $this->actingAs($admin)
        ->postJson(route('api.admin.siswa.reset-pin', ['id' => $kel['siswa']->id_siswa]), [
            'pin_baru' => '654321',
        ]);

    $resPin->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.pin_sementara', '654321');

    $kel['siswa']->refresh();
    $newSiswaHash = DB::table('pengguna')->where('id_pengguna', $kel['idPenggunaAnak'])->value('password_hash');
    expect(Hash::check('654321', $kel['siswa']->pin_hash))->toBeTrue();
    expect(Hash::check('654321', $newSiswaHash))->toBeTrue();

    $logPin = LogResetKredensial::where('aksi', 'reset_pin_siswa')
        ->where('target_id', $kel['siswa']->id_siswa)
        ->first();
    expect($logPin)->not->toBeNull();
    expect($logPin->catatan)->not->toContain('654321');
});

test('B-18 & B-17 RBAC: Role non-Admin ditolak 403 saat mencoba reset kredensial atau kirim WA', function () {
    $kel = buatKeluargaLengkapTest('Gamma');

    $this->actingAs($kel['ortuUser'])
        ->postJson(route('api.admin.keluarga.kirim-whatsapp', ['id' => $kel['idKeluarga']]))
        ->assertStatus(403);

    $this->actingAs($kel['ortuUser'])
        ->postJson(route('api.admin.siswa.reset-pin', ['id' => $kel['siswa']->id_siswa]))
        ->assertStatus(403);
});

test('B-44: Orang Tua dapat mengubah kata sandi mandiri dengan verifikasi sandi lama', function () {
    $kel = buatKeluargaLengkapTest('Delta');

    $this->actingAs($kel['ortuUser'])
        ->putJson(route('api.orang-tua.password.update'), [
            'password_lama' => 'SalahTotal123!',
            'password_baru' => 'SandiMandiri88!',
            'password_baru_confirmation' => 'SandiMandiri88!',
        ])
        ->assertStatus(422);

    $this->actingAs($kel['ortuUser'])
        ->putJson(route('api.orang-tua.password.update'), [
            'password_lama' => $kel['passwordWali'],
            'password_baru' => 'SandiMandiri88!',
            'password_baru_confirmation' => 'SandiMandiri88!',
        ])
        ->assertStatus(200)
        ->assertJsonPath('success', true);

    $updatedHash = DB::table('pengguna')->where('id_pengguna', $kel['idPenggunaOrtu'])->value('password_hash');
    expect(Hash::check('SandiMandiri88!', $updatedHash))->toBeTrue();
    expect(Hash::check('SandiMandiri88!', $kel['ortuUser']->fresh()->password))->toBeTrue();
});

test('B-45: Orang Tua melihat struktur Akun Keluarga serta username & PIN anak dimasking dan anti-IDOR', function () {
    $kelA = buatKeluargaLengkapTest('Epsilon');
    $kelB = buatKeluargaLengkapTest('Zeta');

    $resPortal = $this->actingAs($kelA['ortuUser'])->get('/orang-tua');
    $resPortal->assertStatus(200);
    $resPortal->assertSee('Struktur Akun Keluarga');
    $resPortal->assertSee('anak.epsilon');
    $resPortal->assertSee('••••••');
    $resPortal->assertDontSee($kelA['pinAnak']);

    $resStruktur = $this->actingAs($kelA['ortuUser'])
        ->getJson(route('api.orang-tua.keluarga.struktur'));

    $resStruktur->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.keluarga.id_keluarga', $kelA['idKeluarga'])
        ->assertJsonPath('data.anak.0.username', 'anak.epsilon')
        ->assertJsonPath('data.anak.0.pin_masked', '••••••');

    $this->actingAs($kelA['ortuUser'])
        ->getJson(route('api.orang-tua.keluarga.struktur.show', ['id' => $kelB['idKeluarga']]))
        ->assertStatus(403);
});
