<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckIdleTimeout
{
    /**
     * Waktu batas tidak aktif (AFK) dalam detik: 15 menit = 900 detik.
     */
    protected int $maxIdleSeconds = 900;

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Proteksi Akun Non-Aktif: Batalkan sesi jika akun dinonaktifkan oleh Admin
            if ($user && \Illuminate\Support\Facades\Schema::hasTable('pengguna')) {
                $statusAktif = \Illuminate\Support\Facades\DB::table('pengguna')
                    ->where(function ($q) use ($user, $request) {
                        if (!empty($user->username)) {
                            $q->where('username', $user->username);
                        }
                        if ($request->session()->has('id_pengguna')) {
                            $q->orWhere('id_pengguna', $request->session()->get('id_pengguna'));
                        }
                    })
                    ->value('status_aktif');

                if ($statusAktif !== null && (int) $statusAktif === 0) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();

                    if ($request->expectsJson() || $request->is('api/*')) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Akun Anda dinonaktifkan atau menunggu persetujuan admin.',
                        ], 403);
                    }

                    return redirect()->route('login')->withErrors([
                        'username' => 'Akun Anda sedang dinonaktifkan atau menunggu persetujuan admin.',
                    ]);
                }
            }

            $lastActivity = $request->session()->get('last_activity_time');

            // Jika ada riwayat aktivitas dan jeda waktu melebihi batas AFK (15 menit = 900 detik)
            if ($lastActivity && (now()->timestamp - $lastActivity > $this->maxIdleSeconds)) {
                $role = $request->session()->get('role');
                $user = Auth::user();

                if ($user) {
                    Log::info('Sesi pengguna berakhir otomatis karena batas waktu tidak aktif (AFK 15 menit)', [
                        'user_id' => $user->id,
                        'username' => $user->username,
                        'role' => $role,
                        'ip_address' => $request->ip(),
                    ]);
                }

                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $pesan = match ($role) {
                    'Siswa' => 'Sesi belajarmu sudah selesai karena tidak ada aktivitas selama 15 menit. Yuk masuk lagi dengan PIN kamu ya!',
                    'Orang_Tua' => 'Sesi akun Orang Tua Anda telah berakhir karena tidak ada aktivitas selama 15 menit. Silakan masuk kembali demi keamanan data keluarga.',
                    default => 'Sesi Anda telah berakhir karena tidak ada aktivitas (AFK) selama 15 menit. Silakan masuk kembali.',
                };

                return redirect()->route('login')->withErrors([
                    'username' => $pesan,
                ]);
            }

            // Perbarui waktu aktivitas terakhir karena pengguna sedang aktif berinteraksi
            $request->session()->put('last_activity_time', now()->timestamp);
        }

        $response = $next($request);

        // Anti-Cache & Anti-Back-Button: Cegah browser (Chrome) menyimpan cache halaman terlindungi
        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');

        return $response;
    }
}

