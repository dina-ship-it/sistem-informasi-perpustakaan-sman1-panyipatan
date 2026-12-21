<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('nisn', 20)->nullable()->unique()->after('username');
            $table->string('nip', 25)->nullable()->unique()->after('nisn');
            $table->string('role', 20)->default('siswa')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'nisn', 'nip', 'role', 'is_active']);
        });
    }
};