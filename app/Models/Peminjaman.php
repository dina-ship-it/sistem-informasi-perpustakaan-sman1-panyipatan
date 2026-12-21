<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';

    protected $fillable = ['buku_id', 'user_id', 'tanggal_pinjam', 'jatuh_tempo', 'tanggal_kembali'];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam'  => 'date',
            'jatuh_tempo'     => 'date',
            'tanggal_kembali' => 'date',
        ];
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'buku_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}