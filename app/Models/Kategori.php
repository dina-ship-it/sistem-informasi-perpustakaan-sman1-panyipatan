<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = ['nama'];

    /** Satu kategori punya banyak buku. */
    public function buku(): HasMany
    {
        return $this->hasMany(Buku::class);
    }

    /** Rapikan spasi ganda sebelum disimpan. */
    public function setNamaAttribute($value): void
    {
        $this->attributes['nama'] = trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    /** Kategori yang masih dipakai buku tidak boleh dihapus. */
    public function sedangDipakai(): bool
    {
        return $this->buku()->exists();
    }
}