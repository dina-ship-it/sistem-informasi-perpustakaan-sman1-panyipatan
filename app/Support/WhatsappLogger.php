<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WhatsappLogger
{
    /**
     * Catat pesan ke whatsapp_logs bila tabelnya ada. Kolom diisi hanya jika ada di tabel.
     * Kegagalan di sini tidak boleh merusak proses utama.
     */
    public static function catat(?User $user, string $pesan, string $jenis): void
    {
        try {
            if (! $user || ! $user->no_wa || ! Schema::hasTable('whatsapp_logs')) {
                return;
            }

            $kolom = Schema::getColumnListing('whatsapp_logs');
            $now   = now();

            $row = array_intersect_key([
                'tujuan'     => $user->no_wa,
                'pesan'      => $pesan,
                'status'     => 'pending',
                'jenis'      => $jenis,
                'user_id'    => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ], array_flip($kolom));

            if (isset($row['tujuan'])) {
                DB::table('whatsapp_logs')->insert($row);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}