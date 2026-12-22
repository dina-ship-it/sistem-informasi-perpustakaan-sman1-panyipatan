<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('siswa.profil.edit', ['user' => $request->user()]);
    }

    /** Siswa boleh mengubah nama dan No. WhatsApp. Email, NISN, dan kelas diatur Admin. */
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['no_wa' => User::normalizeNumber($request->input('no_wa'))]);

        $data = $request->validate(
            [
                'name'  => ['required', 'string', 'max:100'],
                'no_wa' => ['nullable', 'digits_between:9,15'],
            ],
            [
                'required'       => ':attribute wajib diisi.',
                'max'            => ':attribute maksimal :max karakter.',
                'digits_between' => ':attribute harus berupa angka (:min sampai :max digit).',
            ],
            ['name' => 'Nama lengkap', 'no_wa' => 'Nomor WhatsApp']
        );

        $user = $request->user();
        $user->forceFill(['name' => $data['name'], 'no_wa' => $data['no_wa'] ?? null]);

        if (! $user->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan yang disimpan.');
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validateWithBag('photo',
            ['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [
                'required' => 'Pilih foto dulu.',
                'image'    => 'File harus berupa gambar.',
                'mimes'    => 'Foto harus JPG, PNG, atau WEBP.',
                'max'      => 'Ukuran foto maksimal 2 MB.',
            ]
        );

        $user = $request->user();
        $lama = $user->photo;

        $user->forceFill(['photo' => $request->file('photo')->store('foto-profil', 'public')])->save();

        if ($lama) {
            Storage::disk('public')->delete($lama);
        }

        return back()->with('success', 'Foto profil berhasil diganti.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->photo) {
            Storage::disk('public')->delete($user->photo);
            $user->forceFill(['photo' => null])->save();
        }

        return back()->with('success', 'Foto profil dihapus.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password',
            [
                'current_password' => ['required', 'current_password'],
                'password'         => ['required', 'min:8', 'confirmed'],
            ],
            [
                'required'         => 'Kolom ini wajib diisi.',
                'current_password' => 'Password lama salah.',
                'min'              => 'Password minimal :min karakter.',
                'confirmed'        => 'Konfirmasi password tidak sama.',
            ]
        );

        // Di-hash otomatis oleh cast 'hashed' di model User
        $request->user()->forceFill(['password' => $data['password']])->save();

        return back()->with('success', 'Password berhasil diganti.');
    }
}