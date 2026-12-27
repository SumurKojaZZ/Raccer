<?php

namespace App\Http\Controllers;

use App\Models\AkunKeluarga;
use App\Models\EvaluasiSesi;
use App\Models\Jadwal;
use App\Models\KriteriaRubrik;
use App\Models\RaporAkhirPaket;
use App\Models\Siswa;
use App\Models\User;
use App\Services\RubrikRaporService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Controller untuk klaster Rubrik & E-Rapor Sprint 4:
 * - B-36: CRUD Kriteria Rubrik Capaian (Tutor & Admin)
 * - B-37: Evaluasi Per Sesi (Tutor pengampu & Admin)
 * - B-38: Rapor Akhir Paket & Publikasi (Tutor & Admin)
 * - B-53: Rapor Rubrik Kualitatif Orang Tua (anti-IDOR keluarga_id)
 * - B-60: Rapor Rubrik Visual Siswa (baca-saja, anti-IDOR siswa_id)
 */
class RubrikRaporController extends Controller
{
    public function __construct(
        private readonly RubrikRaporService $rubrikRaporService,
    ) {}

    // =========================================================================
    // B-36: KELOLA KRITERIA RUBRIK CAPAIAN (Tutor & Admin)
    // =========================================================================

    public function indexRubrik(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Hanya Tutor atau Admin yang dapat mengakses kriteria rubrik.'], 403);
        }

        $query = KriteriaRubrik::orderBy('program')->orderBy('urutan')->orderBy('id_kriteria');
        if ($request->filled('program')) {
            $query->where('program', trim((string) $request->input('program')));
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function storeRubrik(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return $this->forbiddenResponse($request, 'Hanya Tutor atau Admin yang dapat mengelola kriteria rubrik.');
        }

        $program = trim((string) $request->input('program', 'Junior Robotics'));
        if ($program === '') {
            $program = 'Junior Robotics';
        }
        $request->merge(['program' => $program]);

        $validated = $request->validate([
            'program' => ['required', 'string', 'max:100'],
            'nama_aspek' => [
                'required',
                'string',
                'max:120',
                Rule::unique('kriteria_rubrik', 'nama_aspek')->where(fn ($q) => $q->where('program', $program)),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'skala_1' => ['required', 'string', 'max:60'],
            'skala_2' => ['required', 'string', 'max:60'],
            'skala_3' => ['required', 'string', 'max:60'],
            'skala_4' => ['required', 'string', 'max:60'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_aktif' => ['nullable', 'boolean'],
        ], [
            'nama_aspek.required' => 'Nama aspek rubrik wajib diisi.',
            'nama_aspek.unique' => 'Nama aspek rubrik sudah terdaftar pada program ini.',
            'skala_1.required' => 'Label skala capaian tingkat 1 wajib diisi.',
            'skala_2.required' => 'Label skala capaian tingkat 2 wajib diisi.',
            'skala_3.required' => 'Label skala capaian tingkat 3 wajib diisi.',
            'skala_4.required' => 'Label skala capaian tingkat 4 wajib diisi.',
        ]);

        $kriteria = KriteriaRubrik::create([
            'program' => $validated['program'],
            'nama_aspek' => trim($validated['nama_aspek']),
            'deskripsi' => isset($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
            'skala_1' => trim($validated['skala_1']),
            'skala_2' => trim($validated['skala_2']),
            'skala_3' => trim($validated['skala_3']),
            'skala_4' => trim($validated['skala_4']),
            'urutan' => (int) ($validated['urutan'] ?? (KriteriaRubrik::where('program', $program)->count() + 1)),
            'is_aktif' => array_key_exists('is_aktif', $validated) ? (bool) $validated['is_aktif'] : true,
            'dibuat_oleh' => $user->id,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Kriteria rubrik berhasil ditambahkan.',
                'data' => $kriteria,
            ], 201);
        }

        return redirect()->route('tutor', ['tab' => 'rapor'])->with('success', 'Kriteria rubrik "'.$kriteria->nama_aspek.'" berhasil ditambahkan.');
    }

    public function updateRubrik(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return $this->forbiddenResponse($request, 'Hanya Tutor atau Admin yang dapat mengubah kriteria rubrik.');
        }

        $kriteria = KriteriaRubrik::find($id);
        if (! $kriteria) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Kriteria rubrik tidak ditemukan.'], 404);
            }

            return back()->withErrors(['rubrik' => 'Kriteria rubrik tidak ditemukan.']);
        }

