<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $table->string('judul', 200);
            $table->string('penulis', 150);
            $table->string('penerbit', 150)->nullable();
            $table->unsignedSmallInteger('tahun_terbit')->nullable();
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('rak', 30)->nullable();
            $table->unsignedInteger('jumlah_total')->default(1);
            $table->unsignedInteger('jumlah_tersedia')->default(1);
            $table->string('sampul')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku');
    }
};