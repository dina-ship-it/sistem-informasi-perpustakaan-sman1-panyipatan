<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | E-Perpus SMAN 1 Panyipatan</title>

    {{-- Tailwind & Alpine via CDN. Untuk produksi, pindahkan ke Vite (@vite). --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        /*
         * Design tokens E-Perpus (samakan di layouts/app.blade.php & dashboard):
         * - Warna  : navy #1E3A8A, royal #1D4ED8
         * - Radius : rounded-xl (kontrol/kartu), rounded-2xl (modal/panel)
         * - Border : border-slate-200
         * - Shadow : shadow-sm (kartu), shadow-lg shadow-blue-900/20 (tombol utama)
         */
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                colors: { navy: '#1E3A8A', royal: '#1D4ED8' }
            } }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="font-sans text-slate-800 antialiased bg-slate-50">

@php
    // Auto-isi akun demo aktif di local/testing, atau jika demo_mode diaktifkan (config/app.php).
    $showDemo = app()->environment(['local', 'testing']) || config('app.demo_mode', false);
@endphp

<div
    x-data="loginPage({
        role: @js(old('role', 'siswa')),
        login: @js(old('login', $showDemo ? '0051234567' : '')),
        password: @js(old('login') ? '' : ($showDemo ? 'eperpus2026' : '')),
        demoEnabled: @js($showDemo),
    })"
    x-cloak
    @pageshow.window="loading = false"
    @keydown.escape.window="forgotOpen = false"
    class="min-h-screen grid lg:grid-cols-2"
