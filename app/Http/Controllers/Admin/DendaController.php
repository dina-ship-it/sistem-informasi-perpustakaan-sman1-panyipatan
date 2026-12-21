<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\DendaPembayaran;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DendaController extends Controller
{
    private const TABS = ['semua', 'belum_bayar', 'pending', 'lunas'];

    public function index(Request $request): View|RedirectResponse
    {
        // Bersihkan query string kosong / tidak valid: ?q=&tab=semua -> /admin/denda
        $raw   = $request->query();
        $clean = array_filter($raw, fn ($v) => is_string($v) ? trim($v) !== '' : $v !== null);

        if (isset($clean['tab']) && (! is_string($clean['tab']) || $clean['tab'] === 'semua' || ! in_array($clean['tab'], self::TABS, true))) {
            unset($clean['tab']);
        }
        if ($clean !== $raw) {
            return redirect()->route('admin.fines', $clean);
        }

        $tab    = $clean['tab'] ?? 'semua';
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $denda = DendaPembayaran::query()
            ->with(['user', 'buku'])
            ->tab($tab)
            ->search($search)
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Ringkasan real-time: satu query agregat
        $r = DB::table('denda_pembayaran')->selectRaw(
            "COUNT(*) AS semua,
             COALESCE(SUM(CASE WHEN status IN ('belum_bayar','pending') THEN nominal ELSE 0 END), 0) AS belum_total,
             COALESCE(SUM(CASE WHEN status IN ('belum_bayar','pending') THEN 1 ELSE 0 END), 0) AS belum_count,
             COALESCE(SUM(CASE WHEN status = 'lunas' THEN nominal ELSE 0 END), 0) AS lunas_total,
             COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) AS lunas_count,
             COALESCE(SUM(CASE WHEN status = 'belum_bayar' THEN 1 ELSE 0 END), 0) AS tab_belum,
             COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS tab_pending"
        )->first();

        return view('admin.denda.index', [
            'denda'   => $denda,
            'tab'     => $tab,
            'search'  => $search,
            'stats'   => [
                'belum_total' => (int) $r->belum_total,
                'belum_count' => (int) $r->belum_count,
                'lunas_total' => (int) $r->lunas_total,
                'lunas_count' => (int) $r->lunas_count,
            ],
            'tabCounts' => [
                'semua'       => (int) $r->semua,
                'belum_bayar' => (int) $r->tab_belum,
                'pending'     => (int) $r->tab_pending,
                'lunas'       => (int) $r->lunas_count,
            ],
            'tarif'    => $this->tarif(),
            'simulasi' => $this->serverKey() === '',
            'anggota'  => User::query()
                ->whereIn('role', ['siswa', 'guru'])
                ->orderBy('name')
                ->get(),
            'bukuList' => Buku::query()->orderBy('judul')->get(['id', 'judul']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id'             => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['siswa', 'guru']))],
            'buku_id'             => ['nullable', 'exists:buku,id'],
            'tanggal_jatuh_tempo' => ['required', 'date', 'before_or_equal:today'],
            'hari_telat'          => ['required', 'integer', 'between:1,3650'],
            'tarif_per_hari'      => ['required', 'integer', 'between:1,1000000'],
        ], [
            'required'        => ':attribute wajib diisi.',
            'exists'          => ':attribute yang dipilih tidak valid.',
            'integer'         => ':attribute harus berupa angka bulat.',
            'between'         => ':attribute harus antara :min dan :max.',
            'date'            => ':attribute bukan tanggal yang valid.',
            'before_or_equal' => ':attribute tidak boleh melebihi hari ini.',
        ], [
            'user_id'             => 'Anggota',
            'buku_id'             => 'Buku',
            'tanggal_jatuh_tempo' => 'Tanggal jatuh tempo',
            'hari_telat'          => 'Hari telat',
            'tarif_per_hari'      => 'Tarif per hari',
        ]);

        $denda = DendaPembayaran::create([
            'kode_denda'          => DendaPembayaran::generateKode(),
            'user_id'             => $data['user_id'],
            'buku_id'             => $data['buku_id'] ?? null,
            'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
            'hari_telat'          => $data['hari_telat'],
            'tarif_per_hari'      => $data['tarif_per_hari'],
            'nominal'             => $data['hari_telat'] * $data['tarif_per_hari'], // otomatis
            'status'              => DendaPembayaran::BELUM_BAYAR,
        ]);

        return redirect()->route('admin.fines')
            ->with('success', "Denda {$denda->kode_denda} sebesar {$denda->nominal_rp} berhasil dicatat.");
    }

    /** Bayar lewat Midtrans Snap. Tanpa MIDTRANS_SERVER_KEY: mode simulasi (langsung lunas). */
    public function bayarMidtrans(DendaPembayaran $denda): RedirectResponse
    {
        if (! $denda->isOpen()) {
            return back()->with('error', 'Tagihan ini sudah ' . strtolower($denda->status_label) . ' dan tidak bisa dibayar lagi.');
        }

        $orderId = $denda->kode_denda . '-' . now()->format('His') . strtoupper(Str::random(3));

        // ---- Mode simulasi (demo sidang) ----
        if ($this->serverKey() === '') {
            $lunas = DB::transaction(function () use ($denda, $orderId) {
                $d = DendaPembayaran::lockForUpdate()->find($denda->id);

                if (! $d || ! $d->isOpen()) {
                    return null;
                }

                $d->update([
                    'status'            => DendaPembayaran::LUNAS,
                    'metode_pembayaran' => 'simulasi',
                    'midtrans_order_id' => 'SIM-' . $orderId,
                    'snap_token'        => 'SIMULASI',
                    'catatan_bukti'     => 'Simulasi pembayaran Midtrans (mode demo, tanpa server key).',
                    'paid_at'           => now(),
                ]);

                return $d;
            });

            if (! $lunas) {
                return back()->with('error', 'Status tagihan sudah berubah. Muat ulang halaman.');
            }

            $this->hookWhatsapp($lunas);

            return back()->with('info', "Mode simulasi Midtrans: {$lunas->kode_denda} otomatis ditandai LUNAS (server key belum diisi).");
        }

        // ---- Midtrans sungguhan ----
        $denda->loadMissing(['user', 'buku']);

        $url = config('perpustakaan.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        try {
            $res = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()->asJson()->timeout(20)
                ->post($url, [
                    'transaction_details' => ['order_id' => $orderId, 'gross_amount' => (int) $denda->nominal],
                    'item_details'        => [[
                        'id'       => $denda->kode_denda,
                        'price'    => (int) $denda->nominal,
                        'quantity' => 1,
                        'name'     => Str::limit('Denda ' . ($denda->buku?->judul ?? 'perpustakaan'), 50, ''),
                    ]],
                    'customer_details'    => [
                        'first_name' => $denda->user?->display_name ?? 'Anggota',
                        'phone'      => $denda->user?->no_wa,
                    ],
                    'callbacks'           => ['finish' => route('admin.fines')],
                ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Tidak bisa menghubungi Midtrans. Periksa koneksi internet lalu coba lagi.');
        }

        if (! $res->successful() || ! $res->json('token')) {
            report(new \RuntimeException('Midtrans menolak transaksi: ' . $res->body()));

            return back()->with('error', 'Midtrans menolak transaksi: ' . ($res->json('error_messages.0') ?? 'periksa server key dan konfigurasi.'));
        }

        $denda->update([
            'status'            => DendaPembayaran::PENDING,
            'metode_pembayaran' => 'midtrans',
            'midtrans_order_id' => $orderId,
            'snap_token'        => $res->json('token'),
        ]);

        return redirect()->away($res->json('redirect_url'));
    }

    /** Webhook Midtrans (publik, tanpa login, tanpa CSRF). Diverifikasi lewat signature_key. */
    public function notifikasi(Request $request): JsonResponse
    {
        $serverKey = $this->serverKey();

        if ($serverKey === '') {
            return response()->json(['message' => 'Midtrans belum dikonfigurasi.'], 503);
        }

        $orderId = (string) $request->input('order_id');
        $expected = hash('sha512', $orderId . $request->input('status_code') . $request->input('gross_amount') . $serverKey);

        if (! hash_equals($expected, (string) $request->input('signature_key'))) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $transaksi = (string) $request->input('transaction_status');
        $fraud     = $request->input('fraud_status');
        $gross     = (int) round((float) $request->input('gross_amount'));
        $lunas     = null;

        DB::transaction(function () use ($orderId, $transaksi, $fraud, $gross, $request, &$lunas) {
            $d = DendaPembayaran::where('midtrans_order_id', $orderId)->lockForUpdate()->first();

            if (! $d || ! $d->isOpen() || $gross !== (int) $d->nominal) {
                return; // tidak dikenal / sudah final / nominal tidak cocok
            }

            if (in_array($transaksi, ['settlement', 'capture'], true) && ($fraud === null || $fraud === 'accept')) {
                $d->update([
                    'status'            => DendaPembayaran::LUNAS,
                    'metode_pembayaran' => 'midtrans',
                    'catatan_bukti'     => 'Midtrans (' . ($request->input('payment_type') ?: '-') . '), order ' . $orderId,
                    'paid_at'           => now(),
                ]);
                $lunas = $d;
            } elseif (in_array($transaksi, ['expire', 'cancel', 'deny'], true)) {
                $d->update(['status' => DendaPembayaran::BELUM_BAYAR, 'snap_token' => null]);
            }
        });

        if ($lunas) {
            $this->hookWhatsapp($lunas);
        }

        return response()->json(['ok' => true]);
    }

    /** Verifikasi pelunasan tunai / transfer oleh petugas. */
    public function konfirmasiManual(Request $request, DendaPembayaran $denda): RedirectResponse
    {
        $data = $request->validate([
            'metode_pembayaran' => ['required', Rule::in(['tunai', 'transfer'])],
            'catatan_bukti'     => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'min'      => ':attribute minimal :min karakter.',
            'max'      => ':attribute maksimal :max karakter.',
            'in'       => ':attribute tidak valid.',
        ], [
            'metode_pembayaran' => 'Metode pembayaran',
            'catatan_bukti'     => 'Catatan bukti',
        ]);

        $lunas = DB::transaction(function () use ($denda, $data) {
            $d = DendaPembayaran::lockForUpdate()->find($denda->id);

            if (! $d || ! $d->isOpen()) {
                return null;
            }

            $d->update([
                'status'            => DendaPembayaran::LUNAS,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'catatan_bukti'     => $data['catatan_bukti'],
                'paid_at'           => now(),
            ]);

            return $d;
        });

        if (! $lunas) {
            return back()->with('error', 'Tagihan ini sudah tidak bisa dikonfirmasi (status sudah berubah).');
        }

        $this->hookWhatsapp($lunas);

        return back()->with('success', "Denda {$lunas->kode_denda} ditandai LUNAS ({$lunas->nominal_rp}).");
    }

    public function batalkan(Request $request, DendaPembayaran $denda): RedirectResponse
    {
        $data = $request->validate([
            'alasan_batal' => ['required', 'string', 'min:5', 'max:300'],
        ], [
            'required' => ':attribute wajib diisi.',
            'min'      => ':attribute minimal :min karakter.',
            'max'      => ':attribute maksimal :max karakter.',
        ], ['alasan_batal' => 'Alasan pembatalan']);

        if (! $denda->isOpen()) {
            return back()->with('error', 'Hanya tagihan Belum Lunas atau Pending yang bisa dibatalkan. Tagihan lunas diarsipkan untuk audit.');
        }

        $denda->update([
            'status'       => DendaPembayaran::DIBATALKAN,
            'alasan_batal' => $data['alasan_batal'],
            'snap_token'   => null,
        ]);

        return back()->with('success', "Denda {$denda->kode_denda} dibatalkan.");
    }

    /** Hard delete hanya untuk tagihan Belum Lunas / Dibatalkan. Lunas & pending dilindungi demi audit. */
    public function destroy(DendaPembayaran $denda): RedirectResponse
    {
        if (in_array($denda->status, [DendaPembayaran::LUNAS, DendaPembayaran::PENDING], true)) {
            return back()->with('error', 'Tagihan lunas atau pending tidak boleh dihapus (arsip keuangan). Gunakan Batal bila perlu.');
        }

        $kode = $denda->kode_denda;
        $denda->delete();

        return back()->with('success', "Denda {$kode} dihapus.");
    }

    /* ---------------- Private ---------------- */

    private function serverKey(): string
    {
        return trim((string) config('perpustakaan.midtrans.server_key'));
    }

    private function tarif(): int
    {
        return (int) config('perpustakaan.tarif_denda_per_hari', 500);
    }

    /**
     * Catat pesan konfirmasi ke whatsapp_logs bila tabelnya sudah ada.
     * Kolom diisi hanya jika ada di tabel, jadi aman walau struktur tabel belum final.
     * Dipanggil SETELAH transaksi selesai: kegagalan WhatsApp tidak membatalkan pelunasan.
     */
    private function hookWhatsapp(DendaPembayaran $denda): void
    {
        try {
            if (! Schema::hasTable('whatsapp_logs')) {
                return;
            }

            $denda->loadMissing(['user', 'buku']);
            $nomor = $denda->user?->no_wa;

            if (! $nomor) {
                return;
            }

            $pesan = "Halo {$denda->user->display_name}, pembayaran denda {$denda->kode_denda} sebesar {$denda->nominal_rp}"
                . ($denda->buku ? " untuk buku \"{$denda->buku->judul}\"" : '')
                . ' telah kami terima pada ' . $denda->paid_at->format('d/m/Y H:i')
                . '. Terima kasih. - Perpustakaan SMAN 1 Panyipatan';

            $kolom = Schema::getColumnListing('whatsapp_logs');
            $now   = now();

            $kandidat = [
                'tujuan'     => $nomor,
                'pesan'      => $pesan,
                'status'     => 'pending',
                'jenis'      => 'denda_lunas',
                'user_id'    => $denda->user_id,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $row = array_intersect_key($kandidat, array_flip($kolom));

            if (isset($row['tujuan'])) {
                DB::table('whatsapp_logs')->insert($row);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}