<?php

use App\Models\RaporAkhirPaket;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function buatKeluargaOrtuSiswaRapor(string $suffix, string $statusRapor = 'Dipublikasikan'): array
{
    $idKeluarga = DB::table('akun_keluarga')->insertGetId([
        'nama_keluarga' => 'Keluarga '.$suffix,
        'alamat_domisili' => 'Jl. Robotika No. '.$suffix,
        'dibuat_pada' => now(),
    ]);

    $ortuUser = User::create([
        'name' => 'Wali '.$suffix,
        'username' => 'wali.'.strtolower($suffix),
        'email' => 'wali.'.strtolower($suffix).'@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
    ]);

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

    $siswa = Siswa::create([
        'id_keluarga' => $idKeluarga,
        'nama_lengkap' => 'Siswa '.$suffix,
        'nama_panggilan' => 'Anak'.$suffix,
        'jenjang' => 'SD',
        'kelas' => '4',
        'program' => 'Junior Robotics',
        'status_siswa' => 'Aktif',
    ]);

    $rapor = RaporAkhirPaket::create([
        'id_siswa' => $siswa->id_siswa,
        'program' => 'Junior Robotics',
        'rangkuman_rubrik' => [
            [
                'id_kriteria' => 1,
                'nama_aspek' => 'Perakitan Mekanik',
                'rata_rata' => 3.5,
                'bintang' => 4,
                'label_capaian' => 'Mahir',
                'jumlah_sesi' => 4,
            ],
        ],
        'kesimpulan_ulasan' => 'Ananda sangat aktif dan teliti dalam merakit sensor robot.',
        'pesan_penyemangat' => 'Terus berkarya dan eksplorasi robotika!',
        'status_rapor' => $statusRapor,
        'dipublikasikan_pada' => $statusRapor === 'Dipublikasikan' ? now() : null,
        'dibuat_oleh' => $ortuUser->id,
    ]);

    return compact('idKeluarga', 'ortuUser', 'siswa', 'rapor');
}

test('B-55: Orang Tua dapat mengunduh e-rapor akhir paket anak sendiri dalam format PDF A4', function () {
    $data = buatKeluargaOrtuSiswaRapor('Alpha');

    $portalResponse = $this->actingAs($data['ortuUser'])->get('/orang-tua');
    $portalResponse->assertStatus(200);
    $portalResponse->assertSee('Unduh E-Rapor PDF');
    $portalResponse->assertSee(route('orang-tua.anak.rapor.pdf', ['id' => $data['siswa']->id_siswa, 'id_rapor' => $data['rapor']->id_rapor]));

    $pdfResponse = $this->actingAs($data['ortuUser'])
        ->get(route('orang-tua.anak.rapor.pdf', ['id' => $data['siswa']->id_siswa]));

    $pdfResponse->assertStatus(200);
    $pdfResponse->assertHeader('Content-Type', 'application/pdf');
    $pdfResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($pdfResponse->headers->get('Content-Disposition'))->toContain('attachment; filename="e-rapor-anakalpha-');
    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});

test('B-55 Anti-IDOR: Orang Tua tidak dapat mengunduh e-rapor anak keluarga lain', function () {
    $keluargaA = buatKeluargaOrtuSiswaRapor('Alpha');
    $keluargaB = buatKeluargaOrtuSiswaRapor('Beta');

    $this->actingAs($keluargaA['ortuUser'])
        ->get(route('orang-tua.anak.rapor.pdf', ['id' => $keluargaB['siswa']->id_siswa]))
        ->assertStatus(403);

    $this->actingAs($keluargaA['ortuUser'])
        ->get(route('orang-tua.anak.rapor.pdf', [
            'id' => $keluargaA['siswa']->id_siswa,
            'id_rapor' => $keluargaB['rapor']->id_rapor,
        ]))
        ->assertStatus(404);
});

test('B-55 RBAC: Tamu diarahkan ke login dan role non-Orang Tua ditolak 403', function () {
    $data = buatKeluargaOrtuSiswaRapor('Gamma');

    $this->get(route('orang-tua.anak.rapor.pdf', ['id' => $data['siswa']->id_siswa]))
        ->assertRedirect();

    $tutor = User::create([
        'name' => 'Kak Tutor',
        'username' => 'tutor.test',
        'email' => 'tutor.test@racer.test',
        'password' => Hash::make('Password123!'),
        'role' => 'Tutor',
    ]);

    $this->actingAs($tutor)
        ->get(route('orang-tua.anak.rapor.pdf', ['id' => $data['siswa']->id_siswa]))
        ->assertStatus(403);
});

test('B-55: Rapor berstatus Draft tidak dapat diunduh dan HTML berbahaya ter-escape aman', function () {
    $draftData = buatKeluargaOrtuSiswaRapor('Delta', 'Draft');

    $this->actingAs($draftData['ortuUser'])
        ->get(route('orang-tua.anak.rapor.pdf', ['id' => $draftData['siswa']->id_siswa]))
        ->assertStatus(404);

    $xssData = buatKeluargaOrtuSiswaRapor('Epsilon');
    $xssData['rapor']->update([
        'kesimpulan_ulasan' => '<script>alert("xss")</script> Sangat baik.',
    ]);

    $renderedHtml = view('pdf.rapor-akhir-anak', [
        'siswa' => $xssData['siswa'],
        'keluarga' => null,
        'rapor' => $xssData['rapor']->fresh(),
        'evaluasiSesi' => collect(),
        'logoDataUri' => null,
    ])->render();

    expect($renderedHtml)->not->toContain('<script>alert("xss")</script>');
    expect($renderedHtml)->toContain('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;');

    $pdfResponse = $this->actingAs($xssData['ortuUser'])
        ->get(route('orang-tua.anak.rapor.pdf', ['id' => $xssData['siswa']->id_siswa]));

    $pdfResponse->assertStatus(200);
    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});
