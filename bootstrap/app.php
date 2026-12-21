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
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);

        // Belum login -> ke halaman login
        $middleware->redirectGuestsTo('/login');

        // Sudah login tapi membuka /login -> ke dashboard sesuai peran
        $middleware->redirectUsersTo(function (Request $request) {
            return match ($request->user()?->role) {
                'admin'   => route('admin.dashboard'),
                'petugas' => route('petugas.dashboard'),
                'kepala'  => route('kepala.dashboard'),
                'guru'    => route('guru.dashboard'),
                default   => route('siswa.dashboard'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();