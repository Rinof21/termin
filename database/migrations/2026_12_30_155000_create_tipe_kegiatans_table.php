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
        if (!Schema::hasTable('tipe_kegiatans')) {
            Schema::create('tipe_kegiatans', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100)->unique();
                $table->text('keterangan')->nullable();
                $table->unsignedInteger('urutan')->default(0);
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        // Seed 7 tipe kegiatan default S1 Kedokteran + nilai unik yang sudah dipakai di jadwals/mata_kuliahs
        $now = now();
        $defaults = [
            'Kuliah',
            'Praktikum',
            'Diskusi Kelompok (DK)',
            'Pleno',
            'Team-Based Learning (TBL)',
            'Ujian/Formatif',
            'Keterampilan Klinis (FCP)',
        ];

        $existingNames = collect($defaults);
        if (Schema::hasTable('jadwals')) {
            $existingNames = $existingNames->merge(
                DB::table('jadwals')->whereNotNull('tipe_kegiatan')->where('tipe_kegiatan', '!=', '')->distinct()->pluck('tipe_kegiatan')
            );
        }
        if (Schema::hasTable('mata_kuliahs')) {
            $existingNames = $existingNames->merge(
                DB::table('mata_kuliahs')->whereNotNull('tipe_kegiatan')->where('tipe_kegiatan', '!=', '')->distinct()->pluck('tipe_kegiatan')
            );
        }

        $uniqueNames = $existingNames
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique(fn ($v) => mb_strtolower($v))
            ->values();

        foreach ($uniqueNames as $idx => $nama) {
            DB::table('tipe_kegiatans')->updateOrInsert(
                ['nama' => $nama],
                [
                    'urutan' => $idx + 1,
                    'is_aktif' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tipe_kegiatans');
    }
};
