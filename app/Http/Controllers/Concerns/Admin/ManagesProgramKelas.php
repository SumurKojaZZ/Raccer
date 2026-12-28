<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Models\ProgramKelas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * Mengelola katalog jenis program kelas (tambah, ubah, status aktif) [B-05].
 */
trait ManagesProgramKelas
{
    public function indexProgramKelas(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
        }

        if (! Schema::hasTable('program_kelas')) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $query = ProgramKelas::query()->orderBy('urutan')->orderBy('id_program');
        if ($request->boolean('hanya_aktif')) {
            $query->where('status_aktif', true);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function storeProgramKelas(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return $this->programKelasForbiddenResponse($request);
        }

        $validated = $request->validate([
            'nama_program' => ['required', 'string', 'min:2', 'max:100', 'unique:program_kelas,nama_program'],
            'jenjang' => ['required', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status_aktif' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'nama_program.required' => 'Nama program kelas wajib diisi.',
            'nama_program.unique' => 'Nama program kelas sudah terdaftar.',
            'jenjang.required' => 'Jenjang program kelas wajib dipilih.',
        ]);

        $program = ProgramKelas::create([
            'nama_program' => trim((string) $validated['nama_program']),
            'jenjang' => trim((string) $validated['jenjang']),
            'deskripsi' => isset($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
            'status_aktif' => array_key_exists('status_aktif', $validated) ? (bool) $validated['status_aktif'] : true,
            'urutan' => (int) ($validated['urutan'] ?? (ProgramKelas::count() + 1)),
        ]);

        $msg = "Program kelas \"{$program->nama_program}\" berhasil ditambahkan ke katalog.";
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $program,
            ], 201);
        }

        return back()->with('success', $msg);
    }

    public function updateProgramKelas(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return $this->programKelasForbiddenResponse($request);
        }

        $program = ProgramKelas::find($id);
        if (! $program) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Program kelas tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Program kelas tidak ditemukan.');
        }

        $validated = $request->validate([
            'nama_program' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('program_kelas', 'nama_program')->ignore($program->id_program, 'id_program'),
            ],
            'jenjang' => ['required', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status_aktif' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
        ], [
            'nama_program.required' => 'Nama program kelas wajib diisi.',
            'nama_program.unique' => 'Nama program kelas sudah terdaftar.',
            'jenjang.required' => 'Jenjang program kelas wajib dipilih.',
        ]);

        $program->update([
            'nama_program' => trim((string) $validated['nama_program']),
            'jenjang' => trim((string) $validated['jenjang']),
            'deskripsi' => isset($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
            'status_aktif' => array_key_exists('status_aktif', $validated) ? (bool) $validated['status_aktif'] : $program->status_aktif,
            'urutan' => (int) ($validated['urutan'] ?? $program->urutan),
        ]);

        $msg = "Program kelas \"{$program->nama_program}\" berhasil diperbarui.";
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $program->fresh(),
            ]);
        }

        return back()->with('success', $msg);
    }

    public function toggleStatusProgramKelas(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return $this->programKelasForbiddenResponse($request);
        }

        $program = ProgramKelas::find($id);
        if (! $program) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => 'Program kelas tidak ditemukan.'], 404);
            }

            return back()->with('error', 'Program kelas tidak ditemukan.');
        }

        $program->update(['status_aktif' => ! $program->status_aktif]);
        $statusLabel = $program->status_aktif ? 'diaktifkan' : 'dinonaktifkan';
        $msg = "Program kelas \"{$program->nama_program}\" berhasil {$statusLabel}.";

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'data' => $program->fresh(),
            ]);
        }

        return back()->with('success', $msg);
    }

    private function programKelasForbiddenResponse(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
        }
        abort(403, 'Akses ditolak. Khusus Admin.');
    }
}
