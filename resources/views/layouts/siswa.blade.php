<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Anggota') &middot; E-Perpus SMAN 1 Panyipatan</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>
        [x-cloak]{display:none !important}
        .akun{position:relative}
        .akun-tombol{display:flex;align-items:center;gap:12px;padding:6px 10px 6px 6px;border-radius:9999px;cursor:pointer}
        .akun-tombol:hover{background:#f1f5f9}
        .akun-chevron{width:16px;height:16px;flex:none;color:#64748b;transition:transform .15s}
        .akun-chevron.terbuka{transform:rotate(180deg)}
        .akun-menu{position:absolute;right:0;top:calc(100% + 8px);z-index:50;width:288px;max-width:calc(100vw - 32px);overflow:hidden;background:#fff;border:1px solid #e2e8f0;border-radius:16px;box-shadow:0 10px 15px -3px rgba(15,23,42,.1),0 4px 6px -4px rgba(15,23,42,.1)}
        .akun-info{padding:14px 16px;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:12px;color:#64748b;overflow-wrap:anywhere}
        .akun-info b{display:block;font-size:14px;color:#0f172a}
        .akun-info span{display:block;margin-top:6px;font-weight:600;color:#2563eb}
        .akun-aksi{padding:8px}
        .akun-aksi hr{margin:4px 0;border:0;border-top:1px solid #f1f5f9}
        .akun-item{display:flex;align-items:center;gap:10px;width:100%;padding:10px 12px;border-radius:10px;font-size:13px;color:#334155;text-align:left;cursor:pointer}
        .akun-item:hover{background:#f1f5f9}
        .akun-item.keluar{color:#dc2626}
        .akun-item.keluar:hover{background:#fef2f2}
        .akun-item svg{width:17px;height:17px;flex:none}
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased"
      x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">
@php
    // Data berikut disediakan SiswaLayoutComposer; fallback agar layout tetap jalan bila composer belum terdaftar
    $me           = $me ?? auth()->user();
    $nama         = $displayName ?? ($me->display_name ?? $me->name);
    $avatarUrl    = $avatarUrl ?? ($me->photo ? asset('storage/' . $me->photo) : null);
    $notif        = $notif ?? ['items' => [], 'unread' => 0];
    $notifReadUrl = $notifReadUrl ?? (Route::has('siswa.notifications.readAll') ? route('siswa.notifications.readAll') : null);
    $kelasLabel   = $me->kelas_atau_mapel ? mb_strtoupper($me->kelas_atau_mapel) : 'Siswa';

    $menu = [
        ['route' => 'siswa.dashboard',  'match' => 'siswa.dashboard',   'label' => 'Portal Anggota',       'icon' => 'M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
        ['route' => 'siswa.katalog',    'match' => 'siswa.katalog*',    'label' => 'Katalog Buku',         'icon' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25'],
        ['route' => 'siswa.peminjaman', 'match' => 'siswa.peminjaman*', 'label' => 'Riwayat Peminjaman',  'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['route' => 'siswa.fines',      'match' => 'siswa.fines*',      'label' => 'Denda & Pembayaran',   'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z'],
    ];

    // Ikon & warna tiap jenis notifikasi
    $typeMeta = [
        'overdue'  => ['wrap' => 'bg-red-50 text-red-600',         'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z'],
        'due_soon' => ['wrap' => 'bg-amber-50 text-amber-600',     'icon' => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z'],
        'fine'     => ['wrap' => 'bg-rose-50 text-rose-600',       'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z'],
        'whatsapp' => ['wrap' => 'bg-emerald-50 text-emerald-600', 'icon' => 'M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z'],
    ];
@endphp

{{-- Overlay mobile --}}
<div x-show="sidebar" x-cloak x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-950/60 lg:hidden"></div>

{{-- ===================== SIDEBAR NAVY ===================== --}}
<aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-800/80 bg-[#0b1528] text-slate-200 transition-transform lg:translate-x-0"
       :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
    <div class="flex items-center gap-3 border-b border-slate-800/80 px-5 py-5">
        <div class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-blue-600 text-white shadow-sm">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
            </svg>
        </div>
        <div class="min-w-0">
            <p class="truncate text-base font-bold tracking-tight text-white">E-Perpus</p>
            <p class="truncate text-xs text-slate-400">SMAN 1 Panyipatan</p>
        </div>
    </div>

    <div class="px-4 pt-4">
        <div class="rounded-xl border border-slate-800 bg-slate-900/90 px-3.5 py-3">
            <p class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">Masuk Sebagai</p>
            <p class="mt-1 text-sm font-bold text-white">Siswa</p>
            <p class="truncate text-xs text-slate-400">{{ $kelasLabel }}</p>
        </div>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu siswa">
        @foreach ($menu as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif
               class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500
                      {{ $active ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800/80 hover:text-white' }}">
                <svg class="h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                </svg>
                <span class="truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="space-y-1 border-t border-slate-800/80 px-3 py-4">
        <a href="{{ url('/') }}" target="_blank" rel="noopener"
           class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium text-slate-300 transition hover:bg-slate-800/80 hover:text-white">
            <svg class="h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418"/>
            </svg>
            Lihat situs publik
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm font-medium text-rose-400 transition hover:bg-rose-500/10 hover:text-rose-300">
                <svg class="h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                </svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

{{-- ===================== KONTEN ===================== --}}
{{-- Jangan beri overflow-hidden pada pembungkus ini atau header: popover akan terpotong --}}
<div class="lg:pl-64">
    <header class="sticky top-0 z-20 flex items-center justify-between border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:px-8">
        <div class="flex items-center gap-3">
            <button type="button" @click="sidebar = true" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Buka menu">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>
            <span class="hidden rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-600 sm:inline-block">
                {{ now()->locale('id')->translatedFormat('l, d F Y') }}
            </span>
        </div>

        {{-- Notifikasi + akun: satu state "menu" supaya hanya satu popover terbuka --}}
        <div class="flex items-center gap-1 sm:gap-2"
             x-data="siswaTopbar({ unread: @js($notif['unread']), readUrl: @js($notifReadUrl) })"
             @click.outside="close()" @keydown.escape.window="close()">

            {{-- ---------- Lonceng notifikasi ---------- --}}
            <div class="relative">
                <button type="button" @click="toggle('bell')"
                    class="relative rounded-full p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    aria-label="Notifikasi" aria-haspopup="true" :aria-expanded="menu === 'bell'">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                    </svg>
                    <span x-show="unread > 0" x-cloak
                          class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold leading-none text-white ring-2 ring-white"
                          x-text="unread > 9 ? '9+' : unread"></span>
                </button>

                <div x-show="menu === 'bell'" x-cloak x-transition.origin.top.right
                     class="absolute right-0 top-full z-50 mt-2 w-[22rem] max-w-[calc(100vw-1.5rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                     role="menu" aria-label="Daftar notifikasi">

                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <p class="text-sm font-bold text-slate-900">Notifikasi</p>
                        @if ($notifReadUrl)
                            <button type="button" x-show="unread > 0" @click="markAll()" :disabled="marking"
                                class="text-xs font-semibold text-blue-600 hover:underline disabled:opacity-60">Tandai sudah dibaca</button>
                        @endif
                    </div>

                    <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto">
                        @forelse ($notif['items'] as $n)
                            @php
                                $tm  = $typeMeta[$n['type']] ?? $typeMeta['due_soon'];
                                $tag = $n['url'] ? 'a' : 'div';
                            @endphp
                            <{{ $tag }} @if ($n['url']) href="{{ $n['url'] }}" @click="close()" @endif
                                @unless ($n['read']) :class="allRead ? '' : 'bg-blue-50/60'" @endunless
                                class="flex gap-3 px-4 py-3 transition hover:bg-slate-50" role="menuitem">
                                <span class="mt-0.5 flex h-9 w-9 flex-none items-center justify-center rounded-full {{ $tm['wrap'] }}">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $tm['icon'] }}"/>
                                    </svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-start justify-between gap-2">
                                        <span class="text-sm font-semibold text-slate-900">{{ $n['title'] }}</span>
                                        @unless ($n['read'])
                                            <span x-show="!allRead" class="mt-1.5 h-2 w-2 flex-none rounded-full bg-blue-600" aria-label="Belum dibaca"></span>
                                        @endunless
                                    </span>
                                    <span class="mt-0.5 block text-xs leading-relaxed text-slate-600">{{ $n['body'] }}</span>
                                    @if ($n['meta'])
                                        <span class="mt-1 block text-[11px] text-slate-400">{{ $n['meta'] }}</span>
                                    @endif
                                </span>
                            </{{ $tag }}>
                        @empty
                            <div class="px-4 py-10 text-center">
                                <p class="text-sm font-semibold text-slate-700">Tidak ada notifikasi</p>
                                <p class="mt-1 text-xs text-slate-400">Pinjaman dan tagihanmu aman.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-xs font-semibold">
                        <a href="{{ route('siswa.peminjaman') }}" class="text-blue-600 hover:underline">Riwayat peminjaman</a>
                        <a href="{{ route('siswa.fines') }}" class="text-blue-600 hover:underline">Denda &amp; pembayaran</a>
                    </div>
                </div>
            </div>

            {{-- ---------- Akun: avatar di kiri, nama di atas, "Siswa" di bawah ---------- --}}
            <div class="akun">
                <button type="button" class="akun-tombol" @click="toggle('profile')"
                        :aria-expanded="menu === 'profile'" aria-haspopup="true" aria-label="Menu akun">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Foto {{ $nama }}" class="h-10 w-10 flex-none rounded-full border border-slate-200 object-cover">
                    @else
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-[#0b1528] text-sm font-bold text-white" aria-hidden="true">{{ $me->initials }}</span>
                    @endif

                    <span class="hidden text-left sm:block">
                        <span class="block max-w-[10rem] truncate text-sm font-semibold leading-tight text-slate-900">{{ $nama }}</span>
                        <span class="block text-xs text-slate-500">Siswa</span>
                    </span>

                    <svg class="akun-chevron hidden sm:block" :class="{ 'terbuka': menu === 'profile' }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                    </svg>
                </button>

                <div class="akun-menu" x-show="menu === 'profile'" x-cloak x-transition role="menu" aria-label="Menu profil">
                    <div class="akun-info">
                        <b>{{ $nama }}</b>
                        @if (filled($me->email)){{ $me->email }}@endif
                        <span>NISN: {{ $me->nisn ?: '-' }}</span>
                    </div>

                    <div class="akun-aksi">
                        <a href="{{ route('siswa.profile') }}" class="akun-item" role="menuitem" @click="close()">
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4.5 20a7.5 7.5 0 0115 0"/>
                            </svg>
                            Profil saya
                        </a>

                        <hr>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="akun-item keluar" role="menuitem">
                                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 9V5H5v14h10v-4m-5-3h11m-3-3l3 3-3 3"/>
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-8">
        @if (session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('info'))
            <div class="mb-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status">{{ session('info') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->unique() as $message)<li>{{ $message }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
    function siswaTopbar(cfg) {
        return {
            menu: null,                        // null | 'bell' | 'profile'
            unread: cfg.unread || 0,
            allRead: (cfg.unread || 0) === 0,
            marking: false,

            toggle(name) { this.menu = this.menu === name ? null : name; },
            close()      { this.menu = null; },

            // Tandai semua dibaca: simpan di server (session), lalu perbarui badge
            async markAll() {
                if (this.marking || !cfg.readUrl) return;
                this.marking = true;

                try {
                    const res = await fetch(cfg.readUrl, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (res.ok) {
                        this.unread = 0;
                        this.allRead = true;
                    }
                } finally {
                    this.marking = false;
                }
            },
        };
    }
</script>

@stack('scripts')
</body>
</html>