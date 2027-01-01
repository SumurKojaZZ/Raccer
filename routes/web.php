<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ExportImportSiswaController;
use App\Http\Controllers\KoreksiPresensiController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MateriModulController;
use App\Http\Controllers\OrangTuaController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\RekapKehadiranController;
use App\Http\Controllers\RescheduleController;
use App\Http\Controllers\RubrikRaporController;
use App\Http\Controllers\SiswaPresensiController;
use App\Http\Controllers\TutorController;
use App\Http\Middleware\CheckIdleTimeout;
use App\Http\Middleware\EnsureAdminStrict;
use App\Services\PengumumanService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

Route::get('/', function () {
    $pengumumanList = collect();
    try {
        if (Schema::hasTable('pengumuman')) {
            $pengumumanList = app(PengumumanService::class)->listPublikUntukAudiens('Semua', 5);
        }
    } catch (Throwable $e) {
    }

    return view('home', compact('pengumumanList'));
})->name('home');

Route::get('/home', function () {
    return redirect('/');
});

// ── Login & Logout ─────────────────────────────────────
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate']);
Route::match(['get', 'post'], '/logout', [LoginController::class, 'logout'])->name('logout');

// ── Registrasi Mandiri Tutor ───────────────────────────
Route::get('/register-tutor', [TutorController::class, 'showRegister'])->name('tutor.register');
Route::post('/register-tutor', [TutorController::class, 'processRegister'])->name('tutor.register.store');

// ── Admin Protected Routes (Khusus Admin) ──────────────
Route::middleware(['auth', CheckIdleTimeout::class, 'admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/admin/penjadwalan', [AdminController::class, 'penjadwalan'])->name('admin.penjadwalan');
    Route::get('/admin/tutor', [AdminController::class, 'tutor'])->name('admin.tutor');
    Route::post('/admin/tutor', [AdminController::class, 'storeTutor'])->name('admin.tutor.store');
    Route::match(['put', 'patch', 'post'], '/admin/tutor/{id}', [AdminController::class, 'updateTutor'])->whereNumber('id')->name('admin.tutor.update');
    Route::post('/admin/tutor/{id}/reset-password', [AdminController::class, 'resetPasswordTutor'])->whereNumber('id')->name('admin.tutor.reset-password');
    Route::post('/admin/tutor/{id}/toggle-status', [AdminController::class, 'toggleStatusTutor'])->whereNumber('id')->name('admin.tutor.toggle-status');

    // Manajemen Katalog Jenis Program Kelas (Sprint 5: B-05)
    Route::post('/admin/program-kelas', [AdminController::class, 'storeProgramKelas'])->name('admin.program-kelas.store');
    Route::match(['put', 'patch', 'post'], '/admin/program-kelas/{id}', [AdminController::class, 'updateProgramKelas'])->whereNumber('id')->name('admin.program-kelas.update');
    Route::post('/admin/program-kelas/{id}/toggle-status', [AdminController::class, 'toggleStatusProgramKelas'])->whereNumber('id')->name('admin.program-kelas.toggle-status');
    Route::post('/admin/siswa/{id}/toggle-status', [AdminController::class, 'toggleStatusSiswa'])->name('admin.siswa.toggle-status');
    Route::post('/admin/jadwal', [AdminController::class, 'storeJadwal'])->name('admin.jadwal.store');
    Route::get('/admin/keluarga', [AdminController::class, 'keluarga'])->name('admin.keluarga');
    Route::post('/admin/keluarga/aktivasi-paket', [AdminController::class, 'aktivasiPaket'])->name('admin.keluarga.aktivasi-paket');
    Route::post('/admin/paket-siswa/aktivasi', [AdminController::class, 'aktivasiPaket'])->name('admin.paket-siswa.aktivasi');
    Route::post('/admin/paket/aktivasi', [AdminController::class, 'aktivasiPaket'])->name('admin.paket.aktivasi');
    Route::post('/admin/keluarga/renewal-paket', [AdminController::class, 'renewalPaket'])->name('admin.keluarga.renewal-paket');
    Route::post('/admin/paket-siswa/renewal', [AdminController::class, 'renewalPaket'])->name('admin.paket-siswa.renewal');
    Route::post('/admin/paket-siswa/{id}/renewal', [AdminController::class, 'renewalPaket'])->name('admin.paket-siswa.renewal.id');
    Route::get('/admin/siswa/{id}/riwayat-paket', [AdminController::class, 'riwayatPaketSiswa'])->name('admin.siswa.riwayat-paket');
    Route::post('/admin/keluarga/{id}/toggle-pembayaran', [AdminController::class, 'togglePembayaran'])->name('admin.keluarga.toggle-pembayaran');
    Route::post('/admin/keluarga', [AdminController::class, 'storeKeluarga'])->name('admin.keluarga.store');
    Route::post('/admin/reschedule/{id}/approve', [AdminController::class, 'approveReschedule'])->name('admin.reschedule.approve');
    Route::post('/admin/jadwal/{id}/status', [AdminController::class, 'updateStatusJadwal'])->name('admin.jadwal.status');
    Route::get('/admin/aturan-paket', [AdminController::class, 'indexAturanPaket'])->name('admin.aturan-paket');

    // Peserta Jadwal & Pemilihan Peserta Sesuai Program (B-11 - Muhammad Fadhil Swarigading)
    Route::get('/admin/siswa/pilih-peserta', [AdminController::class, 'pilihPeserta'])->name('admin.siswa.pilih-peserta');
    Route::post('/admin/jadwal/{id}/peserta', [AdminController::class, 'storePesertaJadwal'])->name('admin.jadwal.peserta.store');
    Route::delete('/admin/jadwal/{id}/peserta/{id_siswa}', [AdminController::class, 'destroyPesertaJadwal'])->name('admin.jadwal.peserta.destroy');

    // Secondary Parent Opsional Maksimal 1 per Keluarga (B-13b - Muhammad Fadhil Swarigading)
    Route::post('/admin/keluarga/{id}/secondary-parent', [AdminController::class, 'storeSecondaryParent'])->name('admin.keluarga.secondary-parent.store');
    Route::delete('/admin/keluarga/{id}/secondary-parent', [AdminController::class, 'destroySecondaryParent'])->name('admin.keluarga.secondary-parent.destroy');

    // Tambah Akun Anak (Siswa) dengan Username & PIN 6 Digit (B-14 - Muhammad Fadhil Swarigading)
    Route::post('/admin/keluarga/{id}/siswa', [AdminController::class, 'storeSiswa'])->name('admin.keluarga.siswa.store');
    Route::post('/admin/siswa', [AdminController::class, 'storeSiswa'])->name('admin.siswa.store');

    // Update Kontak WhatsApp Wali & Domisili Akun Keluarga (Backlog B-42 - Arta Maruf Rifaa Ulwan)
    Route::match(['post', 'put', 'patch'], '/admin/keluarga/{id}/update-kontak-domisili', [AdminController::class, 'updateKontakDomisiliKeluarga'])->name('admin.keluarga.update-kontak-domisili');
    Route::match(['put', 'patch'], '/admin/keluarga/{id}', [AdminController::class, 'updateKontakDomisiliKeluarga'])->name('admin.keluarga.update');

    // B-23: Pengumuman Lembaga (Admin CRUD & Publikasi)
    Route::post('/admin/pengumuman', [PengumumanController::class, 'store'])->name('admin.pengumuman.store');
    Route::match(['put', 'patch'], '/admin/pengumuman/{pengumuman}', [PengumumanController::class, 'update'])->name('admin.pengumuman.update');
    Route::patch('/admin/pengumuman/{pengumuman}/status', [PengumumanController::class, 'toggleStatus'])->name('admin.pengumuman.status');
    Route::delete('/admin/pengumuman/{pengumuman}', [PengumumanController::class, 'destroy'])->name('admin.pengumuman.destroy');

    // B-25: Log Riwayat Reschedule (Admin baca-saja dengan filter tanggal & tutor)
    Route::get('/admin/reschedule/riwayat', [RescheduleController::class, 'riwayatAdmin'])->name('admin.reschedule.riwayat');

    // B-16: Direktori Data Induk Siswa dengan filter & pencarian (Admin)
    Route::get('/admin/siswa', [AdminController::class, 'direktoriSiswa'])->name('admin.siswa.direktori');
    Route::get('/admin/direktori-siswa', [AdminController::class, 'direktoriSiswa'])->name('admin.direktori-siswa');

    // B-24: Koreksi (Override) Presensi Admin
    Route::post('/admin/jadwal/{jadwal}/peserta/{id_siswa}/koreksi-presensi', [KoreksiPresensiController::class, 'override'])->name('admin.presensi.koreksi');
});

