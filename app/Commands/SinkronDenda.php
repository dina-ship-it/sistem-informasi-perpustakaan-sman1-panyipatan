<?php

namespace App\Console\Commands;

use App\Services\DendaSyncService;
use Illuminate\Console\Command;

class SinkronDenda extends Command
{
    protected $signature   = 'denda:sinkron';
    protected $description = 'Hitung ulang denda keterlambatan semua peminjaman aktif yang lewat jatuh tempo';

    public function handle(DendaSyncService $service): int
    {
        $r = $service->syncAll();

        $this->info("Selesai: {$r['dibuat']} tagihan baru, {$r['diperbarui']} diperbarui ({$r['siswa']} peminjam terlambat).");

        return self::SUCCESS;
    }
}