<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Menjaga tagihan denda keterlambatan (denda_pembayaran) selalu sama dengan kondisi peminjaman:
 * pinjaman aktif yang lewat jatuh tempo -> tagihan "belum_bayar" = hari telat x tarif per hari.
 *
 * Aturan:
 *  - Tarif satu sumber: config('perpustakaan.tarif_denda_per_hari', 500), sama dengan /admin/denda.
 *  - Satu pinjaman punya paling banyak satu tagihan terbuka; angkanya diperbarui tiap hari.
 *  - Tagihan "pending" (Snap sudah dibuat) dikunci supaya nominal tetap sama dengan yang ditagihkan Midtrans.
 *  - Hari yang sudah lunas atau dibatalkan admin tidak ditagih lagi; hanya hari tambahan yang berjalan.
 *  - Tagihan manual (tanpa peminjaman_id) tidak disentuh.
 */
class DendaSyncService
{
    private const STATUS_TERBUKA = 'belum_bayar';
    private const STATUS_DIKUNCI = 'pending';

    /** Hari pada tagihan berstatus ini dianggap sudah selesai (jangan ditagih lagi). Cek penulisan status di Admin\DendaController. */
    private const STATUS_SELESAI = ['lunas', 'dibatalkan'];

    private const PINJAMAN_SELESAI = ['dikembalikan', 'ditolak', 'dibatalkan'];

    public static function tarifPerHari(): int
    {
        return max(0, (int) config('perpustakaan.tarif_denda_per_hari', 500));
    }

    /** @return array{dibuat:int,diperbarui:int} */
    public function syncForUser(User|int $user): array
    {
        $userId = $user instanceof User ? $user->id : $user;
        $hasil  = ['dibuat' => 0, 'diperbarui' => 0];

        $lock = Cache::lock("denda-sync:{$userId}", 15);
        if (! $lock->get()) {
            return $hasil; // sinkronisasi lain untuk siswa ini sedang berjalan
        }

        try {
            foreach ($this->pinjamanTerlambat($userId) as $pinjaman) {
                $aksi = $this->syncPinjaman($pinjaman);
                if ($aksi) {
                    $hasil[$aksi]++;
                }
            }
        } finally {
            $lock->release();
        }

        return $hasil;
    }

    /** Semua siswa/guru yang punya pinjaman terlambat (dipakai command harian dan halaman admin). */
    public function syncAll(): array
    {
        $ids = DB::table('peminjaman')
            ->whereNull('tanggal_kembali')
            ->whereNotIn('status', self::PINJAMAN_SELESAI)
            ->whereDate('jatuh_tempo', '<', today()->toDateString())
            ->distinct()
            ->pluck('user_id');

        $total = ['dibuat' => 0, 'diperbarui' => 0, 'siswa' => $ids->count()];

        foreach ($ids as $id) {
            $r = $this->syncForUser((int) $id);
            $total['dibuat']     += $r['dibuat'];
            $total['diperbarui'] += $r['diperbarui'];
        }

        return $total;
    }

    /* ---------------- Private ---------------- */

    private function pinjamanTerlambat(int $userId)
    {
        return DB::table('peminjaman')
            ->where('user_id', $userId)
            ->whereNull('tanggal_kembali')
            ->whereNotIn('status', self::PINJAMAN_SELESAI)
            ->whereDate('jatuh_tempo', '<', today()->toDateString())
            ->get(['id', 'user_id', 'buku_id', 'jatuh_tempo']);
    }

    private function syncPinjaman(object $p): ?string
    {
        return DB::transaction(function () use ($p) {
            $tarif     = self::tarifPerHari();
            $jatuh     = Carbon::parse($p->jatuh_tempo)->startOfDay();
            $hariTelat = intdiv(today()->getTimestamp() - $jatuh->getTimestamp(), 86400);

            // Hari yang sudah dilunasi atau dibatalkan tidak ditagih lagi
            $hariSelesai = (int) DB::table('denda_pembayaran')
                ->where('peminjaman_id', $p->id)
                ->whereIn('status', self::STATUS_SELESAI)
                ->sum('hari_telat');

            $hariBaru = $hariTelat - $hariSelesai;
            if ($hariBaru <= 0) {
                return null;
            }

            $nominal = $hariBaru * $tarif;

            $tagihan = DB::table('denda_pembayaran')
                ->where('peminjaman_id', $p->id)
                ->whereIn('status', [self::STATUS_TERBUKA, self::STATUS_DIKUNCI])
                ->orderBy('id')
                ->first();

            if ($tagihan) {
                if ($tagihan->status === self::STATUS_DIKUNCI) {
                    return null; // Snap sudah dibuat, nominal dikunci
                }

                if ((int) $tagihan->hari_telat === $hariBaru
                    && (int) $tagihan->tarif_per_hari === $tarif
                    && (int) $tagihan->nominal === $nominal) {
                    return null; // sudah sinkron
                }

                DB::table('denda_pembayaran')
                    ->where('id', $tagihan->id)
                    ->where('status', self::STATUS_TERBUKA)
                    ->update([
                        'hari_telat'     => $hariBaru,
                        'tarif_per_hari' => $tarif,
                        'nominal'        => $nominal,
                        'updated_at'     => now(),
                    ]);

                return 'diperbarui';
            }

            DB::table('denda_pembayaran')->insert([
                'kode_denda'         => $this->kodeBaru(),
                'user_id'            => $p->user_id,
                'buku_id'            => $p->buku_id,
                'peminjaman_id'      => $p->id,
                'tanggal_jatuh_tempo' => $jatuh->copy()->addDays($hariSelesai)->toDateString(),
                'hari_telat'         => $hariBaru,
                'tarif_per_hari'     => $tarif,
                'nominal'            => $nominal,
                'status'             => self::STATUS_TERBUKA,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            return 'dibuat';
        });
    }

    /** Samakan dengan pola kode di Admin\DendaController jika berbeda; prefix DND- dan unik. */
    private function kodeBaru(): string
    {
        do {
            $kode = 'DND-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (DB::table('denda_pembayaran')->where('kode_denda', $kode)->exists());

        return $kode;
    }
}