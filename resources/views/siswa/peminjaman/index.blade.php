@extends('layouts.siswa')

@section('title', 'Riwayat Peminjaman')

@section('content')
@php
    $tabs = ['semua' => 'Semua', 'aktif' => 'Aktif', 'riwayat' => 'Dikembalikan'];

    $badge = [
        'dipinjam'     => 'bg-blue-50 text-royal',
        'terlambat'    => 'bg-red-50 text-red-600',
        'dikembalikan' => 'bg-emerald-50 text-emerald-700',
    ];
@endphp

<div>
    <p class="text-xs font-bold uppercase tracking-widest text-royal">Peminjaman</p>
    <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Riwayat peminjaman</h2>
    <p class="mt-1 text-sm text-slate-500">Perpanjangan maksimal {{ \App\Models\Peminjaman::MAKS_PERPANJANGAN }}x, menambah {{ \App\Models\Peminjaman::MASA_PINJAM_HARI }} hari, dan hanya sebelum jatuh tempo.</p>
</div>

<section class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
        @foreach ($tabs as $key => $label)
            @php $active = $tab === $key; @endphp
            <a href="{{ route('siswa.peminjaman', $key === 'semua' ? [] : ['tab' => $key]) }}" @if ($active) aria-current="true" @endif
               class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-royal
                      {{ $active ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                {{ $label }}
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $active ? 'bg-white/20' : 'bg-white text-slate-500' }}">{{ $tabCounts[$key] }}</span>
            </a>
        @endforeach
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[52rem] text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-600">
                <tr>
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-3 py-3">Buku</th>
                    <th class="px-3 py-3">Dipinjam</th>
                    <th class="px-3 py-3">Jatuh tempo</th>
                    <th class="px-3 py-3">Dikembalikan</th>
                    <th class="px-3 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftar as $p)
                    @php $key = $p->status_key; @endphp
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $p->kode_peminjaman }}</td>
                        <td class="px-3 py-3.5">
                            <p class="font-semibold text-slate-900">{{ $p->buku?->judul ?? 'Buku telah dihapus' }}</p>
                            <p class="text-xs text-slate-500">{{ $p->buku?->penulis }}</p>
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ $p->tanggal_pinjam->format('d/m/Y') }}</td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">
                            {{ $p->tanggal_jatuh_tempo->format('d/m/Y') }}
                            @if ($p->perpanjangan_count > 0)
                                <span class="block text-[11px] text-slate-400">Diperpanjang {{ $p->perpanjangan_count }}x</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">
                            @if ($p->tanggal_kembali)
                                {{ $p->tanggal_kembali->format('d/m/Y') }}
                                @if ($p->hariTerlambat() > 0)
                                    <span class="block text-[11px] text-red-500">Telat {{ $p->hariTerlambat() }} hari</span>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-3 py-3.5">
                            <span class="inline-block whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge[$key] }}">{{ $p->status_text }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($p->bisaDiperpanjang())
                                <form method="POST" action="{{ route('siswa.peminjaman.extend', $p) }}"
                                      onsubmit="return confirm('Perpanjang peminjaman ini {{ \App\Models\Peminjaman::MASA_PINJAM_HARI }} hari?')">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-royal/30 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-royal transition hover:bg-royal hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">Perpanjang</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-14 text-center text-sm text-slate-500">
                            Belum ada data peminjaman.
                            <a href="{{ route('siswa.katalog') }}" class="font-semibold text-royal hover:underline">Pinjam buku</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-500 sm:flex-row">
        <p>
            @if ($daftar->total() > 0)
                Menampilkan {{ $daftar->firstItem() }}&ndash;{{ $daftar->lastItem() }} dari {{ $daftar->total() }} peminjaman
            @else
                Menampilkan 0 peminjaman
            @endif
        </p>
        {{ $daftar->links() }}
    </div>
</section>
@endsection