<?php

namespace Tests\Feature;

use App\Models\EvaluasiSesi;
use App\Models\Jadwal;
use App\Models\KriteriaRubrik;
use App\Models\PesertaJadwal;
use App\Models\RaporAkhirPaket;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RubrikDanRaporSprint4Test extends TestCase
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

    private function createKeluargaWithOrtuAndSiswa(string $suffix): array
    {
        $idKeluarga = DB::table('akun_keluarga')->insertGetId([
            'nama_keluarga' => 'Keluarga ' . $suffix,
            'alamat_domisili' => 'Jl. Robotika No. ' . $suffix,
            'dibuat_pada' => now(),
        ]);

        $ortuUser = $this->createUserWithRole('Wali ' . $suffix, 'wali.' . strtolower($suffix), 'Orang_Tua');
        $idPenggunaOrtu = DB::table('pengguna')->insertGetId([
            'username' => $ortuUser->username,
            'password_hash' => Hash::make('Password123!'),
            'role' => 'Orang_Tua',
            'status_aktif' => 1,
            'jumlah_gagal_login' => 0,
            'dibuat_pada' => now(),
        ]);
        DB::table('orang_tua')->insert([
            'id_keluarga' => $idKeluarga,
            'id_pengguna' => $idPenggunaOrtu,
            'jenis_wali' => 'Primary_Parent',
            'nama_lengkap' => $ortuUser->name,
            'hubungan' => 'Ibu',
            'nomor_whatsapp' => '081234567890',
        ]);

        $siswaUser = $this->createUserWithRole('Siswa ' . $suffix, 'siswa.' . strtolower($suffix), 'Siswa');
        $idPenggunaSiswa = DB::table('pengguna')->insertGetId([
            'username' => $siswaUser->username,
            'password_hash' => Hash::make('123456'),
            'role' => 'Siswa',
            'status_aktif' => 1,
            'jumlah_gagal_login' => 0,
            'dibuat_pada' => now(),
        ]);

        $siswa = Siswa::create([
            'id_keluarga' => $idKeluarga,
            'id_pengguna' => $idPenggunaSiswa,
            'nama_lengkap' => 'Siswa ' . $suffix,
            'nama_panggilan' => 'Anak' . $suffix,
            'jenjang' => 'SD',
            'kelas' => '3',
            'status_siswa' => 'Aktif',
            'pin_hash' => Hash::make('123456'),
            'nama' => 'Siswa ' . $suffix,
            'program' => 'Junior Robotics',
            'total_sesi' => 12,
            'sesi_terpakai' => 2,
            'status_paket' => 'Aktif',
            'status_pembayaran' => 'Lunas',
        ]);

        return [$idKeluarga, $ortuUser, $siswaUser, $siswa];
    }

    public function test_b36_tutor_can_crud_rubrik_and_rejects_duplicates_or_unauthorized_roles(): void
    {
        $tutor = $this->createUserWithRole('Kak Dimas', 'tutor.dimas', 'Tutor');
        [, $ortuUser, $siswaUser] = $this->createKeluargaWithOrtuAndSiswa('A');

        // Tutor membuat kriteria rubrik (201)
        $res = $this->actingAs($tutor)->postJson('/api/rubrik', [
            'program' => 'Junior Robotics',
            'nama_aspek' => 'Logika Pemrograman',
            'deskripsi' => 'Kemampuan menyusun alur logika blok.',
            'skala_1' => 'Mulai Berkembang',
            'skala_2' => 'Berkembang',
            'skala_3' => 'Cakap',
            'skala_4' => 'Mahir',
        ]);
        $res->assertStatus(201)->assertJsonPath('success', true);
        $idKriteria = $res->json('data.id_kriteria');

        // Duplikat dalam program yang sama ditolak (422)
        $this->actingAs($tutor)->postJson('/api/rubrik', [
            'program' => 'Junior Robotics',
            'nama_aspek' => 'Logika Pemrograman',
            'skala_1' => 'Mulai Berkembang',
            'skala_2' => 'Berkembang',
            'skala_3' => 'Cakap',
            'skala_4' => 'Mahir',
        ])->assertStatus(422);

        // Orang Tua dan Siswa ditolak (403)
        $this->actingAs($ortuUser)->postJson('/api/rubrik', [
            'program' => 'Junior Robotics',
            'nama_aspek' => 'Aspek Ilegal',
            'skala_1' => '1', 'skala_2' => '2', 'skala_3' => '3', 'skala_4' => '4',
        ])->assertStatus(403);

        $this->actingAs($siswaUser)->getJson('/api/rubrik')->assertStatus(403);

        // Tutor dapat update & delete
        $this->actingAs($tutor)->putJson("/api/rubrik/{$idKriteria}", [
            'program' => 'Junior Robotics',
            'nama_aspek' => 'Logika & Algoritma',
            'skala_1' => 'Mulai Berkembang',
            'skala_2' => 'Berkembang',
            'skala_3' => 'Cakap',
            'skala_4' => 'Mahir',
        ])->assertStatus(200)->assertJsonPath('data.nama_aspek', 'Logika & Algoritma');

        $this->actingAs($tutor)->deleteJson("/api/rubrik/{$idKriteria}")->assertStatus(200);
        $this->assertDatabaseMissing('kriteria_rubrik', ['id_kriteria' => $idKriteria]);
    }

    public function test_b37_evaluasi_sesi_enforces_hadir_status_and_anti_idor_between_tutors(): void
    {
        $tutorA = $this->createUserWithRole('Kak Dimas', 'tutor.dimas', 'Tutor');
        $tutorB = $this->createUserWithRole('Kak Rina', 'tutor.rina', 'Tutor');
        [, , , $siswa] = $this->createKeluargaWithOrtuAndSiswa('Eval');

        $kriteria = KriteriaRubrik::create([
            'program' => 'Junior Robotics',
            'nama_aspek' => 'Perakitan Sensor',
            'skala_1' => 'Mulai Berkembang',
            'skala_2' => 'Berkembang',
            'skala_3' => 'Cakap',
            'skala_4' => 'Mahir',
            'is_aktif' => true,
        ]);

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics A',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:30',
            'moda' => 'Online',
            'status' => 'Selesai',
        ]);

        $peserta = PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
            'status_kehadiran' => 'Izin',
        ]);

        // Ditolak jika siswa tidak Hadir (422)
        $this->actingAs($tutorA)->postJson("/api/tutor/jadwal/{$jadwal->id}/evaluasi", [
            'id_siswa' => $siswa->id_siswa,
            'nilai_rubrik' => [$kriteria->id_kriteria => 3],
            'catatan_ulasan' => 'Catatan percobaan.',
        ])->assertStatus(422);

        // Ubah status menjadi Hadir
        $peserta->update(['status_kehadiran' => 'Hadir']);

        // Tutor B mencoba evaluasi sesi Tutor A -> ditolak 403 (anti-IDOR)
        $this->actingAs($tutorB)->postJson("/api/tutor/jadwal/{$jadwal->id}/evaluasi", [
            'id_siswa' => $siswa->id_siswa,
            'nilai_rubrik' => [$kriteria->id_kriteria => 4],
            'catatan_ulasan' => 'Akses ilegal tutor lain.',
        ])->assertStatus(403);

        // Tutor A berhasil menyimpan evaluasi sesi (201)
        $this->actingAs($tutorA)->postJson("/api/tutor/jadwal/{$jadwal->id}/evaluasi", [
            'id_siswa' => $siswa->id_siswa,
            'nilai_rubrik' => [$kriteria->id_kriteria => 4],
            'catatan_ulasan' => 'Sangat teliti saat merakit sensor cahaya!',
            'pesan_penyemangat' => 'Keren sekali hari ini!',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $this->assertDatabaseHas('evaluasi_sesi', [
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
        ]);
    }

    public function test_b38_b53_b60_full_rapor_flow_and_anti_idor_for_orang_tua_and_siswa(): void
    {
        $tutor = $this->createUserWithRole('Kak Dimas', 'tutor.dimas', 'Tutor');
        [, $ortuA, $siswaUserA, $siswaA] = $this->createKeluargaWithOrtuAndSiswa('Alpha');
        [, $ortuB, $siswaUserB, $siswaB] = $this->createKeluargaWithOrtuAndSiswa('Beta');

        $kriteria = KriteriaRubrik::create([
            'program' => 'Junior Robotics',
            'nama_aspek' => 'Kreativitas Mekanik',
            'skala_1' => 'Mulai Berkembang',
            'skala_2' => 'Berkembang',
            'skala_3' => 'Cakap',
            'skala_4' => 'Mahir',
            'is_aktif' => true,
        ]);

        // B-38: Publikasi ditolak jika belum ada evaluasi sesi (422)
        $this->actingAs($tutor)->postJson('/api/tutor/rapor-akhir', [
            'id_siswa' => $siswaA->id_siswa,
            'kesimpulan_ulasan' => 'Kesimpulan sebelum evaluasi.',
        ])->assertStatus(422);

        // Buat jadwal & evaluasi sesi untuk siswaA
        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics Sesi 1',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '10:00',
            'jam_selesai' => '11:30',
            'moda' => 'Online',
            'status' => 'Selesai',
        ]);
        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswaA->id_siswa,
            'status_kehadiran' => 'Hadir',
        ]);

        $this->actingAs($tutor)->postJson("/api/tutor/jadwal/{$jadwal->id}/evaluasi", [
            'id_siswa' => $siswaA->id_siswa,
            'nilai_rubrik' => [$kriteria->id_kriteria => 4],
            'catatan_ulasan' => 'Mampu merancang lengan robot secara mandiri.',
        ])->assertStatus(201);

        // B-38: Orang Tua ditolak mempublikasikan rapor (403)
        $this->actingAs($ortuA)->postJson('/api/tutor/rapor-akhir', [
            'id_siswa' => $siswaA->id_siswa,
            'kesimpulan_ulasan' => 'Tidak boleh dari ortu.',
        ])->assertStatus(403);

        // B-38: Tutor berhasil mempublikasikan rapor akhir paket (201)
        $this->actingAs($tutor)->postJson('/api/tutor/rapor-akhir', [
            'id_siswa' => $siswaA->id_siswa,
            'kesimpulan_ulasan' => 'Perkembangan sangat baik selama paket semester.',
            'pesan_penyemangat' => 'Terus berkarya ya AnakAlpha!',
            'publikasikan' => true,
        ])->assertStatus(201)
            ->assertJsonPath('data.status_rapor', 'Dipublikasikan')
            ->assertJsonPath('data.rangkuman_rubrik.0.label_capaian', 'Mahir');

        // B-53: Orang Tua A dapat melihat rapor anaknya sendiri (API & Halaman Portal)
        $this->actingAs($ortuA)->getJson("/api/orang-tua/anak/{$siswaA->id_siswa}/rapor")
            ->assertStatus(200)
            ->assertJsonPath('data.rapor_akhir.status_rapor', 'Dipublikasikan');

        $this->actingAs($ortuA)->get('/orang-tua')
            ->assertStatus(200)
            ->assertSee('Perkembangan sangat baik selama paket semester.');

        // B-53 Anti-IDOR: Orang Tua B ditolak melihat rapor anak Keluarga A (403)
        $this->actingAs($ortuB)->getJson("/api/orang-tua/anak/{$siswaA->id_siswa}/rapor")
            ->assertStatus(403);

        // B-60: Siswa A dapat melihat rapor visual & pesan penyemangatnya sendiri
        $this->actingAs($siswaUserA)->getJson('/api/siswa/rapor')
            ->assertStatus(200)
            ->assertJsonPath('data.rapor_akhir.pesan_penyemangat', 'Terus berkarya ya AnakAlpha!');

        $this->actingAs($siswaUserA)->get('/siswa')
            ->assertStatus(200)
            ->assertSee('Rapor Bintangku')
            ->assertSee('Terus berkarya ya AnakAlpha!');

        // B-60 Anti-IDOR: Siswa B ditolak melihat rapor Siswa A (403)
        $this->actingAs($siswaUserB)->getJson("/api/siswa/{$siswaA->id_siswa}/rapor")
            ->assertStatus(403);
    }

    public function test_b57_siswa_page_displays_aku_hadir_button_for_registered_schedule(): void
    {
        [, , $siswaUser, $siswa] = $this->createKeluargaWithOrtuAndSiswa('Hadir');

        $jadwal = Jadwal::create([
            'program' => 'Junior Robotics',
            'kelas' => 'Junior Robotics Sesi Hadir',
            'tutor' => 'Kak Dimas',
            'tutor_pengampu' => 'Kak Dimas',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:30',
            'moda' => 'Online',
            'link_kelas' => 'https://meet.google.com/abc-defg-hij',
            'status' => 'Terjadwal',
        ]);

        PesertaJadwal::create([
            'id_jadwal' => $jadwal->id,
            'id_siswa' => $siswa->id_siswa,
            'status_kehadiran' => 'Terdaftar',
        ]);

        // Halaman /siswa menampilkan tombol "Aku Hadir!"
        $this->actingAs($siswaUser)->get('/siswa')
            ->assertStatus(200)
            ->assertSee('Aku Hadir!')
            ->assertSee('Masuk Kelas Online');

        // Setelah klik "Aku Hadir!", status berubah ke Menunggu Konfirmasi Tutor
        $this->actingAs($siswaUser)->post("/siswa/jadwal/{$jadwal->id}/hadir")
            ->assertRedirect(route('siswa.beranda'));

        $this->actingAs($siswaUser)->get('/siswa')
            ->assertStatus(200)
            ->assertSee('Menunggu Konfirmasi Tutor');
    }
}
