<?php

use App\Http\Controllers\AdminController;
use App\Models\AkunKeluarga;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    (new AdminController())->ensureTablesExist();
});

/**
 * Helper untuk membuat akun Admin tester dan data Akun Keluarga.
 */
function siapkanAdminDanKeluarga(): array
{
    $admin = User::updateOrCreate(
        ['username' => 'admin_tester'],
        [
            'name' => 'Admin Tester',
            'email' => 'admin.tester@raccer.com',
            'password' => Hash::make('admin123'),
            'role' => 'Admin',
        ]
    );

    $keluarga = AkunKeluarga::create([
        'nama_keluarga' => 'Keluarga Kenzo Pratama',
        'alamat_domisili' => 'Jl. Robotika No. 8',
    ]);

    return [$admin, $keluarga];
}

describe('Validasi PIN Angka Tepat 6 Digit Siswa (B-14 Kredensial Siswa)', function () {

    test('1. Validasi Sukses: PIN tepat 6 digit angka (0-9) berhasil diterima dan disimpan sebagai hash aman (201 Created)', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        // Input data siswa dengan PIN tepat 6 digit angka numerik ("123456")
        $response = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Kenzo Pratama',
            'jenjang' => 'SD',
            'kelas' => '3',
            'username' => 'kenzo.pratama',
            'pin' => '123456',
            'program' => 'Junior Robotics',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        // Verifikasi data siswa tersimpan
        $siswa = Siswa::where('nama_lengkap', 'Kenzo Pratama')->first();
        expect($siswa)->not->toBeNull();

        // Verifikasi akun pengguna siswa dibuat dengan password_hash yang cocok dengan PIN
        $penggunaSiswa = DB::table('pengguna')->where('username', 'kenzo.pratama')->first();
        expect($penggunaSiswa)->not->toBeNull();
        expect(Hash::check('123456', $penggunaSiswa->password_hash))->toBeTrue();

        // Pastikan PIN tidak disimpan sebagai plain text
        expect($penggunaSiswa->password_hash)->not->toBe('123456');
    });

    test('2. Penolakan Huruf: Sistem menolak PIN yang mengandung karakter huruf alfabet (422 Unprocessable Content)', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        // Kasus A: PIN 6 karakter namun berakhiran huruf ("12345a")
        $resHurufAkhir = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Tester A',
            'jenjang' => 'SD',
            'username' => 'anak.huruf1',
            'pin' => '12345a',
        ]);
        $resHurufAkhir->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
        expect($resHurufAkhir->json('errors.pin.0'))->toContain('PIN harus berupa angka tepat 6 digit');

        // Kasus B: PIN seluruhnya huruf alfabet ("abcdef")
        $resSemuaHuruf = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Tester B',
            'jenjang' => 'SD',
            'username' => 'anak.huruf2',
            'pin' => 'abcdef',
        ]);
        $resSemuaHuruf->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
        expect($resSemuaHuruf->json('errors.pin.0'))->toContain('PIN harus berupa angka tepat 6 digit');

        // Kasus C: Huruf di tengah angka ("12AB56")
        $resHurufTengah = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Tester C',
            'jenjang' => 'SD',
            'username' => 'anak.huruf3',
            'pin' => '12AB56',
        ]);
        $resHurufTengah->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
    });

    test('3. Penolakan Simbol: Sistem menolak PIN yang mengandung karakter khusus, tanda baca, atau spasi (422 Unprocessable Content)', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        // Kasus A: Simbol strip ("12-456")
        $resStrip = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Simbol Strip',
            'jenjang' => 'SD',
            'username' => 'anak.strip',
            'pin' => '12-456',
        ]);
        $resStrip->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
        expect($resStrip->json('errors.pin.0'))->toContain('PIN harus berupa angka tepat 6 digit');

        // Kasus B: Karakter khusus @ ("123@56")
        $resAt = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Simbol At',
            'jenjang' => 'SD',
            'username' => 'anak.at',
            'pin' => '123@56',
        ]);
        $resAt->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);

        // Kasus C: Spasi di tengah angka ("12 456")
        $resSpasi = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Simbol Spasi',
            'jenjang' => 'SD',
            'username' => 'anak.spasi',
            'pin' => '12 456',
        ]);
        $resSpasi->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);

        // Kasus D: Tanda seru dan pagar ("#1234!")
        $resPagar = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Simbol Pagar',
            'jenjang' => 'SD',
            'username' => 'anak.pagar',
            'pin' => '#1234!',
        ]);
        $resPagar->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
    });

    test('4. Penolakan Kurang dari 6 Digit: Sistem menolak PIN yang panjangnya kurang dari 6 digit (422 Unprocessable Content)', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        // Kasus A: 5 digit angka ("12345")
        $res5 = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak 5 Digit',
            'jenjang' => 'SD',
            'username' => 'anak.digit5',
            'pin' => '12345',
        ]);
        $res5->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
        expect($res5->json('errors.pin.0'))->toContain('PIN harus berupa angka tepat 6 digit');

        // Kasus B: 4 digit angka ("1234")
        $res4 = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak 4 Digit',
            'jenjang' => 'SD',
            'username' => 'anak.digit4',
            'pin' => '1234',
        ]);
        $res4->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);

        // Kasus C: 1 digit angka ("9")
        $res1 = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak 1 Digit',
            'jenjang' => 'SD',
            'username' => 'anak.digit1',
            'pin' => '9',
        ]);
        $res1->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
    });

    test('5. Penolakan Lebih dari 6 Digit: Sistem menolak PIN yang panjangnya melebihi 6 digit (422 Unprocessable Content)', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        // Kasus A: 7 digit angka ("1234567")
        $res7 = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak 7 Digit',
            'jenjang' => 'SD',
            'username' => 'anak.digit7',
            'pin' => '1234567',
        ]);
        $res7->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
        expect($res7->json('errors.pin.0'))->toContain('PIN harus berupa angka tepat 6 digit');

        // Kasus B: 8 digit angka ("12345678")
        $res8 = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak 8 Digit',
            'jenjang' => 'SD',
            'username' => 'anak.digit8',
            'pin' => '12345678',
        ]);
        $res8->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);

        // Kasus C: 10 digit angka ("1234567890")
        $res10 = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak 10 Digit',
            'jenjang' => 'SD',
            'username' => 'anak.digit10',
            'pin' => '1234567890',
        ]);
        $res10->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
    });

    test('6. Penolakan PIN Kosong: Sistem menolak jika field PIN tidak diisi atau string kosong (422)', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        $resKosong = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak PIN Kosong',
            'jenjang' => 'SD',
            'username' => 'anak.kosong',
            'pin' => '',
        ]);

        $resKosong->assertStatus(422)
            ->assertJsonValidationErrors(['pin']);
    });

    test('7. Keamanan Hash: PIN 6 digit disimpan sebagai hash Bcrypt dan tidak pernah disimpan sebagai plaintext', function () {
        [$admin, $keluarga] = siapkanAdminDanKeluarga();

        $pinInput = '839201';
        $res = $this->actingAs($admin)->postJson("/api/admin/keluarga/{$keluarga->id_keluarga}/siswa", [
            'nama_lengkap' => 'Anak Hash Security',
            'jenjang' => 'SD',
            'username' => 'anak.hash.sec',
            'pin' => $pinInput,
        ]);

        $res->assertStatus(201);

        $pengguna = DB::table('pengguna')->where('username', 'anak.hash.sec')->first();
        expect($pengguna)->not->toBeNull();

        // Pastikan hash diawali tanda Bcrypt ($2y$)
        expect($pengguna->password_hash)->toStartWith('$2y$');
        expect($pengguna->password_hash)->not->toBe($pinInput);
        expect(Hash::check($pinInput, $pengguna->password_hash))->toBeTrue();
    });

});
