<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\DendaPembayaran;
use App\Models\Peminjaman;
use App\Services\MidtransDendaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DendaController extends Controller
{
    public function index(Request $request, MidtransDendaService $midtrans): View
    {
        $userId = $request->user()->id;
        Peminjaman::tandaiTerlambat($userId);

        // Tarif: sumber yang sama dengan halaman Admin
        $tarif = (int) config('perpustakaan.tarif_denda_per_hari', 500);

        $denda = DendaPembayaran::with(['buku'])
            ->where('user_id', $userId)
            ->latest('id')
            ->paginate(10);

        $r = DendaPembayaran::where('user_id', $userId)->selectRaw(
            "COALESCE(SUM(CASE WHEN status IN ('belum_bayar','pending') THEN nominal ELSE 0 END), 0) AS belum_total,
             COALESCE(SUM(CASE WHEN status IN ('belum_bayar','pending') THEN 1 ELSE 0 END), 0) AS belum_count,
             COALESCE(SUM(CASE WHEN status = 'lunas' THEN nominal ELSE 0 END), 0) AS lunas_total,
             COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) AS lunas_count"
        )->first();

        // Denda berjalan: buku aktif yang sudah lewat jatuh tempo (estimasi, belum ditagihkan)
        $berjalan = Peminjaman::with('buku')->milik($userId)->aktif()->get()
            ->filter(fn ($p) => $p->hariTerlambat() > 0)
            ->values();

        return view('siswa.denda.index', [
            'denda'    => $denda,
            'stats'    => [
                'belum_total' => (int) $r->belum_total,
                'belum_count' => (int) $r->belum_count,
                'lunas_total' => (int) $r->lunas_total,
                'lunas_count' => (int) $r->lunas_count,
            ],
            'tarif'    => $tarif,
            'berjalan' => $berjalan,
            'simulasi' => $midtrans->isSimulasi(),
        ]);
    }

    public function bayar(Request $request, DendaPembayaran $denda, MidtransDendaService $midtrans): RedirectResponse
    {
        // Siswa hanya boleh membayar tagihannya sendiri
        abort_unless($denda->user_id === $request->user()->id, 404);

        $hasil = $midtrans->bayar($denda, route('siswa.fines'));

        return match ($hasil['status']) {
            'redirect' => redirect()->away($hasil['url']),
            'simulasi' => back()->with('info', $hasil['message']),
            default    => back()->with('error', $hasil['message']),
        };
    }
}