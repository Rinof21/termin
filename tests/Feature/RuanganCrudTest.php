<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\Modul;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RuanganCrudTest extends TestCase
{
    protected function getAdminUser(): User
    {
        return User::where('email', 'admin@admin.com')->first() ?: User::first();
    }

    public function test_ruangan_index_displays_seeded_rooms(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ruangans');
        $response->assertStatus(200);
        $response->assertSee('Master Data Ruangan Perkuliahan');
        $response->assertSee('Ruang Kuliah A.1.12');
        $response->assertSee('Ruang Kuliah C.1.6');
        $response->assertSee('Laboratorium Mikroskopik D.2.13/D.2.14');
        $response->assertSee('Laboratorium Anatomi');
        $response->assertSee('Laboratorium CBT');
        $response->assertSee('Ruang Diskusi Kelompok');
    }

    public function test_ruangan_create_page_accessible(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/ruangans/create');
        $response->assertStatus(200);
        $response->assertSee('Tambah Ruangan Baru');
    }

    public function test_ruangan_store_works(): void
    {
        $admin = $this->getAdminUser();
        $code = 'RK-TEST-' . rand(1000, 9999);

        $response = $this->actingAs($admin)->post('/admin/ruangans', [
            'kode' => $code,
            'nama' => 'Ruang Kuliah Uji Coba Baru',
            'tipe' => 'Ruang Kuliah',
            'kapasitas' => 80,
            'lokasi' => 'Gedung F Lantai 3',
            'keterangan' => 'Ruangan khusus uji coba otomatis',
            'is_aktif' => 1,
        ]);

        $response->assertRedirect('/admin/ruangans');
        $this->assertDatabaseHas('ruangans', [
            'kode' => $code,
            'nama' => 'Ruang Kuliah Uji Coba Baru',
            'kapasitas' => 80,
        ]);

        Ruangan::where('kode', $code)->delete();
    }

    public function test_ruangan_edit_and_update_works(): void
    {
        $admin = $this->getAdminUser();
        $code = 'RK-UP-' . rand(1000, 9999);
        $revCode = $code . '-REV';

        $ruangan = Ruangan::create([
            'kode' => $code,
            'nama' => 'Ruang Kuliah Sebelum Revisi',
            'tipe' => 'Ruang Kuliah',
            'kapasitas' => 80,
        ]);

        $responseEdit = $this->actingAs($admin)->get("/admin/ruangans/{$ruangan->id}/edit");
        $responseEdit->assertStatus(200);
        $responseEdit->assertSee('Ubah Data Ruangan');

        $responseUpdate = $this->actingAs($admin)->put("/admin/ruangans/{$ruangan->id}", [
            'kode' => $revCode,
            'nama' => 'Ruang Kuliah Uji Coba Direvisi',
            'tipe' => 'Laboratorium',
            'kapasitas' => 95,
            'lokasi' => 'Gedung F Lantai 4',
            'is_aktif' => 1,
        ]);

        $responseUpdate->assertRedirect('/admin/ruangans');
        $this->assertDatabaseHas('ruangans', [
            'id' => $ruangan->id,
            'kode' => $revCode,
            'nama' => 'Ruang Kuliah Uji Coba Direvisi',
            'kapasitas' => 95,
        ]);

        $ruangan->delete();
    }

    public function test_ruangan_destroy_works(): void
    {
        $admin = $this->getAdminUser();
        $ruangan = Ruangan::create([
            'kode' => 'RK-DEL-01',
            'nama' => 'Ruang Kuliah Untuk Dihapus',
            'tipe' => 'Ruang Kuliah',
        ]);

        $response = $this->actingAs($admin)->delete("/admin/ruangans/{$ruangan->id}");
        $response->assertRedirect('/admin/ruangans');
        $this->assertDatabaseMissing('ruangans', ['id' => $ruangan->id]);
    }

    public function test_ruangan_bulk_delete_works(): void
    {
        $admin = $this->getAdminUser();
        $r1 = Ruangan::create(['kode' => 'BULK-1', 'nama' => 'Ruang Bulk 1', 'tipe' => 'Ruang Kuliah']);
        $r2 = Ruangan::create(['kode' => 'BULK-2', 'nama' => 'Ruang Bulk 2', 'tipe' => 'Ruang Kuliah']);

        $response = $this->actingAs($admin)->post('/admin/ruangans/bulk-delete', [
            'ids' => [$r1->id, $r2->id],
        ]);

        $response->assertRedirect('/admin/ruangans');
        $this->assertDatabaseMissing('ruangans', ['id' => $r1->id]);
        $this->assertDatabaseMissing('ruangans', ['id' => $r2->id]);
    }

    public function test_ruangan_delete_shows_warning_when_linked_to_other_tables(): void
    {
        $admin = $this->getAdminUser();

        $ruanganLinked = Ruangan::create([
            'kode' => 'RK-ZLNK',
            'nama' => 'Ruang Uji Tautan 99',
            'tipe' => 'Ruang Kuliah',
            'is_aktif' => true,
        ]);
        $ruanganClean = Ruangan::create([
            'kode' => 'RK-ZCLN',
            'nama' => 'Ruang Kosong 99',
            'tipe' => 'Ruang Kuliah',
            'is_aktif' => true,
        ]);

        $modul = Modul::first();
        $mk = MataKuliah::create([
            'modul_id' => $modul->id,
            'kode' => 'MK-RLNK-1',
            'nama' => 'Materi Uji Ruangan',
            'ruangan' => 'Ruang Uji Tautan 99',
        ]);
        $jadwal = Jadwal::create([
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Kuliah Uji Ruangan',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-26',
            'jam_mulai' => '09:10',
            'jam_selesai' => '10:00',
            'ruangan' => 'Ruang Uji Tautan 99',
        ]);

        try {
            // 1. Cek akurasi usageMap
            $map = Ruangan::buildUsageMap(collect([$ruanganLinked, $ruanganClean]));
            $this->assertTrue($map[$ruanganLinked->id]['is_linked']);
            $this->assertEquals(1, $map[$ruanganLinked->id]['jadwal_count']);
            $this->assertEquals(1, $map[$ruanganLinked->id]['mata_kuliah_count']);
            $this->assertFalse($map[$ruanganClean->id]['is_linked']);

            // 2. Cek halaman index ruangan menampilkan peringatan SweetAlert data-confirm-html
            $response = $this->actingAs($admin)->get('/admin/ruangans?search=RK-ZLNK');
            $response->assertStatus(200);
            $response->assertSee('Peringatan: Data Ruangan Tertaut!', false);
            $response->assertSee('Jadwal Kuliah Aktif', false);
            $response->assertSee('Mata Kuliah / Materi Modul', false);
            $response->assertSee('akan memengaruhi tabel terkait', false);
        } finally {
            $jadwal->forceDelete();
            $mk->delete();
            $ruanganLinked->delete();
            $ruanganClean->delete();
        }
    }
}