// ── S-03: Ekspor Data Induk Siswa & Validasi Impor CSV (RBAC Ketat HTTP 403) ──
Route::middleware([CheckIdleTimeout::class, EnsureAdminStrict::class])->group(function () {
    Route::get('/admin/export/students', [ExportImportSiswaController::class, 'exportStudents'])->name('admin.export.students');
    Route::post('/admin/import/students/validate', [ExportImportSiswaController::class, 'validateImport'])->name('admin.import.students.validate');
    Route::get('/admin/export/rekap-kehadiran', [RekapKehadiranController::class, 'exportAdmin'])->name('admin.export.rekap-kehadiran');
    Route::get('/admin/rekap-kehadiran', [RekapKehadiranController::class, 'rekapAdmin'])->name('admin.rekap-kehadiran');
});

Route::middleware([EnsureAdminStrict::class])->group(function () {
    Route::get('/api/admin/export/students', [ExportImportSiswaController::class, 'exportStudents'])->name('api.admin.export.students');
    Route::post('/api/admin/import/students/validate', [ExportImportSiswaController::class, 'validateImport'])->name('api.admin.import.students.validate');
    Route::get('/api/admin/audit/ekspor', [ExportImportSiswaController::class, 'indexAuditLogs'])->name('api.admin.audit.ekspor');
    Route::get('/api/admin/rekap-kehadiran', [RekapKehadiranController::class, 'rekapAdmin'])->name('api.admin.rekap-kehadiran');
    Route::get('/api/admin/export/rekap-kehadiran', [RekapKehadiranController::class, 'exportAdmin'])->name('api.admin.export.rekap-kehadiran');
});

