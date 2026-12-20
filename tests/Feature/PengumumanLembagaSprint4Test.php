<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengumumanLembagaSprint4Test extends TestCase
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

    private function createOrangTuaUser(string $suffix): User
    {
        $idKeluarga = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga ' . $suffix,
            'alamat_domisili' => 'Jl. Robotika No. ' . $suffix,
            'dibuat_pada' => now(),
        ]);

        $ortuUser = $this->createUserWithRole('Wali ' . $suffix, 'wali.' . strtolower($suffix), 'Orang_Tua');
        $idPengguna = DB::table('pengguna')->insertGetId([
            'username' => $ortuUser->username,
            'password_hash' => Hash::make('Password123!'),
            'role' => 'Orang_Tua',
            'status_aktif' => 1,
            'dibuat_pada' => now(),
        ]);

        DB::table('orang_tua')->insert([
            'id_pengguna' => $idPengguna,
            'id_keluarga' => $idKeluarga,
            'nama_lengkap' => 'Wali ' . $suffix,
            'hubungan' => 'Ibu',
            'jenis_wali' => 'Primary_Parent',
            'nomor_whatsapp' => '081234567890',
        ]);

        return $ortuUser;
    }

    public function test_admin_can_crud_and_toggle_pengumuman(): void
    {
        $admin = $this->createUserWithRole('Admin Utama', 'admin.racer', 'Admin');

        $createRes = $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Jadwal Lomba Robotik Nasional',
            'konten' => 'Pendaftaran tim robotik dibuka sampai akhir bulan.',
            'kategori' => 'PENTING',
            'is_penting' => true,
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Orang_Tua',
            'status' => 'Draft',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.judul', 'Jadwal Lomba Robotik Nasional')
            ->assertJsonPath('data.status', 'Draft')
            ->assertJsonPath('data.target_audiens', 'Orang_Tua');

        $pengumuman = Pengumuman::firstOrFail();

        $updateRes = $this->actingAs($admin)->putJson("/api/admin/pengumuman/{$pengumuman->id}", [
            'judul' => 'Jadwal Lomba Robotik Nasional (Revisi)',
            'konten' => 'Pendaftaran diperpanjang hingga minggu depan.',
            'kategori' => 'Akademik',
            'is_penting' => false,
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Draft',
        ]);

        $updateRes->assertOk()
            ->assertJsonPath('data.judul', 'Jadwal Lomba Robotik Nasional (Revisi)')
            ->assertJsonPath('data.target_audiens', 'Semua');

        $toggleRes = $this->actingAs($admin)->patchJson("/api/admin/pengumuman/{$pengumuman->id}/status", [
            'status' => 'Publikasi',
        ]);

        $toggleRes->assertOk()
            ->assertJsonPath('data.status', 'Publikasi');

        $deleteRes = $this->actingAs($admin)->deleteJson("/api/admin/pengumuman/{$pengumuman->id}");
        $deleteRes->assertOk();

        $this->assertDatabaseMissing('pengumuman', ['id' => $pengumuman->id]);
    }

    public function test_non_admin_and_guest_cannot_manage_pengumuman(): void
    {
        $ortu = $this->createOrangTuaUser('Blokir');
        $tutor = $this->createUserWithRole('Tutor A', 'tutor.a', 'Tutor');
        $siswa = $this->createUserWithRole('Siswa A', 'siswa.a', 'Siswa');

        $payload = [
            'judul' => 'Pengumuman Ilegal',
            'konten' => 'Tidak boleh lolos.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Publikasi',
        ];

        $this->postJson('/api/admin/pengumuman', $payload)->assertUnauthorized();
        $this->actingAs($ortu)->postJson('/api/admin/pengumuman', $payload)->assertForbidden();
        $this->actingAs($tutor)->postJson('/api/admin/pengumuman', $payload)->assertForbidden();
        $this->actingAs($siswa)->postJson('/api/admin/pengumuman', $payload)->assertForbidden();

        $this->assertDatabaseCount('pengumuman', 0);
    }

    public function test_orang_tua_only_sees_published_active_announcements_for_their_audience_and_xss_is_escaped(): void
    {
        $admin = $this->createUserWithRole('Admin Konten', 'admin.konten', 'Admin');
        $ortu = $this->createOrangTuaUser('Sari');

        // 1. Aktif & Publikasi untuk Orang_Tua (dengan payload XSS) -> HARUS TAMPIL & TER-ESCAPE
        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Info Libur <script>alert("xss")</script>',
            'konten' => 'Kelas libur besok <img src=x onerror=alert(1)> harap maklum.',
            'kategori' => 'PENTING',
            'is_penting' => true,
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Orang_Tua',
            'status' => 'Publikasi',
        ])->assertCreated();

        // 2. Draft -> TIDAK BOLEH TAMPIL
        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Pengumuman Draft Rahasia',
            'konten' => 'Belum siap tayang.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Draft',
        ])->assertCreated();

        // 3. Khusus Tutor -> TIDAK BOLEH TAMPIL di portal Orang Tua
        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Rapat Internal Tutor',
            'konten' => 'Khusus tutor.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Tutor',
            'status' => 'Publikasi',
        ])->assertCreated();

        // 4. Jadwal tayang masa depan -> TIDAK BOLEH TAMPIL
        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Pengumuman Bulan Depan',
            'konten' => 'Belum waktunya tayang.',
            'tanggal_tayang' => now()->addDays(5)->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Publikasi',
        ])->assertCreated();

        $apiRes = $this->actingAs($ortu)->getJson('/api/orang-tua/pengumuman');
        $apiRes->assertOk()->assertJsonCount(1, 'data');

        $portalRes = $this->actingAs($ortu)->get('/orang-tua');
        $portalRes->assertOk()
            ->assertSee('Info Libur <script>alert("xss")</script>')
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false)
            ->assertDontSee('Pengumuman Draft Rahasia')
            ->assertDontSee('Rapat Internal Tutor')
            ->assertDontSee('Pengumuman Bulan Depan');
    }

    public function test_orang_tua_sees_empty_state_when_no_active_announcements(): void
    {
        $ortu = $this->createOrangTuaUser('Kosong');

        $this->actingAs($ortu)->get('/orang-tua')
            ->assertOk()
            ->assertSee('Belum ada pengumuman lembaga saat ini.');
    }

    public function test_admin_can_upload_image_for_pengumuman_and_it_renders_for_orang_tua(): void
    {
        Storage::fake('public');
        $admin = $this->createUserWithRole('Admin Gambar', 'admin.gambar', 'Admin');
        $ortu = $this->createOrangTuaUser('Gambar');

        $file = UploadedFile::fake()->image('poster-lomba.jpg', 1200, 600);

        $res = $this->actingAs($admin)->post('/api/admin/pengumuman', [
            'judul' => 'Poster Lomba Robotika',
            'konten' => 'Lihat poster resmi lomba bulan ini.',
            'kategori' => 'PENTING',
            'is_penting' => 1,
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Publikasi',
            'gambar' => $file,
        ], ['Accept' => 'application/json']);

        $res->assertCreated();
        $pengumuman = Pengumuman::firstOrFail();

        $this->assertNotNull($pengumuman->gambar);
        Storage::disk('public')->assertExists($pengumuman->gambar);

        $this->actingAs($ortu)->get('/orang-tua')
            ->assertOk()
            ->assertSee('storage/' . $pengumuman->gambar);

        $this->actingAs($admin)->deleteJson("/api/admin/pengumuman/{$pengumuman->id}")
            ->assertOk();

        Storage::disk('public')->assertMissing($pengumuman->gambar);
    }

    public function test_pengumuman_renders_according_to_target_audience_on_home_tutor_and_siswa(): void
    {
        $admin = $this->createUserWithRole('Admin Audiens', 'admin.audiens', 'Admin');
        $tutor = $this->createUserWithRole('Tutor Audiens', 'tutor.audiens', 'Tutor');
        $siswa = $this->createUserWithRole('Siswa Audiens', 'siswa.audiens', 'Siswa');

        $idPenggunaSiswa = DB::table('pengguna')->insertGetId([
            'username' => $siswa->username,
            'password_hash' => Hash::make('123456'),
            'role' => 'Siswa',
            'status_aktif' => 1,
            'dibuat_pada' => now(),
        ]);

        $idKeluarga = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga Audiens',
            'alamat_domisili' => 'Jl. Robotika No. 9',
            'dibuat_pada' => now(),
        ]);

        DB::table('siswa')->insert([
            'id_pengguna' => $idPenggunaSiswa,
            'id_keluarga' => $idKeluarga,
            'nama' => 'Siswa Audiens',
            'nama_lengkap' => 'Siswa Audiens',
            'nama_panggilan' => 'Audiens',
            'jenjang' => 'SD',
            'kelas' => '4',
            'tanggal_lahir' => '2016-05-10',
            'status_siswa' => 'Aktif',
            'paket_belajar' => 'Regular - Gold',
            'total_sesi' => 4,
            'sesi_terpakai' => 0,
        ]);

        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Pengumuman Untuk Semua',
            'konten' => 'Berlaku untuk seluruh pengguna.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Publikasi',
        ])->assertCreated();

        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Pengumuman Khusus Tutor',
            'konten' => 'Briefing pengajar mingguan.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Tutor',
            'status' => 'Publikasi',
        ])->assertCreated();

        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Pengumuman Khusus Siswa',
            'konten' => 'Jangan lupa bawa modul praktik.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Siswa',
            'status' => 'Publikasi',
        ])->assertCreated();

        $this->actingAs($admin)->postJson('/api/admin/pengumuman', [
            'judul' => 'Pengumuman Draft Tersembunyi',
            'konten' => 'Tidak boleh tampil di mana pun.',
            'tanggal_tayang' => now()->toDateString(),
            'target_audiens' => 'Semua',
            'status' => 'Draft',
        ])->assertCreated();

        $this->get('/')
            ->assertOk()
            ->assertSee('Pengumuman Untuk Semua')
            ->assertDontSee('Pengumuman Khusus Tutor')
            ->assertDontSee('Pengumuman Draft Tersembunyi');

        $this->actingAs($tutor)->get('/tutor')
            ->assertOk()
            ->assertSee('Pengumuman Untuk Semua')
            ->assertSee('Pengumuman Khusus Tutor')
            ->assertDontSee('Pengumuman Khusus Siswa')
            ->assertDontSee('Pengumuman Draft Tersembunyi');

        $this->actingAs($siswa)->get('/siswa')
            ->assertOk()
            ->assertSee('Pengumuman Untuk Semua')
            ->assertSee('Pengumuman Khusus Siswa')
            ->assertDontSee('Pengumuman Khusus Tutor')
            ->assertDontSee('Pengumuman Draft Tersembunyi');
    }
}
