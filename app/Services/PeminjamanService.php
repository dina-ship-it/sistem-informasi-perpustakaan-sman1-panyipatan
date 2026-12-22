<?php

namespace App\Services;

use App\Models\Buku;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PeminjamanService
{
    public const MASA_PINJAM_HARI  = 7;
    public const MAKS_PERPANJANGAN = 1;
    public const PERPANJANGAN_HARI = 7;

    private const SELESAI = ['dikembalikan', 'ditolak', 'dibatalkan'];

    public static function kuota(User $user): int
    {
        return $user->role === 'guru' ? 5 : 3;
    }

    /**
     * Pinjam satu eksemplar. Kuota, stok, dan pencatatan dalam SATU transaksi:
     * gagal di tengah jalan = stok kembali seperti semula.
     *
     * @return array{kode:string, jatuh_tempo:Carbon}
     * @throws \DomainException pesan siap tampil ke pengguna
     */
    public function pinjam(User $user, Buku $buku): array
    {
        return DB::transaction(function () use ($user, $buku) {
            // Kunci baris pengguna agar dua klik bersamaan tidak sama-sama lolos cek kuota
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $kuota = self::kuota($user);
            $aktif = $this->queryAktif($user->id)->count();

            if ($aktif >= $kuota) {
                throw new \DomainException("Kuota peminjaman penuh ({$aktif}/{$kuota} buku). Kembalikan buku ke petugas perpustakaan terlebih dahulu.");
            }

            if ($this->queryAktif($user->id)->where('buku_id', $buku->id)->exists()) {
                throw new \DomainException('Kamu sedang meminjam buku ini.');
            }

            // Pengurangan stok atomik: hanya berhasil jika masih ada eksemplar tersedia
            if (! $buku->ambilEksemplar(1)) {
                throw new \DomainException("Stok \"{$buku->judul}\" sedang habis. Pilih buku lain atau coba lagi nanti.");
            }

            $jatuhTempo = today()->addDays(self::MASA_PINJAM_HARI);
            $kode       = $this->kodeBaru();

            DB::table('peminjaman')->insert([
                'kode_peminjaman'    => $kode,
                'user_id'            => $user->id,
                'buku_id'            => $buku->id,
                'tanggal_pinjam'     => today()->toDateString(),
                'jatuh_tempo'        => $jatuhTempo->toDateString(),
                'tanggal_kembali'    => null,
                'status'             => 'dipinjam',
                'perpanjangan_count' => 0,
                'created_at'         => now(),
            ]);

            return ['kode' => $kode, 'jatuh_tempo' => $jatuhTempo];
        });
    }

    /**
     * Perpanjang 1x, hanya sebelum (atau pada hari) jatuh tempo, +7 hari dari jatuh tempo saat ini.
     *
     * @throws \DomainException
     */
    public function perpanjang(User $user, int $peminjamanId): Carbon
    {
        return DB::transaction(function () use ($user, $peminjamanId) {
            $p = DB::table('peminjaman')
                ->where('id', $peminjamanId)
                ->where('user_id', $user->id) // hanya pemilik
                ->first();

            if (! $p) {
                throw new \DomainException('Data peminjaman tidak ditemukan.');
            }

            $cek = self::cekPerpanjangan($p);
            if (! $cek['bisa']) {
                throw new \DomainException($cek['alasan']);
            }

            $baru = Carbon::parse($p->jatuh_tempo)->startOfDay()->addDays(self::PERPANJANGAN_HARI);

            // Syarat diulang di UPDATE supaya dua permintaan bersamaan tidak memperpanjang dua kali
            $berubah = DB::table('peminjaman')
                ->where('id', $p->id)
                ->where('user_id', $user->id)
                ->whereNull('tanggal_kembali')
                ->where('perpanjangan_count', '<', self::MAKS_PERPANJANGAN)
                ->update([
                    'jatuh_tempo'        => $baru->toDateString(),
                    'perpanjangan_count' => DB::raw('perpanjangan_count + 1'),
                ]);

            if ($berubah === 0) {
                throw new \DomainException('Perpanjangan tidak dapat diproses. Muat ulang halaman lalu coba lagi.');
            }

            return $baru;
        });
    }

    /**
     * Dipakai controller dan Blade untuk menampilkan atau menonaktifkan tombol "Ajukan Perpanjangan".
     *
     * @return array{bisa:bool, alasan:string}
     */
    public static function cekPerpanjangan(object $p): array
    {
        $selesai = $p->tanggal_kembali !== null
            || in_array(strtolower((string) $p->status), self::SELESAI, true);

        if ($selesai) {
            return ['bisa' => false, 'alasan' => 'Buku ini sudah dikembalikan.'];
        }

        if ((int) ($p->perpanjangan_count ?? 0) >= self::MAKS_PERPANJANGAN) {
            return ['bisa' => false, 'alasan' => 'Perpanjangan hanya bisa 1× per peminjaman.'];
        }

        if (Carbon::parse($p->jatuh_tempo)->startOfDay()->lt(today())) {
            return ['bisa' => false, 'alasan' => 'Sudah lewat jatuh tempo. Kembalikan buku ke petugas perpustakaan.'];
        }

        return ['bisa' => true, 'alasan' => 'Tambah ' . self::PERPANJANGAN_HARI . ' hari dari jatuh tempo saat ini.'];
    }

    /* ---------------- Private ---------------- */

    private function queryAktif(int $userId)
    {
        return DB::table('peminjaman')
            ->where('user_id', $userId)
            ->whereNull('tanggal_kembali')
            ->whereNotIn('status', self::SELESAI);
    }

    private function kodeBaru(): string
    {
        do {
            $kode = 'PJM-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (DB::table('peminjaman')->where('kode_peminjaman', $kode)->exists());

        return $kode;
    }
}