// ── API Admin Endpoint ──────────────────────────────────
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/api/admin/jadwal', [AdminController::class, 'indexJadwal'])->name('api.admin.jadwal.index');
    Route::get('/api/jadwal', [AdminController::class, 'indexJadwal'])->name('api.jadwal.index');
    Route::post('/api/admin/jadwal', [AdminController::class, 'storeJadwal'])->name('api.admin.jadwal.store');
    Route::post('/api/jadwal', [AdminController::class, 'storeJadwal'])->name('api.jadwal.store');
    Route::post('/api/admin/jadwal/cek-bentrok', [AdminController::class, 'cekBentrokJadwal'])->name('api.admin.jadwal.cek-bentrok');

    // API Paket Siswa & Pembayaran
    Route::get('/api/admin/paket-siswa', [AdminController::class, 'indexPaketSiswa'])->name('api.admin.paket-siswa.index');
    Route::get('/api/paket-siswa', [AdminController::class, 'indexPaketSiswa'])->name('api.paket-siswa.index');
    Route::post('/api/admin/paket-siswa', [AdminController::class, 'aktivasiPaket'])->name('api.admin.paket-siswa.store');
    Route::post('/api/admin/paket-siswa/aktivasi', [AdminController::class, 'aktivasiPaket'])->name('api.admin.paket-siswa.aktivasi');
    Route::post('/api/admin/paket/aktivasi', [AdminController::class, 'aktivasiPaket'])->name('api.admin.paket.aktivasi');
    Route::post('/api/paket-siswa', [AdminController::class, 'aktivasiPaket'])->name('api.paket-siswa.store');
    Route::post('/api/admin/paket-siswa/{id}/toggle-pembayaran', [AdminController::class, 'togglePembayaran'])->name('api.admin.paket-siswa.toggle-pembayaran');

    // API Renewal Paket Siswa & Riwayat Terisolasi (B-03 Backend - Muhammad Fadhil Swarigading)
    Route::post('/api/admin/paket-siswa/renewal', [AdminController::class, 'renewalPaket'])->name('api.admin.paket-siswa.renewal');
    Route::post('/api/admin/paket-siswa/{id}/renewal', [AdminController::class, 'renewalPaket'])->name('api.admin.paket-siswa.renewal.id');
    Route::post('/api/paket-siswa/renewal', [AdminController::class, 'renewalPaket'])->name('api.paket-siswa.renewal');
    Route::get('/api/admin/siswa/{id}/riwayat-paket', [AdminController::class, 'riwayatPaketSiswa'])->name('api.admin.siswa.riwayat-paket');
    Route::get('/api/siswa/{id}/riwayat-paket', [AdminController::class, 'riwayatPaketSiswa'])->name('api.siswa.riwayat-paket');

    // API Aturan Paket Belajar (Semester=12 sesi, Bulanan maks=4 sesi)
    Route::get('/api/admin/aturan-paket', [AdminController::class, 'indexAturanPaket'])->name('api.admin.aturan-paket.index');
    Route::get('/api/aturan-paket', [AdminController::class, 'indexAturanPaket'])->name('api.aturan-paket.index');

    // API Widget Peringatan Sisa Kuota Hampir Habis (B-21)
    Route::get('/api/admin/paket-hampir-habis', [AdminController::class, 'paketHampirHabis'])->name('api.admin.paket-hampir-habis');
    Route::get('/api/paket-hampir-habis', [AdminController::class, 'paketHampirHabis'])->name('api.paket-hampir-habis');

    // API Peserta Jadwal & Filter Program & Paket Aktif (B-11 - Muhammad Fadhil Swarigading)
    Route::get('/api/admin/siswa/pilih-peserta', [AdminController::class, 'pilihPeserta'])->name('api.admin.siswa.pilih-peserta');
    Route::get('/api/siswa/pilih-peserta', [AdminController::class, 'pilihPeserta'])->name('api.siswa.pilih-peserta');
    Route::get('/api/admin/jadwal/{id}/peserta', [AdminController::class, 'getPesertaJadwal'])->name('api.admin.jadwal.peserta.index');
    Route::post('/api/admin/jadwal/{id}/peserta', [AdminController::class, 'storePesertaJadwal'])->name('api.admin.jadwal.peserta.store');
    Route::post('/api/jadwal/{id}/peserta', [AdminController::class, 'storePesertaJadwal'])->name('api.jadwal.peserta.store');
    Route::delete('/api/admin/jadwal/{id}/peserta/{id_siswa}', [AdminController::class, 'destroyPesertaJadwal'])->name('api.admin.jadwal.peserta.destroy');
    Route::delete('/api/jadwal/{id}/peserta/{id_siswa}', [AdminController::class, 'destroyPesertaJadwal'])->name('api.jadwal.peserta.destroy');

    // API Secondary Parent Opsional Maksimal 1 per Keluarga (B-13b - Muhammad Fadhil Swarigading)
    Route::post('/api/admin/keluarga', [AdminController::class, 'storeKeluarga'])->name('api.admin.keluarga.store');
    Route::post('/api/keluarga', [AdminController::class, 'storeKeluarga'])->name('api.keluarga.store');
    Route::get('/api/admin/keluarga/{id}/orang-tua', [AdminController::class, 'getOrangTuaKeluarga'])->name('api.admin.keluarga.orang-tua');
    Route::get('/api/keluarga/{id}/orang-tua', [AdminController::class, 'getOrangTuaKeluarga'])->name('api.keluarga.orang-tua');
    Route::post('/api/admin/keluarga/{id}/secondary-parent', [AdminController::class, 'storeSecondaryParent'])->name('api.admin.keluarga.secondary-parent.store');
    Route::post('/api/keluarga/{id}/secondary-parent', [AdminController::class, 'storeSecondaryParent'])->name('api.keluarga.secondary-parent.store');
    Route::delete('/api/admin/keluarga/{id}/secondary-parent', [AdminController::class, 'destroySecondaryParent'])->name('api.admin.keluarga.secondary-parent.destroy');
    Route::delete('/api/keluarga/{id}/secondary-parent', [AdminController::class, 'destroySecondaryParent'])->name('api.keluarga.secondary-parent.destroy');

    // API Tambah Akun Anak (Siswa) dengan Username & PIN 6 Digit (B-14 - Muhammad Fadhil Swarigading)
    Route::post('/api/admin/keluarga/{id}/siswa', [AdminController::class, 'storeSiswa'])->name('api.admin.keluarga.siswa.store');
    Route::post('/api/keluarga/{id}/siswa', [AdminController::class, 'storeSiswa'])->name('api.keluarga.siswa.store');
    Route::post('/api/admin/siswa', [AdminController::class, 'storeSiswa'])->name('api.admin.siswa.store');
    Route::post('/api/siswa', [AdminController::class, 'storeSiswa'])->name('api.siswa.store');
    Route::post('/api/admin/siswa/{id}/toggle-status', [AdminController::class, 'toggleStatusSiswa'])->name('api.admin.siswa.toggle-status');
    Route::match(['put', 'patch', 'post'], '/api/admin/tutor/{id}', [AdminController::class, 'updateTutor'])->whereNumber('id')->name('api.admin.tutor.update');
    Route::post('/api/admin/tutor/{id}/reset-password', [AdminController::class, 'resetPasswordTutor'])->whereNumber('id')->name('api.admin.tutor.reset-password');
    Route::post('/api/admin/tutor/{id}/toggle-status', [AdminController::class, 'toggleStatusTutor'])->whereNumber('id')->name('api.admin.tutor.toggle-status');
    Route::get('/api/admin/program-kelas', [AdminController::class, 'indexProgramKelas'])->name('api.admin.program-kelas.index');
    Route::post('/api/admin/program-kelas', [AdminController::class, 'storeProgramKelas'])->name('api.admin.program-kelas.store');
    Route::match(['put', 'patch', 'post'], '/api/admin/program-kelas/{id}', [AdminController::class, 'updateProgramKelas'])->whereNumber('id')->name('api.admin.program-kelas.update');
    Route::post('/api/admin/program-kelas/{id}/toggle-status', [AdminController::class, 'toggleStatusProgramKelas'])->whereNumber('id')->name('api.admin.program-kelas.toggle-status');
    Route::match(['put', 'patch', 'post'], '/admin/siswa/{id}/status', [AdminController::class, 'updateStatusSiswa'])->whereNumber('id')->name('admin.siswa.status.update');
    Route::match(['put', 'patch', 'post'], '/api/admin/siswa/{id}/status', [AdminController::class, 'updateStatusSiswa'])->whereNumber('id')->name('api.admin.siswa.status.update');

    // API Update Kontak WhatsApp Wali & Domisili Akun Keluarga Beserta Pencatatan Log (Backlog B-42 - Arta Maruf Rifaa Ulwan)
    Route::get('/api/admin/keluarga/{id}', [AdminController::class, 'showKeluarga'])->name('api.admin.keluarga.show');
    Route::get('/api/keluarga/{id}', [AdminController::class, 'showKeluarga'])->name('api.keluarga.show');

    // Manajemen Kredensial & Akun Keluarga (Sprint 5: B-17 & B-18)
    Route::post('/admin/keluarga/{id}/kirim-whatsapp', [AdminController::class, 'kirimKredensialWhatsapp'])->whereNumber('id')->name('admin.keluarga.kirim-whatsapp');
    Route::post('/api/admin/keluarga/{id}/kirim-whatsapp', [AdminController::class, 'kirimKredensialWhatsapp'])->whereNumber('id')->name('api.admin.keluarga.kirim-whatsapp');
    Route::post('/admin/orang-tua/{id}/reset-password', [AdminController::class, 'resetPasswordOrangTua'])->whereNumber('id')->name('admin.orang-tua.reset-password');
    Route::post('/api/admin/orang-tua/{id}/reset-password', [AdminController::class, 'resetPasswordOrangTua'])->whereNumber('id')->name('api.admin.orang-tua.reset-password');
    Route::post('/admin/siswa/{id}/reset-pin', [AdminController::class, 'resetPinSiswa'])->whereNumber('id')->name('admin.siswa.reset-pin');
    Route::post('/api/admin/siswa/{id}/reset-pin', [AdminController::class, 'resetPinSiswa'])->whereNumber('id')->name('api.admin.siswa.reset-pin');
    Route::match(['post', 'put', 'patch'], '/api/admin/keluarga/{id}/update-kontak-domisili', [AdminController::class, 'updateKontakDomisiliKeluarga'])->name('api.admin.keluarga.update-kontak-domisili');
    Route::match(['post', 'put', 'patch'], '/api/keluarga/{id}/update-kontak-domisili', [AdminController::class, 'updateKontakDomisiliKeluarga'])->name('api.keluarga.update-kontak-domisili');
    Route::match(['put', 'patch'], '/api/admin/keluarga/{id}', [AdminController::class, 'updateKontakDomisiliKeluarga'])->name('api.admin.keluarga.update');
    Route::match(['put', 'patch'], '/api/keluarga/{id}', [AdminController::class, 'updateKontakDomisiliKeluarga'])->name('api.keluarga.update');

    // B-23: API Pengumuman Lembaga (Admin Only)
    Route::get('/api/admin/pengumuman', [PengumumanController::class, 'index'])->name('api.admin.pengumuman.index');
    Route::post('/api/admin/pengumuman', [PengumumanController::class, 'store'])->name('api.admin.pengumuman.store');
    Route::match(['put', 'patch'], '/api/admin/pengumuman/{pengumuman}', [PengumumanController::class, 'update'])->name('api.admin.pengumuman.update');
    Route::patch('/api/admin/pengumuman/{pengumuman}/status', [PengumumanController::class, 'toggleStatus'])->name('api.admin.pengumuman.status');
    Route::delete('/api/admin/pengumuman/{pengumuman}', [PengumumanController::class, 'destroy'])->name('api.admin.pengumuman.destroy');

    // B-25: API Log Riwayat Reschedule (Admin Only)
    Route::get('/api/admin/reschedule/riwayat', [RescheduleController::class, 'riwayatAdmin'])->name('api.admin.reschedule.riwayat');

    // B-16: API Direktori Data Induk Siswa dengan filter & pencarian (Admin Only)
    Route::get('/api/admin/siswa', [AdminController::class, 'direktoriSiswa'])->name('api.admin.siswa.index');
    Route::get('/api/admin/siswa/direktori', [AdminController::class, 'direktoriSiswa'])->name('api.admin.siswa.direktori');

    // B-24: API Koreksi (Override) Presensi Admin & Log Audit
    Route::post('/api/admin/jadwal/{jadwal}/peserta/{id_siswa}/koreksi-presensi', [KoreksiPresensiController::class, 'override'])->name('api.admin.presensi.koreksi');
    Route::get('/api/admin/presensi/log-koreksi', [KoreksiPresensiController::class, 'riwayat'])->name('api.admin.presensi.log-koreksi');
});

