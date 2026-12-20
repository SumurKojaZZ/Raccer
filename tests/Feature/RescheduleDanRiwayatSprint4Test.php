<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\PesertaJadwal;
use App\Models\Reschedule;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RescheduleDanRiwayatSprint4Test extends TestCase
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

    private function createKeluargaOrtuSiswa(string $suffix): array
    {
        $idKeluarga = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga ' . $suffix,
            'alamat_domisili' => 'Jl. Robotika No. ' . $suffix,
            'dibuat_pada' => now(),
        ]);

        $ortu = $this->createUserWithRole('Wali ' . $suffix, 'wali.' . strtolower($suffix), 'Orang_Tua');
        $idPengguna = DB::table('pengguna')->insertGetId([
            'username' => $ortu->username,
            'password_hash' => Hash::make('Password123!'),
            'role' => 'Orang_Tua',
            'status_aktif' => 1,
            'dibuat_pada' => now(),
        ]);

        DB::table('orang_tua')->insert([
            'id_keluarga' => $idKeluarga,
            'id_pengguna' => $idPengguna,
            'jenis_wali' => 'Primary_Parent',
            'nama_lengkap' => $ortu->name,
            'hubungan' => 'Ibu',
            'nomor_whatsapp' => '081234567890',
        ]);

        $siswa = Siswa::create([
            'id_keluarga' => $idKeluarga,
            'nama' => 'Siswa ' . $suffix,
            'nama_lengkap' => 'Siswa ' . $suffix,
            'nama_panggilan' => $suffix,
            'jenjang' => 'SD',
            'kelas' => '4',
            'tanggal_lahir' => '2016-05-10',
            'program' => 'Junior Robotics',
            'paket_belajar' => 'Junior Robotics - 1 Semester',
            'total_sesi' => 12,
            'sesi_terpakai' => 2,
            'status_paket' => 'Aktif',
            'status_siswa' => 'Aktif',
        ]);

        return ['ortu' => $ortu, 'siswa' => $siswa];
    }

    public function test_admin_can_reschedule_without_double_quota_deduction_and_logs_audit(): void
    {
        $admin = $this->createUserWithRole('Admin Utama', 'admin.resched', 'Admin');
        $data = $this->createKeluargaOrtuSiswa('Daffa');
        $siswa = $data['siswa'];

        $tanggalLama = now()->addDay()->toDateString();
        $tanggalBaru = now()->addDays(3)->toDateString();

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggalLama,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab Komputer 1',
            'status' => 'Terjadwal',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
            'status_kehadiran' => 'Terdaftar',
        ]);

        $res = $this->actingAs($admin)->postJson("/api/jadwal/{$jadwal->id}/reschedule", [
            'tanggal_baru' => $tanggalBaru,
            'jam_mulai_baru' => '13:00',
            'jam_selesai_baru' => '14:30',
            'lokasi_baru' => 'Lab Komputer 2',
            'moda_baru' => 'Offline',
            'alasan' => 'Tutor menghadiri pelatihan robotika nasional.',
        ]);

        $res->assertOk()
            ->assertJsonPath('data.is_rescheduled', true)
            ->assertJsonPath('data.jam_mulai', '13:00')
            ->assertJsonPath('data.lokasi', 'Lab Komputer 2');

        // Kuota TIDAK terpotong ganda
        $this->assertSame(2, (int) $siswa->fresh()->sesi_terpakai);

        // Log audit B-25 tercatat lengkap
        $this->assertDatabaseHas('reschedule', [
            'jadwal_id' => $jadwal->id,
            'tutor' => 'Kak Dimas',
            'pelaku_nama' => 'Admin Utama',
            'alasan' => 'Tutor menghadiri pelatihan robotika nasional.',
            'status' => 'Disetujui',
        ]);
    }

    public function test_reschedule_requires_reason_and_blocks_conflicts(): void
    {
        $admin = $this->createUserWithRole('Admin Konflik', 'admin.konflik', 'Admin');
        $tanggal = now()->addDays(2)->toDateString();

        $jadwalTarget = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Sarah',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab A',
            'status' => 'Terjadwal',
        ]);

        Jadwal::create([
            'program' => 'Arduino Explorer',
            'kelas' => 'Arduino Explorer',
            'tutor' => 'Kak Sarah',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'jam_selesai' => '15:30',
            'waktu_mulai' => '14:00',
            'waktu_selesai' => '15:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab B',
            'status' => 'Terjadwal',
        ]);

        // Tanpa alasan -> 422
        $this->actingAs($admin)->postJson("/api/jadwal/{$jadwalTarget->id}/reschedule", [
            'tanggal_baru' => $tanggal,
            'jam_mulai_baru' => '16:00',
            'jam_selesai_baru' => '17:30',
            'alasan' => '',
        ])->assertStatus(422)->assertJsonValidationErrors(['alasan']);

        // Bentrok jadwal tutor -> 422
        $this->actingAs($admin)->postJson("/api/jadwal/{$jadwalTarget->id}/reschedule", [
            'tanggal_baru' => $tanggal,
            'jam_mulai_baru' => '14:30',
            'jam_selesai_baru' => '16:00',
            'alasan' => 'Pindah ke slot siang',
        ])->assertStatus(422)->assertJsonValidationErrors(['jadwal_bentrok']);
    }

    public function test_other_tutor_and_orang_tua_cannot_reschedule(): void
    {
        $tutorA = $this->createUserWithRole('Kak Andi', 'tutor.andi', 'Tutor');
        $tutorB = $this->createUserWithRole('Kak Budi', 'tutor.budi', 'Tutor');
        $keluarga = $this->createKeluargaOrtuSiswa('Raka');

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Andi',
            'tutor_pengampu' => 'Kak Andi',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab A',
            'status' => 'Terjadwal',
        ]);

        $payload = [
            'tanggal_baru' => now()->addDays(2)->toDateString(),
            'jam_mulai_baru' => '10:00',
            'jam_selesai_baru' => '11:30',
            'alasan' => 'Ubah jadwal kelas',
        ];

        $this->actingAs($tutorB)->postJson("/api/jadwal/{$jadwal->id}/reschedule", $payload)->assertForbidden();
        $this->actingAs($keluarga['ortu'])->postJson("/api/jadwal/{$jadwal->id}/reschedule", $payload)->assertForbidden();
        $this->actingAs($tutorA)->postJson("/api/jadwal/{$jadwal->id}/reschedule", $payload)->assertOk();
    }

    public function test_admin_can_view_and_filter_reschedule_audit_log_b25(): void
    {
        $admin = $this->createUserWithRole('Admin Audit', 'admin.audit', 'Admin');
        $ortu = $this->createKeluargaOrtuSiswa('Log')['ortu'];

        Reschedule::create([
            'nama_siswa' => '2 Siswa Terdaftar',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'jadwal_lama' => '20/12/2026 09:00-10:30',
            'tanggal_lama' => '2026-12-20',
            'jadwal_baru' => '22/12/2026 13:00-14:30',
            'tanggal_baru' => '2026-12-22',
            'alasan' => 'Permintaan wali murid',
            'pelaku_nama' => 'Admin Audit',
            'pelaku_role' => 'Admin',
            'status' => 'Disetujui',
        ]);

        Reschedule::create([
            'nama_siswa' => '1 Siswa Terdaftar',
            'kelas' => 'Arduino Explorer',
            'tutor' => 'Kak Sarah',
            'jadwal_lama' => '21/12/2026 09:00-10:30',
            'tanggal_lama' => '2026-12-21',
            'jadwal_baru' => '25/12/2026 10:00-11:30',
            'tanggal_baru' => '2026-12-25',
            'alasan' => 'Pemeliharaan lab',
            'pelaku_nama' => 'Admin Audit',
            'pelaku_role' => 'Admin',
            'status' => 'Disetujui',
        ]);

        // Non-admin ditolak
        $this->actingAs($ortu)->getJson('/api/admin/reschedule/riwayat')->assertForbidden();

        // Admin filter by tutor & tanggal
        $this->actingAs($admin)->getJson('/api/admin/reschedule/riwayat?tutor=Dimas')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($admin)->get('/admin/reschedule/riwayat?tanggal=2026-12-25')
            ->assertOk()
            ->assertSee('Arduino Explorer')
            ->assertSee('Pemeliharaan lab')
            ->assertDontSee('Junior Robotics');
    }

    public function test_orang_tua_sees_child_schedule_with_reschedule_badge_and_anti_idor_b47(): void
    {
        $keluargaA = $this->createKeluargaOrtuSiswa('KeluargaA');
        $keluargaB = $this->createKeluargaOrtuSiswa('KeluargaB');

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => now()->addDays(2)->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:30',
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '14:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab Komputer 2',
            'status' => 'Terjadwal',
            'is_rescheduled' => true,
            'alasan_reschedule' => 'Jadwal digeser karena lomba <script>alert(1)</script>',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $keluargaA['siswa']->id_siswa,
            'status_kehadiran' => 'Terdaftar',
        ]);

        // Anti-IDOR: Keluarga B tidak boleh mengakses jadwal anak Keluarga A
        $this->actingAs($keluargaB['ortu'])
            ->getJson("/api/orang-tua/anak/{$keluargaA['siswa']->id_siswa}/jadwal")
            ->assertForbidden();

        // Keluarga A melihat badge "Jadwal Pengganti" & XSS ter-escape
        $this->actingAs($keluargaA['ortu'])
            ->get('/orang-tua')
            ->assertOk()
            ->assertSee('Jadwal Pengganti')
            ->assertSee('Jadwal digeser karena lomba <script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
