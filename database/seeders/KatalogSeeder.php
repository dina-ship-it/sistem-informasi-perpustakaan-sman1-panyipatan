<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KatalogSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = collect(['Novel', 'Sastra Klasik', 'Buku Pelajaran', 'Referensi', 'Pengembangan Diri'])
            ->mapWithKeys(fn ($nama) => [$nama => Kategori::firstOrCreate(['nama' => $nama])->id]);

        // Kolom terakhir = stok tersedia (null = semua tersedia).
        // CONTOH SEMENTARA: nilai ini nanti dihitung dari data peminjaman.
        // ISBN sengaja dikosongkan; isi lewat form agar tidak ada ISBN palsu di data.
        $daftar = [
            ['Laskar Pelangi',                'Andrea Hirata',           'Bentang Pustaka',               2005, 'Novel',             'R1-A-01', 5,  1],
            ['Sang Pemimpi',                  'Andrea Hirata',           'Bentang Pustaka',               2006, 'Novel',             'R1-A-01', 3,  null],
            ['Negeri 5 Menara',               'Ahmad Fuadi',             'Gramedia Pustaka Utama',        2009, 'Novel',             'R1-A-02', 4,  null],
            ['Laut Bercerita',                'Leila S. Chudori',        'Kepustakaan Populer Gramedia',  2017, 'Novel',             'R1-A-02', 3,  0],
            ['Dilan 1990',                    'Pidi Baiq',               'Pastel Books',                  2014, 'Novel',             'R1-A-03', 4,  null],
            ['Bumi Manusia',                  'Pramoedya Ananta Toer',   'Lentera Dipantara',             2005, 'Sastra Klasik',     'R1-B-01', 3,  null],
            ['Siti Nurbaya',                  'Marah Rusli',             'Balai Pustaka',                 null, 'Sastra Klasik',     'R1-B-01', 2,  null],
            ['Habis Gelap Terbitlah Terang',  'R.A. Kartini',            'Balai Pustaka',                 null, 'Sastra Klasik',     'R1-B-02', 2,  null],
            ['Matematika Kelas X',            'Tim Kemendikbud',         'Kemendikbud',                   null, 'Buku Pelajaran',    'R2-C-01', 10, 0],
            ['Biologi Kelas XI',              'Tim Kemendikbud',         'Kemendikbud',                   null, 'Buku Pelajaran',    'R2-C-01', 8,  1],
            ['Kamus Besar Bahasa Indonesia',  'Tim Penyusun KBBI',       'Badan Bahasa Kemendikbud',      null, 'Referensi',         'R2-D-01', 2,  null],
            ['Filosofi Teras',                'Henry Manampiring',       'Penerbit Buku Kompas',          2018, 'Pengembangan Diri', 'R3-E-01', 4,  null],
        ];

        foreach ($daftar as [$judul, $penulis, $penerbit, $tahun, $kat, $rak, $jumlah, $tersedia]) {
            Buku::updateOrCreate(
                ['judul' => $judul],
                [
                    'penulis'         => $penulis,
                    'penerbit'        => $penerbit,
                    'tahun_terbit'    => $tahun,
                    'kategori_id'     => $kategori[$kat],
                    'rak'             => $rak,
                    'jumlah_total'    => $jumlah,
                    'jumlah_tersedia' => $tersedia ?? $jumlah,
                ]
            );
        }
    }
}