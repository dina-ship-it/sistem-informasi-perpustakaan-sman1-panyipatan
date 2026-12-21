<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Buku extends Model
{
    /** Stok dianggap "menipis" jika tersedia <= 20% dari total eksemplar. */
    public const LOW_STOCK_PERCENT = 20;

    protected $table = 'buku';

    protected $fillable = [
        'kategori_id',
        'judul',
        'penulis',
        'penerbit',
        'tahun_terbit',
        'isbn',
        'rak',
        'jumlah_total',
        'jumlah_tersedia',
        'sampul',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'tahun_terbit'    => 'integer',
            'jumlah_total'    => 'integer',
            'jumlah_tersedia' => 'integer',
        ];
    }

    /**
     * Jaga konsistensi stok dari mana pun datanya berasal (form, seeder, import):
     * 0 <= jumlah_tersedia <= jumlah_total.
     */
    protected static function booted(): void
    {
        static::saving(function (Buku $buku) {
            $total    = max(0, (int) $buku->jumlah_total);
            $tersedia = min(max(0, (int) $buku->jumlah_tersedia), $total);

            $buku->jumlah_total    = $total;
            $buku->jumlah_tersedia = $tersedia;
        });
    }

    /** Satu buku milik satu kategori. */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    /* ---------- Normalisasi ISBN: "978-602-8519-93-9" -> "9786028519939" ---------- */

    public static function normalizeIsbn(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = strtoupper((string) preg_replace('/[^0-9Xx]/', '', $value));

        return $clean === '' ? null : $clean;
    }

    public function setIsbnAttribute($value): void
    {
        $this->attributes['isbn'] = self::normalizeIsbn($value === null ? null : (string) $value);
    }

    /* ---------- Scope: potongan query yang bisa dipakai ulang ---------- */

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $q, string $term) {
            $like = '%' . $term . '%';

            $q->where(function (Builder $w) use ($like, $term) {
                $w->where('judul', 'like', $like)
                  ->orWhere('penulis', 'like', $like)
                  ->orWhere('penerbit', 'like', $like)
                  ->orWhere('rak', 'like', $like);

                $isbn = self::normalizeIsbn($term);
                if ($isbn) {
                    $w->orWhere('isbn', 'like', '%' . $isbn . '%');
                }
            });
        });
    }

    public function scopeFilterKategori(Builder $query, ?int $kategoriId): Builder
    {
        return $query->when($kategoriId, fn (Builder $q) => $q->where('kategori_id', $kategoriId));
    }

    /** Stok menipis: masih ada, tapi sisa <= 20% dari total. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('jumlah_tersedia', '>', 0)
                     ->whereRaw('jumlah_tersedia * 100 <= jumlah_total * ?', [self::LOW_STOCK_PERCENT]);
    }

    /** Filter sesuai badge status di tabel: tersedia | menipis | habis. */
    public function scopeFilterStatus(Builder $query, ?string $status): Builder
    {
        return match ($status) {
            'tersedia' => $query->whereRaw('jumlah_tersedia * 100 > jumlah_total * ?', [self::LOW_STOCK_PERCENT]),
            'menipis'  => $query->lowStock(),
            'habis'    => $query->where('jumlah_tersedia', '<=', 0),
            default    => $query,
        };
    }

    /* ---------- Accessor: nilai turunan untuk tampilan ---------- */

    /** Eksemplar yang sedang dipinjam = total - tersedia. */
    protected function dipinjam(): Attribute
    {
        return Attribute::make(get: fn () => max(0, $this->jumlah_total - $this->jumlah_tersedia));
    }

    protected function sampulUrl(): Attribute
    {
        return Attribute::make(get: fn () => $this->sampul ? asset('storage/' . $this->sampul) : null);
    }

    /** 'tersedia' | 'menipis' | 'habis' */
    protected function statusStok(): Attribute
    {
        return Attribute::make(get: function () {
            if ($this->jumlah_tersedia <= 0) {
                return 'habis';
            }

            return $this->jumlah_tersedia * 100 <= $this->jumlah_total * self::LOW_STOCK_PERCENT
                ? 'menipis'
                : 'tersedia';
        });
    }

    /* ---------- Penghubung ke modul Peminjaman (dipakai nanti) ---------- */

    /**
     * Ambil eksemplar untuk dipinjam. Return false jika stok tidak cukup.
     *
     * Dibuat SATU query dengan syarat "tersedia >= jumlah". Jika dua petugas meminjamkan
     * eksemplar terakhir pada saat yang sama, hanya satu yang berhasil. Dengan pola
     * "baca stok, cek di PHP, lalu simpan" keduanya bisa lolos dan stok jadi negatif.
     */
    public function ambilEksemplar(int $jumlah = 1): bool
    {
        $berhasil = static::query()
            ->whereKey($this->getKey())
            ->where('jumlah_tersedia', '>=', $jumlah)
            ->decrement('jumlah_tersedia', $jumlah) > 0;

        if ($berhasil) {
            $this->refresh();
        }

        return $berhasil;
    }

    /** Kembalikan eksemplar. Tidak pernah melebihi jumlah_total. */
    public function kembalikanEksemplar(int $jumlah = 1): bool
    {
        $berhasil = static::query()
            ->whereKey($this->getKey())
            ->whereRaw('jumlah_tersedia + ? <= jumlah_total', [$jumlah])
            ->increment('jumlah_tersedia', $jumlah) > 0;

        if ($berhasil) {
            $this->refresh();
        }

        return $berhasil;
    }
}