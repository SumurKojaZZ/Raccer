<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\PesertaJadwal;
use App\Models\Siswa;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DeteksiBentrokJadwalSprint4Test extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Bentrok',
            'username' => 'admin.bentrok',
            'email' => 'admin.bentrok@racer.test',
            'password' => Hash::make('Password123!'),
            'role' => 'Admin',
        ]);
    }

    private function createActiveTutor(string $nama = 'Kak Dimas'): Tutor
    {
        $username = strtolower(str_replace(' ', '.', $nama));
        $idPengguna = \Illuminate\Support\Facades\DB::table('pengguna')->insertGetId([
            'username' => $username,
            'password_hash' => Hash::make('Password123!'),
            'role' => 'Tutor',
            'status_aktif' => 1,
            'dibuat_pada' => now(),
        ]);

        return Tutor::create([
            'id_pengguna' => $idPengguna,
            'nama_lengkap' => $nama,
            'nama_panggilan' => $nama,
            'nomor_whatsapp' => '081234567890',
            'spesialisasi' => 'SD',
            'status' => 'Aktif',
        ]);
    }

    private function createActiveSiswa(string $nama = 'Budi Santoso'): Siswa
    {
        return Siswa::create([
            'nama' => $nama,
            'nama_lengkap' => $nama,
            'nama_panggilan' => explode(' ', $nama)[0],
            'jenjang' => 'SD',
            'kelas' => '4',
            'tanggal_lahir' => '2016-01-10',
            'program' => 'Junior Robotics',
            'paket_belajar' => 'Junior Robotics - 1 Semester',
            'total_sesi' => 12,
            'sesi_terpakai' => 0,
            'status_paket' => 'Aktif',
            'status_siswa' => 'Aktif',
        ]);
    }

    public function test_admin_blocked_when_tutor_schedule_overlaps(): void
    {
        $admin = $this->createAdmin();
        $this->createActiveTutor('Kak Dimas');
        $tanggal = now()->addDay()->toDateString();

        Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'status' => 'Terjadwal',
        ]);

        $res = $this->actingAs($admin)->postJson('/api/admin/jadwal', [
            'program' => 'Arduino Explorer',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:30',
        ]);

        $res->assertStatus(422)
            ->assertJsonValidationErrors(['jadwal_bentrok', 'tutor_pengampu']);
    }

    public function test_back_to_back_schedule_and_cancelled_schedule_do_not_conflict(): void
    {
        $admin = $this->createAdmin();
        $this->createActiveTutor('Kak Sarah');
        $tanggal = now()->addDay()->toDateString();

        Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Sarah',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'status' => 'Terjadwal',
        ]);

        // Jadwal berurutan (10:30–12:00) -> tidak bentrok
        $backToBack = $this->actingAs($admin)->postJson('/api/admin/jadwal', [
            'program' => 'Junior Robotics',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => $tanggal,
            'jam_mulai' => '10:30',
            'jam_selesai' => '12:00',
        ]);
        $backToBack->assertCreated();

        // Jadwal yang sudah Dibatalkan -> tidak dianggap bentrok
        Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Sarah',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => $tanggal,
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:30',
            'waktu_mulai' => '13:00',
            'waktu_selesai' => '14:30',
            'status' => 'Dibatalkan',
        ]);

        $reuseCancelled = $this->actingAs($admin)->postJson('/api/admin/jadwal', [
            'program' => 'Junior Robotics',
            'tutor_pengampu' => 'Kak Sarah',
            'tanggal' => $tanggal,
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:30',
        ]);
        $reuseCancelled->assertCreated();
    }

    public function test_adding_student_to_overlapping_schedule_is_blocked(): void
    {
        $admin = $this->createAdmin();
        $siswa = $this->createActiveSiswa('Kenzo Pratama');
        $tanggal = now()->addDays(2)->toDateString();

        $jadwalA = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'status' => 'Terjadwal',
        ]);

        $jadwalB = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Reza',
            'tutor_pengampu' => 'Kak Reza',
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:30',
            'waktu_mulai' => '10:00',
            'waktu_selesai' => '11:30',
            'status' => 'Terjadwal',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwalA->id,
            'id_siswa' => $siswa->id_siswa,
            'status_kehadiran' => 'Terdaftar',
        ]);

        $res = $this->actingAs($admin)->postJson("/api/admin/jadwal/{$jadwalB->id}/peserta", [
            'id_siswa' => $siswa->id_siswa,
        ]);

        $res->assertStatus(422)
            ->assertJsonValidationErrors(['jadwal_bentrok', 'id_siswa']);
    }

    public function test_cek_bentrok_endpoint_returns_live_warning(): void
    {
        $admin = $this->createAdmin();
        $tanggal = now()->addDays(3)->toDateString();

        Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'jam_selesai' => '15:30',
            'waktu_mulai' => '14:00',
            'waktu_selesai' => '15:30',
            'status' => 'Terjadwal',
        ]);

        $this->actingAs($admin)->postJson('/api/admin/jadwal/cek-bentrok', [
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggal,
            'jam_mulai' => '15:00',
            'jam_selesai' => '16:30',
        ])
            ->assertOk()
            ->assertJsonPath('bentrok', true)
            ->assertJsonCount(1, 'warnings');

        $this->actingAs($admin)->postJson('/api/admin/jadwal/cek-bentrok', [
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => $tanggal,
            'jam_mulai' => '16:00',
            'jam_selesai' => '17:30',
        ])
            ->assertOk()
            ->assertJsonPath('bentrok', false)
            ->assertJsonCount(0, 'warnings');
    }

    public function test_admin_blocked_when_offline_room_conflicts_even_with_different_tutor(): void
    {
        $admin = $this->createAdmin();
        $this->createActiveTutor('Kak Budi');
        $this->createActiveTutor('Kak Acuu');
        $tanggal = now()->addDays(4)->toDateString();

        Jadwal::create([
            'program' => 'Ruby for Kids',
            'kelas' => 'Ruby for Kids',
            'tutor' => 'Kak Budi',
            'tutor_pengampu' => 'Kak Budi',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'waktu_mulai' => '09:00',
            'waktu_selesai' => '10:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab Komputer 2',
            'status' => 'Terjadwal',
        ]);

        // Beda tutor tapi ruangan Offline sama & jam bentrok -> DITOLAK 422
        $conflictRes = $this->actingAs($admin)->postJson('/api/admin/jadwal', [
            'program' => 'Ruby for Kids',
            'tutor_pengampu' => 'Kak Acuu',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab Komputer 2',
        ]);

        $conflictRes->assertStatus(422)
            ->assertJsonValidationErrors(['jadwal_bentrok', 'lokasi']);

        // Ruangan berbeda -> DIIZINKAN
        $otherRoomRes = $this->actingAs($admin)->postJson('/api/admin/jadwal', [
            'program' => 'Ruby for Kids',
            'tutor_pengampu' => 'Kak Acuu',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'moda' => 'Offline',
            'lokasi' => 'Lab Komputer 3',
        ]);
        $otherRoomRes->assertCreated();
    }
}
