<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    // Hanya mengizinkan user dengan peran tertentu (misalnya owner) membuka halaman
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        $user = $request->user();

        // Akun yang dinonaktifkan owner langsung dikeluarkan, walaupun sedang login
        if ($user && $user->status !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda sudah tidak aktif. Hubungi owner.']);
        }

        if (! $user || $user->peran !== $peran) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}