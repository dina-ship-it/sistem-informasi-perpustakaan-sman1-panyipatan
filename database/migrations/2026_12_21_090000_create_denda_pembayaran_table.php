<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('denda_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode_denda', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('buku_id')->nullable()->constrained('buku')->nullOnDelete();
            $table->date('tanggal_jatuh_tempo');
            $table->unsignedInteger('hari_telat')->default(0);
            $table->unsignedInteger('tarif_per_hari')->default(0);
            $table->unsignedBigInteger('nominal')->default(0);
            // string (bukan enum) supaya aman di SQLite dan MySQL
            $table->string('status', 20)->default('belum_bayar')->index();
            $table->string('metode_pembayaran', 20)->nullable();
            $table->string('midtrans_order_id', 64)->nullable()->unique();
            $table->string('snap_token')->nullable();
            $table->text('catatan_bukti')->nullable();
            $table->text('alasan_batal')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('denda_pembayaran');
    }
};