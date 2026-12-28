<?php

use App\Http\Controllers\AdminController;
use App\Models\LogResetKredensial;
use App\Models\ProgramKelas;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buatAdminB08Test(): User
{
    return User::create([
        'name' => 'Admin Raccer',
        'username' => 'admin.b08',
        'email' => 'admin.b08@racer.test',
        'password' => Hash::make('AdminRahasia123!'),
        'role' => 'Admin',
    ]);
}

function buatTutorLengkapTest(string $suffix = 'Rina', string $status = 'Aktif'): array
{
    app(AdminController::class)->ensureTablesExist();

    $username = 'tutor.'.strtolower($suffix);
    $password = 'SandiTutor123!';

    $idPengguna = DB::table('pengguna')->insertGetId([
        'username' => $username,
        'password_hash' => Hash::make($password),
        'role' => 'Tutor',
        'status_aktif' => $status === 'Aktif' ? 1 : 0,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    User::create([
        'name' => 'Kak '.$suffix,
        'username' => $username,
        'email' => $username.'@racer.test',
        'password' => Hash::make($password),
        'role' => 'Tutor',
    ]);

    $tutor = Tutor::create([
        'id_pengguna' => $idPengguna,
        'kode_tutor' => 'TTR-099',
        'nama_lengkap' => $suffix.' Maharani, S.Kom',
        'nama_gelar' => $suffix.' Maharani, S.Kom',
        'nama_panggilan' => 'Kak '.$suffix,
        'nomor_whatsapp' => '081234567891',
        'whatsapp' => '081234567891',
        'email' => $username.'@racer.test',
        'username' => '@'.$username,
        'spesialisasi' => 'SD',
        'jenjang_modul' => 'Junior Robotics (SD)',
        'penempatan' => 'Lab STEM 1',
        'tautan_meeting' => 'https://meet.google.com/abc-defg-hij',
        'status' => $status,
        'dibuat_pada' => now(),
    ]);

    return compact('tutor', 'idPengguna', 'username', 'password');
}

test('B-08: Admin dapat memperbarui profil Tutor dan mereset kata sandi Tutor dengan hash & audit log', function () {
    $admin = buatAdminB08Test();
    $data = buatTutorLengkapTest('Budi');

    $updateRes = $this->actingAs($admin)
        ->putJson(route('api.admin.tutor.update', ['id' => $data['tutor']->id_tutor]), [
            'nama_gelar' => 'Budi Santoso, M.T',
            'whatsapp' => '081299998888',
            'email' => 'budi.baru@racer.test',
            'tautan_meeting' => 'https://meet.google.com/new-meet-123',
            'jenjang_modul' => 'Python for Kids',
            'penempatan' => 'Lab Komputer A',
            'max_kelas_minggu' => '15 Sesi / Minggu',
            'preferensi_mengajar' => 'Senin - Jumat',
        ]);

    $updateRes->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.nama_gelar', 'Budi Santoso, M.T')
        ->assertJsonPath('data.penempatan', 'Lab Komputer A');

    $resetRes = $this->actingAs($admin)
        ->postJson(route('api.admin.tutor.reset-password', ['id' => $data['tutor']->id_tutor]), [
            'password_baru' => 'TutorBaru2026!',
        ]);

    $resetRes->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.password_sementara', 'TutorBaru2026!');

    $newHash = DB::table('pengguna')->where('id_pengguna', $data['idPengguna'])->value('password_hash');
    expect(Hash::check('TutorBaru2026!', $newHash))->toBeTrue();

    $audit = LogResetKredensial::where('aksi', 'reset_password_tutor')
        ->where('target_id', $data['tutor']->id_tutor)
        ->first();
    expect($audit)->not->toBeNull();
    expect($audit->catatan)->not->toContain('TutorBaru2026!');
});

test('B-09: Menonaktifkan akun Tutor memblokir login dan menyembunyikan dari dropdown jadwal baru', function () {
    $admin = buatAdminB08Test();
    $aktif = buatTutorLengkapTest('Sari', 'Aktif');
    $nonaktif = buatTutorLengkapTest('Deni', 'Aktif');

    $this->actingAs($admin)
        ->postJson(route('api.admin.tutor.toggle-status', ['id' => $nonaktif['tutor']->id_tutor]))
        ->assertStatus(200)
        ->assertJsonPath('data.status', 'Nonaktif');

    expect($nonaktif['tutor']->fresh()->status)->toBe('Nonaktif');
    expect(DB::table('pengguna')->where('id_pengguna', $nonaktif['idPengguna'])->value('status_aktif'))->toBe(0);

    $this->post('/login', [
        'username' => $nonaktif['username'],
        'password' => $nonaktif['password'],
    ])->assertSessionHasErrors('username');

    $adminPage = $this->actingAs($admin)->get('/admin');
    $adminPage->assertStatus(200);
    $adminPage->assertSee('Kak Sari');

    $this->actingAs($admin)
        ->postJson(route('api.admin.jadwal.store'), [
            'program' => 'Junior Robotics',
            'lokasi' => 'Lab 1',
            'tutor_pengampu' => 'Kak Deni',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
        ])
        ->assertStatus(422);
});

test('B-05: Admin dapat mengelola katalog jenis program kelas (tambah, ubah, status aktif)', function () {
    $admin = buatAdminB08Test();

    $createRes = $this->actingAs($admin)
        ->postJson(route('api.admin.program-kelas.store'), [
            'nama_program' => 'Drone Coding Explorer',
            'jenjang' => 'SD & SMP',
            'deskripsi' => 'Pemrograman drone otonom.',
        ]);

    $createRes->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.nama_program', 'Drone Coding Explorer')
        ->assertJsonPath('data.status_aktif', true);

    $idProgram = $createRes->json('data.id_program');

    $this->actingAs($admin)
        ->putJson(route('api.admin.program-kelas.update', ['id' => $idProgram]), [
            'nama_program' => 'Drone Coding Pro',
            'jenjang' => 'SMP',
            'deskripsi' => 'Pemrograman drone tingkat lanjut.',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.nama_program', 'Drone Coding Pro');

    $this->actingAs($admin)
        ->postJson(route('api.admin.program-kelas.toggle-status', ['id' => $idProgram]))
        ->assertStatus(200)
        ->assertJsonPath('data.status_aktif', false);

    expect(ProgramKelas::find($idProgram)?->status_aktif)->toBeFalse();

    $this->actingAs($admin)
        ->getJson(route('api.admin.program-kelas.index', ['hanya_aktif' => 1]))
        ->assertStatus(200)
        ->assertJsonMissing(['nama_program' => 'Drone Coding Pro']);
});

test('B-08, B-09, B-05 RBAC: Role non-Admin ditolak 403', function () {
    $data = buatTutorLengkapTest('Tia');
    $ortu = User::create([
        'name' => 'Wali Test',
        'username' => 'wali.b08',
        'email' => 'wali.b08@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
    ]);

    $this->actingAs($ortu)
        ->putJson(route('api.admin.tutor.update', ['id' => $data['tutor']->id_tutor]), [
            'nama_gelar' => 'Hack',
            'whatsapp' => '081234567890',
            'email' => 'hack@racer.test',
            'jenjang_modul' => 'SD',
            'penempatan' => 'Lab',
        ])
        ->assertStatus(403);

    $this->actingAs($ortu)
        ->postJson(route('api.admin.tutor.reset-password', ['id' => $data['tutor']->id_tutor]))
        ->assertStatus(403);

    $this->actingAs($ortu)
        ->postJson(route('api.admin.program-kelas.store'), [
            'nama_program' => 'Illegal Program',
            'jenjang' => 'SD',
        ])
        ->assertStatus(403);
});
