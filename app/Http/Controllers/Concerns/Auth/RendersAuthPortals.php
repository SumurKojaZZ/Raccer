<?php

namespace App\Http\Controllers\Concerns\Auth;

use App\Http\Controllers\OrangTuaController;
use App\Models\Siswa;
use App\Models\User;
use App\Services\JadwalSiswaService;
use App\Services\KuotaPaketService;
use App\Services\RubrikRaporService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

trait RendersAuthPortals
{
    /**
     * Tampilkan Beranda & Portal Khusus Orang Tua (Primary & Secondary Parent).
     */
    public function portalOrangTua(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->username === 'kenzo.robot' && method_exists($this, 'ensureSampleSiswaExist')) {
            $this->ensureSampleSiswaExist();
        }

        $idPengguna = session('id_pengguna');
        if (!$idPengguna && Schema::hasTable('pengguna')) {
            $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
        }

        $orangTua = null;
        if (Schema::hasTable('orang_tua')) {
            if ($idPengguna) {
                $orangTua = DB::table('orang_tua')->where('id_pengguna', $idPengguna)->first();
            }
            if (!$orangTua) {
                $orangTua = DB::table('orang_tua')->where('nama_lengkap', $user->name)->first();
            }
        }

        $idKeluarga = OrangTuaController::resolveKeluargaIdFromUser($user) ?? $orangTua->id_keluarga ?? session('id_keluarga') ?? 1;
        $jenisWali = $orangTua->jenis_wali ?? session('jenis_wali') ?? 'Primary_Parent';
        $hubungan = $orangTua->hubungan ?? session('hubungan_wali') ?? 'Orang Tua';

        $keluarga = null;
        $primaryParent = null;
        $secondaryParent = null;
        $siswaList = collect();

        if (Schema::hasTable('akun_keluarga')) {
            $keluarga = DB::table('akun_keluarga')->where('id_keluarga', $idKeluarga)->first();
        }

        if (Schema::hasTable('orang_tua')) {
            $allOrtu = DB::table('orang_tua')->where('id_keluarga', $idKeluarga)->get();
            $primaryParent = $allOrtu->firstWhere('jenis_wali', 'Primary_Parent');
            $secondaryParent = $allOrtu->firstWhere('jenis_wali', 'Secondary_Parent');
        }

        if (Schema::hasTable('siswa')) {
            $siswaList = DB::table('siswa')->where('id_keluarga', $idKeluarga)->get();
        }

        // Child Switcher: Menentukan anak aktif tanpa login ulang (via query param / session / fallback anak pertama)
        $selectedChildId = $request->input('anak') ?? $request->input('siswa') ?? session('active_child_id') ?? ($siswaList->first()->id_siswa ?? $siswaList->first()->id ?? null);
        if ($selectedChildId) {
            session(['active_child_id' => $selectedChildId]);
        }

        $activeChild = $siswaList->firstWhere('id_siswa', $selectedChildId)
            ?? $siswaList->firstWhere('id', $selectedChildId)
            ?? $siswaList->first();

        $activeChildUsername = null;
        if ($activeChild && !empty($activeChild->id_pengguna) && Schema::hasTable('pengguna')) {
            $activeChildUsername = DB::table('pengguna')->where('id_pengguna', $activeChild->id_pengguna)->value('username');
        }

        // B-53: Siapkan data rapor rubrik kualitatif & catatan ulasan tutor untuk setiap anak dalam keluarga ini
        $rubrikRaporService = app(RubrikRaporService::class);
        $raporPerAnak = [];
        foreach ($siswaList as $s) {
            $sid = $s->id_siswa ?? $s->id ?? null;
            if ($sid) {
                $raporPerAnak[$sid] = $rubrikRaporService->getRaporUntukSiswa((int) $sid);
            }
        }

        // B-46: Ambil daftar pengumuman aktif untuk Orang Tua
        $pengumumanList = app(\App\Services\PengumumanService::class)->listPublikUntukAudiens('Orang_Tua');

        // B-47: Ambil daftar jadwal sesi aktif per anak beserta status jadwal pengganti
        $rescheduleService = app(\App\Services\RescheduleJadwalService::class);
        $jadwalPerAnak = [];
        foreach ($siswaList as $s) {
            $sid = $s->id_siswa ?? $s->id ?? null;
            if ($sid) {
                $jadwalPerAnak[$sid] = $rescheduleService->getJadwalUntukSiswa((int) $sid);
            }
        }

