<?php

namespace App\Http\Controllers\Concerns\Admin;

use App\Models\AkunKeluarga;
use App\Models\LogResetKredensial;
use App\Models\OrangTua;
use App\Models\Siswa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Mengelola pengiriman kredensial via WhatsApp (B-17) dan reset sandi/PIN dengan audit log (B-18).
 */
trait ManagesKredensialKeluarga
{
    /**
     * B-17: Buat tautan wa.me berisi info login Akun Keluarga tanpa menyertakan password plaintext lama.
     */
    public function kirimKredensialWhatsapp(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return $this->kredensialForbiddenResponse($request);
        }

        $keluarga = AkunKeluarga::find($id);
        if (! $keluarga) {
            return $this->kredensialNotFoundResponse($request, "Akun Keluarga dengan ID {$id} tidak ditemukan.");
        }

        $ortuList = OrangTua::where('id_keluarga', $keluarga->id_keluarga)->get();
        $primary = $ortuList->firstWhere('jenis_wali', 'Primary_Parent') ?? $ortuList->first();
        $secondary = $ortuList->firstWhere('jenis_wali', 'Secondary_Parent');

        $rawWa = (string) ($primary?->nomor_whatsapp ?: $secondary?->nomor_whatsapp ?: '');
        $waDigits = $this->normalizeWhatsappNumberForUrl($rawWa);

