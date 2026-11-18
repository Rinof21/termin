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
        Schema::create('jadwal_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('jadwal_id')->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('aksi')->default('diubah'); // 'dibuat', 'diubah', 'dijadwal_ulang', 'dihapus'
            $table->json('perubahan')->nullable(); // detail kolom sebelum vs sesudah
            $table->text('keterangan')->nullable(); // alasan pemindahan / catatan revisi
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_histories');
    }
};