        return view('portal-orang-tua', compact(
            'user',
            'orangTua',
            'jenisWali',
            'hubungan',
            'keluarga',
            'primaryParent',
            'secondaryParent',
            'siswaList',
            'activeChild',
            'activeChildUsername',
            'raporPerAnak',
            'pengumumanList',
            'jadwalPerAnak'
        ));
    }

    /**
     * Endpoint khusus autentikasi Siswa berbasis username + hash PIN (API / AJAX).
     * Backlog B-56 Backend - Muhammad Fadhil Swarigading
     */
    public function authenticateSiswa(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $request->merge(['login_mode' => 'siswa']);
        return $this->authenticate($request);
    }

    /**
     * Tampilkan Beranda & Portal Siswa ramah anak dengan tombol Keluar.
     * Backlog B-56 Front-end (Fahriel Aziz Satrio) & Backend (Muhammad Fadhil Swarigading)
     */
    public function berandaSiswa(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->username === 'kenzo.robot' && method_exists($this, 'ensureSampleSiswaExist')) {
            $this->ensureSampleSiswaExist();
        }

        $idPengguna = session('id_pengguna');
        if (!$idPengguna && Schema::hasTable('pengguna')) {
            $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
        }

        $siswa = null;
        if (Schema::hasTable('siswa')) {
            if ($idPengguna) {
                $siswa = Siswa::where('id_pengguna', $idPengguna)->first();
            }
            if (!$siswa && session('id_siswa')) {
                $siswa = Siswa::find(session('id_siswa'));
            }
            if (!$siswa) {
                $siswa = Siswa::where('nama_lengkap', $user->name)
                    ->orWhere('nama_panggilan', $user->name)
                    ->first();
            }
        }

        // Pengecekan keamanan: Tolak jika status siswa Non-Aktif / Alumni
        if ($siswa && $siswa->status_siswa !== 'Aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'Akun siswa kamu berstatus Non-Aktif / Alumni. Silakan hubungi admin atau orang tuamu ya!',
            ]);
        }

        $namaPanggilan = $siswa?->nama_panggilan ?? $user->name;
        $namaLengkap = $siswa?->nama_lengkap ?? $user->name;
        $jenjang = $siswa?->jenjang ?? session('jenjang') ?? 'SD';
        $kelas = $siswa?->kelas ?? session('kelas') ?? '3';
        $program = $siswa?->program ?? session('program') ?? 'Junior Robotics';
        $totalSesi = $siswa?->total_sesi ?? 8;
        $sesiTerpakai = $siswa?->sesi_terpakai ?? 3;
        $sisaSesi = max(0, $totalSesi - $sesiTerpakai);
        $persentase = $totalSesi > 0 ? min(100, round(($sesiTerpakai / $totalSesi) * 100)) : 0;

        $keluarga = null;
        if ($siswa && $siswa->id_keluarga && Schema::hasTable('akun_keluarga')) {
            $keluarga = DB::table('akun_keluarga')->where('id_keluarga', $siswa->id_keluarga)->first();
        }

        // Cari jadwal belajar peserta siswa melalui JadwalSiswaService (B-58, B-59, B-57)
        $jadwalList = app(JadwalSiswaService::class)->getJadwalUntukSiswa($siswa);
        $indikatorKuota = app(KuotaPaketService::class)->getIndikatorKuota(
            (int) $totalSesi,
            (int) $sesiTerpakai,
            $siswa?->status_paket
        );
        // B-60: Rapor rubrik visual siswa & pesan penyemangat tutor
        $raporSiswa = app(RubrikRaporService::class)->getRaporUntukSiswa($siswa?->id_siswa);

        return view('siswa', compact(
            'user',
            'siswa',
            'namaPanggilan',
            'namaLengkap',
            'jenjang',
            'kelas',
            'program',
            'totalSesi',
            'sesiTerpakai',
            'sisaSesi',
            'persentase',
            'keluarga',
            'jadwalList',
            'indikatorKuota',
            'raporSiswa'
        ));
    }
}