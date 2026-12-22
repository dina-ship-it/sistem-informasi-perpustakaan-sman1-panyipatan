<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel belum ada: buat dari nol
        if (! Schema::hasTable('peminjaman')) {
            Schema::create('peminjaman', function (Blueprint $table) {
                $table->id();
                $table->string('kode_peminjaman', 30)->unique();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                // nullOnDelete: riwayat tetap ada walau bukunya dihapus dari katalog
                $table->foreignId('buku_id')->nullable()->constrained('buku')->nullOnDelete();
                $table->date('tanggal_pinjam');
                $table->date('tanggal_jatuh_tempo');
                $table->date('tanggal_kembali')->nullable();
                $table->unsignedTinyInteger('perpanjangan_count')->default(0);
                $table->string('status', 20)->default('dipinjam')->index(); // dipinjam | dikembalikan | terlambat
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });

            return;
        }

        // Tabel versi lama sudah ada: sesuaikan strukturnya
        if (Schema::hasColumn('peminjaman', 'jatuh_tempo') && ! Schema::hasColumn('peminjaman', 'tanggal_jatuh_tempo')) {
            Schema::table('peminjaman', function (Blueprint $table) {
                $table->renameColumn('jatuh_tempo', 'tanggal_jatuh_tempo');
            });
        }

        Schema::table('peminjaman', function (Blueprint $table) {
            if (! Schema::hasColumn('peminjaman', 'kode_peminjaman')) {
                $table->string('kode_peminjaman', 30)->nullable()->unique();
            }
            if (! Schema::hasColumn('peminjaman', 'perpanjangan_count')) {
                $table->unsignedTinyInteger('perpanjangan_count')->default(0);
            }
            if (! Schema::hasColumn('peminjaman', 'status')) {
                $table->string('status', 20)->default('dipinjam')->index();
            }
            if (! Schema::hasColumn('peminjaman', 'created_at')) {
                $table->timestamps();
            }
        });

        // Isi data lama: kode unik per baris, dan status untuk yang sudah dikembalikan
        DB::table('peminjaman')->whereNull('kode_peminjaman')->orderBy('id')->each(function ($row) {
            DB::table('peminjaman')->where('id', $row->id)->update([
                'kode_peminjaman' => 'PJM-' . now()->format('ymd') . '-' . str_pad((string) $row->id, 5, '0', STR_PAD_LEFT),
            ]);
        });

        DB::table('peminjaman')->whereNotNull('tanggal_kembali')->update(['status' => 'dikembalikan']);
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};