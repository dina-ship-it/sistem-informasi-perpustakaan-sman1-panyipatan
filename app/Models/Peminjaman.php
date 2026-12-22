<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    public const DIPINJAM     = 'dipinjam';
    public const DIKEMBALIKAN = 'dikembalikan';
    public const TERLAMBAT    = 'terlambat';

    public const MASA_PINJAM_HARI  = 7;
    public const KUOTA_SISWA       = 3;
    public const MAKS_PERPANJANGAN = 1;

    protected $fillable = [
        'kode_peminjaman',
        'buku_id',
        'user_id',
        'tanggal_pinjam',
        'jatuh_tempo',
        'tanggal_kembali',
        'perpanjangan_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam'     => 'date',
            'jatuh_tempo'        => 'date',
            'tanggal_kembali'    => 'date',
            'perpanjangan_count' => 'integer',
        ];
    }

    /* ---------- Relasi ---------- */

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'buku_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function denda(): HasMany
    {
        return $this->hasMany(DendaPembayaran::class, 'peminjaman_id');
    }

    /* ---------- Kompatibilitas nama kolom lama ---------- */

    /** Alias baca: kode lama yang memakai ->tanggal_jatuh_tempo tetap berfungsi. */
    public function getTanggalJatuhTempoAttribute()
    {
        return $this->jatuh_tempo;
    }

    /* ---------- Helper ---------- */

    public static function generateKode(): string
    {
        do {
            $kode = 'PJM-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (static::where('kode_peminjaman', $kode)->exists());

        return $kode;
    }

    /** Sinkronkan status: peminjaman aktif yang lewat jatuh tempo menjadi "terlambat". */
    public static function tandaiTerlambat(?int $userId = null): void
    {
        static::query()
            ->where('status', self::DIPINJAM)
            ->whereDate('jatuh_tempo', '<', today()->toDateString())
            ->when($userId, fn (Builder $q) => $q->where('user_id', $userId))
            ->update(['status' => self::TERLAMBAT]);
    }

    public function isAktif(): bool
    {
        return in_array($this->status, [self::DIPINJAM, self::TERLAMBAT], true);
    }

    /** Hari keterlambatan (aktif: sampai hari ini; sudah kembali: sampai tanggal kembali). */
    public function hariTerlambat(): int
    {
        if (! $this->jatuh_tempo) {
            return 0;
        }

        $akhir   = ($this->tanggal_kembali ?? today())->copy()->startOfDay();
        $selisih = (int) $this->jatuh_tempo->copy()->startOfDay()->diffInDays($akhir, false);

        return max(0, $selisih);
    }

    /** Sisa hari sampai jatuh tempo (negatif = sudah lewat). */
    public function sisaHari(): int
    {
        if (! $this->jatuh_tempo) {
            return 0;
        }

        return (int) today()->diffInDays($this->jatuh_tempo->copy()->startOfDay(), false);
    }

    /** Perpanjang hanya jika aktif, belum lewat jatuh tempo, dan belum pernah diperpanjang. */
    public function bisaDiperpanjang(): bool
    {
        return $this->isAktif()
            && $this->sisaHari() >= 0
            && $this->perpanjangan_count < self::MAKS_PERPANJANGAN;
    }

    public function getStatusKeyAttribute(): string
    {
        if ($this->status === self::DIKEMBALIKAN || $this->tanggal_kembali) {
            return 'dikembalikan';
        }

        return $this->hariTerlambat() > 0 ? 'terlambat' : 'dipinjam';
    }

    /** Satu teks status saja, mis. "Terlambat 6 hari". */
    public function getStatusTextAttribute(): string
    {
        return match ($this->status_key) {
            'terlambat'    => 'Terlambat ' . $this->hariTerlambat() . ' hari',
            'dikembalikan' => 'Dikembalikan',
            default        => 'Dipinjam',
        };
    }

    /* ---------- Scope ---------- */

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', [self::DIPINJAM, self::TERLAMBAT]);
    }

    public function scopeMilik(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }
}