<?php

use App\Models\LogAuditEkspor;
use App\Models\Siswa;
use App\Models\User;
use App\Services\CsvSecurityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeS03User(string $name, string $username, string $role): User
{
    $user = User::create([
        'name' => $name,
        'username' => $username,
        'email' => $username.'@racer.test',
        'password' => Hash::make('Password123!'),
    ]);

    if (DB::getSchemaBuilder()->hasTable('pengguna')) {
        DB::table('pengguna')->updateOrInsert(
            ['username' => $username],
            [
                'password_hash' => Hash::make('Password123!'),
                'role' => $role,
                'status_aktif' => 1,
                'jumlah_gagal_login' => 0,
                'dibuat_pada' => now(),
            ]
        );
    }

    return $user;
}

function seedS03Students(): array
{
    $keluarga = DB::table('akun_keluarga')->insertGetId([
        'nama_keluarga' => '=SUM(1,1) Keluarga Uji',
        'alamat_domisili' => 'Jl. Merdeka No. 1',
        'dibuat_pada' => now(),
    ]);

    $waliPengguna = DB::table('pengguna')->insertGetId([
        'username' => 'wali.s03',
        'password_hash' => Hash::make('Password123!'),
        'role' => 'Orang_Tua',
        'status_aktif' => 1,
        'jumlah_gagal_login' => 0,
        'dibuat_pada' => now(),
    ]);

    DB::table('orang_tua')->insert([
        'id_keluarga' => $keluarga,
        'id_pengguna' => $waliPengguna,
        'jenis_wali' => 'Primary_Parent',
        'nama_lengkap' => '+CMD|calc Ibu Uji',
        'hubungan' => 'Ibu',
        'nomor_whatsapp' => '081234567890',
    ]);

    $siswaFormula = Siswa::create([
        'id_keluarga' => $keluarga,
        'nama_lengkap' => '=CMD|\' /C calc\'!A0',
        'nama_panggilan' => '@SUM(A1:A2)',
        'nisn' => '0011223344',
        'jenjang' => 'SD',
        'kelas' => '4',
        'status_siswa' => 'Aktif',
        'nama' => '=CMD|\' /C calc\'!A0',
        'program' => 'Junior Robotics',
        'paket_belajar' => 'Junior Robotics · Semester (12 Sesi)',
        'total_sesi' => 12,
        'sesi_terpakai' => 2,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
    ]);

    $siswaNormal = Siswa::create([
        'id_keluarga' => $keluarga,
        'nama_lengkap' => 'Rafa Pratama',
        'nama_panggilan' => 'Rafa',
        'nisn' => '0055667788',
        'jenjang' => 'TK',
        'kelas' => 'B',
        'status_siswa' => 'Aktif',
        'nama' => 'Rafa Pratama',
        'nama_wali' => '-Formula Wali',
        'program' => 'Robotic Scratch',
        'paket_belajar' => 'Robotic Scratch · Bulanan (4 Sesi)',
        'total_sesi' => 4,
        'sesi_terpakai' => 1,
        'status_paket' => 'Aktif',
        'status_pembayaran' => 'Lunas',
    ]);

    return [$siswaFormula, $siswaNormal];
}

function makeFakeXlsxFile(string $filename = 'import.xlsx'): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_test_');
    $zip = new ZipArchive;
    $zip->open($tmpPath, ZipArchive::OVERWRITE | ZipArchive::CREATE);
    $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>');
    $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"></workbook>');
    $zip->close();

    $content = (string) file_get_contents($tmpPath);
    @unlink($tmpPath);

    return UploadedFile::fake()->createWithContent($filename, $content);
}

test('s03 blocks unauthenticated and non admin access to export import and audit endpoints with 403', function () {
    $tutor = makeS03User('Kak Dimas', 'tutor.dimas', 'Tutor');
    $ortu = makeS03User('Wali Test', 'wali.test', 'Orang_Tua');
    $siswa = makeS03User('Siswa Test', 'siswa.test', 'Siswa');
    $csv = UploadedFile::fake()->createWithContent('siswa.csv', "nama,alamat\nAlya,Jakarta\n");

    // Tanpa sesi login -> 403 Forbidden (sesuai AC S-03)
    $this->get('/admin/export/students')->assertStatus(403);
    $this->getJson('/api/admin/export/students')->assertStatus(403);
    $this->post('/admin/import/students/validate', ['file' => $csv])->assertStatus(403);
    $this->getJson('/api/admin/audit/ekspor')->assertStatus(403);

    // Role non-Admin -> 403 Forbidden
    foreach ([$tutor, $ortu, $siswa] as $nonAdmin) {
        $this->actingAs($nonAdmin)->get('/admin/export/students')->assertStatus(403);
        $this->actingAs($nonAdmin)->getJson('/api/admin/export/students')->assertStatus(403);
        $this->actingAs($nonAdmin)->postJson('/api/admin/import/students/validate', ['file' => $csv])->assertStatus(403);
        $this->actingAs($nonAdmin)->getJson('/api/admin/audit/ekspor')->assertStatus(403);
    }
});

