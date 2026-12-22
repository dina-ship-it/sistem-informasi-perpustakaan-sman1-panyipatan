@extends('layouts.admin')

@section('title', 'Denda & Pembayaran')

@section('content')
@php
    $tabs = [
        'semua'       => 'Semua',
        'belum_bayar' => 'Belum Lunas',
        'pending'     => 'Pending',
        'lunas'       => 'Lunas',
    ];

    $badge = [
        'belum_bayar' => 'bg-red-50 text-red-600',
        'pending'     => 'bg-amber-50 text-amber-700',
        'lunas'       => 'bg-emerald-50 text-emerald-700',
        'dibatalkan'  => 'bg-slate-100 text-slate-500',
    ];

    $hasFilter = $search !== '' || $tab !== 'semua';
    $createErrors = old('_modal') === 'create';
@endphp

<style>
    @media print {
        body * { visibility: hidden !important; }
        #kwitansi, #kwitansi * { visibility: visible !important; }
        #kwitansi { position: absolute; left: 0; top: 0; width: 100%; box-shadow: none !important; border: 0 !important; }
        .no-print { display: none !important; }
    }
</style>

<div x-data="dendaPage({
        confirmUrl: @js(route('admin.fines.confirm', ['denda' => '__ID__'])),
        cancelUrl:  @js(route('admin.fines.cancel', ['denda' => '__ID__'])),
        tarif:      @js($tarif),
        old:        @js($createErrors ? collect(old())->except(['_token', '_modal'])->all() : null),
    })"
    @keydown.escape.window="createOpen = false; payOpen = false; cancelOpen = false; receiptOpen = false"
    x-cloak>

    {{-- ===================== HEADER ===================== --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-royal">Administrator</p>
            <h2 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Denda &amp; pembayaran</h2>
            <p class="mt-1 text-sm text-slate-500">Pantau denda keterlambatan anggota dan verifikasi pembayarannya.</p>
        </div>

        <button type="button" @click="openCreate()"
            class="inline-flex items-center gap-2 rounded-xl bg-navy px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal focus-visible:ring-offset-2">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Catat denda
        </button>
    </div>

    {{-- ===================== PESAN FLASH ===================== --}}
    @if (session('success'))
        <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
    @endif
    @if (session('info'))
        <div class="mt-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800" role="status">{{ session('info') }}</div>
    @endif
    @if (session('error'))
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any() && ! $createErrors)
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            <ul class="list-inside list-disc space-y-0.5">
                @foreach ($errors->unique() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($simulasi)
        <div class="mt-5 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
            <span class="mt-0.5 font-bold">MODE SIMULASI</span>
            <span>Server key Midtrans belum diisi. Tombol Midtrans akan langsung menandai tagihan lunas (untuk demo). Isi <code>MIDTRANS_SERVER_KEY</code> di <code>.env</code> untuk pembayaran sungguhan.</span>
        </div>
    @endif

    {{-- ===================== KARTU RINGKASAN ===================== --}}
    <div class="mt-6 grid gap-3 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Denda belum lunas</p>
            <p class="mt-3 text-2xl font-extrabold text-red-600">{{ \App\Models\DendaPembayaran::rupiah($stats['belum_total']) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ number_format($stats['belum_count'], 0, ',', '.') }} transaksi (belum bayar + pending)</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Denda lunas</p>
            <p class="mt-3 text-2xl font-extrabold text-emerald-600">{{ \App\Models\DendaPembayaran::rupiah($stats['lunas_total']) }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ number_format($stats['lunas_count'], 0, ',', '.') }} transaksi</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Tarif keterlambatan</p>
            <p class="mt-3 text-2xl font-extrabold text-slate-900">{{ \App\Models\DendaPembayaran::rupiah($tarif) }}<span class="text-sm font-semibold text-slate-400"> / hari</span></p>
            <p class="mt-1 text-xs text-slate-400">Per buku, per hari keterlambatan</p>
        </div>
    </div>

    {{-- ===================== TABEL ===================== --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 p-4 lg:flex-row lg:items-center lg:justify-between">
            <h3 class="text-base font-bold text-slate-900">Daftar denda anggota</h3>

            <form method="GET" action="{{ route('admin.fines') }}" class="flex flex-1 gap-2 lg:max-w-md">
                @if ($tab !== 'semua')
                    <input type="hidden" name="tab" value="{{ $tab }}">
                @endif
                <input type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="Cari kode, anggota, atau buku..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-royal focus:bg-white focus:ring-2 focus:ring-royal/20">
                <button type="submit" class="rounded-xl bg-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-royal">Cari</button>
                @if ($hasFilter)
                    <a href="{{ route('admin.fines') }}" class="inline-flex items-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal">Reset</a>
                @endif
            </form>
        </div>

        {{-- Tab status --}}
        <div class="flex flex-wrap gap-2 border-b border-slate-100 px-4 py-3">
            @foreach ($tabs as $key => $label)
                @php
                    $active = $tab === $key;
                    $href   = route('admin.fines', array_filter(['tab' => $key === 'semua' ? null : $key, 'q' => $search ?: null]));
                @endphp
                <a href="{{ $href }}" @if ($active) aria-current="true" @endif
                   class="inline-flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-royal
                          {{ $active ? 'bg-navy text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    {{ $label }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $active ? 'bg-white/20' : 'bg-white text-slate-500' }}">{{ $tabCounts[$key] }}</span>
                </a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[60rem] text-left text-sm">
                <thead class="border-b border-slate-100 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3">Kode</th>
                        <th class="px-3 py-3">Anggota</th>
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
                                <p class="font-semibold text-slate-900">{{ $d->user?->display_name ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $d->user?->identity_label }} {{ $d->user?->identity_display ?: '-' }}</p>
                            </td>

                            <td class="px-3 py-3.5">
                                <p class="font-medium text-slate-800">{{ $d->buku?->judul ?? '-' }}</p>
                                <p class="text-xs text-slate-500">Jatuh tempo {{ $d->tanggal_jatuh_tempo?->format('d/m/Y') }}</p>
                            </td>

                            <td class="whitespace-nowrap px-3 py-3.5 text-slate-700">{{ $d->hari_telat }} hari</td>

                            <td class="whitespace-nowrap px-3 py-3.5">
                                <p class="font-semibold text-slate-900">{{ $d->nominal_rp }}</p>
                                <p class="text-xs text-slate-400">@ {{ \App\Models\DendaPembayaran::rupiah($d->tarif_per_hari) }}/hari</p>
                            </td>

                            <td class="px-3 py-3.5">
                                <span class="inline-block rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge[$d->status] ?? 'bg-slate-100 text-slate-600' }}"
                                      @if ($d->status === 'dibatalkan' && $d->alasan_batal) title="{{ $d->alasan_batal }}" @endif>
                                    {{ $d->status_label }}
                                </span>
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if ($d->isOpen())
                                        <form method="POST" action="{{ route('admin.fines.midtrans', $d) }}"
                                              onsubmit="return confirm('Proses pembayaran Midtrans untuk {{ $d->kode_denda }}?{{ $simulasi ? ' (Mode simulasi: langsung lunas)' : '' }}')">
                                            @csrf
                                            <button type="submit"
                                                class="rounded-lg border border-royal/30 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-royal transition hover:bg-royal hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">Midtrans</button>
                                        </form>

                                        <button type="button"
                                            @click="openPay({{ Js::from(['id' => $d->id, 'kode' => $d->kode_denda, 'nama' => $d->user?->display_name, 'nominal' => $d->nominal_rp]) }})"
                                            class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-600 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500">Lunas</button>

                                        <button type="button"
                                            @click="openCancel({{ Js::from(['id' => $d->id, 'kode' => $d->kode_denda, 'nama' => $d->user?->display_name, 'nominal' => $d->nominal_rp]) }})"
                                            class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-600 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500">Batal</button>

                                    @elseif ($d->status === 'lunas')
                                        <button type="button" @click="openReceipt({{ Js::from($d->receiptData()) }})"
                                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-royal/40 hover:text-royal focus:outline-none focus-visible:ring-2 focus-visible:ring-royal">Bukti</button>

                                    @else
                                        <form method="POST" action="{{ route('admin.fines.destroy', $d) }}"
                                              onsubmit="return confirm('Hapus tagihan {{ $d->kode_denda }} secara permanen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-500 transition hover:border-red-300 hover:text-red-600">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-14 text-center text-sm text-slate-500">
                                {{ $hasFilter ? 'Tidak ada denda yang cocok dengan filter ini.' : 'Belum ada data denda.' }}
                                @if ($hasFilter)
                                    <a href="{{ route('admin.fines') }}" class="font-semibold text-royal hover:underline">Reset filter</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-500 sm:flex-row">
            <p>
                @if ($denda->total() > 0)
                    Menampilkan {{ $denda->firstItem() }}&ndash;{{ $denda->lastItem() }} dari {{ $denda->total() }} denda
                @else
                    Menampilkan 0 denda
                @endif
            </p>
            {{ $denda->links() }}
        </div>
    </section>

    {{-- ===================== MODAL CATAT DENDA ===================== --}}
    <div x-show="createOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 px-4 py-8 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="create-title" @click.self="createOpen = false">
        <div x-show="createOpen" x-transition class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 id="create-title" class="text-lg font-bold text-slate-900">Catat denda</h3>
                <button type="button" @click="createOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.fines.store') }}" class="space-y-4 px-6 py-5" novalidate>
                @csrf
                <input type="hidden" name="_modal" value="create">

                @if ($createErrors && $errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <p class="font-semibold">Denda belum bisa disimpan</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->unique() as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="d-user" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Anggota</label>
                    <select id="d-user" name="user_id" x-model="form.user_id"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        <option value="">Pilih anggota...</option>
                        @foreach ($anggota as $a)
                            <option value="{{ $a->id }}">{{ $a->display_name }} ({{ $a->role_label }}{{ $a->identity_display ? ' - ' . $a->identity_display : '' }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="d-buku" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Buku <span class="font-normal normal-case text-slate-400">(opsional)</span></label>
                    <select id="d-buku" name="buku_id" x-model="form.buku_id"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        <option value="">Tanpa buku</option>
                        @foreach ($bukuList as $b)
                            <option value="{{ $b->id }}">{{ $b->judul }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-1">
                        <label for="d-due" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Jatuh tempo</label>
                        <input id="d-due" name="tanggal_jatuh_tempo" type="date" max="{{ now()->toDateString() }}" x-model="form.tanggal_jatuh_tempo"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>
                    <div>
                        <label for="d-hari" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Hari telat</label>
                        <input id="d-hari" name="hari_telat" type="number" min="1" max="3650" inputmode="numeric" x-model="form.hari_telat"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>
                    <div>
                        <label for="d-tarif" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Tarif / hari</label>
                        <input id="d-tarif" name="tarif_per_hari" type="number" min="1" inputmode="numeric" x-model="form.tarif_per_hari"
                            class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                    </div>
                </div>

                <div class="rounded-xl bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    Nominal denda: <span class="font-bold" x-text="nominalPreview"></span>
                    <span class="text-xs text-blue-700">(hari telat &times; tarif, dihitung otomatis)</span>
                </div>

                <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                    <button type="button" @click="createOpen = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-navy px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-900/20 transition hover:bg-royal">Simpan denda</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL KONFIRMASI LUNAS (TUNAI / TRANSFER) ===================== --}}
    <div x-show="payOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-sm"
        role="dialog" aria-modal="true" aria-labelledby="pay-title" @click.self="payOpen = false">
        <div x-show="payOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 id="pay-title" class="text-lg font-bold text-slate-900">Tandai lunas</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                <span class="font-semibold text-slate-900" x-text="payItem?.kode"></span> &middot;
                <span x-text="payItem?.nama"></span> &middot;
                <span class="font-semibold text-slate-900" x-text="payItem?.nominal"></span>
            </p>

            <form method="POST" :action="payAction" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="confirm">

                <div>
                    <label for="p-metode" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Metode pembayaran</label>
                    <select id="p-metode" name="metode_pembayaran" required
                        class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20">
                        <option value="tunai">Tunai (diterima petugas)</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>

                <div>
                    <label for="p-catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan bukti</label>
                    <textarea id="p-catatan" name="catatan_bukti" rows="3" required maxlength="500"
                        placeholder="Mis. Diterima tunai oleh Bu Dina, kwitansi manual no. 012"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20"></textarea>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="payOpen = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">Konfirmasi lunas</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL BATALKAN ===================== --}}
    <div x-show="cancelOpen" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 px-4 backdrop-blur-sm"
        role="alertdialog" aria-modal="true" aria-labelledby="cancel-title" @click.self="cancelOpen = false">
        <div x-show="cancelOpen" x-transition class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 id="cancel-title" class="text-lg font-bold text-slate-900">Batalkan denda?</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                <span class="font-semibold text-slate-900" x-text="cancelItem?.kode"></span> &middot;
                <span x-text="cancelItem?.nama"></span> &middot;
                <span class="font-semibold text-slate-900" x-text="cancelItem?.nominal"></span>
            </p>

            <form method="POST" :action="cancelAction" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="_modal" value="cancel">

                <div>
                    <label for="c-alasan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Alasan pembatalan</label>
                    <textarea id="c-alasan" name="alasan_batal" rows="3" required minlength="5" maxlength="300"
                        placeholder="Mis. Buku sudah dikembalikan tepat waktu, salah input"
                        class="mt-1.5 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-royal focus:ring-2 focus:ring-royal/20"></textarea>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" @click="cancelOpen = false" class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Kembali</button>
                    <button type="submit" class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">Ya, batalkan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ===================== MODAL BUKTI / KWITANSI ===================== --}}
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
    function dendaPage(cfg) {
        const blank = () => ({ user_id: '', buku_id: '', tanggal_jatuh_tempo: '', hari_telat: '', tarif_per_hari: String(cfg.tarif) });

        return {
            cfg,
            createOpen: false, form: blank(),
            payOpen: false, payItem: null,
            cancelOpen: false, cancelItem: null,
            receiptOpen: false, receipt: null,

            init() {
                if (cfg.old) {
                    this.form = { ...blank(), ...cfg.old };
                    this.createOpen = true;
                }
            },

            get payAction()    { return cfg.confirmUrl.replace('__ID__', this.payItem ? this.payItem.id : ''); },
            get cancelAction() { return cfg.cancelUrl.replace('__ID__', this.cancelItem ? this.cancelItem.id : ''); },

            get nominalPreview() {
                const n = (parseInt(this.form.hari_telat) || 0) * (parseInt(this.form.tarif_per_hari) || 0);
                return 'Rp ' + n.toLocaleString('id-ID');
            },

            openCreate()    { this.form = blank(); this.createOpen = true; },
            openPay(item)   { this.payItem = item; this.payOpen = true; },
            openCancel(item){ this.cancelItem = item; this.cancelOpen = true; },
            openReceipt(r)  { this.receipt = r; this.receiptOpen = true; },
        };
    }
</script>
@endpush