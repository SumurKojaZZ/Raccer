<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    Artisan::call('migrate');
});

test('guest cannot access tutor management page', function () {
    $response = $this->get('/admin/tutor');
    $response->assertRedirect('/login');
});

test('authenticated user can view tutor management page with active tutors list', function () {
    $user = User::factory()->make(['id' => 1, 'name' => 'Admin Operasional', 'email' => 'admin@racer-robotic.id']);

    \Illuminate\Support\Facades\Schema::table('tutor', function (\Illuminate\Database\Schema\Blueprint $table) {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('tutor', 'kode_tutor')) {
            $table->string('kode_tutor')->nullable();
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('tutor', 'nama_gelar')) {
            $table->string('nama_gelar', 150)->nullable();
        }
        if (!\Illuminate\Support\Facades\Schema::hasColumn('tutor', 'jenjang_modul')) {
            $table->string('jenjang_modul', 100)->nullable();
        }
    });

    $p1 = \Illuminate\Support\Facades\DB::table('pengguna')->insertGetId(['username' => 'tutor.budi', 'password_hash' => 'hash', 'role' => 'Tutor', 'status_aktif' => 1, 'jumlah_gagal_login' => 0, 'dibuat_pada' => now()]);
    $p2 = \Illuminate\Support\Facades\DB::table('pengguna')->insertGetId(['username' => 'tutor.dina', 'password_hash' => 'hash', 'role' => 'Tutor', 'status_aktif' => 1, 'jumlah_gagal_login' => 0, 'dibuat_pada' => now()]);
    $p3 = \Illuminate\Support\Facades\DB::table('pengguna')->insertGetId(['username' => 'tutor.rizky', 'password_hash' => 'hash', 'role' => 'Tutor', 'status_aktif' => 1, 'jumlah_gagal_login' => 0, 'dibuat_pada' => now()]);

    \App\Models\Tutor::insert([
        [
            'id_pengguna' => $p1,
            'kode_tutor' => 'TTR-001',
            'nama_lengkap' => 'Budi Santoso, S.T.',
            'nama_gelar' => 'Budi Santoso, S.T.',
            'nama_panggilan' => 'Kak Budi',
            'nomor_whatsapp' => '0812-3456-7890',
            'jenjang_modul' => 'Level 1: Building (TK/SD)',
            'spesialisasi' => 'SD',
            'status' => 'Aktif',
        ],
        [
            'id_pengguna' => $p2,
            'kode_tutor' => 'TTR-002',
            'nama_lengkap' => 'Dina Pratiwi, S.Kom.',
            'nama_gelar' => 'Dina Pratiwi, S.Kom.',
            'nama_panggilan' => 'Kak Dina',
            'nomor_whatsapp' => '0813-9876-5432',
            'jenjang_modul' => 'Level 2: Sensor (SD/SMP)',
            'spesialisasi' => 'SD',
            'status' => 'Aktif',
        ],
        [
            'id_pengguna' => $p3,
            'kode_tutor' => 'TTR-003',
            'nama_lengkap' => 'Rizky Pratama, M.T.',
            'nama_gelar' => 'Rizky Pratama, M.T.',
            'nama_panggilan' => 'Kak Rizky',
            'nomor_whatsapp' => '0819-2233-4455',
            'jenjang_modul' => 'Level 3: Controller (SMP/SMA)',
            'spesialisasi' => 'SD',
            'status' => 'Aktif',
        ],
    ]);

    $response = $this->actingAs($user)->get('/admin/tutor');

    $response->assertStatus(200);
    $response->assertSee('Data & Manajemen Akun Tutor', false);
    $response->assertSee('Total Tutor Terdaftar');
    $response->assertSee('Tutor Aktif Mengajar');
    $response->assertSee('Sesi Mengajar Hari ini');
    $response->assertSee('Kapasitas Sesi Mengajar');
    $response->assertSee('Tambah Tutor');
    $response->assertSee('Budi Santoso, S.T.');
    $response->assertSee('Dina Pratiwi, S.Kom.');
    $response->assertSee('Rizky Pratama, M.T.');
    $response->assertSee('TTR-001');
    $response->assertSee('TTR-002');
    $response->assertSee('TTR-003');
    $response->assertSee('Kak Budi');
    $response->assertSee('Kak Dina');
    $response->assertSee('Kak Rizky');
    $response->assertSee('Level 1: Building (TK/SD)');
    $response->assertSee('Level 2: Sensor (SD/SMP)');
    $response->assertSee('Level 3: Controller (SMP/SMA)');
});

