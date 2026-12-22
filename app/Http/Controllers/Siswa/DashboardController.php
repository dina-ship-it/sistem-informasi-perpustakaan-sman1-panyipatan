<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\DendaPembayaran;
use App\Models\Peminjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        Peminjaman::tandaiTerlambat($user->id);

        $tarif = (int) config('perpustakaan.tarif_denda_per_hari', 500);

        $aktif = Peminjaman::with('buku')
            ->milik($user->id)->aktif()
            ->orderBy('tanggal_jatuh_tempo')
            ->get();

        $tagihan = DendaPembayaran::with('buku')
            ->where('user_id', $user->id)
            ->whereIn('status', [DendaPembayaran::BELUM_BAYAR, DendaPembayaran::PENDING])
            ->latest('id')
            ->get();

        return view('siswa.dashboard', [
            'user'         => $user,
            'aktif'        => $aktif,
            'kuota'        => Peminjaman::KUOTA_SISWA,
            'terlambat'    => $aktif->filter(fn ($p) => $p->hariTerlambat() > 0)->count(),
            'berjalan'     => $aktif->sum(fn ($p) => $p->hariTerlambat()) * $tarif, // estimasi, belum ditagihkan
            'tagihan'      => $tagihan,
            'tagihanTotal' => (int) $tagihan->sum('nominal'),
            'terdekat'     => $aktif->first(),
            'pesanWa'      => $this->pesanWhatsapp($user),
            'tarif'        => $tarif,
        ]);
    }

    /** 3 pesan WhatsApp terakhir milik siswa (aman walau struktur whatsapp_logs belum final). */
    private function pesanWhatsapp($user): array
    {
        try {
            if (! Schema::hasTable('whatsapp_logs')) {
                return [];
            }

            $kolom = Schema::getColumnListing('whatsapp_logs');
            $q     = DB::table('whatsapp_logs');

            if (in_array('user_id', $kolom, true)) {
                $q->where('user_id', $user->id);
            } elseif (in_array('tujuan', $kolom, true) && $user->no_wa) {
                $q->where('tujuan', $user->no_wa);
            } else {
                return [];
            }

            $kolPesan = collect(['pesan', 'isi', 'message'])->first(fn ($c) => in_array($c, $kolom, true));

            if (! $kolPesan) {
                return [];
            }

            $urut = in_array('created_at', $kolom, true) ? 'created_at' : 'id';

            return $q->orderByDesc($urut)->limit(3)->get()->map(fn ($r) => [
                'pesan'  => Str::limit((string) $r->{$kolPesan}, 110),
                'status' => $r->status ?? null,
                'time'   => ! empty($r->created_at) ? Carbon::parse($r->created_at)->format('d/m/Y H:i') : null,
            ])->all();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }
}