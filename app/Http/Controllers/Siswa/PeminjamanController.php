<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use App\Support\WhatsappLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    private const TABS = ['semua', 'aktif', 'riwayat'];

    public function index(Request $request): View|RedirectResponse
    {
        $raw   = $request->query();
        $clean = array_filter($raw, fn ($v) => is_string($v) ? trim($v) !== '' : $v !== null);

        if (isset($clean['tab']) && (! is_string($clean['tab']) || $clean['tab'] === 'semua' || ! in_array($clean['tab'], self::TABS, true))) {
            unset($clean['tab']);
        }
        if ($clean !== $raw) {
            return redirect()->route('siswa.peminjaman', $clean);
        }

        $tab    = $clean['tab'] ?? 'semua';
        $userId = $request->user()->id;

        Peminjaman::tandaiTerlambat($userId);

        $daftar = Peminjaman::with('buku')
            ->milik($userId)
            ->when($tab === 'aktif', fn ($q) => $q->aktif())
            ->when($tab === 'riwayat', fn ($q) => $q->where('status', Peminjaman::DIKEMBALIKAN))
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $dasar = Peminjaman::milik($userId);

        return view('siswa.peminjaman.index', [
            'daftar'    => $daftar,
            'tab'       => $tab,
            'tabCounts' => [
                'semua'   => (clone $dasar)->count(),
                'aktif'   => (clone $dasar)->aktif()->count(),
                'riwayat' => (clone $dasar)->where('status', Peminjaman::DIKEMBALIKAN)->count(),
            ],
            'kuota'     => Peminjaman::KUOTA_SISWA,
        ]);
    }

    /** Tambah jatuh tempo 7 hari: hanya sebelum jatuh tempo dan maksimal 1x. */
    public function perpanjang(Request $request, Peminjaman $peminjaman): RedirectResponse
    {
        abort_unless($peminjaman->user_id === $request->user()->id, 404);

        $hasil = DB::transaction(function () use ($peminjaman) {
            $p = Peminjaman::lockForUpdate()->find($peminjaman->id);

            if (! $p || ! $p->bisaDiperpanjang()) {
                return null;
            }

            $p->update([
                'tanggal_jatuh_tempo' => $p->tanggal_jatuh_tempo->copy()->addDays(Peminjaman::MASA_PINJAM_HARI),
                'perpanjangan_count'  => $p->perpanjangan_count + 1,
            ]);

            return $p;
        });

        if (! $hasil) {
            return back()->with('error', 'Peminjaman ini tidak bisa diperpanjang (sudah jatuh tempo, sudah pernah diperpanjang, atau sudah dikembalikan).');
        }

        $hasil->loadMissing('buku');

        WhatsappLogger::catat(
            $request->user(),
            "Halo {$request->user()->display_name}, peminjaman \"{$hasil->buku?->judul}\" ({$hasil->kode_peminjaman}) diperpanjang. "
                . 'Jatuh tempo baru ' . $hasil->tanggal_jatuh_tempo->format('d/m/Y') . '. - Perpustakaan SMAN 1 Panyipatan',
            'perpanjangan'
        );

        return back()->with('success', 'Peminjaman diperpanjang. Jatuh tempo baru ' . $hasil->tanggal_jatuh_tempo->format('d/m/Y') . '.');
    }
}