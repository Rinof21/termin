<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Modul;
use App\Models\TipeKegiatan;
use App\Models\User;
use Tests\TestCase;

class TipeKegiatanTest extends TestCase
{
    public function test_tipe_kegiatan_crud_and_sync(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();
        $this->assertNotNull($admin);
        $this->assertNotNull($modul);

        $namaAwal = 'Tutorial PjBL Uji';
        $namaBaru = 'Tutorial PjBL Revisi';

        TipeKegiatan::whereIn('nama', [$namaAwal, $namaBaru])->delete();
        $jadwal = null;

        try {
            // 1. Index menampilkan data default
            $this->actingAs($admin)->get('/admin/tipe-kegiatans')
                ->assertStatus(200)
                ->assertSee('Master Tipe / Bentuk Kegiatan')
                ->assertSee('Kuliah')
                ->assertSee('Keterampilan Klinis (FCP)');

            // 2. Store tipe kegiatan baru
            $this->actingAs($admin)->post('/admin/tipe-kegiatans', [
                'nama' => $namaAwal,
                'keterangan' => 'Deskripsi uji',
                'urutan' => 99,
                'is_aktif' => 1,
            ])->assertRedirect('/admin/tipe-kegiatans');

            $tipe = TipeKegiatan::where('nama', $namaAwal)->first();
            $this->assertNotNull($tipe);

            // 3. Otomatis muncul di dropdown Tambah Jadwal
            $this->actingAs($admin)->get('/admin/jadwals/create')
                ->assertStatus(200)
                ->assertSee($namaAwal)
                ->assertSee(route('admin.tipe-kegiatans.index'), false);

            // 4. Buat jadwal dengan tipe tersebut & cek peringatan hapus saat tertaut
            $jadwal = Jadwal::create([
                'modul_id' => $modul->id,
                'nama_kuliah' => 'Kuliah Tipe Uji',
                'tipe_kegiatan' => $namaAwal,
                'tanggal' => '2027-01-25',
                'jam_mulai' => '07:30',
                'jam_selesai' => '08:20',
            ]);

            $this->actingAs($admin)->get('/admin/tipe-kegiatans')
                ->assertStatus(200)
                ->assertSee('Tipe Kegiatan Sedang Digunakan')
                ->assertSee('Jadwal Kuliah');

            // 5. Update nama tipe otomatis menyinkronkan jadwal terkait
            $this->actingAs($admin)->put("/admin/tipe-kegiatans/{$tipe->id}", [
                'nama' => $namaBaru,
                'keterangan' => 'Deskripsi revisi',
                'urutan' => 99,
                'is_aktif' => 1,
            ])->assertRedirect('/admin/tipe-kegiatans');

            $this->assertEquals($namaBaru, $jadwal->fresh()->tipe_kegiatan);

            // 6. Hapus tipe dari master tidak menghapus teks pada jadwal lama
            $this->actingAs($admin)->delete("/admin/tipe-kegiatans/{$tipe->id}")
                ->assertRedirect('/admin/tipe-kegiatans');
            $this->assertDatabaseMissing('tipe_kegiatans', ['id' => $tipe->id]);
            $this->assertEquals($namaBaru, $jadwal->fresh()->tipe_kegiatan);
        } finally {
            if ($jadwal) {
                $jadwal->forceDelete();
            }
            TipeKegiatan::whereIn('nama', [$namaAwal, $namaBaru])->delete();
        }
    }
}
