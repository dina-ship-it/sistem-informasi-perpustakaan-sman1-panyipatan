@extends('layouts.siswa')

@section('title', 'Katalog Buku')

@section('content')
<div x-data="katalogPage()" @keydown.escape.window="detailOpen = false" x-cloak>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-royal">Perpustakaan</p>
            <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Katalog buku</h2>
            <p class="mt-1 text-sm text-slate-500">Masa pinjam {{ $masa }} hari. Kuota terpakai {{ $aktifCount }} dari {{ $kuota }} buku.</p>
        </div>
    </div>

    {{-- Pencarian & filter --}}
    <form method="GET" action="{{ route('siswa.katalog') }}" class="mt-6 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm lg:flex-row lg:items-center">
        <input type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="Cari judul, penulis, atau ISBN..."
            class="w-full flex-1 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-royal focus:bg-white focus:ring-2 focus:ring-royal/20">

        <select name="kategori" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
            <option value="">Semua kategori</option>
            @foreach ($kategori as $k)
                <option value="{{ $k->id }}" @selected($kategoriId === $k->id)>{{ $k->nama }}</option>
            @endforeach
        </select>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="tersedia" value="1" @checked($hanyaTersedia) class="h-4 w-4 rounded border-slate-300 text-royal focus:ring-royal">
            Hanya yang tersedia
        </label>

        <div class="flex gap-2">
            <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-royal">Cari</button>
            @if ($hasFilter)
                <a href="{{ route('siswa.katalog') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal">Reset</a>
            @endif
        </div>
    </form>

    {{-- Grid buku --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
        @forelse ($buku as $b)
            @php
                $sedangDipinjam = in_array($b->id, $dipinjamIds, true);
                $habis          = (int) $b->jumlah_tersedia <= 0;
                $kuotaPenuh     = $aktifCount >= $kuota;
            @endphp
            <article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                <div class="flex h-44 items-center justify-center bg-slate-100">
                    @if ($b->sampul)
                        <img src="{{ asset('storage/' . $b->sampul) }}" alt="Sampul {{ $b->judul }}" class="h-full w-full object-cover" loading="lazy">
                    @else
                        <svg class="h-12 w-12 text-slate-300" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>
                        </svg>
                    @endif
                </div>

                <div class="flex flex-1 flex-col p-4">
                    @if ($b->kategori)
                        <span class="w-fit rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-royal">{{ $b->kategori->nama }}</span>
                    @endif
                    <h3 class="mt-2 line-clamp-2 font-bold leading-snug text-slate-900">{{ $b->judul }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $b->penulis }}</p>
                    <p class="mt-2 text-xs {{ $habis ? 'font-semibold text-red-600' : 'text-slate-500' }}">
                        {{ $habis ? 'Stok habis' : 'Tersedia ' . $b->jumlah_tersedia . ' dari ' . $b->jumlah_total }}
                    </p>

                    <div class="mt-4 flex gap-2 pt-1">
                        <button type="button"
                            @click="openDetail({{ Js::from([
                                'judul' => $b->judul, 'penulis' => $b->penulis, 'penerbit' => $b->penerbit,
                                'tahun' => $b->tahun_terbit, 'isbn' => $b->isbn, 'rak' => $b->rak,
                                'kategori' => $b->kategori?->nama, 'deskripsi' => $b->deskripsi,
                                'tersedia' => (int) $b->jumlah_tersedia, 'total' => (int) $b->jumlah_total,
                            ]) }})"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal">Detail</button>

                        @if ($sedangDipinjam)
                            <span class="flex-1 rounded-lg bg-slate-100 px-3 py-2 text-center text-xs font-semibold text-slate-500">Sedang dipinjam</span>
                        @elseif ($habis)
                            <span class="flex-1 rounded-lg bg-slate-100 px-3 py-2 text-center text-xs font-semibold text-slate-400">Stok habis</span>
                        @elseif ($kuotaPenuh)
                            <span class="flex-1 rounded-lg bg-amber-50 px-3 py-2 text-center text-xs font-semibold text-amber-700" title="Kuota pinjam penuh">Kuota penuh</span>
                        @else
                            <form method="POST" action="{{ route('siswa.katalog.pinjam', $b) }}" class="flex-1"
                                  onsubmit="return confirm('Pinjam buku ini selama {{ $masa }} hari?')">
                                @csrf
                                <button type="submit" class="w-full rounded-lg bg-navy px-3 py-2 text-xs font-semibold text-white transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">Pinjam</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-xl border border-slate-200 bg-white px-5 py-14 text-center text-sm text-slate-500">
                Tidak ada buku yang cocok.
                @if ($hasFilter)
                    <a href="{{ route('siswa.katalog') }}" class="font-semibold text-royal hover:underline">Reset filter</a>
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $buku->links() }}</div>

    {{-- Modal detail --}}
    <div x-show="detailOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="buku-title" @click.self="detailOpen = false">
        <div x-show="detailOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                <h3 id="buku-title" class="text-lg font-bold leading-snug text-slate-900" x-text="detail?.judul"></h3>
                <button type="button" @click="detailOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <template x-if="detail">
                <dl class="divide-y divide-slate-100 px-6 py-2 text-sm">
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Penulis</dt><dd class="text-right font-semibold text-slate-900" x-text="detail.penulis || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Penerbit</dt><dd class="text-right text-slate-900" x-text="detail.penerbit || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Tahun terbit</dt><dd class="text-slate-900" x-text="detail.tahun || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Kategori</dt><dd class="text-slate-900" x-text="detail.kategori || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">ISBN</dt><dd class="font-mono text-xs text-slate-900" x-text="detail.isbn || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Lokasi rak</dt><dd class="text-slate-900" x-text="detail.rak || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Stok</dt><dd class="text-slate-900" x-text="detail.tersedia + ' dari ' + detail.total + ' tersedia'"></dd></div>
                    <div class="py-2.5" x-show="detail.deskripsi"><dt class="text-slate-500">Deskripsi</dt><dd class="mt-1 leading-relaxed text-slate-800" x-text="detail.deskripsi"></dd></div>
                </dl>
            </template>
            <div class="flex justify-end border-t border-slate-100 px-6 py-4">
                <button type="button" @click="detailOpen = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function katalogPage() {
        return {
            detailOpen: false,
            detail: null,
            openDetail(d) { this.detail = d; this.detailOpen = true; },
        };
    }
</script>
@endpush