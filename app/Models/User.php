<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'petugas', 'kepala', 'guru', 'siswa'];

    public const ROLE_LABELS = [
        'admin'   => 'Admin',
        'petugas' => 'Petugas',
        'kepala'  => 'Kepala',
        'guru'    => 'Guru',
        'siswa'   => 'Siswa',
    ];

    /** Password default untuk akun baru / reset password. */
    public const DEFAULT_PASSWORD = 'eperpus2026';

    /** Gelar depan yang dikenali (kunci = huruf kecil tanpa titik). */
    private const NAME_PREFIXES = [
        'drs' => 'Drs.', 'dra' => 'Dra.', 'dr' => 'Dr.', 'prof' => 'Prof.',
        'ir' => 'Ir.', 'h' => 'H.', 'hj' => 'Hj.', 'kh' => 'K.H.',
    ];

    /** Gelar belakang yang dikenali (kunci = huruf kecil tanpa titik). */
    private const NAME_DEGREES = [
        'spd' => 'S.Pd.', 'spdi' => 'S.Pd.I.', 'mpd' => 'M.Pd.', 'mpdi' => 'M.Pd.I.',
        'skom' => 'S.Kom.', 'mkom' => 'M.Kom.', 'ssi' => 'S.Si.', 'msi' => 'M.Si.',
        'sag' => 'S.Ag.', 'sh' => 'S.H.', 'mh' => 'M.H.', 'se' => 'S.E.', 'me' => 'M.E.',
        'mm' => 'M.M.', 'st' => 'S.T.', 'mt' => 'M.T.', 'ss' => 'S.S.', 'ssos' => 'S.Sos.',
        'sip' => 'S.IP.', 'skep' => 'S.Kep.', 'sfarm' => 'S.Farm.',
    ];

    protected $fillable = [
        'name',
        'username',
        'nisn',
        'nip',
        'no_wa',
        'kelas_atau_mapel',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    /* ---------- Normalisasi identitas ---------- */

    /** Ambil angka saja: "19790325 2005011003" -> "197903252005011003" */
    public static function normalizeNumber(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = preg_replace('/\D+/', '', $value);

        return $clean === '' ? null : $clean;
    }

    /** Hapus semua spasi dan jadikan huruf kecil (username / email). */
    public static function normalizeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = mb_strtolower(preg_replace('/\s+/', '', $value));

        return $clean === '' ? null : $clean;
    }

    public function setNipAttribute($value): void
    {
        $this->attributes['nip'] = self::normalizeNumber($value === null ? null : (string) $value);
    }

    public function setNisnAttribute($value): void
    {
        $this->attributes['nisn'] = self::normalizeNumber($value === null ? null : (string) $value);
    }

    public function setUsernameAttribute($value): void
    {
        $this->attributes['username'] = self::normalizeText($value === null ? null : (string) $value);
    }

    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = self::normalizeText($value === null ? null : (string) $value);
    }

    public function setRoleAttribute($value): void
    {
        $this->attributes['role'] = mb_strtolower(trim((string) $value));
    }

    public function setNoWaAttribute($value): void
    {
        $this->attributes['no_wa'] = self::normalizeNumber($value === null ? null : (string) $value);
    }

    /* ---------- Normalisasi tampilan nama & gelar (data di database tidak diubah) ---------- */

    /**
     * "dio ade putra"                      -> "Dio Ade Putra"
     * "Dewi Kartika Sari S.PD"             -> "Dewi Kartika Sari, S.Pd."
     * "drs. h. muhammad yusuf, m.pd."      -> "Drs. H. Muhammad Yusuf, M.Pd."
     */
    public static function formatDisplayName(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '';
        }

        $tokens = preg_split('/[\s,]+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $key    = fn (string $t) => mb_strtolower(str_replace('.', '', $t));

        // Gelar depan (Drs., H., dst.). Selalu sisakan minimal satu kata nama.
        $prefixes = [];
        while (count($tokens) > 1 && isset(self::NAME_PREFIXES[$key($tokens[0])])) {
            $prefixes[] = self::NAME_PREFIXES[$key(array_shift($tokens))];
        }

        // Gelar belakang (S.Pd., M.Pd., dst.) hanya dibaca dari akhir nama.
        $degrees = [];
        while (count($tokens) > 1 && isset(self::NAME_DEGREES[$key(end($tokens))])) {
            array_unshift($degrees, self::NAME_DEGREES[$key(array_pop($tokens))]);
        }

        $words  = array_map(fn ($w) => mb_convert_case($w, MB_CASE_TITLE, 'UTF-8'), $tokens);
        $result = trim(implode(' ', array_merge($prefixes, $words)));

        if ($degrees) {
            $result .= ', ' . implode(', ', $degrees);
        }

        return $result;
    }

    /* ---------- Scope ---------- */

    public function scopeFilterRole(Builder $query, ?string $role): Builder
    {
        return $query->when($role, fn (Builder $q) => $q->where('role', $role));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $q, string $term) {
            $like   = '%' . $term . '%';
            $digits = self::normalizeNumber($term);

            $q->where(function (Builder $w) use ($like, $digits) {
                $w->where('name', 'like', $like)
                  ->orWhere('username', 'like', $like)
                  ->orWhere('kelas_atau_mapel', 'like', $like);

                // Pencarian NIP/NISN tetap ketemu walau diketik dengan spasi
                if ($digits) {
                    $w->orWhere('nisn', 'like', '%' . $digits . '%')
                      ->orWhere('nip', 'like', '%' . $digits . '%');
                }
            });
        });
    }

    /* ---------- Accessor untuk tampilan ---------- */

    /** Nama dengan huruf besar & gelar yang rapi. Dipakai di tampilan saja. */
    protected function displayName(): Attribute
    {
        return Attribute::make(get: fn () => self::formatDisplayName($this->name));
    }

    /** Nilai kolom "NIP / NISN": siswa = nisn, guru = nip, admin/petugas/kepala = nip, jika kosong username. */
    protected function identityNumber(): Attribute
    {
        return Attribute::make(get: fn () => match ($this->role) {
            'siswa' => $this->nisn,
            'guru'  => $this->nip,
            default => $this->nip ?: $this->username,
        });
    }

    protected function identityLabel(): Attribute
    {
        return Attribute::make(get: fn () => match ($this->role) {
            'siswa' => 'NISN',
            'guru'  => 'NIP',
            default => $this->nip ? 'NIP' : 'Username',
        });
    }

    /** NIP 18 digit ditampilkan dengan spasi: 19850101 201001 1 001 */
    protected function identityDisplay(): Attribute
    {
        return Attribute::make(get: function () {
            $value = $this->identity_number;

            if ($value && $this->identity_label === 'NIP' && preg_match('/^\d{18}$/', $value)) {
                return substr($value, 0, 8) . ' ' . substr($value, 8, 6) . ' ' . substr($value, 14, 1) . ' ' . substr($value, 15, 3);
            }

            return $value;
        });
    }

    protected function initials(): Attribute
    {
        return Attribute::make(get: function () {
            $base  = trim(explode(',', (string) $this->name)[0]);
            $words = preg_split('/\s+/', $base, -1, PREG_SPLIT_NO_EMPTY) ?: [];

            // Lewati gelar seperti "Drs." atau "H."
            $clean = array_values(array_filter($words, fn ($w) => ! str_ends_with($w, '.')));
            $words = $clean ?: $words;

            $letters = collect($words)->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');

            return mb_strtoupper($letters) ?: '?';
        });
    }

    protected function roleLabel(): Attribute
    {
        return Attribute::make(get: fn () => self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::make(get: fn () => $this->is_active ? 'Aktif' : 'Nonaktif');
    }

    /** 081234567890 -> 0812-3456-7890 */
    protected function noWaFormatted(): Attribute
    {
        return Attribute::make(get: function () {
            $digits = preg_replace('/\D/', '', (string) $this->no_wa);

            if (strlen($digits) < 9) {
                return $digits ?: null;
            }

            return preg_replace('/^(\d{4})(\d{4})(\d+)$/', '$1-$2-$3', $digits);
        });
    }
}