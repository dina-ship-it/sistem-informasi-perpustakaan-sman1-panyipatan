<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public const ROLES = ['admin', 'petugas', 'kepala', 'guru', 'siswa'];

    public function showLoginForm(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRoute(Auth::user()->role));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role'     => ['required', 'in:' . implode(',', self::ROLES)],
            'login'    => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'login.required'    => 'NISN / NIP / Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'role.in'           => 'Peran tidak valid.',
        ]);

        // Bersihkan spasi: angka murni untuk NIP/NISN, teks lowercase untuk username/email
        $digits = User::normalizeNumber($data['login']);
        $text   = User::normalizeText($data['login']);

        $throttleKey = Str::lower((string) $text) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $user = $this->findUser($data['role'], $digits, $text);

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            // Identitas ada tapi di peran lain -> beri petunjuk yang jelas
            $other = $this->findUser(null, $digits, $text);

            throw ValidationException::withMessages([
                'login' => $other
                    ? 'Peran tidak cocok. Akun ini terdaftar sebagai ' . $other->role_label . '.'
                    : 'NISN / NIP / Username tidak ditemukan.',
            ]);
        }

        if (! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'login' => 'Password salah.',
            ]);
        }

        if (isset($user->is_active) && ! $user->is_active) {
            throw ValidationException::withMessages([
                'login' => 'Akun tidak aktif, hubungi Admin / petugas perpustakaan.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route($this->homeRoute($user->role)));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Cari user sesuai peran. $role = null -> cari di semua peran (untuk pesan error).
     */
    private function findUser(?string $role, ?string $digits, ?string $text): ?User
    {
        if (! $digits && ! $text) {
            return null;
        }

        $query = User::query();

        if ($role !== null) {
            $query->where('role', $role);
        }

        $query->where(function ($q) use ($role, $digits, $text) {
            switch ($role) {
                case 'siswa':
                    if ($digits) {
                        $q->where('nisn', $digits);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                    break;

                case 'guru':
                    if ($digits) {
                        $q->where('nip', $digits);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                    break;

                case 'kepala':
                case 'admin':
                case 'petugas':
                    if ($digits) {
                        $q->orWhere('nip', $digits);
                    }
                    if ($text) {
                        $q->orWhere('username', $text)->orWhere('email', $text);
                    }
                    break;

                default: // semua peran
                    if ($digits) {
                        $q->orWhere('nip', $digits)->orWhere('nisn', $digits);
                    }
                    if ($text) {
                        $q->orWhere('username', $text)->orWhere('email', $text);
                    }
            }
        });

        return $query->first();
    }

    private function homeRoute(string $role): string
    {
        return match ($role) {
            'admin'   => 'admin.dashboard',
            'petugas' => 'petugas.dashboard',
            'kepala'  => 'kepala.dashboard',
            'guru'    => 'guru.dashboard',
            default   => 'siswa.dashboard',
        };
    }
}