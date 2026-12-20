<?php

namespace Tests\Feature;

use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DirektoriSiswaSprint4Test extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $name, string $username, string $role): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@racer.test',
            'password' => Hash::make('Password123!'),
            'role' => $role,
        ]);
    }

    private function seedStudentDataset(): array
    {
        $keluargaA = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga Nusantara',
            'alamat_domisili' => 'Jl. Merdeka No. 10',
            'dibuat_pada' => now(),
        ]);

        $idPenggunaWaliA = DB::table('pengguna')->insertGetId([
            'username' => 'wali.nusantara',
            'password_hash' => Hash::make('Password123!'),
            'role' => 'Orang_Tua',
            'status_aktif' => 1,
            'jumlah_gagal_login' => 0,
            'dibuat_pada' => now(),
        ]);

        DB::table('orang_tua')->insert([
            'id_keluarga' => $keluargaA,
            'id_pengguna' => $idPenggunaWaliA,
            'jenis_wali' => 'Primary_Parent',
            'nama_lengkap' => 'Ibu Sari Dewi',
            'hubungan' => 'Ibu',
            'nomor_whatsapp' => '081234567891',
        ]);

        $siswaA = Siswa::create([
            'id_keluarga' => $keluargaA,
            'nama_lengkap' => 'Alya Putri',
            'nama_panggilan' => 'Alya',
            'nisn' => '0011223344',
            'jenjang' => 'SD',
            'kelas' => '4',
            'status_siswa' => 'Aktif',
            'nama' => 'Alya Putri',
            'program' => 'Junior Robotics',
            'paket_belajar' => 'Junior Robotics · Semester (12 Sesi)',
            'total_sesi' => 12,
            'sesi_terpakai' => 3,
            'status_paket' => 'Aktif',
            'status_pembayaran' => 'Lunas',
        ]);

        $keluargaB = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga Bintang',
            'alamat_domisili' => 'Jl. Sudirman No. 5',
            'dibuat_pada' => now(),
        ]);

        $siswaB = Siswa::create([
            'id_keluarga' => $keluargaB,
            'nama_lengkap' => 'Rafa Pratama',
            'nama_panggilan' => 'Rafa',
            'nisn' => '0055667788',
            'jenjang' => 'TK',
            'kelas' => 'B',
            'status_siswa' => 'Aktif',
            'nama' => 'Rafa Pratama',
            'nama_wali' => 'Bapak Andi',
            'program' => 'Robotic Scratch',
            'paket_belajar' => 'Robotic Scratch · Bulanan (4 Sesi)',
            'total_sesi' => 4,
            'sesi_terpakai' => 4,
            'status_paket' => 'Selesai',
            'status_pembayaran' => 'Lunas',
        ]);

        return [$siswaA, $siswaB];
    }

    public function test_b16_admin_can_view_direktori_siswa_page_and_api_with_complete_fields(): void
    {
        $admin = $this->createUserWithRole('Admin Racer', 'admin.racer', 'Admin');
        $this->seedStudentDataset();

        // HTML view
        $this->actingAs($admin)->get('/admin/siswa')
            ->assertStatus(200)
            ->assertSee('Direktori Data Induk Siswa')
            ->assertSee('Alya Putri')
            ->assertSee('Ibu Sari Dewi')
            ->assertSee('081234567891')
            ->assertSee('Sisa 9 sesi')
            ->assertSee('Rafa Pratama');

        // JSON API
        $res = $this->actingAs($admin)->getJson('/api/admin/siswa/direktori');
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 2);

        $data = collect($res->json('data'));
        $alya = $data->firstWhere('nama_lengkap', 'Alya Putri');
        $this->assertNotNull($alya);
        $this->assertSame('SD', $alya['jenjang']);
        $this->assertSame('Ibu Sari Dewi', $alya['nama_wali']);
        $this->assertSame('081234567891', $alya['nomor_whatsapp']);
        $this->assertSame('Junior Robotics', $alya['program']);
        $this->assertSame(9, $alya['sisa_kuota']);
        $this->assertSame('Aktif', $alya['status_paket']);
    }

    public function test_b16_search_and_filters_work_and_empty_state_shown_when_no_match(): void
    {
        $admin = $this->createUserWithRole('Admin Racer', 'admin.racer', 'Admin');
        $this->seedStudentDataset();

        // Cari berdasarkan nama keluarga
        $this->actingAs($admin)->getJson('/api/admin/siswa?q=Nusantara')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nama_lengkap', 'Alya Putri');

        // Filter jenjang + status paket
        $this->actingAs($admin)->getJson('/api/admin/siswa?jenjang=TK&status_paket=Selesai')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nama_lengkap', 'Rafa Pratama');

        // Filter program
        $this->actingAs($admin)->getJson('/api/admin/siswa?program=Robotic+Scratch')
            ->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.nama_lengkap', 'Rafa Pratama');

        // Tidak ada yang cocok -> empty state informatif
        $this->actingAs($admin)->get('/admin/siswa?q=TidakAdaSiswaXYZ')
            ->assertStatus(200)
            ->assertSee('Tidak ada siswa yang cocok');
    }

    public function test_b16_security_blocks_non_admin_unauthenticated_and_handles_sqli_safely(): void
    {
        $admin = $this->createUserWithRole('Admin Racer', 'admin.racer', 'Admin');
        $tutor = $this->createUserWithRole('Kak Dimas', 'tutor.dimas', 'Tutor');
        $ortu = $this->createUserWithRole('Wali Test', 'wali.test', 'Orang_Tua');
        $siswa = $this->createUserWithRole('Siswa Test', 'siswa.test', 'Siswa');
        $this->seedStudentDataset();

        // Tanpa sesi login
        $this->getJson('/api/admin/siswa/direktori')->assertStatus(401);
        $this->get('/admin/siswa')->assertRedirect('/login');

        // Non-admin ditolak 403
        $this->actingAs($tutor)->getJson('/api/admin/siswa/direktori')->assertStatus(403);
        $this->actingAs($ortu)->getJson('/api/admin/siswa/direktori')->assertStatus(403);
        $this->actingAs($siswa)->getJson('/api/admin/siswa/direktori')->assertStatus(403);

        // Uji payload SQL injection aman (prepared statement)
        $this->actingAs($admin)->getJson("/api/admin/siswa?q=' OR '1'='1")
            ->assertStatus(200)
            ->assertJsonPath('total', 0);
    }
}
