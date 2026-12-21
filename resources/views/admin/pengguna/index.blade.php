@extends('layouts.admin')

@section('title', 'Kelola Pengguna')

@section('content')
@php
    // Ikon & gaya badge per peran (ikon sama dengan halaman login)
    $roleMeta = [
        'admin'   => ['icon' => 'M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6l8-3zM9.5 12l2 2 3.5-3.5',                                         'badge' => 'bg-navy/10 text-navy'],
        'petugas' => ['icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 5h16M10 10v10',                                'badge' => 'bg-indigo-50 text-indigo-600'],
        'kepala'  => ['icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm4 11v-3m4 3V8m4 8v-5',                          'badge' => 'bg-sky-50 text-sky-700'],
        'guru'    => ['icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0',                                                                 'badge' => 'bg-blue-50 text-royal'],
        'siswa'   => ['icon' => 'M12 4L2 9l10 5 10-5-10-5zM6 11.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5',                                              'badge' => 'bg-slate-100 text-slate-600'],
    ];

    // Ada filter role/pencarian aktif? (dikirim controller; fallback dihitung di sini)
    $hasFilter = $hasFilter ?? ($role || $search !== '');
@endphp

<div x-data="userPage({
        storeUrl:   @js(route('admin.users.store')),
        showUrl:    @js(route('admin.users.show', ['user' => '__ID__'])),
        updateUrl:  @js(route('admin.users.update', ['user' => '__ID__'])),
        destroyUrl: @js(route('admin.users.destroy', ['user' => '__ID__'])),
        resetUrl:   @js(route('admin.users.reset-password', ['user' => '__ID__'])),
        defaultPassword: @js(\App\Models\User::DEFAULT_PASSWORD),
        old:        @js(old('_mode') ? collect(old())->except(['password', '_token', '_method'])->all() : null),
    })"
    @keydown.escape.window="modal = false; deleteOpen = false; resetOpen = false; detailOpen = false"
    x-cloak>

    {{-- ===================== HEADER ===================== --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-royal">Administrator</p>
            <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Kelola pengguna</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ number_format($totalAll, 0, ',', '.') }} akun terdaftar
                @if ($hasFilter)
                    &middot; {{ number_format($users->total(), 0, ',', '.') }} cocok dengan filter
                @endif
            </p>
        </div>

        <button type="button" @click="openCreate()"
            class="inline-flex items-center gap-2 rounded-xl bg-navy px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Tambah pengguna
        </button>
    </div>

    {{-- Pesan sukses (berisi ID login & password default saat tambah / reset) --}}
    @if (session('status'))
        <div class="mt-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <svg class="mt-0.5 h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="break-words">{{ session('status') }}</p>
        </div>
    @endif

    {{-- Pesan error --}}
    @if (session('error'))
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>
    @endif
    <div x-show="pageError" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" x-text="pageError"></div>

    {{-- ===================== KARTU RINGKASAN (klik = filter) ===================== --}}
    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
        @foreach (\App\Models\User::ROLE_LABELS as $key => $label)
            @php
                $isActive = $role === $key;
                // Klik kartu aktif = hapus filter
                $href = route('admin.users', array_filter([
                    'role' => $isActive ? null : $key,
                    'q'    => $search ?: null,
                ]));
            @endphp
            <a href="{{ $href }}"
               @if ($isActive) aria-current="true" @endif
               class="rounded-xl border bg-white p-4 shadow-sm transition hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-royal
                      {{ $isActive ? 'border-royal ring-1 ring-royal/30' : 'border-slate-200 hover:border-slate-300' }}">
                <div class="flex items-center gap-2 text-sm font-medium text-slate-600">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $isActive ? 'bg-royal text-white' : 'bg-slate-100 text-slate-500' }}">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $roleMeta[$key]['icon'] }}"/>
                        </svg>
                    </span>
                    {{ $label }}
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ $counts[$key] ?? 0 }}</p>
                <p class="text-xs text-slate-400">akun</p>
            </a>
        @endforeach
    </div>

    {{-- ===================== TABEL ===================== --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm">

        <form method="GET" action="{{ route('admin.users') }}" class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row">
            <div class="relative flex-1">
                <svg class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/>
                </svg>
                <input id="user-search" type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="Cari nama, NISN/NIP, atau unit..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-12 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-royal focus:bg-white focus:ring-2 focus:ring-royal/20">
            </div>
            <select name="role" onchange="this.form.submit()"
                class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-royal focus:ring-2 focus:ring-royal/20">
                <option value="">Semua role</option>
                @foreach (\App\Models\User::ROLE_LABELS as $key => $label)
                    <option value="{{ $key }}" @selected($role === $key)>{{ $label }}</option>
                @endforeach
            </select>

            {{-- Reset cepat: tampil hanya jika ada filter aktif --}}
            @if ($hasFilter)
                <a href="{{ route('admin.users') }}" title="Hapus semua filter dan tampilkan semua akun"
                   class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset
                </a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <thead class="border-y border-slate-100 bg-slate-50 text-xs font-bold text-slate-700">
                    <tr>
                        <th class="w-16 px-5 py-3">No</th>
                        <th class="px-3 py-3">Nama Lengkap</th>
                        <th class="px-3 py-3">NIP / NISN</th>
                        <th class="px-3 py-3">Peran (Role)</th>
                        <th class="px-3 py-3">No. WA</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="w-48 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        @php
                            $isSelf = $u->is(auth()->user());
                            $dn     = $u->display_name;
                        @endphp
                        <tr class="transition hover:bg-slate-50/70">
                            {{-- NO (berlanjut antar halaman) --}}
                            <td class="px-5 py-3.5 text-slate-500">{{ $users->firstItem() + $loop->index }}</td>

                            {{-- NAMA LENGKAP + KELAS / MAPEL --}}
                            <td class="px-3 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $dn }}</p>
                                <p class="text-xs text-slate-500">{{ $u->kelas_atau_mapel ?: '-' }}</p>
                            </td>

                            {{-- NIP / NISN --}}
                            <td class="px-3 py-3.5 text-slate-700">{{ $u->identity_display ?: '-' }}</td>

                            {{-- PERAN --}}
                            <td class="px-3 py-3.5">
                                <span class="inline-block rounded-md px-2.5 py-1 text-xs font-semibold {{ $roleMeta[$u->role]['badge'] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $u->role_label }}
                                </span>
                            </td>

                            {{-- NO. WA --}}
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ $u->no_wa_formatted ?: '-' }}</td>

                            {{-- STATUS --}}
                            <td class="px-3 py-3.5">
                                @if ($u->is_active)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>Nonaktif
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    {{-- Detail --}}
                                    <button type="button" @click="openDetail({{ $u->id }})"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal"
                                        aria-label="Detail {{ $dn }}" title="Detail">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </button>

                                    {{-- Edit --}}
                                    <button type="button" @click="openEdit({{ $u->id }})"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal"
                                        aria-label="Edit {{ $dn }}" title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                                        </svg>
                                    </button>

                                    @unless ($isSelf)
                                        {{-- Reset password ke default --}}
                                        <button type="button" @click="confirmReset({{ Js::from(['id' => $u->id, 'name' => $dn]) }})"
                                            class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-amber-300 hover:text-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                                            aria-label="Reset password {{ $dn }}" title="Reset Password">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z"/>
                                            </svg>
                                        </button>
                                    @endunless

                                    @if ($isSelf)
                                        <span class="cursor-not-allowed rounded-lg border border-slate-100 p-2 text-slate-300"
                                              title="Tidak bisa menghapus akun yang sedang Anda pakai" aria-disabled="true">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                            </svg>
                                        </span>
                                    @else
                                        <button type="button" @click="confirmDelete({{ Js::from(['id' => $u->id, 'name' => $dn]) }})"
                                            class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-red-300 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                            aria-label="Hapus {{ $dn }}" title="Hapus">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-14 text-center text-sm text-slate-500">
                                Tidak ada pengguna yang cocok dengan pencarian atau filter ini.
                                @if ($hasFilter)
                                    <a href="{{ route('admin.users') }}" class="font-semibold text-royal hover:underline">Reset filter</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-500 sm:flex-row">
            <p>
                @if ($users->total() > 0)
                    Menampilkan {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} dari {{ $users->total() }} akun
                @else
                    Menampilkan 0 akun
                @endif
            </p>
            {{ $users->withQueryString()->links() }}
        </div>
    </section>

    {{-- ===================== MODAL DETAIL ===================== --}}
    <div x-show="detailOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="detail-title" @click.self="detailOpen = false">

        <div x-show="detailOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="detail-title" class="text-lg font-bold text-slate-900">Detail pengguna</h3>
                <button type="button" @click="detailOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-6 py-4">
                <p x-show="detailLoading" class="py-8 text-center text-sm text-slate-500">Memuat data terbaru...</p>
                <p x-show="detailError" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" x-text="detailError"></p>

                <template x-if="detail">
                    <dl class="divide-y divide-slate-100">
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-sm text-slate-500">Peran</dt>
                            <dd class="text-sm font-semibold text-slate-900" x-text="detail.role_label"></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-sm text-slate-500">Nama lengkap</dt>
                            <dd class="text-right text-sm font-semibold text-slate-900" x-text="detail.display_name || detail.name"></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-sm text-slate-500" x-text="detail.identity_label"></dt>
                            <dd class="text-right text-sm font-semibold text-slate-900" x-text="detail.identity_value || '-'"></dd>
                        </div>

                        {{-- NIP opsional untuk admin/petugas/kepala --}}
                        <template x-if="detail.is_staff && detail.nip">
                            <div class="flex items-center justify-between gap-4 py-3">
                                <dt class="text-sm text-slate-500">NIP</dt>
                                <dd class="text-right text-sm font-semibold text-slate-900" x-text="detail.nip_display"></dd>
                            </div>
                        </template>

                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-sm text-slate-500" x-text="detail.unit_label"></dt>
                            <dd class="text-right text-sm font-semibold text-slate-900" x-text="detail.kelas_atau_mapel || '-'"></dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 py-3">
                            <dt class="text-sm text-slate-500">No. WhatsApp</dt>
                            <dd class="text-right text-sm font-semibold text-slate-900" x-text="detail.no_wa_formatted || '-'"></dd>
                        </div>

                        {{-- Email & status: hanya admin/petugas/kepala --}}
                        <template x-if="detail.is_staff">
                            <div class="flex items-center justify-between gap-4 py-3">
                                <dt class="text-sm text-slate-500">Email</dt>
                                <dd class="break-all text-right text-sm font-semibold text-slate-900" x-text="detail.email || '-'"></dd>
                            </div>
                        </template>
                        <template x-if="detail.is_staff">
                            <div class="flex items-center justify-between gap-4 py-3">
                                <dt class="text-sm text-slate-500">Status</dt>
                                <dd class="text-sm font-semibold"
                                    :class="detail.is_active ? 'text-emerald-700' : 'text-red-600'"
                                    x-text="detail.status_label"></dd>
                            </div>
                        </template>
                    </dl>
                </template>
            </div>

            <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                <button type="button" @click="detailOpen = false"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup</button>
                <button type="button" x-show="detail" @click="detailOpen = false; openEdit(detail.id)"
                    class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">Edit</button>
            </div>
        </div>
    </div>

    {{-- ===================== MODAL TAMBAH / EDIT ===================== --}}
    <div x-show="modal" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="user-modal-title" @click.self="modal = false">

        <div x-show="modal" x-transition class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="user-modal-title" class="text-lg font-bold text-slate-900" x-text="mode === 'edit' ? 'Edit pengguna' : 'Tambah pengguna'"></h3>
                <button type="button" @click="modal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" :action="action" class="space-y-4 px-6 py-5" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_id" :value="editId">

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <p class="font-semibold">Data belum bisa disimpan</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->unique() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Role --}}
                <div>
                    <label for="f-role" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Role</label>
                    <select id="f-role" name="role" x-model="form.role" :disabled="form.is_self"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20 disabled:bg-slate-50 disabled:text-slate-500">
                        @foreach (\App\Models\User::ROLE_LABELS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p x-show="form.is_self" class="mt-1 text-xs text-slate-400">Peran akun yang sedang dipakai tidak bisa diubah.</p>
                </div>

                {{-- Nama --}}
                <div>
                    <label for="f-name" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Nama lengkap</label>
                    <input id="f-name" name="name" type="text" x-model="form.name" required
                        class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                </div>

                {{-- Identitas: field aktif mengikuti role --}}
                <template x-if="form.role === 'siswa'">
                    <div>
                        <label for="f-nisn" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">NISN</label>
                        <input id="f-nisn" name="nisn" type="text" inputmode="numeric" maxlength="12" x-model="form.nisn" placeholder="10 digit"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>
                </template>

                <template x-if="form.role === 'guru'">
                    <div>
                        <label for="f-nip-guru" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">NIP</label>
                        <input id="f-nip-guru" name="nip" type="text" inputmode="numeric" x-model="form.nip" placeholder="Contoh: 198501012010011001"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        <p class="mt-1 text-xs text-slate-400">Spasi boleh, otomatis dihapus saat disimpan.</p>
                    </div>
                </template>

                <template x-if="isStaff">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f-username" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Username</label>
                            <input id="f-username" name="username" type="text" x-model="form.username" autocomplete="off"
                                class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        </div>
                        <div>
                            <label for="f-nip-staff" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">NIP <span class="font-normal normal-case text-slate-400">(opsional)</span></label>
                            <input id="f-nip-staff" name="nip" type="text" inputmode="numeric" x-model="form.nip"
                                class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        </div>
                    </div>
                </template>

                {{-- Kelas / mapel / jabatan --}}
                <div>
                    <label for="f-unit" class="block text-xs font-semibold uppercase tracking-wider text-slate-500" x-text="unitLabel"></label>
                    <input id="f-unit" name="kelas_atau_mapel" type="text" x-model="form.kelas_atau_mapel" :placeholder="unitPlaceholder"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                </div>

                {{-- No. WhatsApp (semua peran) + Email (hanya admin/petugas/kepala) --}}
                <div class="grid gap-4" :class="isStaff ? 'sm:grid-cols-2' : ''">
                    <div>
                        <label for="f-wa" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">No. WhatsApp</label>
                        <input id="f-wa" name="no_wa" type="text" inputmode="tel" x-model="form.no_wa" placeholder="081234567890"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <template x-if="isStaff">
                        <div>
                            <label for="f-email" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Email</label>
                            <input id="f-email" name="email" type="email" x-model="form.email" autocomplete="off"
                                class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        </div>
                    </template>
                </div>

                {{-- Password & status: hanya admin/petugas/kepala --}}
                <template x-if="isStaff">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f-pass" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Password</label>
                            <div class="relative mt-1.5">
                                <input id="f-pass" name="password" :type="showPass ? 'text' : 'password'" autocomplete="new-password"
                                    :placeholder="mode === 'edit' ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"
                                    class="w-full rounded-xl border border-slate-200 py-3 pl-4 pr-16 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                                <button type="button" @click="showPass = !showPass"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-royal hover:underline"
                                    x-text="showPass ? 'Sembunyi' : 'Lihat'"></button>
                            </div>
                        </div>
                        <div>
                            <label for="f-status" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Status</label>
                            <select id="f-status" name="is_active" x-model="form.is_active" :disabled="form.is_self"
                                class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20 disabled:bg-slate-50 disabled:text-slate-500">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </template>

                {{-- Keterangan untuk siswa / guru --}}
                <p x-show="!isStaff && mode === 'create'" class="rounded-xl bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-800">
                    Akun langsung aktif. Login memakai
                    <span class="font-semibold" x-text="form.role === 'siswa' ? 'NISN' : 'NIP'"></span>
                    dengan password awal
                    <span class="font-semibold" x-text="cfg.defaultPassword"></span>.
                </p>
                <p x-show="!isStaff && mode === 'edit'" class="rounded-xl bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-800">
                    Status tetap aktif dan password tidak diubah dari form ini. Gunakan tombol kunci di tabel untuk mengembalikannya ke
                    <span class="font-semibold" x-text="cfg.defaultPassword"></span>.
                </p>

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="modal = false"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2"
                        x-text="mode === 'edit' ? 'Simpan perubahan' : 'Simpan pengguna'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL RESET PASSWORD ===================== --}}
    <div x-show="resetOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-sm"
        role="alertdialog" aria-modal="true" aria-labelledby="reset-title" @click.self="resetOpen = false">
        <div x-show="resetOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 id="reset-title" class="text-lg font-bold text-slate-900">Reset password?</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Password akun <span class="font-semibold text-slate-900" x-text="resetUser?.name"></span>
                akan dikembalikan ke
                <span class="font-semibold text-slate-900" x-text="cfg.defaultPassword"></span>
                dan akunnya diaktifkan kembali.
            </p>
            <form method="POST" :action="resetAction" class="mt-6 flex justify-end gap-3">
                @csrf
                <button type="button" @click="resetOpen = false"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                <button type="submit"
                    class="rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-amber-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-offset-2">Ya, reset</button>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL HAPUS ===================== --}}
    <div x-show="deleteOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-sm"
        role="alertdialog" aria-modal="true" aria-labelledby="delete-title" @click.self="deleteOpen = false">
        <div x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 id="delete-title" class="text-lg font-bold text-slate-900">Hapus pengguna?</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Akun <span class="font-semibold text-slate-900" x-text="deleteUser?.name"></span> akan dihapus permanen dan tidak bisa dikembalikan.
            </p>
            <form method="POST" :action="deleteAction" class="mt-6 flex justify-end gap-3">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteOpen = false"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                <button type="submit"
                    class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2">Ya, hapus</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function userPage(cfg) {
        const blank = () => ({
            role: 'siswa', name: '', nisn: '', nip: '', username: '',
            kelas_atau_mapel: '', no_wa: '', email: '', is_active: '1', is_self: false,
        });

        return {
            cfg,
            modal: false,
            mode: 'create',
            editId: null,
            showPass: false,
            form: blank(),
            pageError: '',

            deleteOpen: false,
            deleteUser: null,
            resetOpen: false,
            resetUser: null,

            detailOpen: false,
            detail: null,
            detailLoading: false,
            detailError: '',

            // Buka kembali modal beserta isian lama jika validasi server gagal
            init() {
                if (cfg.old) {
                    this.mode   = cfg.old._mode === 'edit' ? 'edit' : 'create';
                    this.editId = cfg.old._id || null;
                    this.form   = { ...blank(), ...cfg.old };
                    this.modal  = true;
                }
            },

            get action()       { return this.mode === 'edit' ? cfg.updateUrl.replace('__ID__', this.editId) : cfg.storeUrl; },
            get deleteAction() { return cfg.destroyUrl.replace('__ID__', this.deleteUser ? this.deleteUser.id : ''); },
            get resetAction()  { return cfg.resetUrl.replace('__ID__', this.resetUser ? this.resetUser.id : ''); },

            // Admin/petugas/kepala: punya email, password, dan status. Siswa/guru: tidak.
            get isStaff()      { return ['admin', 'petugas', 'kepala'].includes(this.form.role); },

            get unitLabel()    { return this.form.role === 'siswa' ? 'Kelas' : (this.form.role === 'guru' ? 'Mata pelajaran' : 'Jabatan / unit'); },
            get unitPlaceholder() {
                return this.form.role === 'siswa' ? 'Contoh: XI IPA 2'
                     : (this.form.role === 'guru' ? 'Contoh: Guru Matematika' : 'Contoh: Petugas Sirkulasi');
            },

            // Ambil data terbaru satu pengguna dari server
            async fetchUser(id) {
                const res = await fetch(cfg.showUrl.replace('__ID__', id), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (res.status === 404) {
                    throw new Error('Data pengguna tidak ditemukan (mungkin sudah dihapus). Muat ulang halaman.');
                }
                if (res.status === 401 || res.status === 419) {
                    throw new Error('Sesi berakhir. Muat ulang halaman dan login kembali.');
                }
                if (!res.ok) {
                    throw new Error('Gagal memuat data pengguna (kode ' + res.status + ').');
                }

                return res.json();
            },

            async openDetail(id) {
                this.pageError = '';
                this.detail = null;
                this.detailError = '';
                this.detailLoading = true;
                this.detailOpen = true;

                try {
                    this.detail = await this.fetchUser(id);
                } catch (e) {
                    this.detailError = e.message;
                } finally {
                    this.detailLoading = false;
                }
            },

            openCreate() {
                this.pageError = '';
                this.mode = 'create'; this.editId = null; this.form = blank();
                this.showPass = false; this.modal = true;
            },

            // Modal Edit diisi dari data terbaru di database (nama asli, bukan nama yang dirapikan)
            async openEdit(id) {
                this.pageError = '';

                try {
                    const u = await this.fetchUser(id);

                    this.mode   = 'edit';
                    this.editId = u.id;
                    this.form   = {
                        ...blank(),
                        role: u.role,
                        name: u.name || '',
                        nisn: u.nisn || '',
                        nip: u.nip || '',
                        username: u.username || '',
                        kelas_atau_mapel: u.kelas_atau_mapel || '',
                        no_wa: u.no_wa || '',
                        email: u.email || '',                      // hanya ada untuk admin/petugas/kepala
                        is_active: u.is_active === false ? '0' : '1',
                        is_self: !!u.is_self,
                    };
                    this.showPass = false;
                    this.modal = true;
                } catch (e) {
                    this.pageError = e.message;
                }
            },

            confirmDelete(u) { this.deleteUser = u; this.deleteOpen = true; },
            confirmReset(u)  { this.resetUser = u; this.resetOpen = true; },
        };
    }

    // Saat kolom pencarian dikosongkan, kembali ke daftar penuh (filter role tetap dipertahankan).
    (function () {
        var input = document.getElementById('user-search');
        if (!input) return;

        var timer;
        function resetIfEmpty() {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (input.value.trim() !== '') return;

                var url = new URL(window.location.href);
                if (!url.searchParams.has('q')) return; // sudah tanpa filter pencarian

                url.searchParams.delete('q');
                url.searchParams.delete('page');
                window.location.href = url.toString();
            }, 250);
        }

        input.addEventListener('input', resetIfEmpty);
        input.addEventListener('search', resetIfEmpty); // tombol "x" bawaan input type=search
    })();
</script>
@endpush