// ── Shared / Orang Tua Authenticated Endpoints (Validasi Kepemilikan Sesi di Server - Muhammad Fadhil Swarigading) ──
Route::middleware(['auth'])->group(function () {
    // API Daftar Anak per ID Keluarga
    Route::get('/api/admin/keluarga/{id}/siswa', [OrangTuaController::class, 'getAnakPerKeluarga'])->name('api.admin.keluarga.siswa.index');
    Route::get('/api/keluarga/{id}/siswa', [OrangTuaController::class, 'getAnakPerKeluarga'])->name('api.keluarga.siswa.index');
    Route::get('/api/admin/keluarga/{id}/anak', [OrangTuaController::class, 'getAnakPerKeluarga'])->name('api.admin.keluarga.anak.index');
    Route::get('/api/keluarga/{id}/anak', [OrangTuaController::class, 'getAnakPerKeluarga'])->name('api.keluarga.anak.index');
    Route::get('/api/orang-tua/keluarga/{id}/anak', [OrangTuaController::class, 'getAnakPerKeluarga'])->name('api.orang-tua.keluarga.anak.index');
    Route::get('/api/orang-tua/anak', [OrangTuaController::class, 'getAnakPerKeluarga'])->name('api.orang-tua.anak.index');

    // Detail Profil Anak
    Route::get('/api/admin/siswa/{id}', [OrangTuaController::class, 'getDetailAnak'])->name('api.admin.siswa.show');
    Route::get('/api/siswa/{id}', [OrangTuaController::class, 'getDetailAnak'])->whereNumber('id')->name('api.siswa.show');
    Route::get('/api/anak/{id}', [OrangTuaController::class, 'getDetailAnak'])->name('api.anak.show');
    Route::get('/api/keluarga/{id}/anak/{id_siswa}', [OrangTuaController::class, 'getDetailAnak'])->name('api.keluarga.anak.show');
    Route::get('/api/keluarga/{id}/siswa/{id_siswa}', [OrangTuaController::class, 'getDetailAnak'])->name('api.keluarga.siswa.show');

    // API Pembaruan WhatsApp Sendiri, Alamat Domisili, dan Data Secondary Parent (PUT/PATCH)
    Route::match(['put', 'patch', 'post'], '/api/orang-tua/profil', [OrangTuaController::class, 'updateProfilDanKeluarga'])->name('api.orang-tua.profil.update');
    Route::match(['put', 'patch', 'post'], '/api/orang-tua/kontak-domisili', [OrangTuaController::class, 'updateProfilDanKeluarga'])->name('api.orang-tua.kontak-domisili.update');
    Route::match(['put', 'patch', 'post'], '/api/keluarga/{id}/orang-tua', [OrangTuaController::class, 'updateProfilDanKeluarga'])->name('api.keluarga.orang-tua.update');
    Route::match(['put', 'patch', 'post'], '/api/keluarga/{id}/profil', [OrangTuaController::class, 'updateProfilDanKeluarga'])->name('api.keluarga.profil.update');
    Route::match(['put', 'patch', 'post'], '/api/keluarga/{id}/secondary-parent', [OrangTuaController::class, 'updateSecondaryParentOrangTua'])->name('api.keluarga.secondary-parent.update');
    Route::match(['put', 'patch', 'post'], '/api/orang-tua/secondary-parent', [OrangTuaController::class, 'updateSecondaryParentOrangTua'])->name('api.orang-tua.secondary-parent.update');
    Route::delete('/api/keluarga/{id}/secondary-parent', [OrangTuaController::class, 'destroySecondaryParentOrangTua'])->name('api.keluarga.secondary-parent.destroy');
    Route::delete('/api/orang-tua/secondary-parent', [OrangTuaController::class, 'destroySecondaryParentOrangTua'])->name('api.orang-tua.secondary-parent.destroy');
    Route::get('/pembayaran/bukti/{id}', [OrangTuaController::class, 'showBuktiPembayaran'])->name('pembayaran.bukti');
});

