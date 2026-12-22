<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('denda_pembayaran') && ! Schema::hasColumn('denda_pembayaran', 'peminjaman_id')) {
            Schema::table('denda_pembayaran', function (Blueprint $table) {
                // Tanpa foreign key constraint: SQLite tidak bisa menambah FK lewat ALTER TABLE.
                $table->unsignedBigInteger('peminjaman_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('denda_pembayaran', 'peminjaman_id')) {
            Schema::table('denda_pembayaran', function (Blueprint $table) {
                $table->dropIndex(['peminjaman_id']);
                $table->dropColumn('peminjaman_id');
            });
        }
    }
};