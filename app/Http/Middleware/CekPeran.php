<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    // Hanya mengizinkan user dengan peran tertentu (misalnya owner) membuka halaman
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        if (! $request->user() || $request->user()->peran !== $peran) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}