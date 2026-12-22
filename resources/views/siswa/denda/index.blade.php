@extends('layouts.siswa')

@section('title', 'Denda & Pembayaran')

@section('content')
@php
    $rupiah = fn ($n) => \App\Models\DendaPembayaran::rupiah($n);

    $badge = [
        'belum_bayar' => 'bg-red-50 text-red-600',
        'pending'     => 'bg-amber-50 text-amber-700',
        'lunas'       => 'bg-emerald-50 text-emerald-700',
        'dibatalkan'  => 'bg-slate-100 text-slate-500',
    ];
@endphp

<style>
    @media print {
        body * { visibility: hidden !important; }
        #kwitansi, #kwitansi * { visibility: visible !important; }
        #kwitansi { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none !important; border: 0 !important; }
        .no-print { display: none !important; }
    }
</style>

<div x-data="dendaSiswa()" @keydown.escape.window="receiptOpen = false" x-cloak>

    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-royal">Tagihan saya</p>
        <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Denda &amp; pembayaran</h2>
        <p class="mt-1 text-sm text-slate-500">Denda keterlambatan {{ $rupiah($tarif) }} per hari per buku.</p>
    </div>

    @if ($simulasi)
        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
            <span class="font-bold">MODE SIMULASI</span> &middot; Pembayaran Midtrans langsung berhasil tanpa transaksi nyata (untuk demo).
        </div>
    @endif

    {{-- Kartu ringkasan --}}
    <div class="mt-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Denda belum lunas</p>
            <p class="mt-3 text-2xl font-extrabold {{ $stats['belum_total'] > 0 ? 'text-red-600' : 'text-slate-900' }}">{{ $rupiah($stats['belum_total']) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $stats['belum_count'] }} tagihan</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Denda lunas</p>
            <p class="mt-3 text-2xl font-extrabold text-emerald-600">{{ $rupiah($stats['lunas_total']) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ $stats['lunas_count'] }} tagihan</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tarif keterlambatan</p>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ $rupiah($tarif) }}<span class="text-sm font-semibold text-slate-400"> / hari</span></p>
            <p class="mt-1 text-xs text-slate-400">Sama dengan yang dipakai petugas</p>
        </div>
    </div>

    {{-- Denda berjalan (estimasi) --}}
    @if ($berjalan->isNotEmpty())
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50/60 p-5">
            <p class="text-sm font-bold text-red-700">Denda berjalan</p>
            <p class="mt-0.5 text-xs text-red-600/80">Estimasi untuk buku yang belum dikembalikan. Tagihan resmi dibuat petugas saat buku dikembalikan.</p>
            <ul class="mt-3 divide-y divide-red-100">
                @foreach ($berjalan as $p)
                    <li class="flex items-center justify-between gap-3 py-2 text-sm">
                        <span class="truncate font-medium text-slate-800">{{ $p->buku?->judul ?? '-' }}</span>
                        <span class="flex-none text-xs text-slate-600">
                            Terlambat {{ $p->hariTerlambat() }} hari &middot;
                            <span class="font-bold text-red-600">{{ $rupiah($p->hariTerlambat() * $tarif) }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tabel tagihan --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-base font-bold text-slate-900">Daftar tagihan</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem] text-left text-sm">
                <thead class="border-b border-slate-100 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-3 py-3">Buku</th>
                        <th class="px-3 py-3">Hari telat</th>
                        <th class="px-3 py-3">Nominal</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($denda as $d)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $d->kode_denda }}</td>
                            <td class="px-3 py-3.5">
                                <p class="font-medium text-slate-800">{{ $d->buku?->judul ?? '-' }}</p>
                                <p class="text-xs text-slate-500">Jatuh tempo {{ $d->tanggal_jatuh_tempo?->format('d/m/Y') }}</p>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ $d->hari_telat }} hari</td>
                            <td class="whitespace-nowrap px-3 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $d->nominal_rp }}</p>
                                <p class="text-xs text-slate-400">@ {{ $rupiah($d->tarif_per_hari) }}/hari</p>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-block rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge[$d->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $d->status_label }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($d->isOpen())
                                    <form method="POST" action="{{ route('siswa.fines.pay', $d) }}"
                                          onsubmit="return confirm('Bayar tagihan {{ $d->kode_denda }} via Midtrans?{{ $simulasi ? ' (Mode simulasi: langsung lunas)' : '' }}')">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-navy px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">Bayar via Midtrans</button>
                                    </form>
                                @elseif ($d->status === 'lunas')
                                    <button type="button" @click="openReceipt({{ Js::from($d->receiptData()) }})"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">Bukti</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-14 text-center text-sm text-slate-500">Anda tidak punya tagihan denda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-500 sm:flex-row">
            <p>
                @if ($denda->total() > 0)
                    Menampilkan {{ $denda->firstItem() }}&ndash;{{ $denda->lastItem() }} dari {{ $denda->total() }} tagihan
                @else
                    Menampilkan 0 tagihan
                @endif
            </p>
            {{ $denda->links() }}
        </div>
    </section>

    {{-- Modal bukti / kwitansi --}}
    <div x-show="receiptOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="receipt-title" @click.self="receiptOpen = false">
        <div x-show="receiptOpen" x-transition id="kwitansi" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="border-b border-dashed border-slate-200 px-6 py-5 text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-royal">Perpustakaan SMAN 1 Panyipatan</p>
                <h3 id="receipt-title" class="mt-1 text-lg font-extrabold text-slate-900">Kwitansi pembayaran denda</h3>
                <span class="mt-2 inline-block rounded-md bg-emerald-50 px-3 py-1 text-xs font-bold tracking-wider text-emerald-700">LUNAS</span>
            </div>

            <template x-if="receipt">
                <dl class="divide-y divide-slate-100 px-6 py-2 text-sm">
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Kode</dt><dd class="font-mono font-semibold text-slate-900" x-text="receipt.kode"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Anggota</dt><dd class="text-right font-semibold text-slate-900" x-text="receipt.anggota"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Identitas</dt><dd class="text-right text-slate-900" x-text="receipt.identitas || '-'"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Buku</dt><dd class="text-right text-slate-900" x-text="receipt.buku"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Jatuh tempo</dt><dd class="text-slate-900" x-text="receipt.jatuh_tempo"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Keterlambatan</dt><dd class="text-slate-900" x-text="receipt.hari_telat + ' hari x ' + receipt.tarif"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Nominal</dt><dd class="text-base font-extrabold text-slate-900" x-text="receipt.nominal"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Metode</dt><dd class="text-slate-900" x-text="receipt.metode"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5" x-show="receipt.order_id"><dt class="text-slate-500">Order ID</dt><dd class="break-all text-right font-mono text-xs text-slate-700" x-text="receipt.order_id"></dd></div>
                    <div class="flex justify-between gap-4 py-2.5"><dt class="text-slate-500">Dibayar pada</dt><dd class="text-slate-900" x-text="receipt.paid_at || '-'"></dd></div>
                    <div class="py-2.5" x-show="receipt.catatan"><dt class="text-slate-500">Catatan</dt><dd class="mt-1 text-slate-800" x-text="receipt.catatan"></dd></div>
                </dl>
            </template>

            <div class="no-print flex justify-end gap-3 border-t border-slate-100 px-6 py-4">
                <button type="button" @click="receiptOpen = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Tutup</button>
                <button type="button" @click="window.print()" class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-royal">Cetak</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function dendaSiswa() {
        return {
            receiptOpen: false,
            receipt: null,
            openReceipt(r) { this.receipt = r; this.receiptOpen = true; },
        };
    }
</script>
@endpush