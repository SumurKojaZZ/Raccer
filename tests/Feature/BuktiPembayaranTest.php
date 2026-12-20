<?php

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Artisan::call('migrate');
    Storage::fake('local');
});

function createOrtuWithSiswa(int $keluargaId, string $username, string $namaSiswa): array
{
    DB::table('akun_keluarga')->insertOrIgnore([
        'id_keluarga' => $keluargaId,
        'nama_keluarga' => "Keluarga {$keluargaId}",
        'alamat_domisili' => 'Jl. Robotika No. 1',
        'dibuat_pada' => now(),
    ]);

    $idPenggunaOrtu = DB::table('pengguna')->insertGetId([
        'username' => $username,
        'password_hash' => Hash::make('password123'),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    DB::table('orang_tua')->insert([
        'id_keluarga' => $keluargaId,
        'id_pengguna' => $idPenggunaOrtu,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => "Wali {$namaSiswa}",
        'hubungan' => 'Ibu',
        'nomor_whatsapp' => '08123456789'.$keluargaId,
    ]);

    $user = User::create([
        'name' => "Wali {$namaSiswa}",
        'username' => $username,
        'email' => "{$username}@raccer.test",
        'password' => Hash::make('password123'),
        'role' => 'Orang_Tua',
    ]);

    $siswa = Siswa::create([
        'id_keluarga' => $keluargaId,
        'nama_lengkap' => $namaSiswa,
        'nama' => $namaSiswa,
        'nama_wali' => "Wali {$namaSiswa}",
        'program' => 'Junior Robotics',
        'jenis_paket' => 'Semester',
        'total_sesi' => 12,
        'sesi_terpakai' => 0,
        'status_paket' => 'Menunggu Aktivasi',
        'status_pembayaran' => 'Belum Bayar',
    ]);

    return [$user, $siswa];
}

test('orang tua dapat mengunggah bukti pembayaran png/jpg dan admin dapat memeriksanya', function () {
    [$ortu, $siswa] = createOrtuWithSiswa(10, 'wali.andi', 'Andi Pratama');

    $admin = User::create([
        'name' => 'Admin Raccer',
        'username' => 'admin.test',
        'email' => 'admin.test@raccer.test',
        'password' => Hash::make('admin123'),
        'role' => 'Admin',
    ]);

    $file = UploadedFile::fake()->image('bukti-transfer.png', 600, 400);

    $response = $this->actingAs($ortu)
        ->withSession(['role' => 'Orang_Tua', 'id_keluarga' => 10])
        ->post(route('orang-tua.anak.bukti-pembayaran', $siswa->id_siswa), [
            'bukti_pembayaran' => $file,
            'catatan' => 'Transfer BCA Rp 500.000',
        ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $siswa->refresh();
    expect($siswa->bukti_pembayaran)->not->toBeNull();
    Storage::disk('local')->assertExists($siswa->bukti_pembayaran);

    // Admin dapat memeriksa file bukti pembayaran
    $adminView = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->get(route('pembayaran.bukti', $siswa->id_siswa));

    $adminView->assertStatus(200);
});

test('orang tua ditolak saat mengunggah file selain png atau jpg', function () {
    [$ortu, $siswa] = createOrtuWithSiswa(11, 'wali.budi', 'Budi Santoso');

    $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

    $response = $this->actingAs($ortu)
        ->withSession(['role' => 'Orang_Tua', 'id_keluarga' => 11])
        ->postJson(route('orang-tua.anak.bukti-pembayaran', $siswa->id_siswa), [
            'bukti_pembayaran' => $invalidFile,
        ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['bukti_pembayaran']);
});

test('orang tua tidak dapat mengunggah atau melihat bukti pembayaran anak keluarga lain (anti-IDOR)', function () {
    [$ortuA, $siswaA] = createOrtuWithSiswa(21, 'wali.keluarga.a', 'Anak A');
    [$ortuB, $siswaB] = createOrtuWithSiswa(22, 'wali.keluarga.b', 'Anak B');

    $fileB = UploadedFile::fake()->image('bukti-b.jpg');
    $this->actingAs($ortuB)
        ->withSession(['role' => 'Orang_Tua', 'id_keluarga' => 22])
        ->post(route('orang-tua.anak.bukti-pembayaran', $siswaB->id_siswa), [
            'bukti_pembayaran' => $fileB,
        ])->assertRedirect();

    // Orang Tua A mencoba unggah ke Anak B -> 403
    $this->actingAs($ortuA)
        ->withSession(['role' => 'Orang_Tua', 'id_keluarga' => 21])
        ->postJson(route('orang-tua.anak.bukti-pembayaran', $siswaB->id_siswa), [
            'bukti_pembayaran' => UploadedFile::fake()->image('palsu.png'),
        ])->assertStatus(403);

    // Orang Tua A mencoba lihat bukti Anak B -> 403
    $this->actingAs($ortuA)
        ->withSession(['role' => 'Orang_Tua', 'id_keluarga' => 21])
        ->get(route('pembayaran.bukti', $siswaB->id_siswa))
        ->assertStatus(403);
});

test('admin dapat mengunggah bukti pembayaran opsional saat aktivasi paket', function () {
    [$ortu, $siswa] = createOrtuWithSiswa(30, 'wali.citra', 'Citra Dewi');

    $admin = User::create([
        'name' => 'Admin Raccer',
        'username' => 'admin.paket',
        'email' => 'admin.paket@raccer.test',
        'password' => Hash::make('admin123'),
        'role' => 'Admin',
    ]);

    $file = UploadedFile::fake()->image('struk.jpg');

    $response = $this->actingAs($admin)
        ->withSession(['role' => 'Admin'])
        ->post(route('admin.keluarga.aktivasi-paket'), [
            'id_siswa' => $siswa->id_siswa,
            'program' => 'Junior Robotics',
            'jenis_paket' => 'Semester',
            'total_sesi' => 12,
            'status_pembayaran' => 'Lunas',
            'bukti_pembayaran' => $file,
            'catatan' => 'Transfer Mandiri',
            'redirect_to' => 'admin',
        ]);

    $response->assertRedirect(route('admin'));
    $siswa->refresh();
    expect($siswa->bukti_pembayaran)->not->toBeNull();
    Storage::disk('local')->assertExists($siswa->bukti_pembayaran);
});
