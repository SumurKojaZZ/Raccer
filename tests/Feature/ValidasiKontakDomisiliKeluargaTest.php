<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminController;
use App\Models\AkunKeluarga;
use App\Models\OrangTua;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    (new AdminController())->ensureTablesExist();

    if (Schema::hasTable('orang_tua')) {
        OrangTua::query()->delete();
    }
    if (Schema::hasTable('akun_keluarga')) {
        AkunKeluarga::query()->delete();
    }
    if (Schema::hasTable('pengguna')) {
        DB::table('pengguna')->where('role', '!=', 'Admin')->delete();
    }
});

function getAdminTester(): User
{
    return User::factory()->make([
        'id' => 1,
        'name' => 'Admin Operasional',
        'username' => 'admin_arta',
        'email' => 'admin@raccer.com',
        'role' => 'Admin',
    ]);
}

function createDummyKeluarga(): AkunKeluarga
{
    $keluarga = AkunKeluarga::create([
        'nama_keluarga' => 'Keluarga Uji Arta',
        'alamat_domisili' => 'Jl. Salemba Raya No. 10',
        'kelurahan' => 'Kenari',
        'kecamatan' => 'Senen',
        'kota_kabupaten' => 'Jakarta Pusat',
        'dibuat_pada' => now(),
    ]);

    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => 'wali.arta',
        'password_hash' => Hash::make('password123'),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'dibuat_pada' => now(),
    ]);

    OrangTua::create([
        'id_keluarga' => $keluarga->id_keluarga,
        'id_pengguna' => $idPengguna,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => 'Wali Utama Arta',
        'hubungan' => 'Ayah',
        'nomor_whatsapp' => '081234567890',
    ]);

    return $keluarga;
}

// ─────────────────────────────────────────────────────────────────────────────
// Backlog: Tulis unit test validasi format WhatsApp dan alamat domisili tidak boleh kosong
// Pengujian - Arta Maruf Rifaa Ulwan
// ─────────────────────────────────────────────────────────────────────────────

test('validasi menolak jika nomor whatsapp kosong (Arta Maruf Rifaa Ulwan)', function () {
    $admin = getAdminTester();
    $keluarga = createDummyKeluarga();

    $response = $this->actingAs($admin)->putJson("/api/admin/keluarga/{$keluarga->id_keluarga}/update-kontak-domisili", [
        'nomor_whatsapp' => '', // KOSONG -> harus ditolak
        'alamat_domisili' => 'Jl. Percetakan Negara No. 15',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['nomor_whatsapp']);
    $errorMessage = $response->json('errors.nomor_whatsapp.0');
    expect($errorMessage)->toContain('wajib diisi');
});

test('validasi menolak format whatsapp tidak valid: huruf atau salah awalan (Arta Maruf Rifaa Ulwan)', function () {
    $admin = getAdminTester();
    $keluarga = createDummyKeluarga();

    $invalidNumbers = [
        'bukan-nomor-wa',
        '021-5551234',
        '0812', // Terlalu pendek
        '1234567890', // Tidak diawali 08, 62, atau +62
    ];

    foreach ($invalidNumbers as $invalidNumber) {
        $response = $this->actingAs($admin)->putJson("/api/admin/keluarga/{$keluarga->id_keluarga}/update-kontak-domisili", [
            'nomor_whatsapp' => $invalidNumber,
            'alamat_domisili' => 'Jl. Percetakan Negara No. 15',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['nomor_whatsapp']);
        $errorMessage = $response->json('errors.nomor_whatsapp.0');
        expect($errorMessage)->toContain('Format nomor WhatsApp');
    }
});

test('validasi menolak jika alamat domisili kosong (Arta Maruf Rifaa Ulwan)', function () {
    $admin = getAdminTester();
    $keluarga = createDummyKeluarga();

    $response = $this->actingAs($admin)->putJson("/api/admin/keluarga/{$keluarga->id_keluarga}/update-kontak-domisili", [
        'nomor_whatsapp' => '081299998888',
        'alamat_domisili' => '', // KOSONG -> harus ditolak
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['alamat_domisili']);
    $errorMessage = $response->json('errors.alamat_domisili.0');
    expect($errorMessage)->toContain('Alamat domisili keluarga wajib diisi');
});

test('validasi menolak jika alamat domisili melebihi 500 karakter (Arta Maruf Rifaa Ulwan)', function () {
    $admin = getAdminTester();
    $keluarga = createDummyKeluarga();

    $alamatTerlaluPanjang = str_repeat('Alamat Sangat Panjang Sekali ', 30); // > 500 karakter

    $response = $this->actingAs($admin)->putJson("/api/admin/keluarga/{$keluarga->id_keluarga}/update-kontak-domisili", [
        'nomor_whatsapp' => '081299998888',
        'alamat_domisili' => $alamatTerlaluPanjang,
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['alamat_domisili']);
    $errorMessage = $response->json('errors.alamat_domisili.0');
    expect($errorMessage)->toContain('maksimal 500 karakter');
});

test('validasi berhasil dan menyimpan data ketika whatsapp dan alamat domisili valid (Arta Maruf Rifaa Ulwan)', function () {
    $admin = getAdminTester();
    $keluarga = createDummyKeluarga();

    $validWhatsapp = '081298765432';
    $validAlamat = 'Jl. Percetakan Negara No. 45 RT 02/05';

    $response = $this->actingAs($admin)->putJson("/api/admin/keluarga/{$keluarga->id_keluarga}/update-kontak-domisili", [
        'nomor_whatsapp' => $validWhatsapp,
        'alamat_domisili' => $validAlamat,
        'kelurahan' => 'Rawasari',
        'kecamatan' => 'Cempaka Putih',
        'kota_kabupaten' => 'Jakarta Pusat',
    ]);

    $response->assertStatus(200);
    $response->assertJson([
        'success' => true,
    ]);

    $this->assertDatabaseHas('akun_keluarga', [
        'id_keluarga' => $keluarga->id_keluarga,
        'alamat_domisili' => $validAlamat,
        'kelurahan' => 'Rawasari',
    ]);

    $this->assertDatabaseHas('orang_tua', [
        'id_keluarga' => $keluarga->id_keluarga,
        'nomor_whatsapp' => $validWhatsapp,
    ]);
});
