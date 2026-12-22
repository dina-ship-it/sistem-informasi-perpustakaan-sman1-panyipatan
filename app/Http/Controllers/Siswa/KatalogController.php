<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\Peminjaman;
use App\Models\User;
use App\Support\WhatsappLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        // Bersihkan query string kosong: ?q=&kategori= -> /siswa/katalog
        $raw   = $request->query();
        $clean = array_filter($raw, fn ($v) => is_string($v) ? trim($v) !== '' : $v !== null);
        if ($clean !== $raw) {
            return redirect()->route('siswa.katalog', $clean);
        }

        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $kategoriId = $request->query('kategori');
        $kategoriId = is_scalar($kategoriId) && ctype_digit((string) $kategoriId) ? (int) $kategoriId : null;

        $hanyaTersedia = $request->query('tersedia') === '1';

        $userId = $request->user()->id;
        Peminjaman::tandaiTerlambat($userId);

        $buku = Buku::query()
            ->with('kategori')
            ->search($search)
            ->filterKategori($kategoriId)
            ->when($hanyaTersedia, fn ($q) => $q->where('jumlah_tersedia', '>', 0))
            ->orderBy('judul')
            ->paginate(12)
            ->withQueryString();

        $aktif = Peminjaman::milik($userId)->aktif()->pluck('buku_id')->filter()->all();

        return view('siswa.katalog.index', [
            'buku'          => $buku,
            'kategori'      => Kategori::orderBy('nama')->get(),
            'search'        => $search,
            'kategoriId'    => $kategoriId,
            'hanyaTersedia' => $hanyaTersedia,
            'hasFilter'     => $search !== '' || $kategoriId !== null || $hanyaTersedia,
            'dipinjamIds'   => $aktif,
            'aktifCount'    => count($aktif),
            'kuota'         => Peminjaman::KUOTA_SISWA,
            'masa'          => Peminjaman::MASA_PINJAM_HARI,
        ]);
    }

    /** Ajukan pinjam: kuota, stok, dan pencatatan dalam satu transaksi atomik. */
    public function pinjam(Request $request, Buku $buku): RedirectResponse
    {
        $userId = $request->user()->id;

        try {
            $peminjaman = DB::transaction(function () use ($userId, $buku) {
                // Kunci baris anggota supaya dua klik bersamaan tidak melewati kuota
                User::whereKey($userId)->lockForUpdate()->first();

                $aktif = Peminjaman::milik($userId)->aktif();

                if ((clone $aktif)->count() >= Peminjaman::KUOTA_SISWA) {
                    throw new \DomainException('Kuota pinjam penuh (maksimal ' . Peminjaman::KUOTA_SISWA . ' buku aktif). Kembalikan buku lebih dulu.');
                }

                if ((clone $aktif)->where('buku_id', $buku->id)->exists()) {
                    throw new \DomainException('Buku ini sedang Anda pinjam.');
                }

                // Kurangi stok secara atomik: gagal bila stok sudah habis
                $berhasil = Buku::whereKey($buku->id)->where('jumlah_tersedia', '>', 0)->decrement('jumlah_tersedia');

                if ($berhasil === 0) {
                    throw new \DomainException('Maaf, stok buku ini sedang habis.');
                }

                return Peminjaman::create([
                    'kode_peminjaman'     => Peminjaman::generateKode(),
                    'user_id'             => $userId,
                    'buku_id'             => $buku->id,
                    'tanggal_pinjam'      => today()->toDateString(),
                    'tanggal_jatuh_tempo' => today()->addDays(Peminjaman::MASA_PINJAM_HARI)->toDateString(),
                    'perpanjangan_count'  => 0,
                    'status'              => Peminjaman::DIPINJAM,
                ]);
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        WhatsappLogger::catat(
            $request->user(),
            "Halo {$request->user()->display_name}, peminjaman buku \"{$buku->judul}\" berhasil ({$peminjaman->kode_peminjaman}). "
                . 'Jatuh tempo ' . $peminjaman->tanggal_jatuh_tempo->format('d/m/Y') . '. - Perpustakaan SMAN 1 Panyipatan',
            'peminjaman'
        );

        return redirect()->route('siswa.peminjaman')
            ->with('success', "Buku \"{$buku->judul}\" berhasil dipinjam. Jatuh tempo " . $peminjaman->tanggal_jatuh_tempo->format('d/m/Y') . '.');
    }
}