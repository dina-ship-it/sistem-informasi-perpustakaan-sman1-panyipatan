<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            if (!Schema::hasColumn('peminjaman', 'status')) {
                $table->string('status', 20)->default('dipinjam')->after('tanggal_kembali');
            }
        });
    }

    public function down(): void
    {
        // Dikosongkan agar aman saat rollback SQLite
    }
};