// ── Tutor Protected Routes (Khusus Portal Tutor) ───────
Route::middleware(['auth', 'tutor', CheckIdleTimeout::class])->group(function () {
    Route::get('/tutor', [TutorController::class, 'index'])->name('tutor');
    Route::post('/tutor/password', [TutorController::class, 'updatePassword'])->name('tutor.password.update');
    Route::get('/tutor/jadwal', [TutorController::class, 'jadwalPribadi'])->name('tutor.jadwal');
    Route::get('/tutor/jadwal/{id}', [TutorController::class, 'detailJadwal'])->name('tutor.jadwal.detail');
    Route::get('/tutor/jadwal/{id}/peserta', [TutorController::class, 'getPesertaJadwal'])->name('tutor.jadwal.peserta');
    Route::post('/tutor/jadwal/{id}/link', [TutorController::class, 'updateLinkKelas'])->name('tutor.jadwal.link.store');
    Route::put('/tutor/jadwal/{id}/link', [TutorController::class, 'updateLinkKelas'])->name('tutor.jadwal.link.update');
    Route::post('/tutor/jadwal/{id}/presensi', [TutorController::class, 'simpanPresensi'])->name('tutor.jadwal.presensi');

    // Rubrik & E-Rapor Sprint 4 (B-36, B-37, B-38)
    Route::post('/tutor/rubrik', [RubrikRaporController::class, 'storeRubrik'])->name('tutor.rubrik.store');
    Route::match(['put', 'patch'], '/tutor/rubrik/{id}', [RubrikRaporController::class, 'updateRubrik'])->name('tutor.rubrik.update');
    Route::delete('/tutor/rubrik/{id}', [RubrikRaporController::class, 'destroyRubrik'])->name('tutor.rubrik.destroy');
    Route::post('/tutor/jadwal/{id}/evaluasi', [RubrikRaporController::class, 'storeEvaluasiSesi'])->name('tutor.jadwal.evaluasi.store');
    Route::post('/tutor/rapor-akhir', [RubrikRaporController::class, 'storeRaporAkhir'])->name('tutor.rapor-akhir.store');

    // B-33: Rekap Kehadiran Bulanan Kelas yang Diampu Tutor
    Route::get('/tutor/rekap-kehadiran', [RekapKehadiranController::class, 'rekapTutor'])->name('tutor.rekap-kehadiran');
});

