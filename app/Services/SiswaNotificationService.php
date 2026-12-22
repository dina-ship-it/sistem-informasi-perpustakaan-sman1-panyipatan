<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Notifikasi nyata untuk siswa yang login:
 *  1. pinjaman aktif yang terlambat atau jatuh tempo <= 2 hari  (peminjaman)
 *  2. tagihan denda belum lunas                                (denda_pembayaran)
 *  3. pesan WhatsApp terbaru                                   (whatsapp_logs, bila ada)
 *
 * Nama kolom dideteksi otomatis; jika berbeda dari kandidat di bawah, tambahkan di array kandidat.
 */
class SiswaNotificationService
{
    public const SESSION_KEY = 'siswa_notif_read';

    private const MAX_ITEMS     = 8;
    private const DUE_SOON_DAYS = 2;

    private const USER_COLUMNS = ['user_id', 'anggota_id', 'siswa_id'];

    /** Status denda yang dianggap SUDAH selesai (tidak ditagih lagi). */
    private const FINE_CLOSED = [
        'lunas', 'paid', 'settlement', 'capture', 'success', 'berhasil', 'dibayar', 'selesai',
        'dibatalkan', 'cancel', 'canceled', 'cancelled', 'expire', 'expired', 'gagal', 'failed', 'deny',
    ];

    private array $columnCache = [];

    /** @return array{items: array<int,array>, unread: int} */
    public function build(User $user): array
    {
        $items = [];

        foreach ([
            fn () => $this->loanItems($user),
            fn () => $this->fineItems($user),
            fn () => $this->whatsappItems($user),
        ] as $source) {
            try {
                $items = array_merge($items, $source());
            } catch (\Throwable $e) {
                report($e); // satu sumber gagal tidak boleh merusak halaman
            }
        }

        usort($items, fn ($a, $b) => [$a['priority'], $a['sort']] <=> [$b['priority'], $b['sort']]);
        $items = array_slice($items, 0, self::MAX_ITEMS);

        $read = (array) session(self::SESSION_KEY, []);
        foreach ($items as &$item) {
            $item['read'] = in_array($item['key'], $read, true);
        }
        unset($item);

        return [
            'items'  => $items,
            'unread' => count(array_filter($items, fn ($i) => ! $i['read'])),
        ];
    }

    /** Tandai semua notifikasi yang sedang tampil sebagai sudah dibaca. */
    public function markAllRead(User $user): void
    {
        $keys = array_column($this->build($user)['items'], 'key');
        $read = array_values(array_unique(array_merge((array) session(self::SESSION_KEY, []), $keys)));

        session([self::SESSION_KEY => array_slice($read, -200)]);
    }

    /* ---------------- 1. Peminjaman ---------------- */

    private function loanItems(User $user): array
    {
        $t   = 'peminjaman';
        $uid = $this->pick($t, self::USER_COLUMNS);
        $due = $this->pick($t, ['jatuh_tempo', 'tanggal_jatuh_tempo', 'tgl_jatuh_tempo', 'batas_kembali']);

        if (! $uid || ! $due) {
            return [];
        }

        $ret    = $this->pick($t, ['tanggal_kembali', 'tgl_kembali', 'dikembalikan_pada']);
        $status = $this->pick($t, ['status']);
        $bukuId = $this->pick($t, ['buku_id']);

        $q = DB::table($t)->where("$t.$uid", $user->id)->whereNotNull("$t.$due");

        if ($ret) {
            $q->whereNull("$t.$ret");
            if ($status) {
                $this->whereLower($q, "$t.$status", ['dikembalikan', 'ditolak', 'dibatalkan', 'menunggu', 'pending'], true);
            }
        } elseif ($status) {
            $this->whereLower($q, "$t.$status", ['dipinjam', 'aktif', 'terlambat']);
        }

        $select = ["$t.id", "$t.$due as due_at"];
        if ($bukuId && Schema::hasTable('buku')) {
            $q->leftJoin('buku', 'buku.id', '=', "$t.$bukuId");
            $select[] = 'buku.judul as judul';
        }

        $rows  = $q->select($select)->orderBy("$t.$due")->limit(10)->get();
        $today = Carbon::today();
        $url   = $this->link('siswa.peminjaman', '/siswa/peminjaman');
        $items = [];

        foreach ($rows as $r) {
            $dueAt = Carbon::parse($r->due_at)->startOfDay();
            $days  = (int) round(($dueAt->getTimestamp() - $today->getTimestamp()) / 86400);
            $judul = $r->judul ?? 'Buku pinjaman';
            $tgl   = $dueAt->copy()->locale('id')->translatedFormat('j M Y');

            if ($days < 0) {
                $items[] = [
                    'key'      => "loan:{$r->id}:overdue",
                    'type'     => 'overdue',
                    'priority' => 0,
                    'sort'     => $dueAt->getTimestamp(),
                    'title'    => 'Terlambat ' . abs($days) . ' hari',
                    'body'     => "{$judul}. Segera kembalikan ke perpustakaan.",
                    'meta'     => "Jatuh tempo {$tgl}",
                    'url'      => $url,
                ];
            } elseif ($days <= self::DUE_SOON_DAYS) {
                $items[] = [
                    'key'      => "loan:{$r->id}:soon:{$days}",
                    'type'     => 'due_soon',
                    'priority' => 1,
                    'sort'     => $dueAt->getTimestamp(),
                    'title'    => match ($days) {
                        0       => 'Jatuh tempo hari ini',
                        1       => 'Jatuh tempo besok',
                        default => "Jatuh tempo {$days} hari lagi",
                    },
                    'body'     => $judul,
                    'meta'     => $tgl,
                    'url'      => $url,
                ];
            }
        }

        return $items;
    }

