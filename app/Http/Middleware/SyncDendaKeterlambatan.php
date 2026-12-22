<?php

namespace App\Http\Middleware;

use App\Services\DendaSyncService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sebelum halaman siswa dimuat, pastikan tagihan denda keterlambatan mutakhir. */
class SyncDendaKeterlambatan
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($user = $request->user()) {
            try {
                app(DendaSyncService::class)->syncForUser($user);
            } catch (\Throwable $e) {
                report($e); // kegagalan sinkronisasi tidak boleh merusak halaman
            }
        }

        return $next($request);
    }
}