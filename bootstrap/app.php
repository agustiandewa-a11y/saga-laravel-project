<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Daftarkan middleware cek peran dengan nama pendek "peran"
        $middleware->alias([
            'peran' => \App\Http\Middleware\CekPeran::class,
        ]);

        // Setiap halaman dibuka: pesanan yang gosong dibatalkan dulu, baru halamannya diproses
        $middleware->web(prepend: [
            \App\Http\Middleware\BersihkanPesanan::class,
        ]);

        // Kalau sudah login lalu membuka halaman login, arahkan ke halaman sesuai peran
        $middleware->redirectUsersTo(function (Request $request) {
            return $request->user()?->peran === 'owner'
                ? route('owner.dashboard')
                : route('karyawan.beranda');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();