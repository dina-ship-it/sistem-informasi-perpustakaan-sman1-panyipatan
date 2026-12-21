@extends('layouts.admin')

@section('title', 'Profil Saya')

@section('content')
@php
    $photoUrl = !empty($user->photo) ? asset('storage/' . $user->photo) : null;
    $initials = collect(preg_split('/\s+/', trim($user->name ?? 'A')))
        ->filter()->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');

    $photoErrors = $errors->getBag('photo');
    $passErrors  = $errors->getBag('password');
    $inputClass  = 'mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-royal focus:outline-none focus:ring-2 focus:ring-blue-100';
@endphp

<div class="mb-6">
    <a href="{{ route('admin.dashboard') }}"
       class="mb-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
        </svg>
        Kembali
    </a>

    <p class="text-xs font-bold uppercase tracking-widest text-royal">Akun</p>
    <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Profil saya</h2>
    <p class="mt-1 text-sm text-slate-500">Kelola data diri, foto profil, dan password akun Anda.</p>
</div>

<div class="grid gap-6 lg:grid-cols-3">

    {{-- Foto profil --}}
    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="font-bold text-slate-900">Foto profil</h3>

        <div class="mt-5 flex flex-col items-center text-center">
            @if ($photoUrl)
                <img src="{{ $photoUrl }}" alt="Foto {{ $user->name }}" class="h-28 w-28 rounded-full object-cover ring-4 ring-blue-50">
            @else
                <span class="flex h-28 w-28 items-center justify-center rounded-full bg-navy text-3xl font-bold text-white ring-4 ring-blue-50">{{ $initials }}</span>
            @endif

            <p class="mt-4 text-sm font-bold text-slate-900">{{ $user->name }}</p>
            <p class="text-xs text-slate-500">{{ $user->role_label ?? 'Administrator' }}</p>

            <form method="POST" action="{{ route('admin.profile.photo') }}" enctype="multipart/form-data" class="mt-5 w-full">
                @csrf
                <input type="file" name="photo" id="photo-input" accept="image/png,image/jpeg,image/webp" class="hidden"
                       onchange="this.form.submit()">
                <label for="photo-input"
                       class="block cursor-pointer rounded-xl bg-royal px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                    {{ $photoUrl ? 'Ganti foto' : 'Unggah foto' }}
                </label>
            </form>

            @if ($photoUrl)
                <form method="POST" action="{{ route('admin.profile.photo.destroy') }}" class="mt-2 w-full"
                      onsubmit="return confirm('Hapus foto profil?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-red-50 hover:text-red-600">
                        Hapus foto
                    </button>
                </form>
            @endif

            <p class="mt-3 text-xs text-slate-400">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
            @if ($photoErrors->any())
                <p class="mt-2 text-xs font-medium text-red-600">{{ $photoErrors->first() }}</p>
            @endif
        </div>
    </section>

    <div class="space-y-6 lg:col-span-2">

        {{-- Data diri --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="font-bold text-slate-900">Data diri</h3>

            <form method="POST" action="{{ route('admin.profile.update') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')

                <div class="sm:col-span-2">
                    <label for="name" class="text-sm font-medium text-slate-700">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="{{ $inputClass }}">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="{{ $inputClass }}">
                    @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                @if ($phoneColumn)
                    <div>
                        <label for="phone" class="text-sm font-medium text-slate-700">No. WhatsApp</label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone', $user->{$phoneColumn}) }}" class="{{ $inputClass }}">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label class="text-sm font-medium text-slate-700">NIP/NISN</label>
                    <input type="text" value="{{ $user->identity_display ?? '-' }}" disabled
                           class="mt-1.5 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500">
                </div>

                <div>
                    <label class="text-sm font-medium text-slate-700">Peran</label>
                    <input type="text" value="{{ $user->role_label ?? 'Administrator' }}" disabled
                           class="mt-1.5 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-500">
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-xl bg-royal px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800">
                        Simpan perubahan
                    </button>
                </div>
            </form>
        </section>

        {{-- Ganti password --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="font-bold text-slate-900">Ganti password</h3>

            <form method="POST" action="{{ route('admin.profile.password') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')

                <div class="sm:col-span-2">
                    <label for="current_password" class="text-sm font-medium text-slate-700">Password saat ini</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="{{ $inputClass }}">
                    @if ($passErrors->has('current_password'))
                        <p class="mt-1 text-xs text-red-600">{{ $passErrors->first('current_password') }}</p>
                    @endif
                </div>

                <div>
                    <label for="password" class="text-sm font-medium text-slate-700">Password baru</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" required class="{{ $inputClass }}">
                    @if ($passErrors->has('password'))
                        <p class="mt-1 text-xs text-red-600">{{ $passErrors->first('password') }}</p>
                    @endif
                </div>

                <div>
                    <label for="password_confirmation" class="text-sm font-medium text-slate-700">Ulangi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="{{ $inputClass }}">
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">
                        Ganti password
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection