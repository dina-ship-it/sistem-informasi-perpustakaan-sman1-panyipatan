<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stok total dengan nama lama -> total_eksemplar
        if (! Schema::hasColumn('buku', 'total_eksemplar')) {
            foreach (['stok_total', 'jumlah_eksemplar', 'total_stok', 'stok', 'eksemplar', 'jumlah'] as $old) {
                if (Schema::hasColumn('buku', $old)) {
                    Schema::table('buku', fn (Blueprint $t) => $t->renameColumn($old, 'total_eksemplar'));
                    break;
                }
            }
        }

        if (! Schema::hasColumn('buku', 'tahun') && Schema::hasColumn('buku', 'tahun_terbit')) {
            Schema::table('buku', fn (Blueprint $t) => $t->renameColumn('tahun_terbit', 'tahun'));
        }

        // Tambahkan kolom yang belum ada
        Schema::table('buku', function (Blueprint $table) {
            if (! Schema::hasColumn('buku', 'isbn')) {
                $table->string('isbn', 13)->nullable();
            }
            if (! Schema::hasColumn('buku', 'penerbit')) {
                $table->string('penerbit', 150)->nullable();
            }
            if (! Schema::hasColumn('buku', 'tahun')) {
                $table->unsignedSmallInteger('tahun')->nullable();
            }
            if (! Schema::hasColumn('buku', 'rak')) {
                $table->string('rak', 20)->nullable();
            }
            if (! Schema::hasColumn('buku', 'cover')) {
                $table->string('cover')->nullable();
            }
            if (! Schema::hasColumn('buku', 'total_eksemplar')) {
                $table->unsignedInteger('total_eksemplar')->default(1);
            }
        });

        // Riwayat peminjaman (dipakai untuk menghitung stok tersedia)
        if (! Schema::hasTable('peminjaman')) {
            Schema::create('peminjaman', function (Blueprint $table) {
                $table->id();
                $table->foreignId('buku_id')->constrained('buku')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('tanggal_pinjam');
                $table->date('jatuh_tempo');
                $table->date('tanggal_kembali')->nullable();   // NULL = masih dipinjam
                $table->timestamps();

                $table->index(['buku_id', 'tanggal_kembali']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};