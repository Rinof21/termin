<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('moduls', function (Blueprint $table) {
            $table->dropUnique('moduls_kode_unique');
            $table->unique(['kode', 'tahun_ajaran'], 'moduls_kode_tahun_ajaran_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moduls', function (Blueprint $table) {
            $table->dropUnique('moduls_kode_tahun_ajaran_unique');
            $table->unique('kode', 'moduls_kode_unique');
        });
    }
};
