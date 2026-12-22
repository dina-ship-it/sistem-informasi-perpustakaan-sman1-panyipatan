<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\DendaPembayaran;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class PeminjamanSeeder extends Seeder
{
    public function run(): void
    {
        $siswa = User::where('role', 'siswa')->orderBy('id')->first();
        $buku  = Buku::orderBy('id')->take(3)->get();

        if (! $siswa || $buku->isEmpty()) {
            $this->command?->warn('PeminjamanSeeder dilewati: butuh minimal 1 user siswa dan 1 buku.');

            return;
        }

        if (Peminjaman::where('user_id', $siswa->id)->exists()) {
            return; // sudah pernah di-seed
        }

        $tarif = (int) config('perpustakaan.tarif_denda_per_hari', 500);
        $ambil = fn (int $i) => $buku[$i % $buku->count()];

        // 1) Aktif, masih ada sisa waktu
        $a = $ambil(0);
        Peminjaman::create([
            'kode_peminjaman' => Peminjaman::generateKode(),
            'user_id'         => $siswa->id,
            'buku_id'         => $a->id,
            'tanggal_pinjam'  => today()->subDays(3)->toDateString(),
            'jatuh_tempo'     => today()->addDays(4)->toDateString(),
            'status'          => Peminjaman::DIPINJAM,
        ]);
        Buku::whereKey($a->id)->where('jumlah_tersedia', '>', 0)->decrement('jumlah_tersedia');

        // 2) Aktif, terlambat 6 hari
        $b = $ambil(1);
        Peminjaman::create([
            'kode_peminjaman' => Peminjaman::generateKode(),
            'user_id'         => $siswa->id,
            'buku_id'         => $b->id,
            'tanggal_pinjam'  => today()->subDays(13)->toDateString(),
            'jatuh_tempo'     => today()->subDays(6)->toDateString(),
            'status'          => Peminjaman::TERLAMBAT,
        ]);
        Buku::whereKey($b->id)->where('jumlah_tersedia', '>', 0)->decrement('jumlah_tersedia');

        // 3) Sudah dikembalikan terlambat 3 hari + tagihan dendanya
        $c               = $ambil(2);
        $jatuhTempoSelesai = today()->subDays(23)->toDateString();
        $selesai         = Peminjaman::create([
            'kode_peminjaman' => Peminjaman::generateKode(),
            'user_id'         => $siswa->id,
            'buku_id'         => $c->id,
            'tanggal_pinjam'  => today()->subDays(30)->toDateString(),
            'jatuh_tempo'     => $jatuhTempoSelesai,
            'tanggal_kembali' => today()->subDays(20)->toDateString(),
            'status'          => Peminjaman::DIKEMBALIKAN,
        ]);

        $jatuhTempoDenda = $selesai->jatuh_tempo
            ? Carbon::parse($selesai->jatuh_tempo)->toDateString()
            : $jatuhTempoSelesai;

        DendaPembayaran::create([
            'kode_denda'     => DendaPembayaran::generateKode(),
            'user_id'        => $siswa->id,
            'buku_id'        => $c->id,
            'peminjaman_id'  => $selesai->id,
            'jatuh_tempo'    => $jatuhTempoDenda,
            'hari_telat'     => 3,
            'tarif_per_hari' => $tarif,
            'nominal'        => 3 * $tarif,
            'status'         => DendaPembayaran::BELUM_BAYAR,
        ]);
    }
}