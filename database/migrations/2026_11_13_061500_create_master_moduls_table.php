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
        Schema::create('master_moduls', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 255);
            $table->string('warna', 20)->default('#0284c7');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('moduls', function (Blueprint $table) {
            $table->foreignId('master_modul_id')
                ->nullable()
                ->after('id')
                ->constrained('master_moduls')
                ->nullOnDelete();
        });

        // Migrasikan modul yang sudah ada ke master_moduls
        $existingModuls = DB::table('moduls')->select('id', 'kode', 'nama', 'warna', 'keterangan')->get();
        $processedCodes = [];

        foreach ($existingModuls as $m) {
            if (!isset($processedCodes[$m->kode])) {
                $masterId = DB::table('master_moduls')->insertGetId([
                    'kode' => $m->kode,
                    'nama' => $m->nama,
                    'warna' => $m->warna ?: '#0284c7',
                    'keterangan' => $m->keterangan,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $processedCodes[$m->kode] = $masterId;
            } else {
                $masterId = $processedCodes[$m->kode];
            }

            DB::table('moduls')->where('id', $m->id)->update([
                'master_modul_id' => $masterId,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('moduls', function (Blueprint $table) {
            $table->dropForeign(['master_modul_id']);
            $table->dropColumn('master_modul_id');
        });

        Schema::dropIfExists('master_moduls');
    }
};

