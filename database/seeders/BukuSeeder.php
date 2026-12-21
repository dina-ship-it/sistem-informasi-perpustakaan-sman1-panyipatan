<?php

namespace Database\Seeders;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BukuSeeder extends Seeder
{
    public function run(): void
    {
        $punyaTotalEksemplar = Schema::hasColumn('buku', 'total_eksemplar');

        // ---------- Kategori ----------
        $kategori = [];
        foreach (['Novel', 'Sastra Klasik', 'Pengembangan Diri', 'Buku Pelajaran', 'Sains', 'Sejarah', 'Umum'] as $nama) {
            $kategori[$nama] = Kategori::firstOrCreate(['nama' => $nama])->id;
        }

        // ---------- Buku utama (stok awal hanya dipakai jika bukunya belum ada) ----------
        // dipinjam = eksemplar yang sedang dipinjam, jumlah_tersedia = total - dipinjam
        $katalog = [
            ['judul' => 'Biologi Kelas XI',             'penulis' => 'Tim Kemendikbud',       'penerbit' => 'Kemendikbud',          'tahun' => 2021, 'kategori' => 'Buku Pelajaran',    'rak' => 'R2-C-01', 'total' => 8, 'dipinjam' => 7],
            ['judul' => 'Bumi Manusia',                 'penulis' => 'Pramoedya Ananta Toer', 'penerbit' => 'Lentera Dipantara',    'tahun' => 2005, 'kategori' => 'Sastra Klasik',     'rak' => 'R1-B-01', 'total' => 3, 'dipinjam' => 0],
            ['judul' => 'Dilan 1990',                   'penulis' => 'Pidi Baiq',             'penerbit' => 'Pastel Books',         'tahun' => 2014, 'kategori' => 'Novel',             'rak' => 'R1-A-03', 'total' => 4, 'dipinjam' => 0],
            ['judul' => 'Filosofi Teras',               'penulis' => 'Henry Manampiring',     'penerbit' => 'Penerbit Buku Kompas', 'tahun' => 2018, 'kategori' => 'Pengembangan Diri', 'rak' => 'R3-E-01', 'total' => 4, 'dipinjam' => 0],
            ['judul' => 'Habis Gelap Terbitlah Terang', 'penulis' => 'R.A. Kartini',          'penerbit' => 'Balai Pustaka',        'tahun' => 2010, 'kategori' => 'Sastra Klasik',     'rak' => 'R1-B-02', 'total' => 2, 'dipinjam' => 0],
        ];

        foreach ($katalog as $d) {
            $buku = Buku::firstOrNew(['judul' => $d['judul']]);

            $buku->penulis      = $buku->penulis ?: $d['penulis'];
            $buku->penerbit     = $buku->penerbit ?: $d['penerbit'];
            $buku->tahun_terbit = $buku->tahun_terbit ?: $d['tahun'];
            $buku->kategori_id  = $buku->kategori_id ?: $kategori[$d['kategori']];
            $buku->rak          = $buku->rak ?: $d['rak'];

            if (! $buku->exists) {
                $buku->jumlah_total    = $d['total'];
                $buku->jumlah_tersedia = $d['total'] - $d['dipinjam'];

                if ($punyaTotalEksemplar) {
                    $buku->total_eksemplar = $d['total'];
                }
            }

            $buku->save();
        }

        // ---------- Lengkapi kategori yang masih kosong (semua buku, termasuk yang sudah ada) ----------
        Buku::query()->whereNull('kategori_id')->get()->each(function (Buku $b) use ($kategori) {
            $b->update(['kategori_id' => $kategori[$this->tebakKategori($b->judul)]]);
        });

        // ---------- Lengkapi ISBN yang masih kosong dengan ISBN-13 valid dan unik ----------
        $counter = 100000;
        Buku::query()
            ->where(fn ($q) => $q->whereNull('isbn')->orWhere('isbn', ''))
            ->orderBy('id')
            ->get()
            ->each(function (Buku $b) use (&$counter) {
                do {
                    $isbn = $this->isbn13('978623' . str_pad((string) $counter, 6, '0', STR_PAD_LEFT));
                    $counter++;
                } while (Buku::where('isbn', $isbn)->exists());

                $b->update(['isbn' => $isbn]);
            });

        // ---------- Rapikan stok yang tidak masuk akal: 0 <= tersedia <= total ----------
        DB::table('buku')->where('jumlah_tersedia', '<', 0)->update(['jumlah_tersedia' => 0]);
        DB::table('buku')->whereColumn('jumlah_tersedia', '>', 'jumlah_total')->update(['jumlah_tersedia' => DB::raw('jumlah_total')]);

        // ---------- Samakan total_eksemplar dengan jumlah_total bila masih kosong ----------
        if ($punyaTotalEksemplar) {
            DB::table('buku')
                ->where(fn ($q) => $q->whereNull('total_eksemplar')->orWhere('total_eksemplar', 0))
                ->update(['total_eksemplar' => DB::raw('jumlah_total')]);
        }
    }

    /** Tebakan kategori dari judul untuk buku yang kategorinya masih kosong. */
    private function tebakKategori(string $judul): string
    {
        $j = mb_strtolower($judul);

        $aturan = [
            'Buku Pelajaran' => ['kelas', 'matematika', 'fisika', 'kimia', 'biologi', 'geografi', 'ekonomi', 'sosiologi', 'informatika', 'pkn'],
            'Sejarah'        => ['sejarah'],
            'Sains'          => ['sains', 'ensiklopedia'],
            'Novel'          => ['novel'],
        ];

        foreach ($aturan as $nama => $kataKunci) {
            foreach ($kataKunci as $kata) {
                if (str_contains($j, $kata)) {
                    return $nama;
                }
            }
        }

        return 'Umum';
    }

    /** 12 digit awal -> ISBN-13 lengkap dengan digit pengecek yang benar. */
    private function isbn13(string $body12): string
    {
        $body12 = substr(preg_replace('/\D+/', '', $body12), 0, 12);

        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $body12[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return $body12 . ((10 - ($sum % 10)) % 10);
    }
}