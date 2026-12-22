<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class AdminNotifications
{
    /**
     * Sumber notifikasi ringkasan. Sesuaikan nama tabel/kolom saat modul dibuat.
     * Jika tabel belum ada, sumber itu dilewati (tidak error, badge tetap 0).
     */
    private const SOURCES = [
        'fines' => [
            'table'         => 'denda_pembayaran',
            'status_column' => 'status',
            'status_values' => ['belum_bayar', 'pending'],
            'route'         => 'admin.fines',
            'title'         => 'Denda menunggu pembayaran',
            'tone'          => 'amber',
            'amount_column' => 'nominal',
            'detail_column' => null,
        ],
        'whatsapp' => [
            'table'         => 'whatsapp_logs',
            'status_column' => 'status',
            'status_values' => ['failed', 'gagal'],
            'route'         => 'admin.whatsapp',
            'title'         => 'Pesan WhatsApp gagal terkirim',
            'tone'          => 'rose',
            'amount_column' => null,
            'detail_column' => 'tujuan',
        ],
    ];

    /**
     * @return array{count:int,label:string,items:Collection}
     */
    public static function for(?User $user): array
    {
        $result = ['count' => 0, 'label' => '0', 'items' => collect()];

        if (! $user) {
            return $result;
        }

        // Batas "sudah dibaca": ditulis NotificationController ke session
        $readAtRaw = session('admin_notif_read_at') ?? $user->getAttribute('notifications_read_at');
        $readAt    = $readAtRaw ? Carbon::parse($readAtRaw) : null;

        $count = 0;
        $items = collect();

        /* ---- Ringkasan: denda belum lunas & log WhatsApp gagal ---- */
        foreach (self::SOURCES as $type => $source) {
            try {
                $table = $source['table'];

                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $source['status_column'])) {
                    continue;
                }

                $hasCreated = Schema::hasColumn($table, 'created_at');
                $query      = DB::table($table)->whereIn($source['status_column'], $source['status_values']);

                if ($readAt && $hasCreated) {
                    $query->where('created_at', '>', $readAt);
                }

                $count += (clone $query)->count();

                $rows = $hasCreated
                    ? (clone $query)->orderByDesc('created_at')->limit(5)->get()
                    : (clone $query)->limit(5)->get();

                foreach ($rows as $row) {
                    $detail = null;

                    if ($source['amount_column'] && isset($row->{$source['amount_column']})) {
                        $detail = 'Rp ' . number_format((float) $row->{$source['amount_column']}, 0, ',', '.');
                    } elseif ($source['detail_column'] && isset($row->{$source['detail_column']})) {
                        $detail = 'Tujuan: ' . $row->{$source['detail_column']};
                    }

                    $createdAt = $hasCreated && $row->created_at ? Carbon::parse($row->created_at) : null;

                    $items->push([
                        'type'   => $type,
                        'tone'   => $source['tone'],
                        'unread' => true,
                        'title'  => $source['title'],
                        'detail' => $detail,
                        'time'   => $createdAt?->diffForHumans(),
                        'sort'   => $createdAt?->timestamp ?? 0,
                        'url'    => Route::has($source['route']) ? route($source['route']) : null,
                    ]);
                }
            } catch (\Throwable $e) {
                report($e); // notifikasi tidak boleh merusak halaman
            }
        }

        /* ---- Database Notifications Laravel (jika tabel `notifications` ada) ---- */
        try {
            if (Schema::hasTable('notifications') && method_exists($user, 'unreadNotifications')) {
                $count += $user->unreadNotifications()->count();

                foreach ($user->unreadNotifications()->latest()->limit(5)->get() as $n) {
                    $items->push([
                        'type'   => 'system',
                        'tone'   => 'blue',
                        'unread' => true,
                        'title'  => $n->data['title'] ?? 'Notifikasi baru',
                        'detail' => $n->data['message'] ?? null,
                        'time'   => $n->created_at?->diffForHumans(),
                        'sort'   => $n->created_at?->timestamp ?? 0,
                        'url'    => $n->data['url'] ?? null,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return [
            'count' => $count,
            'label' => $count > 9 ? '9+' : (string) $count,
            'items' => $items->sortByDesc('sort')->take(5)->values(),
        ];
    }
}