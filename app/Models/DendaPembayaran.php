<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DendaPembayaran extends Model
{
    protected $table = 'denda_pembayaran';

    public const BELUM_BAYAR = 'belum_bayar';
    public const PENDING     = 'pending';
    public const LUNAS       = 'lunas';
    public const DIBATALKAN  = 'dibatalkan';

    public const STATUS_LABELS = [
        self::BELUM_BAYAR => 'Belum Lunas',
        self::PENDING     => 'Pending',
        self::LUNAS       => 'Lunas',
        self::DIBATALKAN  => 'Dibatalkan',
    ];

    public const METODE_LABELS = [
        'midtrans' => 'Midtrans',
        'simulasi' => 'Simulasi Midtrans (demo)',
        'tunai'    => 'Tunai',
        'transfer' => 'Transfer',
    ];

    protected $fillable = [
        'kode_denda', 'user_id', 'buku_id', 'peminjaman_id', 'tanggal_jatuh_tempo', 'hari_telat',
        'tarif_per_hari', 'nominal', 'status', 'metode_pembayaran', 'midtrans_order_id',
        'snap_token', 'catatan_bukti', 'alasan_batal', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_jatuh_tempo' => 'date',
            'paid_at'             => 'datetime',
            'hari_telat'          => 'integer',
            'tarif_per_hari'      => 'integer',
            'nominal'             => 'integer',
        ];
    }

    /* ---------- Relasi ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    /* ---------- Helper ---------- */

    public static function generateKode(): string
    {
        do {
            $kode = 'DND-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (static::where('kode_denda', $kode)->exists());

        return $kode;
    }

    public static function rupiah(int|float $angka): string
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }

    /** Tagihan yang masih bisa dibayar / dibatalkan. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::BELUM_BAYAR, self::PENDING], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getNominalRpAttribute(): string
    {
        return self::rupiah($this->nominal);
    }

    /** Data kwitansi untuk modal "Bukti". */
    public function receiptData(): array
    {
        return [
            'kode'     => $this->kode_denda,
            'anggota'  => $this->user?->display_name ?? '-',
            'identitas'=> trim(($this->user?->identity_label ?? '') . ' ' . ($this->user?->identity_display ?? '')),
            'buku'     => $this->buku?->judul ?? '-',
            'jatuh_tempo' => $this->tanggal_jatuh_tempo?->format('d/m/Y'),
            'hari_telat'  => $this->hari_telat,
            'tarif'    => self::rupiah($this->tarif_per_hari),
            'nominal'  => $this->nominal_rp,
            'metode'   => self::METODE_LABELS[$this->metode_pembayaran] ?? '-',
            'order_id' => $this->midtrans_order_id,
            'catatan'  => $this->catatan_bukti,
            'paid_at'  => $this->paid_at?->format('d/m/Y H:i'),
        ];
    }

    /* ---------- Scope ---------- */

    public function scopeTab(Builder $query, ?string $tab): Builder
    {
        return match ($tab) {
            'belum_bayar' => $query->where('status', self::BELUM_BAYAR),
            'pending'     => $query->where('status', self::PENDING),
            'lunas'       => $query->where('status', self::LUNAS),
            default       => $query,
        };
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $q, string $term) {
            $like   = '%' . $term . '%';
            $digits = User::normalizeNumber($term);

            $q->where(function (Builder $w) use ($like, $digits) {
                $w->where('kode_denda', 'like', $like)
                  ->orWhereHas('user', function (Builder $u) use ($like, $digits) {
                      $u->where('name', 'like', $like)->orWhere('username', 'like', $like);
                      if ($digits) {
                          $u->orWhere('nisn', 'like', "%{$digits}%")->orWhere('nip', 'like', "%{$digits}%");
                      }
                  })
                  ->orWhereHas('buku', fn (Builder $b) => $b->where('judul', 'like', $like));
            });
        });
    }
}