<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use App\Services\PengumumanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PengumumanController extends Controller
{
    public function __construct(
        private readonly PengumumanService $pengumumanService
    ) {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->pengumumanService->listUntukAdmin(),
        ]);
    }

    public function indexOrangTua(): JsonResponse
    {
        return response()->json([
            'data' => $this->pengumumanService->listPublikUntukAudiens('Orang_Tua'),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $this->validatePayload($request);
        $pengumuman = $this->pengumumanService->simpan(
            $validated,
            null,
            Auth::id(),
            $request->file('gambar')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengumuman berhasil dibuat.',
                'data' => $pengumuman,
            ], 201);
        }

        return back()->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse|JsonResponse
    {
        $validated = $this->validatePayload($request);
        $updated = $this->pengumumanService->simpan(
            $validated,
            (int) $pengumuman->id,
            null,
            $request->file('gambar')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengumuman berhasil diperbarui.',
                'data' => $updated,
            ]);
        }

        return back()->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, Pengumuman $pengumuman): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([PengumumanService::STATUS_DRAFT, PengumumanService::STATUS_PUBLIKASI])],
        ]);

        $updated = $this->pengumumanService->ubahStatus($pengumuman, $validated['status']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Status pengumuman berhasil diperbarui.',
                'data' => $updated,
            ]);
        }

        return back()->with('success', 'Status pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, Pengumuman $pengumuman): RedirectResponse|JsonResponse
    {
        $this->pengumumanService->hapus($pengumuman);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pengumuman berhasil dihapus.',
            ]);
        }

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }

    /**
     * Validasi masukan pengumuman di sisi server.
     *
     * @return array{
     *     judul: string,
     *     konten: string,
     *     kategori: string,
     *     is_penting: bool,
     *     tanggal_tayang: string,
     *     target_audiens: string,
     *     status: string
     * }
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'konten' => ['required', 'string', 'max:5000'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'is_penting' => ['nullable', 'boolean'],
            'tanggal_tayang' => ['required', 'date'],
            'target_audiens' => ['required', Rule::in(['Semua', 'Orang_Tua', 'Tutor', 'Siswa'])],
            'status' => ['required', Rule::in([PengumumanService::STATUS_DRAFT, PengumumanService::STATUS_PUBLIKASI])],
        ]);

        return [
            'judul' => $validated['judul'],
            'konten' => $validated['konten'],
            'kategori' => $validated['kategori'] ?? 'Umum',
            'is_penting' => $request->boolean('is_penting'),
            'tanggal_tayang' => $validated['tanggal_tayang'],
            'target_audiens' => $validated['target_audiens'],
            'status' => $validated['status'],
        ];
    }
}
