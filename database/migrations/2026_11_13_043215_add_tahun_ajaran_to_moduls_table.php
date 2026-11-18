<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('moduls', function (Blueprint $table) {
            $table->string('tahun_ajaran', 30)->nullable()->after('tipe_semester')->index();
        });

        // Set tahun_ajaran awal untuk seluruh modul yang sudah ada
        DB::table('moduls')->update(['tahun_ajaran' => '2026/2027']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moduls', function (Blueprint $table) {
            $table->dropColumn('tahun_ajaran');
        });
    }
};
