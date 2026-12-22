@extends('layouts.siswa')

@section('title', 'Portal Anggota')

@section('content')
@php
    $rupiah = fn ($n) => \App\Models\DendaPembayaran::rupiah($n);
    $tgl = fn ($d) => $d->locale('id')->translatedFormat('d M Y');
    $aktifCount = $aktif->count();
    $sisaKuota = max(0, $kuota - $aktifCount);
    $tarifHari = (int) config('perpustakaan.tarif_denda_per_hari', 500);
    $telatDekat = $terdekat ? $terdekat->hariTerlambat() : 0;
    $ikon = [
        'buku'  => 'M4 5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2V5Zm0 16h16',
        'jam'   => 'M12 7v5l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'awas'  => 'M12 9v4m0 4h.01M10.3 4 2.6 18a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0Z',
        'uang'  => 'M3 6h18v12H3V6Zm0 4h18M7 15h3',
        'cari'  => 'm21 21-5-5m2-5a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z',
    ];
    $svg = fn ($n) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$ikon[$n].'"/></svg>';
    $kartu = [
        ['buku', 'Sedang dipinjam', $aktifCount.' buku', 'Sisa kuota '.$sisaKuota.' buku', false],
        ['jam', 'Tenggat terdekat', $terdekat ? $tgl($terdekat->tanggal_jatuh_tempo) : '-',
            ! $terdekat ? 'Belum ada pinjaman' : ($telatDekat > 0 ? "Terlambat $telatDekat hari" : 'Sisa '.$terdekat->sisaHari().' hari'), $telatDekat > 0],
        ['awas', 'Buku terlambat', $terlambat, $terlambat > 0 ? 'Denda berjalan '.$rupiah($berjalan) : 'Semua tepat waktu', $terlambat > 0],
        ['uang', 'Denda belum lunas', $rupiah($tagihanTotal), $tagihan->count().' tagihan', $tagihanTotal > 0],
    ];
@endphp

