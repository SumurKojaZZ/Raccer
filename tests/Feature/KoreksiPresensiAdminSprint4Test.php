<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KoreksiPresensiAdminSprint4Test extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $name, string $username, string $role): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'email' => $username . '@racer.test',
            'password' => Hash::make('Password123!'),
            'role' => $role,
        ]);
    }

    public function test_admin_override_presensi_syncs_quota_atomically_and_writes_audit_log(): void
    {
        $admin = $this->createUser('Admin Koreksi', 'admin.koreksi', 'Admin');

        $siswa = Siswa::create([
            'nama' => 'Aldi Pratama',
            'nama_lengkap' => 'Aldi Pratama',
            'nama_panggilan' => 'Aldi',
            'jenjang' => 'SD',
            'kelas' => '4',
            'tanggal_lahir' => '2016-03-15',
            'program' => 'Junior Robotics',
            'paket_belajar' => 'Junior Robotics - 1 Semester',
            'total_sesi' => 12,
            'sesi_terpakai' => 3,
            'status_paket' => 'Aktif',
            'status_siswa' => 'Aktif',
        ]);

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
            'status' => 'Selesai',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
            'status_kehadiran' => 'Hadir',
        ]);

        // Koreksi Hadir -> Izin (refund 1 sesi: sesi_terpakai 3 -> 2)
        $res1 = $this->actingAs($admin)->postJson("/api/admin/jadwal/{$jadwal->id}/peserta/{$siswa->id_siswa}/koreksi-presensi", [
            'status_kehadiran' => 'Izin',
            'alasan' => 'Surat izin sakit diterima menyusul dari orang tua.',
        ]);

        $res1->assertOk()
            ->assertJsonPath('data.status_lama', 'Hadir')
            ->assertJsonPath('data.status_baru', 'Izin')
            ->assertJsonPath('data.delta_sesi', -1);

        $this->assertSame(2, (int) $siswa->fresh()->sesi_terpakai);

        $this->assertDatabaseHas('log_koreksi_presensi', [
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
            'status_lama' => 'Hadir',
            'status_baru' => 'Izin',
            'delta_sesi' => -1,
            'pelaku_nama' => 'Admin Koreksi',
        ]);

        // Koreksi kembali Izin -> Hangus (potong 1 sesi: sesi_terpakai 2 -> 3)
        $res2 = $this->actingAs($admin)->postJson("/api/admin/jadwal/{$jadwal->id}/peserta/{$siswa->id_siswa}/koreksi-presensi", [
            'status_kehadiran' => 'Hangus',
            'alasan' => 'Tidak ada konfirmasi ulang sesuai kebijakan.',
        ]);

        $res2->assertOk()
            ->assertJsonPath('data.status_baru', 'Hangus')
            ->assertJsonPath('data.delta_sesi', 1);

        $this->assertSame(3, (int) $siswa->fresh()->sesi_terpakai);

        // Log audit menampilkan 2 catatan
        $this->actingAs($admin)->getJson("/api/admin/presensi/log-koreksi?id_jadwal={$jadwal->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_override_requires_reason_and_blocks_non_admin(): void
    {
        $admin = $this->createUser('Admin Validasi', 'admin.val', 'Admin');
        $tutor = $this->createUser('Tutor Biasa', 'tutor.biasa', 'Tutor');
        $ortu = $this->createUser('Wali Biasa', 'wali.biasa', 'Orang_Tua');

        $siswa = Siswa::create([
            'nama' => 'Dina Sari',
            'nama_lengkap' => 'Dina Sari',
            'nama_panggilan' => 'Dina',
            'jenjang' => 'SD',
            'kelas' => '3',
            'tanggal_lahir' => '2017-01-10',
            'program' => 'Junior Robotics',
            'paket_belajar' => 'Junior Robotics - Bulanan',
            'total_sesi' => 4,
            'sesi_terpakai' => 1,
            'status_paket' => 'Aktif',
            'status_siswa' => 'Aktif',
        ]);

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Tutor Biasa',
            'tutor_pengampu' => 'Tutor Biasa',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'status' => 'Selesai',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
            'status_kehadiran' => 'Hadir',
        ]);

        // Tanpa alasan -> 422
        $this->actingAs($admin)->postJson("/api/admin/jadwal/{$jadwal->id}/peserta/{$siswa->id_siswa}/koreksi-presensi", [
            'status_kehadiran' => 'Sakit',
            'alasan' => '',
        ])->assertStatus(422)->assertJsonValidationErrors(['alasan']);

        // Non-Admin -> 403
        $payload = [
            'status_kehadiran' => 'Sakit',
            'alasan' => 'Alasan sah untuk pengujian',
        ];
        $this->actingAs($tutor)->postJson("/api/admin/jadwal/{$jadwal->id}/peserta/{$siswa->id_siswa}/koreksi-presensi", $payload)->assertForbidden();
        $this->actingAs($ortu)->postJson("/api/admin/jadwal/{$jadwal->id}/peserta/{$siswa->id_siswa}/koreksi-presensi", $payload)->assertForbidden();
        $this->actingAs($tutor)->getJson('/api/admin/presensi/log-koreksi')->assertForbidden();
    }
}