// ── API Tutor Endpoint (Jadwal Mengajar Pribadi Terisolasi & Filter Hari/Minggu) ──
Route::middleware(['auth', 'tutor'])->group(function () {
    Route::get('/api/tutor/jadwal', [TutorController::class, 'jadwalPribadi'])->name('api.tutor.jadwal.index');
    Route::get('/api/tutor/jadwal-pribadi', [TutorController::class, 'jadwalPribadi'])->name('api.tutor.jadwal-pribadi');
    Route::get('/api/tutor/jadwal/{id}', [TutorController::class, 'detailJadwal'])->name('api.tutor.jadwal.detail');
    Route::get('/api/tutor/jadwal/{id}/peserta', [TutorController::class, 'getPesertaJadwal'])->name('api.tutor.jadwal.peserta');
    Route::match(['post', 'put', 'patch'], '/api/tutor/jadwal/{id}/link', [TutorController::class, 'updateLinkKelas'])->name('api.tutor.jadwal.link');
    Route::post('/api/tutor/jadwal/{id}/presensi', [TutorController::class, 'simpanPresensi'])->name('api.tutor.jadwal.presensi');
    Route::get('/api/tutor/rekap-kehadiran', [RekapKehadiranController::class, 'rekapTutor'])->name('api.tutor.rekap-kehadiran');
});

