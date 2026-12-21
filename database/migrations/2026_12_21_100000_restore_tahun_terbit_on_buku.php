<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $punyaTahun  = Schema::hasColumn('buku', 'tahun');
        $punyaTerbit = Schema::hasColumn('buku', 'tahun_terbit');

        if ($punyaTahun && ! $punyaTerbit) {
            // Kolom bernama "tahun" dikembalikan ke "tahun_terbit" (data ikut terbawa).
            Schema::table('buku', fn (Blueprint $t) => $t->renameColumn('tahun', 'tahun_terbit'));
        } elseif ($punyaTahun && $punyaTerbit) {
            // Jaga-jaga bila dua-duanya ada: salin nilai lalu buang "tahun".
            DB::table('buku')->whereNull('tahun_terbit')->update(['tahun_terbit' => DB::raw('tahun')]);
            Schema::table('buku', fn (Blueprint $t) => $t->dropColumn('tahun'));
        }
    }

    public function down(): void
    {
        //
    }
};