        $program = trim((string) $request->input('program', $kriteria->program));
        $request->merge(['program' => $program]);

        $validated = $request->validate([
            'program' => ['required', 'string', 'max:100'],
            'nama_aspek' => [
                'required',
                'string',
                'max:120',
                Rule::unique('kriteria_rubrik', 'nama_aspek')
                    ->where(fn ($q) => $q->where('program', $program))
                    ->ignore($kriteria->id_kriteria, 'id_kriteria'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'skala_1' => ['required', 'string', 'max:60'],
            'skala_2' => ['required', 'string', 'max:60'],
            'skala_3' => ['required', 'string', 'max:60'],
            'skala_4' => ['required', 'string', 'max:60'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $kriteria->update([
            'program' => $validated['program'],
            'nama_aspek' => trim($validated['nama_aspek']),
            'deskripsi' => isset($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
            'skala_1' => trim($validated['skala_1']),
            'skala_2' => trim($validated['skala_2']),
            'skala_3' => trim($validated['skala_3']),
            'skala_4' => trim($validated['skala_4']),
            'is_aktif' => array_key_exists('is_aktif', $validated) ? (bool) $validated['is_aktif'] : $kriteria->is_aktif,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Kriteria rubrik berhasil diperbarui.',
                'data' => $kriteria->fresh(),
            ]);
        }

        return redirect()->route('tutor', ['tab' => 'rapor'])->with('success', 'Kriteria rubrik berhasil diperbarui.');
    }

    public function destroyRubrik(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return $this->forbiddenResponse($request, 'Hanya Tutor atau Admin yang dapat menghapus kriteria rubrik.');
        }

        $kriteria = KriteriaRubrik::find($id);
        if (! $kriteria) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Kriteria rubrik tidak ditemukan.'], 404);
            }

            return back()->withErrors(['rubrik' => 'Kriteria rubrik tidak ditemukan.']);
        }

        $kriteria->delete();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => true, 'message' => 'Kriteria rubrik berhasil dihapus.']);
        }

        return redirect()->route('tutor', ['tab' => 'rapor'])->with('success', 'Kriteria rubrik berhasil dihapus.');
    }

    // =========================================================================
    // B-37: EVALUASI PER SESI (Tutor pengampu & Admin)
    // =========================================================================

    public function indexEvaluasiSesi(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $jadwal = Jadwal::find($id);
        if (! $jadwal) {
            return response()->json(['success' => false, 'message' => 'Jadwal kelas tidak ditemukan.'], 404);
        }

        if (! $user || ! $this->rubrikRaporService->canTutorAccessJadwal($user, $jadwal)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Sesi kelas bukan milik Anda.'], 403);
        }

        $evaluasi = EvaluasiSesi::with('siswa')
            ->where('id_jadwal', $jadwal->id)
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json(['success' => true, 'data' => $evaluasi]);
    }

    public function storeEvaluasiSesi(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return $this->forbiddenResponse($request, 'Hanya Tutor atau Admin yang dapat mengisi evaluasi sesi.');
        }

        $jadwal = Jadwal::find($id);
        if (! $jadwal) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Jadwal kelas tidak ditemukan.'], 404);
            }

            return back()->withErrors(['evaluasi' => 'Jadwal kelas tidak ditemukan.']);
        }

        $validated = $request->validate([
            'id_siswa' => ['required', 'integer'],
            'nilai_rubrik' => ['required', 'array', 'min:1'],
            'catatan_ulasan' => ['required', 'string', 'max:1000'],
            'pesan_penyemangat' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $evaluasi = $this->rubrikRaporService->simpanEvaluasiSesi(
                $user,
                $jadwal,
                (int) $validated['id_siswa'],
                $validated['nilai_rubrik'],
                (string) $validated['catatan_ulasan'],
                $validated['pesan_penyemangat'] ?? null
            );
        } catch (AuthorizationException $e) {
            return $this->forbiddenResponse($request, $e->getMessage());
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? 'Validasi evaluasi gagal.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Evaluasi sesi berhasil disimpan.',
                'data' => $evaluasi,
            ], 201);
        }

        return redirect()->route('tutor', ['tab' => 'rapor'])->with('success', 'Evaluasi rubrik sesi berhasil disimpan.');
    }

    // =========================================================================
    // B-38: RAPOR AKHIR PAKET & PUBLIKASI (Tutor & Admin)
    // =========================================================================

    public function storeRaporAkhir(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isTutor() && ! $user->isAdmin())) {
            return $this->forbiddenResponse($request, 'Hanya Tutor atau Admin yang dapat mempublikasikan rapor akhir paket.');
        }

        $validated = $request->validate([
            'id_siswa' => ['required', 'integer'],
            'id_paket_siswa' => ['nullable', 'integer'],
            'kesimpulan_ulasan' => ['required', 'string', 'max:2000'],
            'pesan_penyemangat' => ['nullable', 'string', 'max:500'],
            'publikasikan' => ['nullable', 'boolean'],
        ], [
            'kesimpulan_ulasan.required' => 'Kesimpulan ulasan rapor akhir paket wajib diisi.',
        ]);

        $publikasikan = array_key_exists('publikasikan', $validated) ? (bool) $validated['publikasikan'] : true;

        try {
            $rapor = $this->rubrikRaporService->simpanRaporAkhir(
                $user,
                (int) $validated['id_siswa'],
                isset($validated['id_paket_siswa']) && $validated['id_paket_siswa'] !== '' ? (int) $validated['id_paket_siswa'] : null,
                (string) $validated['kesimpulan_ulasan'],
                $validated['pesan_penyemangat'] ?? null,
                $publikasikan
            );
        } catch (AuthorizationException $e) {
            return $this->forbiddenResponse($request, $e->getMessage());
        } catch (ValidationException $e) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? 'Gagal mempublikasikan rapor.',
                    'errors' => $e->errors(),
                ], 422);
            }

            return back()->withErrors($e->errors())->withInput();
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $publikasikan ? 'Rapor akhir paket berhasil dipublikasikan.' : 'Draft rapor akhir paket disimpan.',
                'data' => $rapor,
            ], 201);
        }

        return redirect()->route('tutor', ['tab' => 'rapor'])->with('success', 'Rapor akhir paket berhasil dipublikasikan ke portal Orang Tua dan Siswa.');
    }

    // =========================================================================
    // B-53: RAPOR RUBRIK KUALITATIF ORANG TUA (Anti-IDOR keluarga_id)
    // =========================================================================

    public function raporAnakOrangTua(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user || (! $user->isOrangTua() && ! $user->isAdmin())) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Data anak tidak ditemukan.'], 404);
        }

        if ($user->isOrangTua()) {
            $idKeluargaUser = OrangTuaController::resolveKeluargaIdFromUser($user);
            if (! $idKeluargaUser || (int) $siswa->id_keluarga !== (int) $idKeluargaUser) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak. Anda hanya dapat melihat rapor anak dalam Akun Keluarga Anda sendiri.'], 403);
            }
        }

        $data = $this->rubrikRaporService->getRaporUntukSiswa($siswa->id_siswa);

        return response()->json([
            'success' => true,
            'siswa' => [
                'id_siswa' => $siswa->id_siswa,
                'nama_lengkap' => $siswa->nama_lengkap,
                'nama_panggilan' => $siswa->nama_panggilan,
                'program' => $siswa->program,
            ],
            'data' => $data,
        ]);
    }

    // =========================================================================
    // B-55: UNDUH E-RAPOR AKHIR PAKET PDF A4 (DomPDF, Ter-escape & Anti-IDOR)
    // =========================================================================

    public function downloadRaporPdf(Request $request, int $id): Response
    {
        $user = Auth::user();
        if (! $user || (! $user->isOrangTua() && ! $user->isAdmin())) {
            abort(403, 'Akses ditolak. Khusus Orang Tua atau Admin.');
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            abort(404, 'Data anak tidak ditemukan.');
        }

        if ($user->isOrangTua()) {
            $idKeluargaUser = OrangTuaController::resolveKeluargaIdFromUser($user);
            if (! $idKeluargaUser || (int) $siswa->id_keluarga !== (int) $idKeluargaUser) {
                abort(403, 'Akses ditolak. Anda hanya dapat mengunduh e-rapor anak dalam Akun Keluarga Anda sendiri.');
            }
        }

        $raporData = $this->rubrikRaporService->getRaporUntukSiswa($siswa->id_siswa);

        $rapor = null;
        if ($request->filled('id_rapor')) {
            $requestedRaporId = (int) $request->input('id_rapor');
            $rapor = RaporAkhirPaket::where('id_rapor', $requestedRaporId)
                ->where('id_siswa', $siswa->id_siswa)
                ->where('status_rapor', 'Dipublikasikan')
                ->first();
        } else {
            $rapor = $raporData['rapor_akhir'] ?? null;
        }

        if (! $rapor) {
            abort(404, 'Rapor akhir paket belum dipublikasikan untuk anak ini.');
        }

        $keluarga = $siswa->id_keluarga ? AkunKeluarga::find($siswa->id_keluarga) : null;
        $evaluasiSesi = $raporData['evaluasi_sesi'] ?? collect();

        $logoDataUri = null;
        $logoPath = public_path('images/racer-logo-full.png');
        if (is_file($logoPath)) {
            $logoBytes = file_get_contents($logoPath);
            if ($logoBytes !== false) {
                $logoDataUri = 'data:image/png;base64,'.base64_encode($logoBytes);
            }
        }

        $pdf = Pdf::loadView('pdf.rapor-akhir-anak', [
            'siswa' => $siswa,
            'keluarga' => $keluarga,
            'rapor' => $rapor,
            'evaluasiSesi' => $evaluasiSesi,
            'logoDataUri' => $logoDataUri,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false);

        $slugNama = Str::slug($siswa->nama_panggilan ?: $siswa->nama_lengkap ?: 'siswa');
        if ($slugNama === '') {
            $slugNama = 'siswa';
        }
        $filename = 'e-rapor-'.$slugNama.'-'.$rapor->id_rapor.'.pdf';

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // =========================================================================
    // B-60: RAPOR RUBRIK VISUAL SISWA (Baca-Saja, Anti-IDOR siswa_id)
    // =========================================================================

    public function raporSiswa(Request $request, ?int $id = null): JsonResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isSiswa()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus akun Siswa.'], 403);
        }

        $siswa = $this->resolveLoggedInSiswa($user);
        if (! $siswa) {
            return response()->json(['success' => false, 'message' => 'Profil siswa tidak ditemukan.'], 404);
        }

        if ($id !== null && (int) $id !== (int) $siswa->id_siswa) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Kamu hanya dapat melihat rapor milikmu sendiri.'], 403);
        }

        $data = $this->rubrikRaporService->getRaporUntukSiswa($siswa->id_siswa);

        return response()->json([
            'success' => true,
            'siswa' => [
                'id_siswa' => $siswa->id_siswa,
                'nama_panggilan' => $siswa->nama_panggilan,
                'program' => $siswa->program,
            ],
            'data' => $data,
        ]);
    }

    private function resolveLoggedInSiswa(User $user): ?Siswa
    {
        if (! Schema::hasTable('siswa')) {
            return null;
        }
        $idPengguna = session('id_pengguna');
        if (! $idPengguna && Schema::hasTable('pengguna')) {
            $idPengguna = DB::table('pengguna')->where('username', $user->username)->value('id_pengguna');
        }
        if ($idPengguna) {
            $siswa = Siswa::where('id_pengguna', $idPengguna)->first();
            if ($siswa) {
                return $siswa;
            }
        }
        if (session('id_siswa')) {
            $siswa = Siswa::find(session('id_siswa'));
            if ($siswa) {
                return $siswa;
            }
        }

        return Siswa::where('nama_lengkap', $user->name)
            ->orWhere('nama_panggilan', $user->name)
            ->first();
    }

    private function forbiddenResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }
        abort(403, $message);
    }
}
