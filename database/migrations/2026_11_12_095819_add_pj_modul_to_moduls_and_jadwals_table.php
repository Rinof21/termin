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
        if (Schema::hasTable('moduls') && !Schema::hasColumn('moduls', 'pj_modul')) {
            Schema::table('moduls', function (Blueprint $table) {
                $table->text('pj_modul')->nullable()->after('koordinator_id');
            });
        }

        if (Schema::hasTable('jadwals') && !Schema::hasColumn('jadwals', 'pj_modul')) {
            Schema::table('jadwals', function (Blueprint $table) {
                $table->text('pj_modul')->nullable()->after('modul_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('moduls') && Schema::hasColumn('moduls', 'pj_modul')) {
            Schema::table('moduls', function (Blueprint $table) {
                $table->dropColumn('pj_modul');
            });
        }

        if (Schema::hasTable('jadwals') && Schema::hasColumn('jadwals', 'pj_modul')) {
            Schema::table('jadwals', function (Blueprint $table) {
                $table->dropColumn('pj_modul');
            });
        }
    }
};
