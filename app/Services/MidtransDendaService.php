<?php

namespace App\Services;

use App\Models\DendaPembayaran;
use App\Support\WhatsappLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransDendaService
{
    public function serverKey(): string
    {
        return trim((string) config('perpustakaan.midtrans.server_key'));
    }

    public function isSimulasi(): bool
    {
        return $this->serverKey() === '';
    }

    /**
     * @return array{status:string,message:string,url?:string}  status: simulasi | redirect | error
     */
    public function bayar(DendaPembayaran $denda, string $finishUrl): array
    {
        if (! $denda->isOpen()) {
            return ['status' => 'error', 'message' => 'Tagihan ini sudah ' . strtolower($denda->status_label) . ' dan tidak bisa dibayar lagi.'];
        }

        $orderId = $denda->kode_denda . '-' . now()->format('His') . strtoupper(Str::random(3));

        // ---- Mode simulasi (demo sidang): langsung lunas ----
        if ($this->isSimulasi()) {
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
                return ['status' => 'error', 'message' => 'Status tagihan sudah berubah. Muat ulang halaman.'];
            }

            $this->catatWhatsapp($lunas);

            return ['status' => 'simulasi', 'message' => "Mode simulasi: tagihan {$lunas->kode_denda} berhasil dibayar. Bukti pembayaran tersedia."];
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
                    'callbacks'           => ['finish' => $finishUrl],
                ]);
        } catch (\Throwable $e) {
            report($e);

            return ['status' => 'error', 'message' => 'Tidak bisa menghubungi Midtrans. Periksa koneksi internet lalu coba lagi.'];
        }

        if (! $res->successful() || ! $res->json('token')) {
            report(new \RuntimeException('Midtrans menolak transaksi: ' . $res->body()));

            return ['status' => 'error', 'message' => 'Pembayaran belum bisa diproses. Silakan coba lagi atau hubungi petugas perpustakaan.'];
        }

        $denda->update([
            'status'            => DendaPembayaran::PENDING,
            'metode_pembayaran' => 'midtrans',
            'midtrans_order_id' => $orderId,
            'snap_token'        => $res->json('token'),
        ]);

        return ['status' => 'redirect', 'message' => 'Mengalihkan ke Midtrans...', 'url' => $res->json('redirect_url')];
    }

    private function catatWhatsapp(DendaPembayaran $denda): void
    {
        $denda->loadMissing(['user', 'buku']);

        WhatsappLogger::catat(
            $denda->user,
            "Halo {$denda->user?->display_name}, pembayaran denda {$denda->kode_denda} sebesar {$denda->nominal_rp}"
                . ($denda->buku ? " untuk buku \"{$denda->buku->judul}\"" : '')
                . ' telah kami terima pada ' . $denda->paid_at->format('d/m/Y H:i')
                . '. Terima kasih. - Perpustakaan SMAN 1 Panyipatan',
            'denda_lunas'
        );
    }
}