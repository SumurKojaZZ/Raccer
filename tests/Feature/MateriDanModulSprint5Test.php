<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MateriSesi;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MateriDanModulSprint5Test extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $name, string $username, string $role): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username.'@racer.test',
            'password' => Hash::make('Password123!'),
            'role' => $role,
        ]);
    }

    private function createFamilyWithOrtuAndSiswa(string $suffix): array
    {
        $idKeluarga = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga '.$suffix,
            'alamat_domisili' => 'Jl. Robotika No. '.$suffix,
            'dibuat_pada' => now(),
        ]);

        $ortu = $this->createUser('Wali '.$suffix, 'wali.'.strtolower($suffix), 'Orang_Tua');
        $idPenggunaOrtu = DB::table('pengguna')->insertGetId([
            'username' => $ortu->username,
            'password_hash' => Hash::make('Password123!'),
            'role' => 'Orang_Tua',
            'status_aktif' => 1,
            'dibuat_pada' => now(),
        ]);
        DB::table('orang_tua')->insert([
            'id_keluarga' => $idKeluarga,
            'id_pengguna' => $idPenggunaOrtu,
            'jenis_wali' => 'Primary_Parent',
            'nama_lengkap' => $ortu->name,
            'hubungan' => 'Ibu',
            'nomor_whatsapp' => '081234567890',
        ]);

        $siswaUser = $this->createUser('Siswa '.$suffix, 'siswa.'.strtolower($suffix), 'Siswa');
        $idPenggunaSiswa = DB::table('pengguna')->insertGetId([
            'username' => $siswaUser->username,
            'password_hash' => Hash::make('123456'),
            'role' => 'Siswa',
            'status_aktif' => 1,
            'dibuat_pada' => now(),
        ]);
        $siswa = Siswa::create([
            'id_keluarga' => $idKeluarga,
            'id_pengguna' => $idPenggunaSiswa,
            'nama' => 'Siswa '.$suffix,
            'nama_lengkap' => 'Siswa '.$suffix,
            'nama_panggilan' => $suffix,
            'jenjang' => 'SD',
            'kelas' => '4',
            'tanggal_lahir' => '2016-05-10',
            'program' => 'Junior Robotics',
            'paket_belajar' => 'Junior Robotics - 1 Semester',
            'total_sesi' => 12,
            'sesi_terpakai' => 0,
            'status_paket' => 'Aktif',
            'status_siswa' => 'Aktif',
        ]);

        return ['ortu' => $ortu, 'siswaUser' => $siswaUser, 'siswa' => $siswa];
    }

    public function test_tutor_can_create_toggle_and_delete_materi_with_non_public_module(): void
    {
        Storage::fake('local');
        $tutor = $this->createUser('Kak Dimas', 'tutor.dimas', 'Tutor');
        $otherTutor = $this->createUser('Kak Reza', 'tutor.reza', 'Tutor');

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'status' => 'Terjadwal',
        ]);

        $file = UploadedFile::fake()->create('modul-sensor.pdf', 1024, 'application/pdf');

        $this->actingAs($otherTutor)->postJson("/api/tutor/jadwal/{$jadwal->id}/materi", [
            'judul_topik' => 'Materi Ilegal',
        ])->assertForbidden();

        $res = $this->actingAs($tutor)->post("/api/tutor/jadwal/{$jadwal->id}/materi", [
            'judul_topik' => 'Pengenalan Sensor Ultrasonik',
            'deskripsi' => 'Membaca jarak objek menggunakan HC-SR04.',
            'is_tuntas' => 0,
            'modul' => $file,
        ], ['Accept' => 'application/json']);

        $res->assertCreated()
            ->assertJsonPath('data.judul_topik', 'Pengenalan Sensor Ultrasonik')
            ->assertJsonPath('data.is_tuntas', false);

        $materi = MateriSesi::firstOrFail();
        Storage::disk('local')->assertExists($materi->modul_path);

        $this->actingAs($tutor)->patchJson("/api/tutor/materi/{$materi->id}/tuntas", [
            'is_tuntas' => true,
        ])->assertOk()->assertJsonPath('data.is_tuntas', true);

        $this->actingAs($otherTutor)->patchJson("/api/tutor/materi/{$materi->id}/tuntas")->assertForbidden();
        $this->actingAs($otherTutor)->deleteJson("/api/tutor/materi/{$materi->id}")->assertForbidden();
        $this->actingAs($otherTutor)->get("/materi/{$materi->id}/download")->assertForbidden();

        $this->actingAs($tutor)->deleteJson("/api/tutor/materi/{$materi->id}")->assertOk();
        Storage::disk('local')->assertMissing($materi->modul_path);
        $this->assertDatabaseMissing('materi_sesi', ['id' => $materi->id]);
    }

    public function test_upload_validation_rejects_invalid_extension_and_oversized_file(): void
    {
        Storage::fake('local');
        $tutor = $this->createUser('Kak Sarah', 'tutor.sarah', 'Tutor');

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Sarah',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'status' => 'Terjadwal',
        ]);

        $badFile = UploadedFile::fake()->create('shell.php', 10, 'text/x-php');
        $this->actingAs($tutor)->post("/api/tutor/jadwal/{$jadwal->id}/materi", [
            'judul_topik' => 'Uji File Berbahaya',
            'modul' => $badFile,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['modul']);

        $bigFile = UploadedFile::fake()->create('terlalu-besar.pdf', 6000, 'application/pdf');
        $this->actingAs($tutor)->post("/api/tutor/jadwal/{$jadwal->id}/materi", [
            'judul_topik' => 'Uji File Terlalu Besar',
            'modul' => $bigFile,
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['modul']);
    }

    public function test_orang_tua_and_siswa_can_preview_and_download_only_enrolled_modules_anti_idor(): void
    {
        Storage::fake('local');
        $tutor = $this->createUser('Kak Budi', 'tutor.budi', 'Tutor');
        $familyA = $this->createFamilyWithOrtuAndSiswa('Alya');
        $familyB = $this->createFamilyWithOrtuAndSiswa('Bima');

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Budi',
            'tutor_pengampu' => 'Kak Budi',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:30',
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '14:30',
            'status' => 'Terjadwal',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $familyA['siswa']->id_siswa,
            'status_kehadiran' => 'Terdaftar',
        ]);

        $image = UploadedFile::fake()->image('modul-robot-lucu.png', 800, 600);
        $this->actingAs($tutor)->post("/api/tutor/jadwal/{$jadwal->id}/materi", [
            'judul_topik' => 'Merakit Roda Robot <script>alert(1)</script>',
            'deskripsi' => 'Panduan bergambar langkah demi langkah.',
            'is_tuntas' => 1,
            'modul' => $image,
        ], ['Accept' => 'application/json'])->assertCreated();

        $materi = MateriSesi::firstOrFail();

        $this->actingAs($familyA['ortu'])->get('/orang-tua')
            ->assertOk()
            ->assertSee('Merakit Roda Robot <script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Unduh Modul');
        $this->actingAs($familyA['ortu'])->getJson("/api/orang-tua/anak/{$familyA['siswa']->id_siswa}/materi")
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->actingAs($familyA['ortu'])->get("/materi/{$materi->id}/preview")->assertOk();
        $this->actingAs($familyA['ortu'])->get("/materi/{$materi->id}/download")->assertOk();

        $this->actingAs($familyA['siswaUser'])->get('/siswa')
            ->assertOk()
            ->assertSee('Modul &amp; Materi Belajarku', false)
            ->assertSee('Merakit Roda Robot <script>alert(1)</script>');
        $this->actingAs($familyA['siswaUser'])->getJson('/api/siswa/materi')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->actingAs($familyA['siswaUser'])->get("/materi/{$materi->id}/preview")->assertOk();
        $this->actingAs($familyA['siswaUser'])->get("/materi/{$materi->id}/download")->assertOk();

        $this->actingAs($familyB['ortu'])->getJson("/api/orang-tua/anak/{$familyA['siswa']->id_siswa}/materi")->assertForbidden();
        $this->actingAs($familyB['ortu'])->get("/materi/{$materi->id}/download")->assertForbidden();
        $this->actingAs($familyB['ortu'])->get("/materi/{$materi->id}/preview")->assertForbidden();
        $this->actingAs($familyB['siswaUser'])->get("/materi/{$materi->id}/download")->assertForbidden();
        $this->actingAs($familyB['siswaUser'])->get("/materi/{$materi->id}/preview")->assertForbidden();
    }
}
