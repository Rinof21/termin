<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MasterModul;
use App\Models\MataKuliah;
use App\Models\Modul;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterModulTest extends TestCase
{
    public function test_master_modul_index_accessible(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        $response = $this->actingAs($admin)->get(route('admin.master-moduls.index'));
        $response->assertStatus(200);
        $response->assertSee('Katalog Master Modul');
    }

    public function test_master_modul_crud_operations(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        MasterModul::where('kode', 'TEST-KAT')->delete();

        // 1. Create page
        $resCreate = $this->actingAs($admin)->get(route('admin.master-moduls.create'));
        $resCreate->assertStatus(200);

        // 2. Store master modul
        $resStore = $this->actingAs($admin)->post(route('admin.master-moduls.store'), [
            'kode' => 'TEST-KAT',
            'nama' => 'Modul Kardio Respirasi Terpadu',
            'warna' => '#10b981',
            'keterangan' => 'Blok integrasi kardiovaskular dan respirasi.',
        ]);
        $resStore->assertRedirect(route('admin.master-moduls.index'));
        $this->assertDatabaseHas('master_moduls', ['kode' => 'TEST-KAT']);

        $masterModul = MasterModul::where('kode', 'TEST-KAT')->first();
        $this->assertNotNull($masterModul);

        // 3. Edit & Update
        $resEdit = $this->actingAs($admin)->get(route('admin.master-moduls.edit', $masterModul));
        $resEdit->assertStatus(200);

        $resUpdate = $this->actingAs($admin)->put(route('admin.master-moduls.update', $masterModul), [
            'kode' => 'TEST-KAT',
            'nama' => 'Modul Kardio Respirasi Terpadu (Revisi)',
            'warna' => '#059669',
            'keterangan' => 'Deskripsi baru.',
        ]);
        $resUpdate->assertRedirect(route('admin.master-moduls.index'));
        $this->assertDatabaseHas('master_moduls', ['nama' => 'Modul Kardio Respirasi Terpadu (Revisi)']);

        // 4. Plot ke semester via ModulController store
        $resPlot = $this->actingAs($admin)->post(route('admin.moduls.store'), [
            'master_modul_id' => $masterModul->id,
            'kode' => 'TEST-KAT',
            'nama' => 'Modul Kardio Respirasi Terpadu (Revisi)',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'termin' => 'Termin 1',
            'warna' => '#059669',
        ]);
        $resPlot->assertRedirect(route('admin.moduls.index'));
        $this->assertDatabaseHas('moduls', [
            'kode' => 'TEST-KAT',
            'master_modul_id' => $masterModul->id,
            'tahun_ajaran' => '2026/2027',
        ]);

        // 5. Cleanup
        Modul::where('kode', 'TEST-KAT')->delete();
        $masterModul->delete();
        $this->assertDatabaseMissing('master_moduls', ['kode' => 'TEST-KAT']);
    }

    public function test_store_moduls_from_katalog_batch(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        
        // Buat 2 master modul uji coba di katalog
        $mm1 = MasterModul::create([
            'kode' => 'BATCH-1',
            'nama' => 'Modul Batch 1',
            'warna' => '#3b82f6',
            'keterangan' => 'Uji coba batch 1',
        ]);

        $mm2 = MasterModul::create([
            'kode' => 'BATCH-2',
            'nama' => 'Modul Batch 2',
            'warna' => '#10b981',
            'keterangan' => 'Uji coba batch 2',
        ]);

        // Bersihkan modul semester jika sebelumnya tersisa
        Modul::whereIn('kode', ['BATCH-1', 'BATCH-2'])->delete();

        // Buka kedua modul sekaligus dari katalog ke Semester Ganjil T.A. 2026/2027 Termin 2 - 3
        $response = $this->actingAs($admin)->post(route('admin.moduls.store-from-katalog'), [
            'master_modul_ids' => [$mm1->id, $mm2->id],
            'tahun_ajaran' => '2026/2027',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 2 - 3',
        ]);

        $response->assertRedirect(route('admin.moduls.index', ['tahun_ajaran' => '2026/2027', 'tipe' => 'Ganjil']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('moduls', [
            'kode' => 'BATCH-1',
            'master_modul_id' => $mm1->id,
            'tahun_ajaran' => '2026/2027',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 2 - 3',
        ]);

        $this->assertDatabaseHas('moduls', [
            'kode' => 'BATCH-2',
            'master_modul_id' => $mm2->id,
            'tahun_ajaran' => '2026/2027',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 2 - 3',
        ]);

        // Cleanup
        Modul::whereIn('kode', ['BATCH-1', 'BATCH-2'])->delete();
        $mm1->delete();
        $mm2->delete();
    }

    public function test_master_modul_delete_shows_warning_when_linked_to_other_tables(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        $mmLinked = MasterModul::create([
            'kode' => 'KAT-LNK',
            'nama' => 'Katalog Uji Tautan',
            'warna' => '#ef4444',
        ]);
        $mmClean = MasterModul::create([
            'kode' => 'KAT-CLN',
            'nama' => 'Katalog Kosong Uji',
            'warna' => '#3b82f6',
        ]);

        $modul = Modul::create([
            'master_modul_id' => $mmLinked->id,
            'kode' => 'KAT-LNK',
            'nama' => 'Katalog Uji Tautan',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 4',
            'warna' => '#ef4444',
        ]);
        $mk = MataKuliah::create([
            'modul_id' => $modul->id,
            'kode' => 'MK-KLNK-1',
            'nama' => 'Materi Uji Katalog',
        ]);
        $jadwal = Jadwal::create([
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Kuliah Uji Katalog',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-27',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);

        try {
            // 1. Cek akurasi usageMap
            $map = MasterModul::buildUsageMap(collect([$mmLinked, $mmClean]));
            $this->assertTrue($map[$mmLinked->id]['is_linked']);
            $this->assertEquals(1, $map[$mmLinked->id]['modul_count']);
            $this->assertEquals(1, $map[$mmLinked->id]['mata_kuliah_count']);
            $this->assertEquals(1, $map[$mmLinked->id]['jadwal_count']);
            $this->assertFalse($map[$mmClean->id]['is_linked']);

            // 2. Cek halaman index katalog modul menampilkan peringatan SweetAlert data-confirm-html
            $response = $this->actingAs($admin)->get(route('admin.master-moduls.index', ['search' => 'KAT-LNK']));
            $response->assertStatus(200);
            $response->assertSee('Peringatan: Modul Katalog Tertaut!', false);
            $response->assertSee('Modul Semester (Plotting)', false);
            $response->assertSee('Mata Kuliah / Materi Modul', false);
            $response->assertSee('Jadwal Kuliah Aktif', false);
            $response->assertSee('akan memengaruhi tautan data terkait', false);
        } finally {
            $jadwal->forceDelete();
            $mk->delete();
            $modul->delete();
            $mmLinked->delete();
            $mmClean->delete();
        }
    }
}

