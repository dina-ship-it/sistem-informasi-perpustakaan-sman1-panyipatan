<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | E-Perpus SMAN 1 Panyipatan</title>

    {{-- Tailwind & Alpine via CDN (samakan dengan halaman login). Untuk produksi, pindahkan ke Vite. --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: { extend: {
                fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                colors: { navy: '#1E3A8A', royal: '#1D4ED8', ink: '#070E24' }
            } }
        }
    </script>
    <style>[x-cloak] { display: none !important; }</style>
    @stack('head')
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">

@php
    $user = auth()->user();

    // Menu utama. 'match' = pola routeIs() untuk menandai menu aktif otomatis.
    $menu = [
        ['label' => 'Ringkasan Sistem',   'route' => 'admin.dashboard', 'match' => ['admin.dashboard'],
         'icon'  => 'M4 5a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm9 0a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1h-5a1 1 0 01-1-1V5zM4 14a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1v-5zm9 0a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1h-5a1 1 0 01-1-1v-5z'],
        ['label' => 'Kelola Pengguna',    'route' => 'admin.users',     'match' => ['admin.users*'],
         'icon'  => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
        ['label' => 'Katalog & Koleksi',  'route' => 'admin.catalog',   'match' => ['admin.catalog*'],
         'icon'  => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25'],
        ['label' => 'Denda & Pembayaran','route' => 'admin.fines',     'match' => ['admin.fines*'],
         'icon'  => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['label' => 'Log WhatsApp',       'route' => 'admin.whatsapp',  'match' => ['admin.whatsapp*'],
         'icon'  => 'M2.25 12.76c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.076-4.076a1.526 1.526 0 011.037-.443 48.282 48.282 0 005.68-.494c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z'],
        ['label' => 'Pengaturan Sistem',  'route' => 'admin.settings',  'match' => ['admin.settings*'],
         'icon'  => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281zM15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];

    // Data untuk topbar / profil (nama dirapikan lewat accessor display_name)
    $displayName = $user?->display_name ?: 'Administrator';
    $initials    = $user?->initials ?: 'A';

    // Foto profil: sesuaikan nama kolomnya dengan tabel users Anda (photo/foto/avatar).
    $photoPath = $user->photo ?? $user->foto ?? $user->avatar ?? null;
    $photoUrl  = $photoPath ? asset('storage/' . $photoPath) : null;

    $profileUrl = Route::has('admin.profile') ? route('admin.profile')
                : (Route::has('profile.edit') ? route('profile.edit') : '#');
@endphp

<div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="min-h-screen">

    {{-- Overlay (mobile) --}}
    <div x-show="sidebarOpen" x-cloak x-transition.opacity @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-slate-900/60 backdrop-blur-sm lg:hidden" aria-hidden="true"></div>

    {{-- ===================== SIDEBAR ===================== --}}
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-[#070E24] text-white transition-transform duration-200 ease-out lg:translate-x-0"
        aria-label="Navigasi admin">

        {{-- Header logo --}}
        <div class="flex items-center justify-between px-5 pb-4 pt-6">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-500 shadow-lg shadow-blue-900/40">
                    <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
                    </svg>
                </span>
                <span class="leading-tight">
                    <span class="block text-base font-bold">E-Perpus</span>
                    <span class="block text-xs text-slate-400">SMAN 1 Panyipatan</span>
                </span>
            </a>
            {{-- Tombol tutup (mobile) --}}
            <button type="button" @click="sidebarOpen = false"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup sidebar">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Kartu info pengguna --}}
        <div class="px-4">
            <div class="rounded-xl border border-white/10 bg-white/5 px-4 py-3">
                <p class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">Masuk sebagai</p>
                <p class="mt-1 truncate text-sm font-bold">{{ $displayName }}</p>
                <p class="text-xs text-slate-400">Administrator Sistem</p>
            </div>
        </div>

        {{-- Menu navigasi --}}
        <nav class="mt-5 flex-1 space-y-1 overflow-y-auto px-4 pb-4">
            @foreach ($menu as $item)
                @php
                    $active = request()->routeIs(...$item['match']);
                    $href   = Route::has($item['route']) ? route($item['route']) : '#';
                @endphp
                <a href="{{ $href }}" @click="sidebarOpen = false"
                   @if ($active) aria-current="page" @endif
                   class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400
                          {{ $active
                              ? 'bg-blue-500 text-white shadow-lg shadow-blue-900/30'
                              : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $active ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                    </svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        {{-- Bagian bawah --}}
        <div class="space-y-1 border-t border-white/10 px-4 py-4">
            <a href="{{ url('/') }}"
               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400">
                <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418"/>
                </svg>
                Lihat situs publik
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium text-slate-300 transition hover:bg-red-500/10 hover:text-red-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400">
                    <svg class="h-5 w-5 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- ===================== KONTEN UTAMA ===================== --}}
    <div class="lg:pl-64">

        {{-- Topbar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/80 px-4 backdrop-blur sm:px-6 lg:px-8">

            {{-- Tombol sidebar (mobile) --}}
            <button type="button" @click="sidebarOpen = true"
                    class="rounded-xl border border-slate-200 bg-white p-2 text-slate-600 shadow-sm hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal lg:hidden"
                    aria-label="Buka sidebar">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>

            {{-- Judul halaman (hanya mobile/tablet; di desktop judulnya sudah ada di isi halaman) --}}
            <h1 class="min-w-0 truncate text-base font-bold text-slate-900 lg:hidden">@yield('title', 'Admin')</h1>

            {{-- Kanan: tanggal -> lonceng -> garis -> profil --}}
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <span class="hidden rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-royal md:inline-block">
                    {{ now()->translatedFormat('l, d F Y') }}
                </span>

                @include('partials.admin-notifications')

                <span class="hidden h-8 w-px bg-slate-200 sm:block" aria-hidden="true"></span>

                {{-- Profil + dropdown --}}
                <div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" class="relative">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
                            class="flex items-center gap-3 rounded-xl py-1 pl-1 pr-2 transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                        @if ($photoUrl)
                            <img src="{{ $photoUrl }}" alt="Foto {{ $displayName }}" class="h-9 w-9 rounded-full object-cover">
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-navy text-sm font-bold text-white">{{ $initials }}</span>
                        @endif
                        <span class="hidden text-left leading-tight md:block">
                            <span class="block max-w-[11rem] truncate text-sm font-bold text-slate-900">{{ $displayName }}</span>
                            <span class="block text-xs text-slate-500">{{ $user->role_label ?? 'Administrator' }}</span>
                        </span>
                    </button>

                    <div x-show="open" x-cloak x-transition.origin.top.right
                         class="absolute right-0 z-50 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl"
                         role="menu">

                        {{-- Kartu identitas --}}
                        <div class="rounded-xl bg-slate-50 px-4 py-3">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $displayName }}</p>
                            @if (!empty($user->email))
                                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                            @endif
                            @if (!empty($user->identity_display))
                                <p class="mt-1.5 text-xs font-semibold text-royal">NIP/NISN: {{ $user->identity_display }}</p>
                            @endif
                        </div>

                        <div class="mt-1 space-y-0.5">
                            <a href="{{ $profileUrl }}" role="menuitem"
                               class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                <svg class="h-[18px] w-[18px] text-slate-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                                Profil saya
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" role="menuitem"
                                        class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-700 hover:bg-red-50 hover:text-red-600">
                                    <svg class="h-[18px] w-[18px] text-slate-500" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/>
                                    </svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="px-4 py-6 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@stack('scripts')
</body>
</html>