// ── Shared Endpoint Peserta Jadwal, Link Kelas Online, & Rubrik/E-Rapor (Sprint 4: B-36, B-37, B-38, B-53, B-60) ──
Route::middleware(['auth'])->group(function () {
    Route::get('/api/jadwal/{id}/peserta', [AdminController::class, 'getPesertaJadwal'])->name('api.jadwal.peserta.index');
    Route::match(['post', 'put', 'patch'], '/api/jadwal/{id}/link', [TutorController::class, 'updateLinkKelas'])->name('api.jadwal.link');

    // B-36: Kriteria Rubrik (Tutor & Admin; role lain ditolak 403 di controller)
    Route::get('/api/rubrik', [RubrikRaporController::class, 'indexRubrik'])->name('api.rubrik.index');
    Route::post('/api/rubrik', [RubrikRaporController::class, 'storeRubrik'])->name('api.rubrik.store');
    Route::match(['put', 'patch'], '/api/rubrik/{id}', [RubrikRaporController::class, 'updateRubrik'])->name('api.rubrik.update');
    Route::delete('/api/rubrik/{id}', [RubrikRaporController::class, 'destroyRubrik'])->name('api.rubrik.destroy');

    // B-37: Evaluasi Per Sesi (Tutor pengampu & Admin; sesi milik tutor lain ditolak 403)
    Route::get('/api/tutor/jadwal/{id}/evaluasi', [RubrikRaporController::class, 'indexEvaluasiSesi'])->name('api.tutor.jadwal.evaluasi.index');
    Route::post('/api/tutor/jadwal/{id}/evaluasi', [RubrikRaporController::class, 'storeEvaluasiSesi'])->name('api.tutor.jadwal.evaluasi.store');

    // B-38: Rapor Akhir Paket (Tutor & Admin; role lain ditolak 403)
    Route::post('/api/tutor/rapor-akhir', [RubrikRaporController::class, 'storeRaporAkhir'])->name('api.tutor.rapor-akhir.store');

    // B-53: Rapor Rubrik Kualitatif Orang Tua (anti-IDOR keluarga_id)
    Route::get('/api/orang-tua/anak/{id}/rapor', [RubrikRaporController::class, 'raporAnakOrangTua'])->name('api.orang-tua.anak.rapor');

    // B-39: Reschedule Jadwal Kelas Pengganti (Admin atau Tutor pengampu)
    Route::post('/jadwal/{jadwal}/reschedule', [RescheduleController::class, 'rescheduleJadwal'])->name('jadwal.reschedule');
    Route::post('/api/jadwal/{jadwal}/reschedule', [RescheduleController::class, 'rescheduleJadwal'])->name('api.jadwal.reschedule');

    // B-40: Log riwayat reschedule khusus kelas yang diampu Tutor
    Route::get('/api/tutor/reschedule/riwayat', [RescheduleController::class, 'riwayatTutor'])->name('api.tutor.reschedule.riwayat');

    // B-47: Daftar Jadwal Sesi Anak & Status Jadwal Pengganti (Orang Tua, anti-IDOR keluarga_id)
    Route::get('/api/orang-tua/anak/{id}/jadwal', [RescheduleController::class, 'jadwalAnakOrangTua'])->name('api.orang-tua.anak.jadwal');
    Route::get('/api/orang-tua/anak/{id}/riwayat-paket', [OrangTuaController::class, 'riwayatPaketAnak'])->whereNumber('id')->name('api.orang-tua.anak.riwayat-paket');
    Route::get('/api/orang-tua/anak/{id}/hubungi-tutor', [OrangTuaController::class, 'hubungiTutorJadwal'])->whereNumber('id')->name('api.orang-tua.anak.hubungi-tutor');

    // Sprint 5: Materi & Modul Belajar (B-34, B-35, B-54, B-61) — storage non-public + anti-IDOR
    Route::post('/tutor/jadwal/{jadwal}/materi', [MateriModulController::class, 'store'])->name('tutor.jadwal.materi.store');
    Route::post('/api/tutor/jadwal/{jadwal}/materi', [MateriModulController::class, 'store'])->name('api.tutor.jadwal.materi.store');
    Route::patch('/tutor/materi/{materi}/tuntas', [MateriModulController::class, 'toggleTuntas'])->name('tutor.materi.tuntas');
    Route::patch('/api/tutor/materi/{materi}/tuntas', [MateriModulController::class, 'toggleTuntas'])->name('api.tutor.materi.tuntas');
    Route::delete('/tutor/materi/{materi}', [MateriModulController::class, 'destroy'])->name('tutor.materi.destroy');
    Route::delete('/api/tutor/materi/{materi}', [MateriModulController::class, 'destroy'])->name('api.tutor.materi.destroy');
    Route::get('/materi/{materi}/preview', [MateriModulController::class, 'preview'])->name('materi.preview');
    Route::get('/materi/{materi}/download', [MateriModulController::class, 'download'])->name('materi.download');
    Route::get('/api/orang-tua/anak/{id}/materi', [MateriModulController::class, 'materiAnakOrangTua'])->name('api.orang-tua.anak.materi');
    Route::get('/api/siswa/materi', [MateriModulController::class, 'materiSiswa'])->name('api.siswa.materi');

    // B-60: Rapor Visual Siswa (baca-saja, anti-IDOR siswa_id)
    Route::get('/api/siswa/rapor', [RubrikRaporController::class, 'raporSiswa'])->name('api.siswa.rapor');
    Route::get('/api/siswa/{id}/rapor', [RubrikRaporController::class, 'raporSiswa'])->whereNumber('id')->name('api.siswa.rapor.show');
});

