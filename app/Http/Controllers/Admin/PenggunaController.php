<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DendaPembayaran;
use App\Models\Peminjaman;
use App\Models\User;
use App\Services\UserStatsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    /** Peran anggota: tanpa email/password/status di form, akun otomatis aktif. */
    private const MEMBER_ROLES = ['siswa', 'guru'];

    public function index(Request $request, UserStatsService $stats): View
    {
        $role = $request->query('role');
        $role = in_array($role, User::ROLES, true) ? $role : null;
        $search = trim((string) $request->query('q', ''));

        // Urutkan berdasarkan peran (admin dulu, siswa terakhir), lalu nama
        $roleOrder = collect(User::ROLES)
            ->map(fn ($r, $i) => "WHEN '{$r}' THEN {$i}")
            ->implode(' ');

        $users = User::query()
            ->filterRole($role)
            ->search($search)
            ->orderByRaw("CASE role {$roleOrder} ELSE 99 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // Statistik real-time (selalu dihitung ulang dari database)
        $counts = $stats->roleCounts();

        return view('admin.pengguna.index', [
            'users'    => $users,
            'counts'   => $counts,
            'totalAll' => array_sum($counts),
            'role'     => $role,
            'search'   => $search,
        ]);
    }

    /**
     * Detail pengguna (JSON) untuk modal Detail dan pengisian modal Edit.
     * Email & status hanya dikirim untuk admin/petugas/kepala.
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $isStaff = ! $this->isMember($user->role);

        $payload = [
            'id'               => $user->id,
            'name'             => $user->name,
            'role'             => $user->role,
            'role_label'       => $user->role_label,
            'is_staff'         => $isStaff,
            'is_self'          => $user->is($request->user()),
            'nisn'             => $user->nisn,
            'nip'              => $user->nip,
            'nip_display'      => $this->formatNip($user->nip),
            'username'         => $user->username,
            'identity_label'   => match ($user->role) {
                'siswa' => 'NISN',
                'guru'  => 'NIP',
                default => 'Username',
            },
            'identity_value'   => match ($user->role) {
                'siswa' => $user->nisn,
                'guru'  => $this->formatNip($user->nip),
                default => $user->username,
            },
            'unit_label'       => match ($user->role) {
                'siswa' => 'Kelas',
                'guru'  => 'Mata pelajaran',
                default => 'Jabatan / unit',
            },
            'kelas_atau_mapel' => $user->kelas_atau_mapel,
            'no_wa'            => $user->no_wa,
            'no_wa_formatted'  => $user->no_wa_formatted,
        ];

        if ($isStaff) {
            $payload['email']        = $user->email;
            $payload['is_active']    = (bool) $user->is_active;
            $payload['status_label'] = $user->status_label;
        }

        return response()->json($payload)->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($this->isMember($data['role'])) {
            // Siswa/guru: aktif otomatis + password default (di-hash oleh cast 'hashed')
            $data['password']  = User::DEFAULT_PASSWORD;
            $data['is_active'] = true;

            $user = User::create($data);

            return redirect()
                ->route('admin.users')
                ->with('status', "Akun {$user->name} berhasil ditambahkan. "
                    . "Login: {$this->loginId($user)} | Password: " . User::DEFAULT_PASSWORD);
        }

        $user = User::create($data);

        return redirect()
            ->route('admin.users')
            ->with('status', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        // Admin tidak boleh mengubah peran atau menonaktifkan akunnya sendiri
        if ($user->is($request->user())) {
            $request->merge(['role' => $user->role, 'is_active' => 1]);
        }

        $data = $this->validated($request, $user);

        // Password kosong saat edit = tidak diubah.
        // (Untuk siswa/guru key 'password' memang tidak ada, jadi tidak pernah tertimpa.)
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('admin.users')
            ->with('status', "Akun {$user->name} berhasil diperbarui.");
    }

    /** Reset password ke default dan aktifkan kembali akun. */
    public function resetPassword(User $user): RedirectResponse
    {
        $user->update([
            'password'  => User::DEFAULT_PASSWORD,
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.users')
            ->with('status', "Password {$user->name} direset. "
                . "Login: {$this->loginId($user)} | Password: " . User::DEFAULT_PASSWORD);
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()
                ->route('admin.users')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang dipakai.');
        }

        // Riwayat peminjaman & denda dijaga foreign key (arsip): akun tidak boleh dihapus
        if (Peminjaman::where('user_id', $user->id)->exists()
            || DendaPembayaran::where('user_id', $user->id)->exists()) {
            return redirect()
                ->route('admin.users')
                ->with('error', 'Akun ini punya riwayat peminjaman atau denda sehingga tidak bisa dihapus. Nonaktifkan lewat Edit.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users')
            ->with('status', "Akun {$name} telah dihapus.");
    }

    /* ---------------- Private ---------------- */

    private function isMember(?string $role): bool
    {
        return in_array($role, self::MEMBER_ROLES, true);
    }

    /** ID yang dipakai untuk login sesuai peran (untuk pesan sukses). */
    private function loginId(User $user): ?string
    {
        return match ($user->role) {
            'siswa' => $user->nisn,
            'guru'  => $user->nip,
            default => $user->username ?: $user->nip,
        };
    }

    /** NIP 18 digit -> 19850101 201001 1 001 */
    private function formatNip(?string $nip): ?string
    {
        if ($nip && preg_match('/^\d{18}$/', $nip)) {
            return substr($nip, 0, 8) . ' ' . substr($nip, 8, 6) . ' ' . substr($nip, 14, 1) . ' ' . substr($nip, 15, 3);
        }

        return $nip;
    }

    /**
     * Validasi sesuai peran:
     * - siswa                -> nisn wajib; tanpa email/password/status (otomatis aktif)
     * - guru                 -> nip wajib;  tanpa email/password/status (otomatis aktif)
     * - admin/petugas/kepala -> username wajib, nip opsional, email opsional,
     *                           password (wajib saat tambah), status
     */
    private function validated(Request $request, ?User $user = null): array
    {
        // Normalisasi SEBELUM validasi supaya aturan unique mengecek nilai yang bersih
        $request->merge([
            'nisn'     => User::normalizeNumber($request->input('nisn')),
            'nip'      => User::normalizeNumber($request->input('nip')),
            'no_wa'    => User::normalizeNumber($request->input('no_wa')),
            'username' => User::normalizeText($request->input('username')),
            'email'    => User::normalizeText($request->input('email')),
            'role'     => mb_strtolower(trim((string) $request->input('role'))),
        ]);

        if (! $request->has('is_active')) {
            $request->merge(['is_active' => 1]);
        }

        $role   = $request->input('role');
        $member = $this->isMember($role);
        $id     = $user?->id;

        $rules = [
            'role'             => ['required', Rule::in(User::ROLES)],
            'name'             => ['required', 'string', 'max:100'],
            'kelas_atau_mapel' => ['nullable', 'string', 'max:100'],
            'no_wa'            => ['nullable', 'digits_between:9,15'],
            'nisn'             => ['nullable'],
            'nip'              => ['nullable'],
            'username'         => ['nullable'],
        ];

        if ($role === 'siswa') {
            $rules['nisn'] = ['required', 'digits:10', Rule::unique('users', 'nisn')->ignore($id)];
        } elseif ($role === 'guru') {
            $rules['nip'] = ['required', 'digits_between:8,25', Rule::unique('users', 'nip')->ignore($id)];
        } else {
            $rules['username'] = ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($id)];
            $rules['nip']      = ['nullable', 'digits_between:8,25', Rule::unique('users', 'nip')->ignore($id)];
        }

        // Email, password, dan status hanya divalidasi untuk admin/petugas/kepala
        if (! $member) {
            $rules['email']     = ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)];
            $rules['is_active'] = ['required', 'boolean'];
            $rules['password']  = [$user ? 'nullable' : 'required', 'string', 'min:8'];
        }

        $data = $request->validate($rules, [
            'required'       => ':attribute wajib diisi.',
            'unique'         => ':attribute sudah dipakai akun lain.',
            'digits'         => ':attribute harus :digits digit angka.',
            'digits_between' => ':attribute harus berupa angka (:min sampai :max digit).',
            'min'            => ':attribute minimal :min karakter.',
            'email'          => 'Format email tidak valid.',
            'alpha_dash'     => ':attribute hanya boleh huruf, angka, strip, dan garis bawah.',
        ], [
            'name'             => 'Nama lengkap',
            'nisn'             => 'NISN',
            'nip'              => 'NIP',
            'username'         => 'Username',
            'no_wa'            => 'Nomor WhatsApp',
            'email'            => 'Email',
            'password'         => 'Password',
            'kelas_atau_mapel' => 'Kelas / mapel',
        ]);

        // Simpan hanya kolom identitas yang sesuai peran
        $data['nisn']     = $role === 'siswa' ? $data['nisn'] : null;
        $data['username'] = $member ? null : $data['username'];
        $data['nip']      = $role === 'siswa' ? null : ($data['nip'] ?? null);

        // Siswa/guru selalu aktif; selain itu ikut pilihan Admin
        $data['is_active'] = $member ? true : $request->boolean('is_active');

        return $data;
    }
}