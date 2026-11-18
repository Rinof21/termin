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
        Schema::create('ruangans', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->nullable()->unique();
            $table->string('nama', 150);
            $table->string('tipe', 50)->default('Ruang Kuliah'); // Ruang Kuliah, Laboratorium, Ruang Diskusi, dll.
            $table->integer('kapasitas')->nullable();
            $table->string('lokasi', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });

        // Seed 14 data ruangan FK Kedokteran yang diminta user
        $defaultRuangans = [
            [
                'kode' => 'RK-A112',
                'nama' => 'Ruang Kuliah A.1.12',
                'tipe' => 'Ruang Kuliah',
                'kapasitas' => 50,
                'lokasi' => 'Gedung A Lantai 1',
                'keterangan' => 'Ruang Kuliah Teori & Pleno S1 Kedokteran',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'RK-A113',
                'nama' => 'Ruang Kuliah A.1.13',
                'tipe' => 'Ruang Kuliah',
                'kapasitas' => 50,
                'lokasi' => 'Gedung A Lantai 1',
                'keterangan' => 'Ruang Kuliah Teori & Pleno S1 Kedokteran',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'RK-C16',
                'nama' => 'Ruang Kuliah C.1.6',
                'tipe' => 'Ruang Kuliah',
                'kapasitas' => 60,
                'lokasi' => 'Gedung C Lantai 1',
                'keterangan' => 'Ruang Kuliah Teori & Kuliah Pakar',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'RK-C110',
                'nama' => 'Ruang Kuliah C.1.10',
                'tipe' => 'Ruang Kuliah',
                'kapasitas' => 60,
                'lokasi' => 'Gedung C Lantai 1',
                'keterangan' => 'Ruang Kuliah Teori & Kuliah Pakar',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'RK-E11',
                'nama' => 'Ruang kuliah E.1.1',
                'tipe' => 'Ruang Kuliah',
                'kapasitas' => 70,
                'lokasi' => 'Gedung E Lantai 1',
                'keterangan' => 'Ruang Kuliah Teori Besar',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'RK-E14',
                'nama' => 'Ruang kuliah E.1.4',
                'tipe' => 'Ruang Kuliah',
                'kapasitas' => 70,
                'lokasi' => 'Gedung E Lantai 1',
                'keterangan' => 'Ruang Kuliah Teori Besar',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-MIKRO-1',
                'nama' => 'Laboratorium Mikroskopik D.2.13/D.2.14',
                'tipe' => 'Laboratorium',
                'kapasitas' => 40,
                'lokasi' => 'Gedung D Lantai 2',
                'keterangan' => 'Praktikum Histologi & Patologi Anatomi / Mikroskopik',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-MIKRO-2',
                'nama' => 'Laboratorium Mikroskopik D.2.5',
                'tipe' => 'Laboratorium',
                'kapasitas' => 40,
                'lokasi' => 'Gedung D Lantai 2',
                'keterangan' => 'Praktikum Parasitologi & Mikrobiologi',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-NONMIKRO-1',
                'nama' => 'Laboratorim Non Mikroskopik D.1.3/D.1.4',
                'tipe' => 'Laboratorium',
                'kapasitas' => 45,
                'lokasi' => 'Gedung D Lantai 1',
                'keterangan' => 'Praktikum Fisiologi & Biokimia / Farmakologi',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-NONMIKRO-2',
                'nama' => 'Laboratorim Non Mikroskopik D.1.12',
                'tipe' => 'Laboratorium',
                'kapasitas' => 45,
                'lokasi' => 'Gedung D Lantai 1',
                'keterangan' => 'Praktikum Fisiologi & Non Mikroskopik',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-ANAT',
                'nama' => 'Laboratorium Anatomi',
                'tipe' => 'Laboratorium',
                'kapasitas' => 50,
                'lokasi' => 'Gedung Kedokteran',
                'keterangan' => 'Praktikum Anatomi & Kadaver',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-CSL',
                'nama' => 'Laboratorium keterampilan klinik',
                'tipe' => 'Laboratorium',
                'kapasitas' => 40,
                'lokasi' => 'Gedung Skills Lab',
                'keterangan' => 'Clinical Skills Lab (CSL) / Keterampilan Klinis Kedokteran',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'LAB-CBT',
                'nama' => 'Laboratorium CBT',
                'tipe' => 'Laboratorium',
                'kapasitas' => 100,
                'lokasi' => 'Gedung CBT Center',
                'keterangan' => 'Computer Based Testing (CBT) Center & Ujian Blok / Ujian Nasional',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'RDK',
                'nama' => 'Ruang Diskusi Kelompok',
                'tipe' => 'Ruang Diskusi',
                'kapasitas' => 15,
                'lokasi' => 'Gedung Kedokteran',
                'keterangan' => 'Diskusi Tutorial PBL (Problem Based Learning) / Pleno Kecil',
                'is_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('ruangans')->insert($defaultRuangans);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ruangans');
    }
};

