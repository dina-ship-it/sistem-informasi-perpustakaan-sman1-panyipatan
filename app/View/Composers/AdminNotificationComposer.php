<?php

namespace App\View\Composers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class AdminNotificationComposer
{
    /* ====== SESUAIKAN dengan skema database Anda ====== */
    private const FINE_TABLE      = 'denda';
    private const FINE_STATUS_COL = 'status';
    private const FINE_UNPAID     = ['belum_lunas', 'pending'];

    private const WA_TABLE        = 'whatsapp_logs';
    private const WA_STATUS_COL   = 'status';
    private const WA_FAILED       = ['gagal', 'failed'];
    private const WA_SENT         = ['terkirim', 'sent'];
    /* ================================================= */

    public function compose(View $view): void
    {
        $items  = collect();
        $unread = 0;

        try {
            $user   = request()->user();
            $readAt = session('admin_notif_read_at')
                ? Carbon::parse(session('admin_notif_read_at'))
                : null;

            $isUnread = fn (?Carbon $at) => $at && (! $readAt || $at->gt($readAt));

            // 1) Denda belum lunas / menunggu pembayaran Midtrans
            $fines = $this->summary(self::FINE_TABLE, self::FINE_STATUS_COL, self::FINE_UNPAID);
            if ($fines['count'] > 0) {
                $u = $isUnread($fines['latest']);
                $unread += $u ? $fines['count'] : 0;
                $items->push([
                    'title'  => $fines['count'] . ' denda belum lunas',
                    'text'   => 'Menunggu pembayaran (Midtrans).',
                    'url'    => route('admin.fines'),
                    'at'     => $fines['latest'],
                    'unread' => $u,
                    'tone'   => 'amber',
                ]);
            }

            // 2) WhatsApp gagal terkirim hari ini
            $failed = $this->summary(self::WA_TABLE, self::WA_STATUS_COL, self::WA_FAILED, true);
            if ($failed['count'] > 0) {
                $u = $isUnread($failed['latest']);
                $unread += $u ? $failed['count'] : 0;
                $items->push([
                    'title'  => $failed['count'] . ' pesan WhatsApp gagal terkirim',
                    'text'   => 'Periksa Log WhatsApp hari ini.',
                    'url'    => route('admin.whatsapp'),
                    'at'     => $failed['latest'],
                    'unread' => $u,
                    'tone'   => 'rose',
                ]);
            }

            // 3) WhatsApp terkirim hari ini (informasi, tidak menambah badge)
            $sent = $this->summary(self::WA_TABLE, self::WA_STATUS_COL, self::WA_SENT, true);
            if ($sent['count'] > 0) {
                $items->push([
                    'title'  => $sent['count'] . ' pesan WhatsApp terkirim hari ini',
                    'text'   => null,
                    'url'    => route('admin.whatsapp'),
                    'at'     => $sent['latest'],
                    'unread' => false,
                    'tone'   => 'green',
                ]);
            }

            // 4) Laravel Database Notifications (opsional; dilewati jika tabel belum ada)
            if ($user && Schema::hasTable('notifications') && method_exists($user, 'unreadNotifications')) {
                $unread += $user->unreadNotifications()->count();
                foreach ($user->unreadNotifications()->latest()->take(5)->get() as $n) {
                    $items->push([
                        'title'  => $n->data['title'] ?? 'Notifikasi',
                        'text'   => $n->data['message'] ?? null,
                        'url'    => $n->data['url'] ?? null,
                        'at'     => $n->created_at,
                        'unread' => true,
                        'tone'   => 'blue',
                    ]);
                }
            }
        } catch (Throwable $e) {
            // Fallback aman: jangan sampai topbar membuat halaman error.
            report($e);
            $items  = collect();
            $unread = 0;
        }

        $items = $items
            ->sortByDesc(fn ($i) => $i['at'] ? $i['at']->timestamp : 0)
            ->take(5)
            ->values();

        $view->with([
            'notifItems'  => $items,
            'notifUnread' => $unread,
        ]);
    }

    /** Hitung baris berstatus tertentu + waktu terbarunya. Aman bila tabel/kolom belum ada. */
    private function summary(string $table, string $statusCol, array $statuses, bool $todayOnly = false): array
    {
        $empty = ['count' => 0, 'latest' => null];

        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $statusCol)) {
            return $empty;
        }

        $hasCreated = Schema::hasColumn($table, 'created_at');

        $q = DB::table($table)->whereIn($statusCol, $statuses);
        if ($todayOnly && $hasCreated) {
            $q->whereDate('created_at', today());
        }

        $count = (clone $q)->count();
        if ($count === 0) {
            return $empty;
        }

        $latest = $hasCreated ? (clone $q)->max('created_at') : null;

        return ['count' => $count, 'latest' => $latest ? Carbon::parse($latest) : null];
    }
}