>

    {{-- ===================== PANEL KIRI ===================== --}}
    <aside class="relative hidden lg:flex flex-col justify-between overflow-hidden bg-blue-950 p-10 xl:p-14 text-white">

        {{-- Lapisan 1: foto rak buku (public/images/perpustakaan-bg.jpg) --}}
        <div class="absolute inset-0 bg-cover bg-center"
             style="background-image: url('{{ asset('images/perpustakaan-bg.jpg') }}');"></div>

        {{-- Lapisan 2: tekstur rak buku (tetap tampil walau foto belum ada) --}}
        <div class="absolute inset-0 opacity-70"
             style="background-image:
                repeating-linear-gradient(90deg, rgba(255,255,255,.035) 0 2px, transparent 2px 38px),
                repeating-linear-gradient(0deg, rgba(255,255,255,.07) 0 2px, transparent 2px 190px);"></div>

        {{-- Lapisan 3: gradient overlay biru tua --}}
        <div class="absolute inset-0 bg-gradient-to-b from-blue-950/90 via-blue-900/85 to-blue-950/90"></div>

        {{-- Lapisan 4: cahaya lembut --}}
        <div class="absolute -top-32 -left-24 h-96 w-96 rounded-full bg-royal/30 blur-3xl"></div>
        <div class="absolute -bottom-40 -right-20 h-96 w-96 rounded-full bg-blue-500/20 blur-3xl"></div>

        {{-- Konten --}}
        <div class="relative z-10 flex items-center gap-3">
            <div class="h-11 w-11 rounded-xl bg-royal flex items-center justify-center shadow-lg shadow-blue-900/40 ring-1 ring-white/20">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5V5a2 2 0 012-2h12v16H6a2 2 0 00-2 2zm0 0A2 2 0 006 21h12M9 7h6"/>
                </svg>
            </div>
            <div class="leading-tight">
                <p class="text-lg font-bold">E-Perpus</p>
                <p class="text-xs text-blue-200">SMAN 1 Panyipatan</p>
            </div>
        </div>

        <div class="relative z-10 max-w-xl">
            {{-- Badge identitas sekolah --}}
            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-blue-100 backdrop-blur">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>
                </svg>
                Kabupaten Tanah Laut, Kalimantan Selatan
            </span>

            <h1 class="mt-5 text-4xl xl:text-5xl font-extrabold leading-tight tracking-tight">
                Satu akun untuk seluruh layanan perpustakaan sekolah.
            </h1>
            <p class="mt-5 leading-relaxed text-blue-100/90">
                Kelola peminjaman, terima pengingat jatuh tempo melalui WhatsApp, dan selesaikan denda secara daring dengan Midtrans.
            </p>

            <div class="mt-8 grid grid-cols-2 gap-3">
                @foreach ([
                    ['Akses berbasis peran', 'M9 12l2 2 4-4m5.6-3.1A12 12 0 0112 2.9 12 12 0 013.4 5.9 12 12 0 003 9c0 5.6 3.8 10.3 9 11.6 5.2-1.3 9-6 9-11.6 0-1.1-.1-2.1-.4-3.1z'],
                    ['Notifikasi otomatis', 'M3 5.5A2.5 2.5 0 015.5 3h13A2.5 2.5 0 0121 5.5v9a2.5 2.5 0 01-2.5 2.5H9l-4 4v-4.2A2.5 2.5 0 013 14.5v-9z'],
                    ['Pembayaran Midtrans', 'M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7zm0 3h18M7 15h3'],
                    ['Laporan real-time', 'M7 20V10m5 10V4m5 16v-7M4 20h16'],
                ] as [$label, $path])
                    <div class="flex items-center gap-3 rounded-xl border border-white/10 bg-blue-950/40 px-4 py-3.5 backdrop-blur-sm">
                        <svg class="h-5 w-5 shrink-0 text-blue-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/>
                        </svg>
                        <span class="text-sm font-medium">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="relative z-10 text-xs text-blue-200/70">
            &copy; {{ date('Y') }} Perpustakaan SMAN 1 Panyipatan
        </p>
    </aside>

    {{-- ===================== PANEL KANAN ===================== --}}
    <main class="flex items-center justify-center bg-slate-50 px-5 py-10 sm:px-10">
        <div class="w-full max-w-[34rem]">

            {{-- Header mobile (panel kiri disembunyikan di layar kecil) --}}
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-royal text-white shadow-sm">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5V5a2 2 0 012-2h12v16H6a2 2 0 00-2 2zm0 0A2 2 0 006 21h12M9 7h6"/>
                    </svg>
                </div>
                <div class="leading-tight">
                    <p class="font-bold text-navy">E-Perpus</p>
                    <p class="text-xs text-slate-500">SMAN 1 Panyipatan &middot; Tanah Laut</p>
                </div>
            </div>

            <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Masuk ke akun Anda</h2>
            <p class="mt-2 text-slate-500">
                Pilih peran untuk melihat alur antarmuka yang berbeda. Data simulasi sudah tersedia.
            </p>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-8" novalidate @submit="loading = true">
                @csrf
                <input type="hidden" name="role" :value="role">

                <p id="role-label" class="text-xs font-semibold uppercase tracking-wider text-slate-400">Masuk sebagai</p>

                {{-- Pemilih peran (RBAC) --}}
                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3" role="radiogroup" aria-labelledby="role-label">
                    <template x-for="(r, key) in roles" :key="key">
                        <button type="button" role="radio" :aria-checked="role === key" @click="pick(key)"
                            :class="role === key
                                ? 'border-royal bg-blue-50/70 ring-1 ring-royal/30 shadow-sm'
                                : 'border-slate-200 bg-white hover:border-slate-300 hover:shadow-sm'"
                            class="relative rounded-xl border px-4 py-3 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                            <div class="flex items-center gap-2">
                                <svg class="h-4 w-4" :class="role === key ? 'text-royal' : 'text-slate-500'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="r.icon"/>
                                </svg>
                                <span class="text-sm font-bold text-slate-800" x-text="r.label"></span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500" x-text="r.sub"></p>
                            <svg x-show="role === key" class="absolute right-3 top-3 h-4 w-4 text-royal" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </button>
                    </template>
                </div>

                {{-- Banner info dinamis --}}
                <div class="mt-3 flex items-center gap-2 rounded-xl border border-blue-100 bg-blue-50 px-4 py-2.5 text-sm text-royal" aria-live="polite">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8h.01M11 12h1v4h1"/>
                    </svg>
                    <span x-text="roles[role].info"></span>
                </div>

                {{-- Pesan sukses (mis. setelah logout) --}}
                @if (session('status'))
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                {{-- Blok error validasi Laravel --}}
                @if ($errors->any())
                    <div class="mt-5 flex gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v5m0 3h.01"/>
                        </svg>
                        <div>
                            <p class="font-semibold">Login gagal</p>
                            <ul class="mt-0.5 list-inside list-disc space-y-0.5">
                                @foreach ($errors->unique() as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                {{-- NISN / NIP / Username --}}
                <div class="mt-6">
                    <label for="login" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">NISN / NIP / Username</label>
                    <div class="relative mt-2">
                        <svg class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0"/>
                        </svg>
                        <input id="login" name="login" type="text" x-model="login" autocomplete="username" required autofocus
                            placeholder="Masukkan NISN, NIP, atau username"
                            class="w-full rounded-xl border bg-white py-3.5 pl-12 pr-4 text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-royal focus:ring-2 focus:ring-royal/20
                                   @error('login') border-red-400 @else border-slate-200 @enderror">
                    </div>
                </div>

                {{-- Password --}}
                <div class="mt-5">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Password</label>
                    <div class="relative mt-2">
                        <svg class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="4" y="11" width="16" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 118 0v3"/>
                        </svg>
                        <input id="password" name="password" :type="show ? 'text' : 'password'" x-model="password"
                            autocomplete="current-password" required placeholder="Masukkan password"
                            @keyup="capsOn = $event.getModifierState && $event.getModifierState('CapsLock')"
                            @blur="capsOn = false"
                            class="w-full rounded-xl border bg-white py-3.5 pl-12 pr-12 text-slate-800 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-royal focus:ring-2 focus:ring-royal/20
                                   @error('password') border-red-400 @else border-slate-200 @enderror">
                        <button type="button" @click="show = !show"
                            class="absolute right-3 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal"
                            :aria-label="show ? 'Sembunyikan password' : 'Lihat password'">
                            <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg x-show="show" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6.5 0 10 6 10 6a17 17 0 01-3.1 3.8M6.5 6.9A16.5 16.5 0 002 12s3.5 7 10 7c1.5 0 2.8-.3 4-.8"/>
                            </svg>
                        </button>
                    </div>
                    <p x-show="capsOn" class="mt-1.5 text-xs font-medium text-amber-600">Caps Lock sedang aktif.</p>
                </div>

                <div class="mt-4 flex items-center justify-between text-sm">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-slate-600">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember', true))
                            class="h-4 w-4 rounded border-slate-300 text-royal focus:ring-royal">
                        Ingat perangkat ini
                    </label>
                    <button type="button" @click="forgotOpen = true"
                        class="rounded font-medium text-royal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                        Lupa password?
                    </button>
                </div>

                {{-- Tombol submit dinamis + status loading --}}
                <button type="submit" :disabled="loading"
                    class="mt-6 flex w-full items-center justify-center gap-2 rounded-xl bg-navy px-5 py-3.5 font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70">
                    <svg x-show="loading" class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                    </svg>
                    <svg x-show="!loading" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h3a2 2 0 012 2v14a2 2 0 01-2 2h-3M10 17l5-5-5-5M15 12H3"/>
                    </svg>
                    <span x-text="loading ? 'Memproses...' : 'Masuk sebagai ' + roles[role].label"></span>
                </button>
            </form>

            <p class="mt-8 text-center text-xs text-slate-400">
                Sistem Informasi Perpustakaan Berbasis Web &middot; SMAN 1 Panyipatan
            </p>
        </div>
    </main>

    {{-- ===================== MODAL LUPA PASSWORD ===================== --}}
    <div x-show="forgotOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="forgot-title"
        @click.self="forgotOpen = false">
        <div x-show="forgotOpen" x-transition
            class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-royal">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4" y="11" width="16" height="9" rx="2"/><path stroke-linecap="round" d="M8 11V8a4 4 0 118 0v3"/>
                </svg>
            </div>
            <h3 id="forgot-title" class="mt-4 text-lg font-bold text-slate-900">Lupa password?</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Hubungi petugas perpustakaan SMAN 1 Panyipatan untuk mengatur ulang password Anda.
                Siapkan NISN atau NIP serta kartu identitas agar proses verifikasi berjalan cepat.
            </p>
            <button type="button" @click="forgotOpen = false"
                class="mt-6 w-full rounded-xl bg-navy px-5 py-3 font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">
                Mengerti
            </button>
        </div>
    </div>
</div>

<script>
    function loginPage(initial) {
        return {
            role: initial.role,
            login: initial.login,
            password: initial.password,
            demoEnabled: initial.demoEnabled,
            show: false,
            loading: false,
            capsOn: false,
            forgotOpen: false,

            roles: {
                admin:   { label: 'Admin',   sub: 'Sistem & pengguna',  info: 'Admin: Kelola pengguna, katalog, dan konfigurasi sistem.',
                           icon: 'M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6l8-3zM9.5 12l2 2 3.5-3.5' },
                petugas: { label: 'Petugas', sub: 'Sirkulasi & denda',  info: 'Petugas: Proses peminjaman, pengembalian, dan denda.',
                           icon: 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 5h16M10 10v10' },
                kepala:  { label: 'Kepala',  sub: 'Laporan & analitik', info: 'Kepala: Pantau laporan dan analitik perpustakaan.',
                           icon: 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 11v-3m4 3V8m4 8v-5' },
                guru:    { label: 'Guru',    sub: 'Maks 5 buku',        info: 'Guru: Portal anggota guru, maksimal 5 buku.',
                           icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0' },
                siswa:   { label: 'Siswa',   sub: 'Maks 3 buku',        info: 'Siswa: Portal anggota siswa, maksimal 3 buku.',
                           icon: 'M12 4L2 9l10 5 10-5-10-5zM6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5' },
            },

            // Data simulasi: samakan dengan DatabaseSeeder
            demo: {
                admin:   { login: 'admin' },
                petugas: { login: 'petugas' },
                kepala:  { login: 'kepala' },
                guru:    { login: '198501012010011001' },
                siswa:   { login: '0051234567' },
            },

            pick(key) {
                this.role = key;
                // Auto-isi hanya di mode simulasi; di produksi kartu peran hanya mengganti peran.
                if (this.demoEnabled) {
                    this.login = this.demo[key].login;
                    this.password = 'eperpus2026';
                }
            },
        };
    }
</script>
</body>
</html>