test('s03 admin export streams csv via private storage sanitizes formulas respects filters and writes audit log', function () {
    Storage::fake('local');
    Storage::fake('public');
    Log::spy();

    $admin = makeS03User('Admin Racer', 'admin.racer', 'Admin');
    seedS03Students();

    $response = $this->actingAs($admin)
        ->get('/admin/export/students?jenjang=SD');

    $response->assertStatus(200)
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $contentType = (string) $response->headers->get('Content-Type');
    expect($contentType)->toContain('text/csv');
    expect((string) $response->headers->get('Content-Disposition'))->toContain('attachment');
    expect(Storage::disk('public')->allFiles())->toBeEmpty();

    $csvBody = $response->streamedContent();
    expect(Storage::disk('local')->allFiles('exports'))->toBeEmpty();
    $lines = preg_split('/\r\n|\n|\r/', trim($csvBody));
    expect($lines)->toHaveCount(2);

    $row = str_getcsv($lines[1], ',', '"', '');
    expect($row[2])->toBe("'=CMD|' /C calc'!A0");
    expect($row[3])->toBe("'@SUM(A1:A2)");
    expect($row[6])->toBe("'=SUM(1,1) Keluarga Uji");
    expect($row[7])->toBe("'+CMD|calc Ibu Uji");
    expect($csvBody)->not->toContain('Rafa Pratama');

    // Audit trail tersimpan di DB & Log Laravel tanpa password/token
    $this->assertDatabaseHas('log_audit_ekspor', [
        'jenis_ekspor' => 'data_induk_siswa',
        'jumlah_baris' => 1,
        'admin_id' => $admin->id,
        'admin_username' => 'admin.racer',
    ]);

    $audit = LogAuditEkspor::first();
    expect($audit)->not->toBeNull();
    expect($audit->ip_address)->not->toBeNull();
    expect($audit->filter_aktif)->toBe(['jenjang' => 'SD']);

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(function (string $message, array $context): bool {
            return str_contains($message, 'Audit ekspor data siswa')
                && ($context['admin_username'] ?? null) === 'admin.racer'
                && ($context['jumlah_baris'] ?? null) === 1
                && ! array_key_exists('password', $context)
                && ! array_key_exists('token', $context);
        });

    $this->actingAs($admin)->getJson('/api/admin/audit/ekspor')
        ->assertStatus(200)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.admin_username', 'admin.racer');
});

test('s03 csv security helper neutralizes leading formula prefixes and preserves numeric values', function () {
    $service = app(CsvSecurityService::class);

    expect($service->sanitizeCell('=CMD|\' /C calc\'!A0'))->toBe("'=CMD|' /C calc'!A0");
    expect($service->sanitizeCell('+1+1'))->toBe("'+1+1");
    expect($service->sanitizeCell('-1+1'))->toBe("'-1+1");
    expect($service->sanitizeCell('@SUM(A1:A2)'))->toBe("'@SUM(A1:A2)");
    expect($service->sanitizeCell('  =SUM(1,1)'))->toBe("'  =SUM(1,1)");
    expect($service->sanitizeCell("\t=CMD"))->toBe("'\t=CMD");
    expect($service->sanitizeCell('Alya Putri'))->toBe('Alya Putri');
    expect($service->sanitizeCell(12))->toBe('12');
    expect($service->sanitizeCell(null))->toBe('');
});

test('s03 import validator parses and sanitizes csv formulas and accepts valid xlsx', function () {
    $admin = makeS03User('Admin Racer', 'admin.racer', 'Admin');

    $csvContent = "\xEF\xBB\xBFnama,alamat,catatan\n=CMD|' /C calc'!A0,-Jl. Uji,@halo\nBudi,+6281234567890,Normal\n";
    $csvFile = UploadedFile::fake()->createWithContent('siswa.csv', $csvContent);

    $this->actingAs($admin)
        ->postJson('/api/admin/import/students/validate', ['file' => $csvFile])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.parsed', true)
        ->assertJsonPath('data.total_rows', 2)
        ->assertJsonPath('data.sanitized_count', 4)
        ->assertJsonPath('data.rows.0.nama', "'=CMD|' /C calc'!A0")
        ->assertJsonPath('data.rows.0.alamat', "'-Jl. Uji")
        ->assertJsonPath('data.rows.0.catatan', "'@halo")
        ->assertJsonPath('data.rows.1.alamat', "'+6281234567890");

    $xlsxFile = makeFakeXlsxFile('siswa.xlsx');

    $this->actingAs($admin)
        ->postJson('/api/admin/import/students/validate', ['file' => $xlsxFile])
        ->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.extension', 'xlsx')
        ->assertJsonPath('data.parsed', false);
});

test('s03 import validator rejects oversized file invalid extension php payload and fake xlsx', function () {
    $admin = makeS03User('Admin Racer', 'admin.racer', 'Admin');

    // Ukuran > 5 MB
    $oversizedCsv = UploadedFile::fake()->createWithContent(
        'besar.csv',
        "nama\n".str_repeat('A', (5 * 1024 * 1024) + 10)
    );
    $this->actingAs($admin)
        ->postJson('/api/admin/import/students/validate', ['file' => $oversizedCsv])
        ->assertStatus(422);

    // Ekstensi terlarang (.php / .exe)
    $phpExt = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "x";');
    $this->actingAs($admin)
        ->postJson('/api/admin/import/students/validate', ['file' => $phpExt])
        ->assertStatus(422);

    // Skrip PHP menyamar sebagai .csv
    $disguisedPhp = UploadedFile::fake()->createWithContent('palsu.csv', '<?php system("id");');
    $this->actingAs($admin)
        ->postJson('/api/admin/import/students/validate', ['file' => $disguisedPhp])
        ->assertStatus(422);

    // File teks palsu menyamar sebagai .xlsx
    $fakeXlsx = UploadedFile::fake()->createWithContent('palsu.xlsx', 'bukan file excel asli');
    $this->actingAs($admin)
        ->postJson('/api/admin/import/students/validate', ['file' => $fakeXlsx])
        ->assertStatus(422);
});
