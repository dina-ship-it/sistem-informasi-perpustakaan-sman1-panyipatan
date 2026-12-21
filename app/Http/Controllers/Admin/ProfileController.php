<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Kolom nomor WhatsApp yang dicari di tabel users (dipakai yang pertama ditemukan). */
    private const PHONE_COLUMNS = ['no_wa', 'phone', 'whatsapp', 'wa_number'];

    public function edit(Request $request): View
    {
        return view('admin.profile', [
            'user'        => $request->user(),
            'phoneColumn' => $this->phoneColumn(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user        = $request->user();
        $phoneColumn = $this->phoneColumn();

        $rules = [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ];
        if ($phoneColumn) {
            $rules['phone'] = ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]*$/'];
        }

        $data = $request->validate($rules);

        $attributes = ['name' => $data['name'], 'email' => $data['email']];
        if ($phoneColumn) {
            $attributes[$phoneColumn] = $data['phone'] ?? null;
        }

        $user->forceFill($attributes)->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($request->input('password')),
        ])->save();

        return back()->with('status', 'Password berhasil diganti.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validateWithBag('photo', [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (! Schema::hasColumn('users', 'photo')) {
            return back()->withErrors(['photo' => 'Kolom photo belum ada. Jalankan: php artisan migrate'], 'photo');
        }

        $user = $request->user();
        $path = $request->file('photo')->store('profile-photos', 'public');

        if ($user->photo) {
            Storage::disk('public')->delete($user->photo);
        }

        $user->forceFill(['photo' => $path])->save();

        return back()->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (Schema::hasColumn('users', 'photo') && $user->photo) {
            Storage::disk('public')->delete($user->photo);
            $user->forceFill(['photo' => null])->save();
        }

        return back()->with('status', 'Foto profil dihapus.');
    }

    private function phoneColumn(): ?string
    {
        foreach (self::PHONE_COLUMNS as $column) {
            if (Schema::hasColumn('users', $column)) {
                return $column;
            }
        }

        return null;
    }
}