<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman', 'kode_peminjaman')) {
                $table->string('kode_peminjaman', 30)->nullable()->after('id');
            }
            if (!Schema::hasColumn('peminjaman', 'perpanjangan_count')) {
                $table->unsignedTinyInteger('perpanjangan_count')->default(0)->after('tanggal_kembali');
            }
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (Schema::hasColumn('peminjaman', 'perpanjangan_count')) {
                $table->dropColumn('perpanjangan_count');
            }
            if (Schema::hasColumn('peminjaman', 'kode_peminjaman')) {
                $table->dropColumn('kode_peminjaman');
            }
        });
    }
};
