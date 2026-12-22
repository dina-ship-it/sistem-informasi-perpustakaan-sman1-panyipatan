<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\DendaPembayaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class DendaSeeder extends Seeder
{
    public function run(): void
    {
        $anggota = User::whereIn('role', ['siswa', 'guru'])->orderBy('id')->take(8)->get();
        $buku    = Buku::orderBy('id')->take(8)->get();

        if ($anggota->isEmpty()) {
            $this->command?->warn('DendaSeeder dilewati: belum ada user siswa/guru. Jalankan seeder user dulu.');

            return;
        }

        $tarif = (int) config('perpustakaan.tarif_denda_per_hari', 500);
        $hari  = [3, 7, 12, 5, 20, 2, 9, 15];
        $lunas = [1 => 'tunai', 4 => 'simulasi', 6 => 'transfer']; // indeks => metode

        foreach ($hari as $i => $telat) {
            $status = isset($lunas[$i]) ? DendaPembayaran::LUNAS : DendaPembayaran::BELUM_BAYAR;

            DendaPembayaran::create([
                'kode_denda'          => DendaPembayaran::generateKode(),
                'user_id'             => $anggota[$i % $anggota->count()]->id,
                'buku_id'             => $buku->isNotEmpty() ? $buku[$i % $buku->count()]->id : null,
                'tanggal_jatuh_tempo' => now()->subDays($telat + 2)->toDateString(),
                'hari_telat'          => $telat,
                'tarif_per_hari'      => $tarif,
                'nominal'             => $telat * $tarif,
                'status'              => $status,
                'metode_pembayaran'   => $lunas[$i] ?? null,
                'catatan_bukti'       => isset($lunas[$i]) ? 'Data contoh (seeder).' : null,
                'paid_at'             => isset($lunas[$i]) ? now()->subDays(1) : null,
            ]);
        }
    }
}