test('validation fails when submitting empty tutor form', function () {
    $user = User::factory()->make(['id' => 1, 'name' => 'Admin Operasional', 'email' => 'admin@racer-robotic.id']);

    $response = $this->actingAs($user)->post('/admin/tutor', []);

    $response->assertSessionHasErrors([
        'nama_gelar',
        'whatsapp',
        'email',
        'tautan_meeting',
        'jenjang_modul',
        'penempatan',
        'kata_sandi_sementara',
    ]);
});

test('validation succeeds and redirects when submitting valid tutor form', function () {
    $user = User::factory()->make(['id' => 1, 'name' => 'Admin Operasional', 'email' => 'admin@racer-robotic.id']);

    $response = $this->actingAs($user)->post('/admin/tutor', [
        'nama_gelar' => 'Ahmad Fauzi, S.T.',
        'whatsapp' => '+62 813-4567-8901',
        'email' => 'ahmad.fauzi@racer.id',
        'tautan_meeting' => 'https://meet.google.com/rcr-fauzi',
        'jenjang_modul' => 'Level 3: Controller (SMP/SMA)',
        'penempatan' => 'Lab B - Robotics Hub',
        'max_kelas_minggu' => '12 Sesi Kelas / Minggu',
        'preferensi_mengajar' => 'Akhir Pekan + Sore Hari',
        'kata_sandi_sementara' => 'RacerTutor2026!',
    ]);

    $response->assertRedirect('/admin/tutor');
    $response->assertSessionHas('success');
});

test('newly created tutor can login with email and temporary password to tutor portal', function () {
    $admin = User::factory()->make(['id' => 1, 'name' => 'Admin', 'username' => 'admin', 'email' => 'admin@raccer.com']);

    $tutorEmail = 'budi.baru@racer.id';
    $tempPassword = 'PasswordTutorBaru2026!';

    // Buat tutor baru via admin
    $createResponse = $this->actingAs($admin)->post('/admin/tutor', [
        'nama_gelar' => 'Budi Baru, S.Kom.',
        'whatsapp' => '081299887766',
        'email' => $tutorEmail,
        'tautan_meeting' => 'https://meet.google.com/budi-baru',
        'jenjang_modul' => 'Level 1: Building (TK/SD)',
        'penempatan' => 'Lab A - Jakarta Pusat',
        'max_kelas_minggu' => '10 Sesi',
        'preferensi_mengajar' => 'Sabtu & Minggu',
        'kata_sandi_sementara' => $tempPassword,
    ]);
    $createResponse->assertRedirect('/admin/tutor');

    $tutorRecord = DB::table('tutor')->where('email', $tutorEmail)->first();
    expect($tutorRecord)->not->toBeNull();

    // Logout admin
    auth()->logout();

    // Login menggunakan email sekarang ditolak (login hanya dengan username)
    $emailLoginResponse = $this->post('/login', [
        'username' => $tutorEmail,
        'password' => $tempPassword,
    ]);
    $emailLoginResponse->assertSessionHasErrors('username');
    expect(auth()->check())->toBeFalse();

    // Login sebagai tutor baru menggunakan username
    $loginResponse = $this->post('/login', [
        'username' => $tutorRecord->username,
        'password' => $tempPassword,
    ]);

    $loginResponse->assertRedirect(route('tutor'));
    expect(auth()->check())->toBeTrue();
    expect(session('role'))->toBe('Tutor');
});