        if ($waDigits === '') {
            $msg = 'Nomor WhatsApp Orang Tua belum tersedia atau tidak valid pada Akun Keluarga ini.';
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $usernamePrimary = $this->resolveUsernameByPenggunaId($primary?->id_pengguna) ?? '-';
        $usernameSecondary = $secondary ? ($this->resolveUsernameByPenggunaId($secondary->id_pengguna) ?? '-') : null;

        $siswaList = Siswa::where('id_keluarga', $keluarga->id_keluarga)->get();
        $anakLines = [];
        foreach ($siswaList as $anak) {
            $uAnak = $this->resolveUsernameByPenggunaId($anak->id_pengguna) ?? '-';
            $anakLines[] = "- {$anak->nama_lengkap} (Username: {$uAnak} | PIN: 6 digit rahasia)";
        }

        $loginUrl = route('login');
        $lines = [
            'Halo Bpk/Ibu '.($primary?->nama_lengkap ?? $keluarga->nama_keluarga).',',
            'Berikut informasi akses Akun Keluarga RACER Robotic & Coding Academy ('.$keluarga->nama_keluarga.'):',
            '',
            'Portal Login: '.$loginUrl,
            'Username Wali Utama: '.$usernamePrimary,
        ];

        if ($usernameSecondary !== null) {
            $lines[] = 'Username Wali Pendamping: '.$usernameSecondary;
        }

        if (! empty($anakLines)) {
            $lines[] = '';
            $lines[] = 'Akun Anak:';
            foreach ($anakLines as $line) {
                $lines[] = $line;
            }
        }

        $lines[] = '';
        $lines[] = 'Catatan Keamanan: Demi privasi, kata sandi lama dan PIN tidak disimpan dalam bentuk teks biasa. Jika lupa kata sandi/PIN, silakan hubungi Admin untuk reset atau ubah mandiri melalui Portal Orang Tua.';

        $messageText = implode("\n", $lines);
        $waUrl = 'https://wa.me/'.$waDigits.'?text='.rawurlencode($messageText);

        $this->recordCredentialAuditLog(
            $request,
            $keluarga->id_keluarga,
            'Akun_Keluarga',
            $keluarga->id_keluarga,
            $usernamePrimary,
            'kirim_wa_kredensial',
            'Membuat tautan WhatsApp (wa.me) info kredensial Akun Keluarga tanpa password plaintext lama.'
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Tautan WhatsApp kredensial siap dibuka.',
                'data' => [
                    'whatsapp_target' => $waDigits,
                    'wa_url' => $waUrl,
                    'message_preview' => $messageText,
                ],
            ]);
        }

        return back()
            ->with('success', 'Tautan WhatsApp kredensial untuk '.$keluarga->nama_keluarga.' berhasil dibuat.')
            ->with('wa_kredensial_url', $waUrl)
            ->with('wa_kredensial_keluarga', $keluarga->nama_keluarga);
    }

    /**
     * B-18: Reset kata sandi akun Orang Tua (hash + audit log tanpa menyimpan plaintext).
     */
    public function resetPasswordOrangTua(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return $this->kredensialForbiddenResponse($request);
        }

        $orangTua = OrangTua::find($id);
        if (! $orangTua) {
            return $this->kredensialNotFoundResponse($request, "Data Orang Tua dengan ID {$id} tidak ditemukan.");
        }

        $validated = $request->validate([
            'password_baru' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'password_baru.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $plainPassword = ! empty($validated['password_baru'])
            ? (string) $validated['password_baru']
            : Str::password(10, true, true, false, false);

        $hashedPassword = Hash::make($plainPassword);
        $username = $this->resolveUsernameByPenggunaId($orangTua->id_pengguna);

        if ($orangTua->id_pengguna && Schema::hasTable('pengguna')) {
            DB::table('pengguna')
                ->where('id_pengguna', $orangTua->id_pengguna)
                ->update([
                    'password_hash' => $hashedPassword,
                    'jumlah_gagal_login' => 0,
                    'terkunci_sampai' => null,
                ]);
        }

        if ($username && Schema::hasTable('users')) {
            DB::table('users')
                ->where('username', $username)
                ->update(['password' => $hashedPassword]);
        }

        $this->recordCredentialAuditLog(
            $request,
            $orangTua->id_keluarga,
            'Orang_Tua',
            $orangTua->id_orang_tua,
            $username,
            'reset_password_orang_tua',
            'Reset kata sandi Orang Tua ('.$orangTua->nama_lengkap.') oleh Admin.'
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Kata sandi Orang Tua berhasil direset.',
                'data' => [
                    'id_orang_tua' => $orangTua->id_orang_tua,
                    'username' => $username,
                    'password_sementara' => $plainPassword,
                ],
            ]);
        }

        return back()
            ->with('success', "Kata sandi untuk {$orangTua->nama_lengkap} berhasil direset.")
            ->with('reset_credential_once', [
                'label' => 'Kata Sandi Sementara Orang Tua ('.($username ?? $orangTua->nama_lengkap).')',
                'value' => $plainPassword,
            ]);
    }

    /**
     * B-18: Reset PIN 6 digit Anak (hash ke siswa.pin_hash & pengguna.password_hash + audit log).
     */
    public function resetPinSiswa(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return $this->kredensialForbiddenResponse($request);
        }

        $siswa = Siswa::find($id);
        if (! $siswa) {
            return $this->kredensialNotFoundResponse($request, "Data siswa dengan ID {$id} tidak ditemukan.");
        }

        $validated = $request->validate([
            'pin_baru' => ['nullable', 'digits:6'],
        ], [
            'pin_baru.digits' => 'PIN baru anak harus berupa tepat 6 digit angka.',
        ]);

        $plainPin = ! empty($validated['pin_baru'])
            ? (string) $validated['pin_baru']
            : str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $hashedPin = Hash::make($plainPin);
        $siswa->update(['pin_hash' => $hashedPin]);

        $username = $this->resolveUsernameByPenggunaId($siswa->id_pengguna);
        if ($siswa->id_pengguna && Schema::hasTable('pengguna')) {
            DB::table('pengguna')
                ->where('id_pengguna', $siswa->id_pengguna)
                ->update([
                    'password_hash' => $hashedPin,
                    'jumlah_gagal_login' => 0,
                    'terkunci_sampai' => null,
                ]);
        }

        if ($username && Schema::hasTable('users')) {
            DB::table('users')
                ->where('username', $username)
                ->update(['password' => $hashedPin]);
        }

        $this->recordCredentialAuditLog(
            $request,
            $siswa->id_keluarga,
            'Siswa',
            $siswa->id_siswa,
            $username,
            'reset_pin_siswa',
            'Reset PIN 6 digit siswa ('.$siswa->nama_lengkap.') oleh Admin.'
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'PIN 6 digit siswa berhasil direset.',
                'data' => [
                    'id_siswa' => $siswa->id_siswa,
                    'username' => $username,
                    'pin_sementara' => $plainPin,
                ],
            ]);
        }

        return back()
            ->with('success', "PIN 6 digit untuk {$siswa->nama_lengkap} berhasil direset.")
            ->with('reset_credential_once', [
                'label' => 'PIN 6 Digit Baru Anak ('.($username ?? $siswa->nama_lengkap).')',
                'value' => $plainPin,
            ]);
    }

    private function normalizeWhatsappNumberForUrl(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return strlen($digits) >= 10 ? $digits : '';
    }

    private function resolveUsernameByPenggunaId(?int $idPengguna): ?string
    {
        if (! $idPengguna || ! Schema::hasTable('pengguna')) {
            return null;
        }

        return DB::table('pengguna')->where('id_pengguna', $idPengguna)->value('username');
    }

    private function recordCredentialAuditLog(
        Request $request,
        ?int $idKeluarga,
        string $targetType,
        int $targetId,
        ?string $targetUsername,
        string $aksi,
        string $catatan
    ): void {
        if (! Schema::hasTable('log_reset_kredensial')) {
            return;
        }

        $actor = Auth::user();
        LogResetKredensial::create([
            'id_keluarga' => $idKeluarga,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_username' => $targetUsername,
            'aksi' => $aksi,
            'pelaku_id' => $actor?->id,
            'pelaku_nama' => $actor?->name ?? 'Admin',
            'pelaku_role' => $actor?->role ?? 'Admin',
            'ip_address' => $request->ip(),
            'catatan' => $catatan,
        ]);
    }

    private function kredensialForbiddenResponse(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak. Khusus Admin.'], 403);
        }
        abort(403, 'Akses ditolak. Khusus Admin.');
    }

    private function kredensialNotFoundResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => $message], 404);
        }

        return back()->with('error', $message);
    }
}