// ── Orang Tua Protected Routes (Khusus Portal Orang Tua / Wali) ───────
Route::middleware(['auth', 'orang_tua', CheckIdleTimeout::class])->group(function () {
    Route::get('/orang-tua', [LoginController::class, 'portalOrangTua'])->name('orang-tua');
    Route::get('/portal-orang-tua', [LoginController::class, 'portalOrangTua'])->name('portal.orang-tua');
    Route::get('/orang-tua/anak/{id}', [LoginController::class, 'getProfilAnak'])->name('orang-tua.anak');
    Route::get('/orang-tua/edit-kontak', [OrangTuaController::class, 'editKontakKeluarga'])->name('orang-tua.edit-kontak');
    Route::get('/orang-tua/profil/edit', [OrangTuaController::class, 'editKontakKeluarga'])->name('orang-tua.profil.edit');
    Route::match(['put', 'patch', 'post'], '/orang-tua/profil', [OrangTuaController::class, 'updateProfilDanKeluarga'])->name('orang-tua.profil.update');
    Route::match(['put', 'patch', 'post'], '/orang-tua/secondary-parent', [OrangTuaController::class, 'updateSecondaryParentOrangTua'])->name('orang-tua.secondary-parent.update');
    Route::delete('/orang-tua/secondary-parent', [OrangTuaController::class, 'destroySecondaryParentOrangTua'])->name('orang-tua.secondary-parent.destroy');
    Route::post('/orang-tua/anak/{id}/bukti-pembayaran', [OrangTuaController::class, 'uploadBuktiPembayaran'])->name('orang-tua.anak.bukti-pembayaran');
    Route::get('/orang-tua/anak/{id}/rapor/pdf', [RubrikRaporController::class, 'downloadRaporPdf'])->whereNumber('id')->name('orang-tua.anak.rapor.pdf');
    Route::match(['put', 'patch', 'post'], '/orang-tua/ubah-password', [OrangTuaController::class, 'updatePasswordMandiri'])->name('orang-tua.password.update');
    Route::match(['put', 'patch', 'post'], '/api/orang-tua/ubah-password', [OrangTuaController::class, 'updatePasswordMandiri'])->name('api.orang-tua.password.update');
    Route::get('/api/orang-tua/keluarga/struktur', [OrangTuaController::class, 'getStrukturKeluarga'])->name('api.orang-tua.keluarga.struktur');
    Route::get('/api/orang-tua/keluarga/{id}/struktur', [OrangTuaController::class, 'getStrukturKeluarga'])->whereNumber('id')->name('api.orang-tua.keluarga.struktur.show');

    // B-46: Daftar Pengumuman Lembaga untuk Orang Tua (Baca-saja)
    Route::get('/api/orang-tua/pengumuman', [PengumumanController::class, 'indexOrangTua'])->name('api.orang-tua.pengumuman.index');
});

// ── Siswa Protected Routes (Khusus Beranda Siswa - Backlog B-56, B-57, B-58, B-59) ───────
Route::middleware(['auth', 'siswa', CheckIdleTimeout::class])->group(function () {
    Route::get('/siswa', [LoginController::class, 'berandaSiswa'])->name('siswa.beranda');
    Route::get('/beranda-siswa', [LoginController::class, 'berandaSiswa'])->name('portal.siswa');
    Route::post('/siswa/jadwal/{id}/hadir', [SiswaPresensiController::class, 'tandaiHadir'])->name('siswa.jadwal.hadir');
});

Route::middleware(['auth', 'siswa'])->group(function () {
    Route::post('/api/siswa/jadwal/{id}/hadir', [SiswaPresensiController::class, 'tandaiHadir'])->name('api.siswa.jadwal.hadir');
});

// ── API Autentikasi Siswa (Username + PIN 6 Digit - Backlog B-56 Backend) ──
Route::post('/api/siswa/login', [LoginController::class, 'authenticateSiswa'])->name('api.siswa.login');
Route::post('/api/login/siswa', [LoginController::class, 'authenticateSiswa'])->name('api.login.siswa');

// ── Lupa Password ──────────────────────────────────────
Route::get('/forgot-password', function () {
    return view('forgot-password');
})->name('password.request');

Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => 'required|email']);

    $status = Password::sendResetLink($request->only('email'));

    return $status === Password::ResetLinkSent
        ? back()->with(['status' => __($status)])
        : back()->withErrors(['email' => __($status)]);
})->name('password.email');

// ── Reset Password ─────────────────────────────────────
Route::get('/reset-password/{token}', function (string $token) {
    return view('reset-password', ['token' => $token]);
})->name('password.reset');

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|min:8|confirmed',
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password)])
                ->setRememberToken(Str::random(60));
            $user->save();

            event(new PasswordReset($user));
        }
    );

    return $status === Password::PasswordReset
        ? redirect()->route('login')->with('status', __($status))
        : back()->withErrors(['email' => __($status)]);
})->name('password.update');

// ── Route Simulasi Error untuk Pengujian Keamanan (Bukti 2) ──
Route::get('/simulasi-error', function () {
    throw new RuntimeException('Database SQL connection failed: username=db_admin password=SuperSecretDbPassword123');
})->name('simulasi.error');
