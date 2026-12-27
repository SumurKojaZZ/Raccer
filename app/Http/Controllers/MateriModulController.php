<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\MateriSesi;
use App\Models\Siswa;
use App\Services\MateriModulService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller untuk klaster Materi & Modul Belajar Sprint 5:
 * - B-34: Judul topik, deskripsi, dan ceklis ketuntasan materi per sesi (Tutor/Admin)
 * - B-35: Unggah modul belajar (PDF/PNG/JPG/PPTX maks. 5 MB, storage non-public) (Tutor/Admin)
 * - B-54: Melihat daftar topik materi & mengunduh modul (Orang Tua, anti-IDOR)
 * - B-61: Pratinjau & unduh modul bergambar ramah anak (Siswa, anti-IDOR)
 */
class MateriModulController extends Controller
{
    public function __construct(
        private readonly MateriModulService $materiService
    ) {}

    public function store(Request $request, Jadwal $jadwal): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        $role = $user->role ?: session('role', '');
        $isAdmin = strcasecmp($role, 'Admin') === 0 || (method_exists($user, 'isAdmin') && $user->isAdmin());
        $isTutor = strcasecmp($role, 'Tutor') === 0 || (method_exists($user, 'isTutor') && $user->isTutor());

        if (! $isAdmin && ! $isTutor) {
            return $this->forbiddenResponse($request, 'Hanya Tutor pengampu atau Admin yang dapat menambahkan materi.');
        }

        if (! $isAdmin && ! $this->materiService->isTutorPengampu($user, $jadwal)) {
            return $this->forbiddenResponse($request, 'Anda tidak dapat menambahkan materi pada jadwal milik tutor lain.');
        }

        $validated = $request->validate([
            'judul_topik' => ['required', 'string', 'max:180'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'is_tuntas' => ['nullable', 'boolean'],
            'modul' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,pptx', 'max:5120'],
        ], [
            'judul_topik.required' => 'Judul topik materi wajib diisi.',
            'modul.mimes' => 'Format modul harus berupa PDF, PNG, JPG, JPEG, atau PPTX.',
            'modul.max' => 'Ukuran file modul maksimal 5 MB.',
        ]);

        $materi = $this->materiService->simpanMateri(
            $jadwal,
            [
                'judul_topik' => $validated['judul_topik'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'is_tuntas' => $request->boolean('is_tuntas'),
            ],
            $request->file('modul'),
            $user
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Materi & modul belajar berhasil disimpan.',
                'data' => $materi,
            ], 201);
        }

        return back()->with('success', 'Materi & modul belajar berhasil ditambahkan.');
    }

    public function toggleTuntas(Request $request, MateriSesi $materi): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        $role = $user->role ?: session('role', '');
        $isAdmin = strcasecmp($role, 'Admin') === 0 || (method_exists($user, 'isAdmin') && $user->isAdmin());
        $isTutor = strcasecmp($role, 'Tutor') === 0 || (method_exists($user, 'isTutor') && $user->isTutor());

        if (! $isAdmin && ! $isTutor) {
            return $this->forbiddenResponse($request, 'Hanya Tutor pengampu atau Admin yang dapat mengubah status ketuntasan materi.');
        }

        if (! $isAdmin && ($materi->jadwal === null || ! $this->materiService->isTutorPengampu($user, $materi->jadwal))) {
            return $this->forbiddenResponse($request, 'Anda tidak memiliki akses pada materi jadwal milik tutor lain.');
        }

        $nextState = $request->has('is_tuntas')
            ? $request->boolean('is_tuntas')
            : ! (bool) $materi->is_tuntas;

        $updated = $this->materiService->toggleTuntas($materi, $nextState);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $updated->is_tuntas ? 'Materi ditandai tuntas.' : 'Materi ditandai belum tuntas.',
                'data' => $updated,
            ]);
        }

        return back()->with('success', $updated->is_tuntas ? 'Materi ditandai tuntas.' : 'Materi ditandai belum tuntas.');
    }

    public function destroy(Request $request, MateriSesi $materi): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        $role = $user->role ?: session('role', '');
        $isAdmin = strcasecmp($role, 'Admin') === 0 || (method_exists($user, 'isAdmin') && $user->isAdmin());
        $isTutor = strcasecmp($role, 'Tutor') === 0 || (method_exists($user, 'isTutor') && $user->isTutor());

        if (! $isAdmin && ! $isTutor) {
            return $this->forbiddenResponse($request, 'Hanya Tutor pengampu atau Admin yang dapat menghapus materi.');
        }

        if (! $isAdmin && ($materi->jadwal === null || ! $this->materiService->isTutorPengampu($user, $materi->jadwal))) {
            return $this->forbiddenResponse($request, 'Anda tidak memiliki akses untuk menghapus materi tutor lain.');
        }

        $this->materiService->hapusMateri($materi);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Materi berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Materi berhasil dihapus.');
    }

    public function preview(MateriSesi $materi): StreamedResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        if (! $this->materiService->canAccessMateri($user, $materi)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk membuka modul ini.');
        }

        if (empty($materi->modul_path) || ! Storage::disk(MateriModulService::STORAGE_DISK)->exists($materi->modul_path)) {
            abort(404, 'Berkas modul tidak ditemukan.');
        }

        return Storage::disk(MateriModulService::STORAGE_DISK)->response(
            $materi->modul_path,
            $materi->modul_nama_asli ?: 'modul',
            [
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function download(MateriSesi $materi): StreamedResponse
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        if (! $this->materiService->canAccessMateri($user, $materi)) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengunduh modul ini.');
        }

        if (empty($materi->modul_path) || ! Storage::disk(MateriModulService::STORAGE_DISK)->exists($materi->modul_path)) {
            abort(404, 'Berkas modul tidak ditemukan.');
        }

        return Storage::disk(MateriModulService::STORAGE_DISK)->download(
            $materi->modul_path,
            $materi->modul_nama_asli ?: 'modul',
            [
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function materiAnakOrangTua(int $id): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $idKeluarga = OrangTuaController::resolveKeluargaIdFromUser($user);
        $siswa = Siswa::find($id);

        if (! $siswa || $idKeluarga === null || (int) $siswa->id_keluarga !== (int) $idKeluarga) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Data materi ini bukan milik keluarga Anda.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->materiService->getMateriUntukSiswa((int) $siswa->id_siswa),
        ]);
    }

    public function materiSiswa(): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $siswa = $this->materiService->resolveSiswaFromUser($user);
        if (! $siswa) {
            return response()->json([
                'success' => false,
                'message' => 'Profil siswa tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->materiService->getMateriUntukSiswa((int) $siswa->id_siswa),
        ]);
    }

    private function forbiddenResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }
}