    /* ---------------- 2. Denda belum lunas ---------------- */

    private function fineItems(User $user): array
    {
        $t = 'denda_pembayaran';
        if (! Schema::hasTable($t)) {
            return [];
        }

        $uid    = $this->pick($t, self::USER_COLUMNS);
        $pid    = $this->pick($t, ['peminjaman_id']);
        $amount = $this->pick($t, ['jumlah', 'nominal', 'total', 'total_denda', 'jumlah_denda', 'amount', 'denda']);
        $status = $this->pick($t, ['status', 'status_pembayaran']);
        $paidAt = $this->pick($t, ['dibayar_pada', 'tanggal_bayar', 'paid_at', 'tgl_bayar', 'lunas_pada']);

        $q = DB::table($t);

        if ($uid) {
            $q->where("$t.$uid", $user->id);
        } elseif ($pid && Schema::hasTable('peminjaman') && ($pUid = $this->pick('peminjaman', self::USER_COLUMNS))) {
            $q->join('peminjaman', 'peminjaman.id', '=', "$t.$pid")->where("peminjaman.$pUid", $user->id);
        } else {
            return [];
        }

        if ($status) {
            $this->whereLower($q, "$t.$status", self::FINE_CLOSED, true);
        } elseif ($paidAt) {
            $q->whereNull("$t.$paidAt");
        }

        $count = (clone $q)->count();
        if ($count === 0) {
            return [];
        }

        $sum  = $amount ? (int) (clone $q)->sum("$t.$amount") : null;
        $body = ($sum !== null ? 'Rp ' . number_format($sum, 0, ',', '.') . ' · ' : '')
              . "{$count} tagihan menunggu pembayaran.";

        return [[
            'key'      => "fine:{$count}:" . ($sum ?? 0),
            'type'     => 'fine',
            'priority' => 2,
            'sort'     => 0,
            'title'    => 'Denda belum lunas',
            'body'     => $body,
            'meta'     => 'Bayar sekarang lewat menu Denda & Pembayaran',
            'url'      => $this->link('siswa.fines', '/siswa/denda'),
        ]];
    }

    /* ---------------- 3. WhatsApp ---------------- */

    private function whatsappItems(User $user): array
    {
        $t = 'whatsapp_logs';
        if (! Schema::hasTable($t)) {
            return [];
        }

        $msg = $this->pick($t, ['pesan', 'message', 'isi', 'isi_pesan', 'body', 'konten']);
        if (! $msg) {
            return [];
        }

        $uid     = $this->pick($t, self::USER_COLUMNS);
        $phone   = $this->pick($t, ['no_wa', 'nomor', 'phone', 'tujuan', 'target', 'nomor_tujuan', 'no_tujuan']);
        $status  = $this->pick($t, ['status']);
        $created = in_array('created_at', $this->columns($t), true) ? 'created_at' : null;

        $q = DB::table($t);

        if ($uid) {
            $q->where("$t.$uid", $user->id);
        } elseif ($phone && filled($user->no_wa)) {
            $variants = $this->phoneVariants((string) $user->no_wa);
            if (! $variants) {
                return [];
            }
            $q->whereIn("$t.$phone", $variants);
        } else {
            return [];
        }

        if ($status) {
            $this->whereLower($q, "$t.$status", ['gagal', 'failed', 'error'], true);
        }
        if ($created) {
            $q->where("$t.$created", '>=', now()->subDays(14));
        }

        $select = ["$t.id", "$t.$msg as pesan"];
        if ($created) {
            $select[] = "$t.$created as dibuat";
        }

        $rows  = $q->select($select)->orderByDesc("$t." . ($created ?? 'id'))->limit(3)->get();
        $items = [];

        foreach ($rows as $r) {
            $waktu = isset($r->dibuat) ? Carbon::parse($r->dibuat) : null;

            $items[] = [
                'key'      => "wa:{$r->id}",
                'type'     => 'whatsapp',
                'priority' => 3,
                'sort'     => $waktu ? -$waktu->getTimestamp() : -$r->id,
                'title'    => 'Pesan WhatsApp',
                'body'     => Str::limit(trim(strip_tags((string) $r->pesan)), 100),
                'meta'     => $waktu ? $waktu->locale('id')->diffForHumans() : '',
                'url'      => null,
            ];
        }

        return $items;
    }

    /* ---------------- Helper ---------------- */

    private function columns(string $table): array
    {
        return $this->columnCache[$table] ??= Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
    }

    /** Kolom pertama dari daftar kandidat yang benar-benar ada di tabel. */
    private function pick(string $table, array $candidates): ?string
    {
        $ada = $this->columns($table);

        foreach ($candidates as $c) {
            if (in_array($c, $ada, true)) {
                return $c;
            }
        }

        return null;
    }

    private function whereLower(Builder $q, string $col, array $values, bool $not = false): void
    {
        $ph = implode(',', array_fill(0, count($values), '?'));
        $q->whereRaw("lower($col) " . ($not ? 'not ' : '') . "in ($ph)", $values);
    }

    private function phoneVariants(string $raw): array
    {
        $d = preg_replace('/\D+/', '', $raw);
        if ($d === '') {
            return [];
        }

        $core = match (true) {
            str_starts_with($d, '62') => substr($d, 2),
            str_starts_with($d, '0')  => substr($d, 1),
            default                   => $d,
        };

        return ["0{$core}", "62{$core}", "+62{$core}", $core];
    }

    private function link(string $name, string $path): string
    {
        return Route::has($name) ? route($name) : url($path);
    }
}