<style>
/* lebarkan pembungkus dari layout agar jarak ke sidebar tidak terlalu jauh */
main:has(.pa), div:has(.pa){max-width:none !important}
.pa{display:flex;flex-direction:column;gap:20px;color:#0f172a}
.pa svg{width:18px;height:18px;flex:none}
.pa a{transition:.15s}
.pa a:focus-visible{outline:3px solid #f59e0b;outline-offset:2px}
.pa-hero{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:16px;padding:28px;border-radius:20px;color:#fff;
    background:radial-gradient(circle at 100% 0,#3b6fd8 0,transparent 45%),#1f429b}
.pa-hero h1{font-size:28px;font-weight:800;line-height:1.2;margin:6px 0}
.pa-sub{font-size:13px;color:#dbeafe}
.pa-pills{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.pa-pills span{background:rgba(255,255,255,.16);padding:7px 14px;border-radius:99px;font-size:12px;font-weight:600}
.pa-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 18px;border-radius:12px;font-size:13px;font-weight:700}
.pa-putih{background:#fff;color:#172554}
.pa-putih:hover{background:#dbeafe}
.pa-biru{background:#1f429b;color:#fff}
.pa-biru:hover{background:#172e6e}
.pa-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px}
.pa-box{background:#fff;border:1px solid #e2e8f0;border-radius:18px;box-shadow:0 1px 3px rgba(15,23,42,.05)}
.pa-stat{padding:18px}
.pa-ikon{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;background:#eff6ff;color:#1f429b;margin-bottom:14px}
.pa-stat p{font-size:12px;color:#64748b}
.pa-stat strong{display:block;font-size:23px;font-weight:800;margin:3px 0}
.pa .merah{color:#dc2626}
.pa .pa-ikon.merah{background:#fef2f2}
.pa-main{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:20px;align-items:start}
.pa-kol{display:flex;flex-direction:column;gap:20px}
.pa-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.pa-head h2{font-size:16px;font-weight:700}
.pa-head a{font-size:12px;font-weight:600;color:#2563eb}
.pa-row{display:flex;align-items:center;gap:14px;padding:14px 20px;border-bottom:1px solid #f1f5f9}
.pa-row:last-child{border-bottom:0}
.pa-cover{display:grid;place-items:center;width:44px;height:60px;flex:none;border-radius:8px;background:#dbeafe;color:#1f429b;font-weight:800}
.pa-info{flex:1;min-width:0}
.pa-info b{display:block;font-size:14px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pa-info small{font-size:12px;color:#64748b}
.pa-badge{flex:none;padding:5px 11px;border-radius:99px;font-size:12px;font-weight:600;background:#ecfdf5;color:#047857}
.pa-badge.kuning{background:#fffbeb;color:#b45309}
.pa-badge.telat{background:#fef2f2;color:#dc2626}
.pa-kosong{padding:40px 20px;text-align:center;font-size:13px;color:#64748b}
.pa-kosong .pa-ikon{margin:0 auto 12px}
.pa-kosong .pa-btn{margin-top:14px}
.pa-bayar{padding:0 20px 18px}
.pa-bayar .pa-btn{display:flex;margin-top:8px}
@media (max-width:1023px){.pa-main{grid-template-columns:minmax(0,1fr)}}
@media (max-width:640px){.pa-hero{padding:20px}.pa-hero h1{font-size:22px}}
</style>

<div class="pa">
    <section class="pa-hero">
        <div>
            <p class="pa-sub">Portal anggota siswa</p>
            <h1>Selamat datang, {{ $user->display_name }}</h1>
            <p class="pa-sub">
                @if ($user->kelas_atau_mapel) Kelas {{ mb_strtoupper($user->kelas_atau_mapel) }}, @endif
                NISN {{ $user->nisn ?: '-' }}
            </p>
            <div class="pa-pills">
                <span>Kuota {{ $aktifCount }}/{{ $kuota }} buku</span>
                <span>Masa pinjam 7 hari</span>
                <span>Denda {{ $rupiah($tarifHari) }}/hari</span>
            </div>
        </div>
        <a href="{{ route('siswa.katalog') }}" class="pa-btn pa-putih">{!! $svg('cari') !!} Cari buku baru</a>
    </section>

    <div class="pa-grid">
        @foreach ($kartu as [$i, $label, $nilai, $ket, $bahaya])
            <div class="pa-box pa-stat">
                <span class="pa-ikon {{ $bahaya ? 'merah' : '' }}">{!! $svg($i) !!}</span>
                <p>{{ $label }}</p>
                <strong class="{{ $bahaya ? 'merah' : '' }}">{{ $nilai }}</strong>
                <p>{{ $ket }}</p>
            </div>
        @endforeach
    </div>

    <div class="pa-main">
        <section class="pa-box">
            <div class="pa-head">
                <h2>Peminjaman aktif saya</h2>
                <a href="{{ route('siswa.peminjaman') }}">Riwayat lengkap</a>
            </div>
            @forelse ($aktif as $p)
                @php $telat = $p->hariTerlambat(); $sisa = $p->sisaHari(); @endphp
                <div class="pa-row">
                    <span class="pa-cover">{{ mb_strtoupper(mb_substr($p->buku?->judul ?? '?', 0, 1)) }}</span>
                    <div class="pa-info">
                        <b>{{ $p->buku?->judul ?? '-' }}</b>
                        <small>Jatuh tempo {{ $tgl($p->tanggal_jatuh_tempo) }}</small>
                    </div>
                    <span class="pa-badge {{ $telat > 0 ? 'telat' : ($sisa <= 2 ? 'kuning' : '') }}">
                        {{ $telat > 0 ? "Terlambat $telat hari" : ($sisa === 0 ? 'Jatuh tempo hari ini' : "Sisa $sisa hari") }}
                    </span>
                </div>
            @empty
                <div class="pa-kosong">
                    <span class="pa-ikon">{!! $svg('buku') !!}</span>
                    <p>Belum ada buku yang sedang dipinjam.<br>Kamu bisa meminjam sampai {{ $kuota }} buku.</p>
                    <a href="{{ route('siswa.katalog') }}" class="pa-btn pa-biru">Jelajahi katalog</a>
                </div>
            @endforelse
        </section>

        <div class="pa-kol">
            <section class="pa-box">
                <div class="pa-head">
                    <h2>Tagihan denda</h2>
                    <a href="{{ route('siswa.fines') }}">Lihat semua</a>
                </div>
                @forelse ($tagihan->take(3) as $t)
                    <div class="pa-row">
                        <div class="pa-info">
                            <b>{{ $t->buku?->judul ?? $t->kode_denda }}</b>
                            <small>{{ $t->hari_telat }} hari &times; {{ $rupiah($t->tarif_per_hari) }}</small>
                        </div>
                        <b class="merah">{{ $t->nominal_rp }}</b>
                    </div>
                @empty
                    <p class="pa-kosong">Tidak ada denda. Terima kasih sudah tepat waktu.</p>
                @endforelse
                @if ($tagihan->isNotEmpty())
                    <div class="pa-bayar">
                        <a href="{{ route('siswa.fines') }}" class="pa-btn pa-biru">{!! $svg('uang') !!} Bayar sekarang</a>
                    </div>
                @endif
            </section>

            <section class="pa-box">
                <div class="pa-head"><h2>Pesan WhatsApp terakhir</h2></div>
                @forelse ($pesanWa as $w)
                    <div class="pa-row">
                        <div>
                            <p style="font-size:13px">{{ $w['pesan'] }}</p>
                            @if ($w['time']) <small style="font-size:11px;color:#94a3b8">{{ $w['time'] }}</small> @endif
                        </div>
                    </div>
                @empty
                    <p class="pa-kosong">
                        {{ $user->no_wa ? 'Belum ada pesan.' : 'Nomor WhatsApp belum diisi.' }}
                        @unless ($user->no_wa)
                            <a href="{{ route('siswa.profile') }}" style="color:#2563eb;font-weight:600">Isi sekarang</a>
                        @endunless
                    </p>
                @endforelse
            </section>
        </div>
    </div>
</div>
@endsection
