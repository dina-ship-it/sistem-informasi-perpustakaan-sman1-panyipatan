<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function readAll(Request $request): RedirectResponse
    {
        // Notifikasi ringkasan real-time: catat waktu terakhir dibaca di session.
        session(['admin_notif_read_at' => now()->toIso8601String()]);

        // Database Notifications (jika tabel `notifications` sudah ada).
        $user = $request->user();
        if ($user && Schema::hasTable('notifications') && method_exists($user, 'unreadNotifications')) {
            $user->unreadNotifications->markAsRead();
        }

        return back();
    }
}