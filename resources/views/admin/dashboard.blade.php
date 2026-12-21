@extends('layouts.admin')

@section('title', 'Ringkasan Sistem')

@section('content')
@php
    // DATA DARI CONTROLLER (wajib dikirim):
    // $totalUsers, $adminCount, $petugasCount, $kepalaCount, $guruCount, $siswaCount,
    // $inactiveCount, $recentUsers (collection User dengan accessor role_label & identity_display)

    $stats = [
        [
            'label' => 'Total Pengguna',
            'value' => number_format($totalUsers, 0, ',', '.'),
            'notes' => [
                'Admin ' . $adminCount . ' · Petugas ' . $petugasCount . ' · Kepala ' . $kepalaCount,
                'Guru ' . $guruCount . ' · Siswa ' . $siswaCount,
            ],
            'warning' => $inactiveCount > 0 ? $inactiveCount . ' akun nonaktif' : null,
            'color' => 'bg-blue-50 text-royal',
            'icon'  => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0z',
        ],
        // DATA CONTOH: ganti dengan data dari controller/model.
        ['label' => 'Koleksi Buku',      'value' => '3.560',      'notes' => ['412 judul'],                    'warning' => null, 'color' => 'bg-indigo-50 text-indigo-600',
         'icon'  => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25'],
        ['label' => 'Peminjaman Aktif',  'value' => '187',        'notes' => ['12 jatuh tempo hari ini'],      'warning' => null, 'color' => 'bg-amber-50 text-amber-600',
         'icon'  => 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['label' => 'Denda Belum Lunas', 'value' => 'Rp 450.000', 'notes' => ['9 transaksi'],                 'warning' => null, 'color' => 'bg-rose-50 text-rose-600',
         'icon'  => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];

    $activities = [
        ['time' => '10:12', 'text' => 'Siswa 0051234567 meminjam "Laskar Pelangi"',         'tag' => 'Peminjaman', 'tagClass' => 'bg-blue-50 text-royal'],
        ['time' => '09:48', 'text' => 'Pembayaran denda Rp 5.000 berhasil via Midtrans',     'tag' => 'Pembayaran', 'tagClass' => 'bg-emerald-50 text-emerald-700'],
        ['time' => '09:30', 'text' => 'Pengingat jatuh tempo terkirim ke 12 nomor WhatsApp', 'tag' => 'WhatsApp',   'tagClass' => 'bg-green-50 text-green-700'],
        ['time' => '08:55', 'text' => 'Petugas menambahkan 15 eksemplar buku baru',          'tag' => 'Katalog',    'tagClass' => 'bg-indigo-50 text-indigo-600'],
        ['time' => '08:20', 'text' => 'Akun guru baru didaftarkan oleh Administrator',       'tag' => 'Pengguna',   'tagClass' => 'bg-slate-100 text-slate-600'],
    ];

    // Distribusi peran memakai data asli dari controller.
    $roles = [
        ['label' => 'Siswa',   'count' => $siswaCount,   'color' => 'bg-royal'],
        ['label' => 'Guru',    'count' => $guruCount,    'color' => 'bg-blue-400'],
        ['label' => 'Petugas', 'count' => $petugasCount, 'color' => 'bg-indigo-400'],
        ['label' => 'Kepala',  'count' => $kepalaCount,  'color' => 'bg-sky-300'],
        ['label' => 'Admin',   'count' => $adminCount,   'color' => 'bg-slate-400'],
    ];
    $roleTotal = array_sum(array_column($roles, 'count'));

    $services = [
        ['name' => 'Database MySQL',     'ok' => true],
        ['name' => 'Midtrans (Sandbox)', 'ok' => true],
        ['name' => 'WhatsApp API',       'ok' => true],
        ['name' => 'Penjadwal denda',    'ok' => true],
    ];
@endphp

{{-- Sambutan --}}
<div class="mb-6">
    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Selamat datang, {{ auth()->user()->name ?? 'Administrator' }}</h2>
    <p class="mt-1 text-sm text-slate-500">Pantau pengguna, koleksi, denda, dan notifikasi E-Perpus dalam satu tampilan.</p>
</div>

{{-- Kartu statistik --}}
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($stats as $s)
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">{{ $s['label'] }}</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $s['color'] }}">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $s['icon'] }}"/>
                    </svg>
                </span>
            </div>
            <p class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">{{ $s['value'] }}</p>
            <div class="mt-1 space-y-0.5">
                @foreach ($s['notes'] as $note)
                    <p class="text-xs text-slate-400">{{ $note }}</p>
                @endforeach
                @if ($s['warning'])
                    <p class="text-xs font-semibold text-red-600">{{ $s['warning'] }}</p>
                @endif
            </div>
        </div>
    @endforeach
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">

    <div class="space-y-6 xl:col-span-2">
        {{-- Aktivitas terbaru --}}
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="font-bold text-slate-900">Aktivitas Terbaru</h3>
                <span class="text-xs text-slate-400">Hari ini</span>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($activities as $a)
                    <li class="flex items-start gap-3 px-5 py-3.5">
                        <span class="mt-0.5 w-11 shrink-0 text-xs font-semibold text-slate-400">{{ $a['time'] }}</span>
                        <p class="flex-1 text-sm text-slate-700">{{ $a['text'] }}</p>
                        <span class="hidden shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold sm:inline-block {{ $a['tagClass'] }}">{{ $a['tag'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Pengguna terbaru --}}
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="font-bold text-slate-900">Pengguna Terbaru</h3>
                <span class="text-xs text-slate-400">{{ number_format($totalUsers, 0, ',', '.') }} total</span>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentUsers as $u)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <span class="truncate text-sm font-semibold text-slate-800">{{ $u->name }}</span>
                        <span class="shrink-0 text-sm text-slate-500">{{ $u->role_label }} · {{ $u->identity_display ?: '-' }}</span>
                    </li>
                @empty
                    <li class="px-5 py-3 text-sm text-slate-500">Belum ada pengguna.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="space-y-6">
        {{-- Distribusi peran --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-bold text-slate-900">Distribusi Pengguna</h3>
            <div class="mt-4 space-y-3">
                @foreach ($roles as $r)
                    @php $pct = $roleTotal ? round($r['count'] / $roleTotal * 100) : 0; @endphp
                    <div>
                        <div class="mb-1 flex justify-between text-xs">
                            <span class="font-medium text-slate-600">{{ $r['label'] }}</span>
                            <span class="text-slate-400">{{ number_format($r['count'], 0, ',', '.') }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $r['color'] }}" style="width: {{ max($pct, 2) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Status layanan --}}
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-bold text-slate-900">Status Layanan</h3>
            <ul class="mt-3 space-y-2.5">
                @foreach ($services as $svc)
                    <li class="flex items-center justify-between text-sm">
                        <span class="text-slate-600">{{ $svc['name'] }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold
                                     {{ $svc['ok'] ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $svc['ok'] ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
                            {{ $svc['ok'] ? 'Aktif' : 'Gangguan' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
@endsection
