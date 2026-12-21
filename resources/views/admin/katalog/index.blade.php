@extends('layouts.admin')

@section('title', 'Katalog & Koleksi')

@section('content')
@php
    // Satu tempat untuk gaya tiap status stok (dipakai di badge, bar, dan modal detail)
    $statusMeta = [
        'tersedia' => ['label' => 'Tersedia',     'pill' => 'bg-emerald-50 text-emerald-700', 'dot' => 'bg-emerald-500', 'hint' => 'Stok aman'],
        'menipis'  => ['label' => 'Stok Menipis', 'pill' => 'bg-amber-50 text-amber-700',     'dot' => 'bg-amber-500',   'hint' => 'Sisa 20% atau kurang dari total'],
        'habis'    => ['label' => 'Stok Habis',   'pill' => 'bg-red-50 text-red-600',         'dot' => 'bg-red-500',     'hint' => 'Semua eksemplar sedang dipinjam'],
    ];
@endphp

<div x-data="catalogPage({
        storeUrl:   @js(route('admin.catalog.store')),
        showUrl:    @js(route('admin.catalog.show', ['buku' => '__ID__'])),
        updateUrl:  @js(route('admin.catalog.update', ['buku' => '__ID__'])),
        destroyUrl: @js(route('admin.catalog.destroy', ['buku' => '__ID__'])),
        statusMeta: @js($statusMeta),
        old:        @js(old('_mode') ? collect(old())->except(['_token', '_method', 'sampul'])->all() : null),
        openKategori: @js($errors->hasBag('kategori') || session('open_kategori')),
        openImport:   @js($errors->hasBag('import')),
    })"
    @keydown.escape.window="modal = false; deleteOpen = false; catOpen = false; detailOpen = false; importOpen = false"
    x-cloak>

    {{-- ===================== HEADER ===================== --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-royal">
                {{ auth()->user()->role === 'petugas' ? 'Petugas perpustakaan' : 'Administrator' }}
            </p>
            <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Manajemen katalog &amp; koleksi</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ number_format($stats['judul'], 0, ',', '.') }} judul &middot;
                {{ number_format($stats['total'], 0, ',', '.') }} eksemplar &middot;
                {{ number_format($stats['tersedia'], 0, ',', '.') }} tersedia
                @if ($stats['habis'] > 0)
                    &middot; <a href="{{ route('admin.catalog', ['status' => 'habis']) }}" class="font-semibold text-red-600 hover:underline">{{ $stats['habis'] }} judul stok habis</a>
                @endif
                @if ($stats['menipis'] > 0)
                    &middot; <a href="{{ route('admin.catalog', ['status' => 'menipis']) }}" class="font-semibold text-amber-600 hover:underline">{{ $stats['menipis'] }} menipis</a>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <button type="button" @click="catOpen = true"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                Kelola kategori
            </button>

            <a href="{{ route('admin.katalog.template') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                <svg class="h-5 w-5 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                </svg>
                <span class="hidden sm:inline">Unduh template</span><span class="sm:hidden">Template</span>
            </a>

            <button type="button" @click="importOpen = true"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">
                <svg class="h-5 w-5 text-slate-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/>
                </svg>
                Import buku
            </button>

            <button type="button" @click="openCreate()"
                class="inline-flex items-center gap-2 rounded-xl bg-navy px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                Tambah buku
            </button>
        </div>
    </div>

    {{-- Pesan --}}
    @if (session('status'))
        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>
    @endif

    {{-- Hasil import --}}
    @if (session('import_result'))
        @php $r = session('import_result'); @endphp
        <div x-data="{ show: true }" x-show="show"
             class="mt-5 rounded-xl border bg-white p-5 shadow-sm {{ $r['gagal'] > 0 ? 'border-amber-200' : 'border-emerald-200' }}" role="status">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900">Hasil import</h3>
                    <p class="mt-0.5 break-all text-xs text-slate-500">{{ $r['file'] }}</p>
                </div>
                <button type="button" @click="show = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-lg bg-emerald-50 px-4 py-3"><dt class="text-xs text-emerald-700">Berhasil ditambah</dt><dd class="text-2xl font-extrabold text-emerald-800">{{ $r['berhasil'] }}</dd></div>
                <div class="rounded-lg bg-blue-50 px-4 py-3"><dt class="text-xs text-blue-700">Diperbarui</dt><dd class="text-2xl font-extrabold text-blue-800">{{ $r['diperbarui'] }}</dd></div>
                <div class="rounded-lg bg-slate-100 px-4 py-3"><dt class="text-xs text-slate-600">Dilewati</dt><dd class="text-2xl font-extrabold text-slate-800">{{ $r['dilewati'] }}</dd></div>
                <div class="rounded-lg {{ $r['gagal'] > 0 ? 'bg-red-50' : 'bg-slate-100' }} px-4 py-3"><dt class="text-xs {{ $r['gagal'] > 0 ? 'text-red-700' : 'text-slate-600' }}">Gagal</dt><dd class="text-2xl font-extrabold {{ $r['gagal'] > 0 ? 'text-red-800' : 'text-slate-800' }}">{{ $r['gagal'] }}</dd></div>
            </dl>

            @if (! empty($r['errors']))
                <div class="mt-4">
                    <p class="text-sm font-semibold text-slate-700">Baris yang bermasalah:</p>
                    <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-sm text-red-700">
                        @foreach ($r['errors'] as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    @if (($r['errors_more'] ?? 0) > 0)
                        <p class="mt-1 text-xs text-slate-500">dan {{ $r['errors_more'] }} baris lainnya.</p>
                    @endif
                </div>
            @endif
        </div>
    @endif

    {{-- ===================== TABEL ===================== --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm">

        <form id="book-filter-form" method="GET" action="{{ route('admin.catalog') }}"
              class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row">
            <div class="relative flex-1">
                <svg class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/>
                </svg>
                <input id="book-search" type="search" name="q" value="{{ $search }}" autocomplete="off"
                    placeholder="Cari judul, penulis, ISBN, atau rak..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-12 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-royal focus:bg-white focus:ring-2 focus:ring-royal/20">
            </div>

            <select name="kategori"
                class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-royal focus:ring-2 focus:ring-royal/20">
                <option value="">Semua kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id }}" @selected($kategoriId === $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>

            <select name="status"
                class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-royal focus:ring-2 focus:ring-royal/20">
                <option value="">Semua status</option>
                @foreach ($statusMeta as $key => $meta)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $meta['label'] }}</option>
                @endforeach
            </select>

            @if ($hasFilter)
                <a href="{{ route('admin.catalog') }}" title="Hapus semua filter"
                   class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal">
                    Reset
                </a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[60rem] text-left text-sm">
                <thead class="border-y border-slate-100 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Buku</th>
                        <th class="px-3 py-3">Kategori</th>
                        <th class="px-3 py-3">ISBN</th>
                        <th class="px-3 py-3">Rak</th>
                        <th class="px-3 py-3">Stok</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="w-40 px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($buku as $b)
                        @php
                            $sm      = $statusMeta[$b->status_stok];
                            $persen  = $b->jumlah_total > 0 ? round($b->jumlah_tersedia / $b->jumlah_total * 100) : 0;
                            $payload = [
                                'id'            => $b->id,
                                'judul'         => $b->judul,
                                'penulis'       => $b->penulis,
                                'penerbit'      => $b->penerbit,
                                'tahun_terbit'  => $b->tahun_terbit,
                                'isbn'          => $b->isbn,
                                'kategori_id'   => $b->kategori_id ? (string) $b->kategori_id : '',
                                'kategori_nama' => $b->kategori?->nama,
                                'rak'           => $b->rak,
                                'jumlah_total'  => $b->jumlah_total,
                                'tersedia'      => $b->jumlah_tersedia,
                                'dipinjam'      => $b->dipinjam,
                                'deskripsi'     => $b->deskripsi,
                                'sampul_url'    => $b->sampul_url,
                                'status_label'  => $sm['label'],
                                'status_pill'   => $sm['pill'],
                                'status_hint'   => $sm['hint'],
                                'hapus_sampul'  => false,
                            ];
                        @endphp
                        <tr class="transition hover:bg-slate-50/70">

                            {{-- BUKU: sampul (atau inisial) + judul (klik = detail) + penulis - tahun --}}
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($b->sampul_url)
                                        <img src="{{ $b->sampul_url }}" alt="Sampul {{ $b->judul }}" loading="lazy" class="h-14 w-10 flex-none rounded-md border border-slate-200 object-cover">
                                    @else
                                        <span class="flex h-14 w-10 flex-none items-center justify-center rounded-md bg-navy/10 text-sm font-bold text-navy">
                                            {{ mb_strtoupper(mb_substr($b->judul, 0, 1)) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <button type="button" @click="openDetail({{ Js::from($payload) }})"
                                            class="block max-w-xs truncate text-left font-semibold text-slate-900 hover:text-royal hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-royal"
                                            title="Lihat detail">{{ $b->judul }}</button>
                                        <p class="truncate text-xs text-slate-500">
                                            {{ $b->penulis }}@if ($b->tahun_terbit) &middot; {{ $b->tahun_terbit }}@endif
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="px-3 py-3.5 text-slate-700">{{ $b->kategori?->nama ?? '-' }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ $b->isbn ?: '-' }}</td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ $b->rak ?: '-' }}</td>

                            {{-- STOK: tersedia / total + bar mini --}}
                            <td class="px-3 py-3.5" title="{{ $b->jumlah_tersedia }} tersedia dari {{ $b->jumlah_total }} eksemplar ({{ $b->dipinjam }} dipinjam)">
                                <p class="whitespace-nowrap">
                                    <span class="font-bold text-slate-900">{{ $b->jumlah_tersedia }}</span>
                                    <span class="text-slate-400">/ {{ $b->jumlah_total }}</span>
                                </p>
                                <div class="mt-1 h-1 w-16 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full {{ $sm['dot'] }}" style="width: {{ $persen }}%"></div>
                                </div>
                            </td>

                            {{-- STATUS --}}
                            <td class="px-3 py-3.5">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $sm['pill'] }}" title="{{ $sm['hint'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $sm['dot'] }}"></span>{{ $sm['label'] }}
                                </span>
                            </td>

                            {{-- AKSI --}}
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-2">
                                    {{-- Detail --}}
                                    <button type="button" @click="openDetail({{ Js::from($payload) }})"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal"
                                        aria-label="Detail {{ $b->judul }}" title="Detail">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </button>

                                    {{-- Edit --}}
                                    <button type="button" @click="openEdit({{ Js::from($payload) }})"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal"
                                        aria-label="Edit {{ $b->judul }}" title="Edit">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                                        </svg>
                                    </button>

                                    {{-- Hapus --}}
                                    <button type="button" @click="confirmDelete({{ Js::from(['id' => $b->id, 'judul' => $b->judul, 'dipinjam' => $b->dipinjam]) }})"
                                        class="rounded-lg border border-slate-200 p-2 text-slate-500 transition hover:border-red-300 hover:text-red-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                        aria-label="Hapus {{ $b->judul }}" title="Hapus">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-14 text-center text-sm text-slate-500">
                                @if ($hasFilter)
                                    Tidak ada buku yang cocok dengan pencarian atau filter ini.
                                    <a href="{{ route('admin.catalog') }}" class="font-semibold text-royal hover:underline">Reset filter</a>
                                @else
                                    Belum ada buku. Klik <span class="font-semibold">Tambah buku</span> atau <span class="font-semibold">Import buku</span> untuk mulai mengisi koleksi.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer: ringkasan + reset + pagination --}}
        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-500 sm:flex-row">
            <div class="flex flex-wrap items-center justify-center gap-3">
                <p>
                    @if ($buku->total() > 0)
                        Menampilkan {{ $buku->firstItem() }}&ndash;{{ $buku->lastItem() }} dari {{ $buku->total() }} buku
                    @else
                        Menampilkan 0 buku
                    @endif
                </p>
                @if ($hasFilter)
                    <a href="{{ route('admin.catalog') }}"
                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal">
                        Reset
                    </a>
                @endif
            </div>
            {{ $buku->withQueryString()->links() }}
        </div>
    </section>

    {{-- ===================== MODAL IMPORT BUKU ===================== --}}
    <div x-show="importOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="import-title" @click.self="importOpen = false">

        <div x-show="importOpen" x-transition class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="import-title" class="text-lg font-bold text-slate-900">Import buku dari Excel/CSV</h3>
                <button type="button" @click="importOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.katalog.import') }}" enctype="multipart/form-data"
                  @submit="importLoading = true" class="space-y-4 px-6 py-5">
                @csrf

                @php $importErrors = $errors->getBag('import'); @endphp
                @if ($importErrors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        @foreach ($importErrors->all() as $message)
                            <p>{{ $message }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="rounded-xl bg-blue-50 px-4 py-3 text-xs leading-relaxed text-blue-800">
                    <p class="font-semibold">Kolom yang dibaca (baris pertama = judul kolom):</p>
                    <p class="mt-1">judul*, penulis*, penerbit, tahun_terbit, kategori, isbn, rak, jumlah_total</p>
                    <p class="mt-1.5">Penulis wajib untuk buku baru. Kolom kategori kosong masuk ke kategori <span class="font-semibold">Umum</span>, dan jumlah_total kosong dianggap 1. Simpan kolom <span class="font-semibold">isbn</span> sebagai format Teks agar tidak berubah menjadi 9,78E+12. Belum punya file?
                        <a href="{{ route('admin.katalog.template') }}" class="font-semibold underline">Unduh template</a>.</p>
                </div>

                <div>
                    <label for="import-file"
                           class="flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center transition hover:border-royal/50 hover:bg-blue-50/40">
                        <svg class="h-8 w-8 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                        </svg>
                        <span class="break-all text-sm font-semibold text-slate-700" x-text="importFile || 'Pilih file .csv atau .xlsx'"></span>
                        <span class="text-xs text-slate-400">Maksimal 5 MB dan 2.000 baris</span>
                    </label>
                    <input id="import-file" name="file" type="file" required accept=".csv,.txt,.xlsx,.xls" class="sr-only"
                           @change="importFile = $event.target.files[0] ? $event.target.files[0].name : ''">
                </div>

                <fieldset>
                    <legend class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jika buku sudah ada (ISBN sama)</legend>
                    <div class="mt-2 space-y-2">
                        <label class="flex items-start gap-2.5 text-sm text-slate-700">
                            <input type="radio" name="mode" value="update" checked class="mt-0.5 text-royal focus:ring-royal">
                            <span><span class="font-semibold">Perbarui</span>: isi kolom yang terisi di file, kolom kosong tidak menimpa data lama. Stok tersedia dihitung ulang dari total dikurangi yang sedang dipinjam.</span>
                        </label>
                        <label class="flex items-start gap-2.5 text-sm text-slate-700">
                            <input type="radio" name="mode" value="skip" class="mt-0.5 text-royal focus:ring-royal">
                            <span><span class="font-semibold">Lewati</span>: buku yang sudah ada tidak diubah.</span>
                        </label>
                    </div>
                </fieldset>

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="importOpen = false"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                    <button type="submit" :disabled="importLoading"
                        class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal disabled:cursor-wait disabled:opacity-60"
                        x-text="importLoading ? 'Mengimpor...' : 'Mulai import'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL DETAIL BUKU ===================== --}}
    <div x-show="detailOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="detail-title" @click.self="detailOpen = false">

        <div x-show="detailOpen" x-transition class="w-full max-w-xl rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="detail-title" class="text-lg font-bold text-slate-900">Detail buku</h3>
                <button type="button" @click="detailOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <template x-if="detail">
                <div class="px-6 py-5">
                    <div class="flex gap-4">
                        <div class="flex h-36 w-24 flex-none items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                            <img x-show="detail.sampul_url" :src="detail.sampul_url" alt="Sampul" class="h-full w-full object-cover">
                            <span x-show="!detail.sampul_url" class="text-3xl font-bold text-navy" x-text="(detail.judul || '?').trim().charAt(0).toUpperCase()"></span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-lg font-bold leading-snug text-slate-900" x-text="detail.judul"></p>
                            <p class="mt-1 text-sm text-slate-500" x-text="detail.penulis"></p>
                            <span class="mt-3 inline-block rounded-full px-2.5 py-1 text-xs font-semibold" :class="detail.status_pill" x-text="detail.status_label"></span>
                            <p class="mt-1 text-xs text-slate-400" x-text="detail.status_hint"></p>
                        </div>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-x-6 gap-y-3 border-t border-slate-100 pt-4 text-sm">
                        <div><dt class="text-xs text-slate-400">Kategori</dt><dd class="font-semibold text-slate-800" x-text="detail.kategori_nama || '-'"></dd></div>
                        <div><dt class="text-xs text-slate-400">Rak</dt><dd class="font-semibold text-slate-800" x-text="detail.rak || '-'"></dd></div>
                        <div><dt class="text-xs text-slate-400">Penerbit</dt><dd class="font-semibold text-slate-800" x-text="detail.penerbit || '-'"></dd></div>
                        <div><dt class="text-xs text-slate-400">Tahun terbit</dt><dd class="font-semibold text-slate-800" x-text="detail.tahun_terbit || '-'"></dd></div>
                        <div class="col-span-2"><dt class="text-xs text-slate-400">ISBN</dt><dd class="font-semibold text-slate-800" x-text="detail.isbn || '-'"></dd></div>
                    </dl>

                    {{-- Rincian stok (disegarkan dari server saat modal dibuka) --}}
                    <div class="mt-4 grid grid-cols-3 gap-3">
                        <div class="rounded-xl bg-slate-50 px-4 py-3 text-center">
                            <p class="text-xl font-extrabold text-slate-900" x-text="detail.jumlah_total"></p>
                            <p class="text-xs text-slate-500">Total</p>
                        </div>
                        <div class="rounded-xl bg-emerald-50 px-4 py-3 text-center">
                            <p class="text-xl font-extrabold text-emerald-700" x-text="detail.tersedia"></p>
                            <p class="text-xs text-emerald-700/80">Tersedia</p>
                        </div>
                        <div class="rounded-xl bg-amber-50 px-4 py-3 text-center">
                            <p class="text-xl font-extrabold text-amber-700" x-text="detail.dipinjam"></p>
                            <p class="text-xs text-amber-700/80">Dipinjam</p>
                        </div>
                    </div>

                    <div x-show="detail.deskripsi" class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-400">Deskripsi</p>
                        <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700" x-text="detail.deskripsi"></p>
                    </div>

                    {{-- Ringkasan riwayat peminjaman --}}
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Riwayat peminjaman</p>

                        <p x-show="detail.riwayatLoading" class="mt-2 text-sm text-slate-500">Memuat data terbaru...</p>
                        <p x-show="detail.riwayatError" class="mt-2 text-sm text-red-600" x-text="detail.riwayatError"></p>

                        <template x-if="detail.riwayat && !detail.riwayat.ada">
                            <p class="mt-2 text-sm text-slate-500">Belum ada data peminjaman. Riwayat akan tampil di sini setelah modul Peminjaman dipakai.</p>
                        </template>

                        <template x-if="detail.riwayat && detail.riwayat.ada">
                            <div>
                                <p class="mt-1 text-sm text-slate-600">
                                    <span class="font-semibold text-slate-900" x-text="detail.riwayat.total"></span> kali dipinjam
                                </p>
                                <p x-show="detail.riwayat.items.length === 0" class="mt-2 text-sm text-slate-500">Belum pernah dipinjam.</p>
                                <ul class="mt-3 space-y-2">
                                    <template x-for="(r, i) in detail.riwayat.items" :key="i">
                                        <li class="flex items-start justify-between gap-3 rounded-lg bg-white px-3 py-2 text-sm">
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900" x-text="r.peminjam"></p>
                                                <p class="text-xs text-slate-500">
                                                    <span x-text="r.tanggal_pinjam || '-'"></span>
                                                    <template x-if="r.tanggal_kembali"><span> &rarr; <span x-text="r.tanggal_kembali"></span></span></template>
                                                </p>
                                            </div>
                                            <span class="flex-none rounded-full px-2 py-0.5 text-xs font-semibold"
                                                  :class="riwayatClass[r.status] || 'bg-slate-100 text-slate-600'" x-text="r.status"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                <button type="button" @click="detailOpen = false"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup</button>
                <button type="button" x-show="detail" @click="detailOpen = false; openEdit(detail)"
                    class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">Edit</button>
            </div>
        </div>
    </div>

    {{-- ===================== MODAL TAMBAH / EDIT BUKU ===================== --}}
    <div x-show="modal" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="book-modal-title" @click.self="modal = false">

        <div x-show="modal" x-transition class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="book-modal-title" class="text-lg font-bold text-slate-900" x-text="mode === 'edit' ? 'Edit buku' : 'Tambah buku'"></h3>
                <button type="button" @click="modal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- enctype multipart WAJIB supaya file sampul ikut terkirim --}}
            <form method="POST" :action="action" enctype="multipart/form-data" class="space-y-4 px-6 py-5" novalidate>
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_id" :value="editId">

                @if ($errors->any() && in_array(old('_mode'), ['create', 'edit'], true))
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <p class="font-semibold">Data belum bisa disimpan</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->unique() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="b-judul" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Judul</label>
                        <input id="b-judul" name="judul" type="text" x-model="form.judul" required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <div>
                        <label for="b-penulis" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Penulis</label>
                        <input id="b-penulis" name="penulis" type="text" x-model="form.penulis" required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <div>
                        <label for="b-penerbit" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Penerbit</label>
                        <input id="b-penerbit" name="penerbit" type="text" x-model="form.penerbit"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <div>
                        <label for="b-kategori" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Kategori</label>
                        <select id="b-kategori" name="kategori_id" x-model="form.kategori_id" required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                            <option value="">Pilih kategori</option>
                            @foreach ($kategori as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="b-isbn" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">ISBN <span class="font-normal normal-case text-slate-400">(opsional)</span></label>
                        <input id="b-isbn" name="isbn" type="text" x-model="form.isbn" placeholder="10 atau 13 digit, tanda strip boleh"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <div>
                        <label for="b-tahun" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun terbit</label>
                        <input id="b-tahun" name="tahun_terbit" type="number" inputmode="numeric" x-model="form.tahun_terbit" placeholder="Contoh: 2005"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <div>
                        <label for="b-rak" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Rak</label>
                        <input id="b-rak" name="rak" type="text" x-model="form.rak" placeholder="Contoh: R1-A-03"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="b-total" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Jumlah eksemplar</label>
                        <input id="b-total" name="jumlah_total" type="number" min="1" inputmode="numeric" x-model="form.jumlah_total" required
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        <p class="mt-1 text-xs text-slate-400">Stok tersedia dihitung otomatis: jumlah eksemplar dikurangi yang sedang dipinjam.</p>
                        <p x-show="mode === 'edit' && form.dipinjam > 0" class="mt-1 text-xs text-amber-600">
                            Sedang dipinjam <span class="font-semibold" x-text="form.dipinjam"></span> eksemplar, jumlah tidak boleh lebih kecil dari itu.
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="b-desk" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Deskripsi <span class="font-normal normal-case text-slate-400">(opsional)</span></label>
                        <textarea id="b-desk" name="deskripsi" rows="3" x-model="form.deskripsi"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20"></textarea>
                    </div>

                    {{-- Sampul (opsional; tanpa gambar, tabel menampilkan inisial judul) --}}
                    <div class="sm:col-span-2">
                        <label for="b-sampul" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Sampul <span class="font-normal normal-case text-slate-400">(opsional, JPG/PNG/WEBP, maks 2 MB)</span></label>
                        <div class="mt-1.5 flex items-center gap-4">
                            <div class="flex h-24 w-16 flex-none items-center justify-center overflow-hidden rounded-md border border-dashed border-slate-300 bg-slate-50">
                                <img x-show="preview || (form.sampul_url && !form.hapus_sampul)"
                                     :src="preview || form.sampul_url" alt="Pratinjau sampul" class="h-full w-full object-cover">
                                <span x-show="!(preview || (form.sampul_url && !form.hapus_sampul))" class="text-xl font-bold text-navy"
                                      x-text="(form.judul || '?').trim().charAt(0).toUpperCase() || '?'"></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <input id="b-sampul" name="sampul" type="file" accept="image/png,image/jpeg,image/webp" @change="onFile($event)"
                                    class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-royal hover:file:bg-blue-100">
                                <label x-show="mode === 'edit' && form.sampul_url" class="mt-2 inline-flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" name="hapus_sampul" value="1" x-model="form.hapus_sampul" class="h-4 w-4 rounded border-slate-300 text-royal focus:ring-royal">
                                    Hapus sampul saat ini
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="modal = false"
                        class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2"
                        x-text="mode === 'edit' ? 'Simpan perubahan' : 'Simpan buku'"></button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL KELOLA KATEGORI ===================== --}}
    <div x-show="catOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="cat-title" @click.self="catOpen = false">

        <div x-show="catOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="cat-title" class="text-lg font-bold text-slate-900">Kelola kategori</h3>
                <button type="button" @click="catOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-6 py-5">
                <form method="POST" action="{{ route('admin.catalog.categories.store') }}" class="flex gap-2">
                    @csrf
                    <input name="nama" type="text" value="{{ old('nama') }}" placeholder="Nama kategori baru" maxlength="100"
                        class="min-w-0 flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    <button type="submit"
                        class="rounded-xl bg-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">Tambah</button>
                </form>
                @if ($errors->kategori->any())
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $errors->kategori->first() }}</p>
                @endif

                <ul class="mt-4 divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @forelse ($kategori as $k)
                        <li class="flex items-center justify-between gap-3 px-4 py-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $k->nama }}</p>
                                <p class="text-xs text-slate-400">{{ $k->buku_count }} buku</p>
                            </div>

                            @if ($k->buku_count > 0)
                                {{-- Setiap buku wajib punya kategori, jadi yang masih dipakai tidak bisa dihapus --}}
                                <span class="cursor-not-allowed rounded-lg border border-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-300"
                                      title="Masih dipakai {{ $k->buku_count }} buku">Dipakai</span>
                            @else
                                <form method="POST" action="{{ route('admin.catalog.categories.destroy', ['kategori' => $k->id]) }}"
                                      onsubmit="return confirm({{ Js::from('Hapus kategori ' . $k->nama . '?') }})">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-500 transition hover:border-red-300 hover:text-red-600">Hapus</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="px-4 py-6 text-center text-sm text-slate-400">Belum ada kategori.</li>
                    @endforelse
                </ul>
            </div>

            <div class="flex justify-end border-t border-slate-100 px-6 py-4">
                <button type="button" @click="catOpen = false"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Selesai</button>
            </div>
        </div>
    </div>

    {{-- ===================== MODAL HAPUS BUKU ===================== --}}
    <div x-show="deleteOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-sm"
        role="alertdialog" aria-modal="true" aria-labelledby="delete-title" @click.self="deleteOpen = false">
        <div x-show="deleteOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 id="delete-title" class="text-lg font-bold text-slate-900">Hapus buku?</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Buku <span class="font-semibold text-slate-900" x-text="deleteBook?.judul"></span> akan dihapus permanen beserta sampulnya.
            </p>
            <p x-show="deleteBook && deleteBook.dipinjam > 0" class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-xs text-amber-800">
                Buku ini masih dipinjam <span class="font-semibold" x-text="deleteBook?.dipinjam"></span> eksemplar, jadi penghapusan akan ditolak.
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
    function catalogPage(cfg) {
        const blank = () => ({
            judul: '', penulis: '', penerbit: '', tahun_terbit: '', isbn: '',
            kategori_id: '', rak: '', jumlah_total: 1, deskripsi: '',
            sampul_url: null, dipinjam: 0, hapus_sampul: false,
        });

        return {
            modal: false,
            mode: 'create',
            editId: null,
            form: blank(),
            preview: null,

            detailOpen: false,
            detail: null,

            deleteOpen: false,
            deleteBook: null,
            catOpen: false,

            importOpen: false,
            importFile: '',
            importLoading: false,

            riwayatClass: {
                'Dipinjam':     'bg-blue-50 text-royal',
                'Dikembalikan': 'bg-emerald-50 text-emerald-700',
            },

            // Buka kembali modal beserta isian lama jika validasi server gagal
            init() {
                if (cfg.old) {
                    this.mode   = cfg.old._mode === 'edit' ? 'edit' : 'create';
                    this.editId = cfg.old._id || null;
                    this.form   = { ...blank(), ...cfg.old };
                    this.modal  = true;
                }
                if (cfg.openKategori) this.catOpen = true;
                if (cfg.openImport) this.importOpen = true;

                // Tombol "Kembali" browser: pastikan tombol import tidak macet di "Mengimpor..."
                window.addEventListener('pageshow', () => { this.importLoading = false; });
            },

            get action()       { return this.mode === 'edit' ? cfg.updateUrl.replace('__ID__', this.editId) : cfg.storeUrl; },
            get deleteAction() { return cfg.destroyUrl.replace('__ID__', this.deleteBook ? this.deleteBook.id : ''); },

            openCreate() { this.mode = 'create'; this.editId = null; this.form = blank(); this.preview = null; this.modal = true; },
            openEdit(b)  { this.mode = 'edit'; this.editId = b.id; this.form = { ...blank(), ...b }; this.preview = null; this.modal = true; },
            confirmDelete(b) { this.deleteBook = b; this.deleteOpen = true; },

            // Detail: tampilkan data halaman dulu, lalu segarkan stok + riwayat dari server
            openDetail(b) {
                this.detail = { ...b, riwayat: null, riwayatLoading: true, riwayatError: '' };
                this.detailOpen = true;
                this.refreshDetail(b.id);
            },

            async refreshDetail(id) {
                try {
                    const res = await fetch(cfg.showUrl.replace('__ID__', id), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) {
                        throw new Error(
                            res.status === 404 ? 'Buku tidak ditemukan (mungkin sudah dihapus). Muat ulang halaman.'
                            : (res.status === 401 || res.status === 419 ? 'Sesi berakhir. Muat ulang halaman.'
                            : 'Gagal memuat data terbaru (kode ' + res.status + ').')
                        );
                    }

                    const d = await res.json();
                    if (!this.detail || this.detail.id !== id) return;

                    const m = cfg.statusMeta[d.status_key] || {};
                    this.detail = {
                        ...this.detail,
                        jumlah_total: d.jumlah_total,
                        tersedia: d.tersedia,
                        dipinjam: d.dipinjam,
                        status_label: m.label,
                        status_pill: m.pill,
                        status_hint: m.hint,
                        riwayat: d.riwayat,
                        riwayatLoading: false,
                    };
                } catch (e) {
                    if (this.detail && this.detail.id === id) {
                        this.detail = { ...this.detail, riwayatLoading: false, riwayatError: e.message };
                    }
                }
            },

            // Pratinjau gambar yang baru dipilih (sebelum diunggah)
            onFile(e) {
                const file = e.target.files[0];
                this.preview = file ? URL.createObjectURL(file) : null;
            },
        };
    }

    // URL bersih: jangan kirim parameter kosong (?q=&kategori=&status=)
    (function () {
        var form  = document.getElementById('book-filter-form');
        var input = document.getElementById('book-search');
        if (!form || !input) return;

        var fields = function () { return form.querySelectorAll('input[name], select[name]'); };

        form.addEventListener('submit', function () {
            fields().forEach(function (el) { if (el.value.trim() === '') el.disabled = true; });
        });
        window.addEventListener('pageshow', function () {
            fields().forEach(function (el) { el.disabled = false; });
        });

        // Ganti dropdown -> langsung terapkan filter
        form.querySelectorAll('select[name]').forEach(function (s) {
            s.addEventListener('change', function () { form.requestSubmit(); });
        });

        // Kolom pencarian dikosongkan -> kembali ke daftar penuh (filter lain dipertahankan)
        var timer;
        function resetIfEmpty() {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (input.value.trim() !== '') return;
                var url = new URL(window.location.href);
                if (!url.searchParams.has('q')) return;
                url.searchParams.delete('q');
                url.searchParams.delete('page');
                window.location.href = url.toString();
            }, 250);
        }
        input.addEventListener('input', resetIfEmpty);
        input.addEventListener('search', resetIfEmpty);
    })();
</script>
@endpush