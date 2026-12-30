<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\Modul;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Termin;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class KedokteranScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (User::where('email', 'admin@admin.com')->doesntExist() || Jadwal::count() == 0 || Semester::where('kode', '2026.2')->doesntExist()) {
            $this->seed(DatabaseSeeder::class);
        }
    }

    public function test_calendar_page_and_events_api(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // Kalender view
        $response = $this->actingAs($admin)->get('/admin/jadwals');
        $response->assertStatus(200);
        $response->assertSee('Jadwal Termin S1 Kedokteran');
        $response->assertSee('FullCalendar');

        // Events JSON endpoint
        $response = $this->actingAs($admin)->get('/admin/jadwals/events');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            '*' => [
                'id',
                'title',
                'start',
                'end',
                'backgroundColor',
                'extendedProps' => [
                    'nama_kuliah',
                    'modul_nama',
                    'dosen',
                    'ruangan',
                    'jam',
                ]
            ]
        ]);
    }

    public function test_dosen_crud(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // Index
        $response = $this->actingAs($admin)->get('/admin/dosens');
        $response->assertStatus(200);

        // Store
        $response = $this->actingAs($admin)->post('/admin/dosens', [
            'kode' => 'KUS',
            'nama' => 'dr. Kusnadi, Sp.B',
            'nip' => '198901012015011001',
            'email' => 'kusnadi@fk.ac.id',
        ]);
        $response->assertRedirect('/admin/dosens');
        $this->assertDatabaseHas('dosens', ['kode' => 'KUS']);

        $dosen = Dosen::where('kode', 'KUS')->first();

        // Update
        $response = $this->actingAs($admin)->put("/admin/dosens/{$dosen->id}", [
            'kode' => 'KUS',
            'nama' => 'dr. Kusnadi, Sp.B, Subsp.Ped(K)',
        ]);
        $response->assertRedirect('/admin/dosens');
        $this->assertDatabaseHas('dosens', ['nama' => 'dr. Kusnadi, Sp.B, Subsp.Ped(K)']);

        // Destroy
        $response = $this->actingAs($admin)->delete("/admin/dosens/{$dosen->id}");
        $response->assertRedirect('/admin/dosens');
        $this->assertDatabaseMissing('dosens', ['id' => $dosen->id]);

        // Quick Store Dosen Luar / Tidak Tetap via AJAX
        $responseQuick = $this->actingAs($admin)->postJson('/admin/dosens/quick-store', [
            'nama' => 'dr. Bambang Santoso, Sp.A',
            'kode' => 'BMS',
        ]);
        $responseQuick->assertStatus(200);
        $responseQuick->assertJson([
            'success' => true,
            'dosen' => [
                'kode' => 'BMS',
                'nama' => 'dr. Bambang Santoso, Sp.A',
            ]
        ]);
        $this->assertDatabaseHas('dosens', ['kode' => 'BMS']);

        // Quick Store Dosen Luar dengan generate inisial otomatis
        $responseAuto = $this->actingAs($admin)->postJson('/admin/dosens/quick-store', [
            'nama' => 'Prof. Hendra Wijaya',
        ]);
        $responseAuto->assertStatus(200);
        $responseAuto->assertJson(['success' => true]);
        $autoKode = $responseAuto->json('dosen.kode');
        $this->assertNotEmpty($autoKode);
        $this->assertDatabaseHas('dosens', ['kode' => $autoKode, 'nama' => 'Prof. Hendra Wijaya']);

        // Bersihkan
        Dosen::where('kode', 'BMS')->delete();
        Dosen::where('kode', $autoKode)->delete();
    }

    public function test_modul_crud(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // Index
        $response = $this->actingAs($admin)->get('/admin/moduls');
        $response->assertStatus(200);

        // Store with flexible multi-termin string (e.g. 'Termin 2 - 3')
        $response = $this->actingAs($admin)->post('/admin/moduls', [
            'kode' => 'KARDIO',
            'nama' => 'Sistem Kardiovaskular',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 2 - 3',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil 2026/2027',
            'warna' => '#ef4444',
        ]);
        $response->assertRedirect('/admin/moduls');
        $this->assertDatabaseHas('moduls', [
            'kode' => 'KARDIO',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 2 - 3',
        ]);

        $modul = Modul::where('kode', 'KARDIO')->first();
        $this->assertNotNull($modul);
        // termin_id should be mapped to starting termin number (Termin 2)
        if ($modul->termin_id) {
            $this->assertStringContainsString('Termin 2', $modul->terminModel->nama ?? '');
        }

        // Update to multi-termin
        $responseUpdate = $this->actingAs($admin)->put("/admin/moduls/{$modul->id}", [
            'kode' => 'KARDIO',
            'nama' => 'Sistem Kardiovaskular Lanjutan',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 1 - 4 (Sepanjang Semester)',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil 2026/2027',
            'warna' => '#ef4444',
        ]);
        $responseUpdate->assertRedirect('/admin/moduls');
        $this->assertDatabaseHas('moduls', [
            'id' => $modul->id,
            'nama' => 'Sistem Kardiovaskular Lanjutan',
            'termin' => 'Termin 1 - 4 (Sepanjang Semester)',
        ]);

        // Destroy
        $response = $this->actingAs($admin)->delete("/admin/moduls/{$modul->id}");
        $response->assertRedirect('/admin/moduls');
        $this->assertDatabaseMissing('moduls', ['id' => $modul->id]);
    }

    public function test_modul_delete_shows_warning_when_linked_to_other_tables(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        $modulLinked = Modul::create([
            'kode' => 'MDL-MLNK',
            'nama' => 'Modul Uji Peringatan',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 4',
            'warna' => '#4f46e5',
        ]);
        $modulClean = Modul::create([
            'kode' => 'MDL-MCLN',
            'nama' => 'Modul Kosong Uji',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 4',
            'warna' => '#10b981',
        ]);

        $mk = MataKuliah::create([
            'modul_id' => $modulLinked->id,
            'kode' => 'MK-MLNK-1',
            'nama' => 'Materi Uji Modul',
        ]);
        $jadwal = Jadwal::create([
            'modul_id' => $modulLinked->id,
            'nama_kuliah' => 'Kuliah Uji Modul',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-28',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);

        try {
            $map = Modul::buildUsageMap(collect([$modulLinked, $modulClean]));
            $this->assertTrue($map[$modulLinked->id]['is_linked']);
            $this->assertEquals(1, $map[$modulLinked->id]['mata_kuliah_count']);
            $this->assertEquals(1, $map[$modulLinked->id]['jadwal_count']);
            $this->assertFalse($map[$modulClean->id]['is_linked']);

            $response = $this->actingAs($admin)->get(route('admin.moduls.index', [
                'search' => 'MDL-MLNK',
                'tipe' => 'Ganjil',
                'tahun_ajaran' => '2026/2027',
            ]));
            $response->assertStatus(200);
            $response->assertSee('Peringatan: Modul Semester Tertaut!', false);
            $response->assertSee('Mata Kuliah / Materi Modul', false);
            $response->assertSee('Jadwal Kuliah Aktif', false);
            $response->assertSee('akan memengaruhi tabel terkait', false);
        } finally {
            $jadwal->forceDelete();
            $mk->delete();
            $modulLinked->delete();
            $modulClean->delete();
        }
    }

    public function test_jadwal_crud(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();
        $dosen = Dosen::first();

        // 1. Create page dengan preset parameter dari klik slot matriks (tanggal, sesi, modul, kelompok)
        $responseCreate = $this->actingAs($admin)->get("/admin/jadwals/create?tanggal=2026-11-20&sesi=3&modul_id={$modul->id}&kelompok=A.1");
        $responseCreate->assertStatus(200);
        $responseCreate->assertSee('2026-11-20');
        $responseCreate->assertSee('Plotting Terpilih dari Sesi Matriks');
        $responseCreate->assertSee('Sesi 3');
        $preset = $responseCreate->viewData('preset');
        $this->assertEquals('2026-11-20', $preset['tanggal']);
        $this->assertEquals(3, $preset['sesi']);
        $this->assertEquals('09:10', $preset['jam_mulai']);
        $this->assertEquals('10:00', $preset['jam_selesai']);
        $this->assertEquals((string)$modul->id, (string)$preset['modul_id']);
        $this->assertEquals('A.1', $preset['kelompok']);

        // 2. Store
        $response = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'dosen_id' => $dosen->id,
            'nama_kuliah' => 'Kuliah Anatomi Jantung',
            'tipe_kegiatan' => 'Kuliah',
            'kelompok' => 'A.1',
            'ruangan' => 'R. Kuliah 101',
            'tanggal' => '2026-11-04',
            'jam_mulai' => '08:20',
            'jam_selesai' => '10:00',
        ]);
        $response->assertRedirect('/admin/jadwals');
        $this->assertDatabaseHas('jadwals', ['nama_kuliah' => 'Kuliah Anatomi Jantung']);
        $this->assertDatabaseHas('mata_kuliahs', [
            'modul_id' => $modul->id,
            'nama' => 'Kuliah Anatomi Jantung',
        ]);

        $jadwal = Jadwal::where('nama_kuliah', 'Kuliah Anatomi Jantung')->first();

        // Destroy (Soft Delete)
        $response = $this->actingAs($admin)->delete("/admin/jadwals/{$jadwal->id}");
        $response->assertRedirect();
        $this->assertSoftDeleted('jadwals', ['id' => $jadwal->id]);

        // Restore
        $response = $this->actingAs($admin)->post("/admin/jadwals/{$jadwal->id}/restore");
        $response->assertRedirect();
        $this->assertNotSoftDeleted('jadwals', ['id' => $jadwal->id]);

        // Force Delete
        $response = $this->actingAs($admin)->delete("/admin/jadwals/{$jadwal->id}/force-delete");
        $response->assertRedirect();
        $this->assertDatabaseMissing('jadwals', ['id' => $jadwal->id]);
    }

    public function test_jadwal_bulk_delete(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $jadwalIds = Jadwal::take(2)->pluck('id')->toArray();

        $response = $this->actingAs($admin)->post('/admin/jadwals/bulk-delete', [
            'ids' => $jadwalIds,
        ]);

        $response->assertRedirect();
        foreach ($jadwalIds as $id) {
            $this->assertSoftDeleted('jadwals', ['id' => $id]);
        }

        // Bulk Restore
        $response = $this->actingAs($admin)->post('/admin/jadwals/bulk-restore', [
            'ids' => $jadwalIds,
        ]);
        $response->assertRedirect();
        foreach ($jadwalIds as $id) {
            $this->assertNotSoftDeleted('jadwals', ['id' => $id]);
        }
    }

    public function test_jadwal_trash_management(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $activeSemester = Setting::getActiveSemester();
        $modul = Modul::where('tipe_semester', $activeSemester)->first() ?: Modul::first();
        $dummy = Jadwal::create([
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Dummy Soft Delete Test',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-29',
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:00',
        ]);

        // Soft delete
        $dummy->delete();
        $this->assertSoftDeleted('jadwals', ['id' => $dummy->id]);

        // Trash view accessible
        $res = $this->actingAs($admin)->get('/admin/jadwals/table?status=trash&semester=' . ($modul->tipe_semester ?? $activeSemester));
        $res->assertStatus(200);
        $res->assertSee('Dummy Soft Delete Test');

        // Empty trash
        $res = $this->actingAs($admin)->post('/admin/jadwals/empty-trash');
        $res->assertRedirect();
        $this->assertDatabaseMissing('jadwals', ['id' => $dummy->id]);
    }

    public function test_dosen_bulk_delete(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // Buat 2 dosen tanpa jadwal aktif
        $d1 = Dosen::create(['kode' => 'TST1', 'nama' => 'Dosen Test 1']);
        $d2 = Dosen::create(['kode' => 'TST2', 'nama' => 'Dosen Test 2']);

        $response = $this->actingAs($admin)->post('/admin/dosens/bulk-delete', [
            'ids' => [$d1->id, $d2->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('dosens', ['id' => $d1->id]);
        $this->assertDatabaseMissing('dosens', ['id' => $d2->id]);
    }

    public function test_dosen_delete_shows_warning_when_linked_to_other_tables(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        $dosenLinked = Dosen::create(['kode' => 'ZLNK', 'nama' => 'Dosen Tertaut Uji']);
        $dosenClean = Dosen::create(['kode' => 'ZCLN', 'nama' => 'Dosen Kosong Uji']);
        $dosenSimilar = Dosen::create(['kode' => 'ZLN', 'nama' => 'Dosen Mirip Kode']);

        $modul = Modul::create([
            'kode' => 'MDL-LNK',
            'nama' => 'Modul Uji Tautan Dosen',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 4',
            'warna' => '#4f46e5',
            'koordinator_id' => $dosenLinked->id,
            'pj_modul' => 'ZLNK',
        ]);

        $mk = MataKuliah::create([
            'modul_id' => $modul->id,
            'kode' => 'MK-LNK-1',
            'nama' => 'Materi Uji Tautan',
            'dosen_id' => $dosenLinked->id,
        ]);

        $jadwal = Jadwal::create([
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Kuliah Uji Tautan',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-25',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
            'dosen_id' => $dosenLinked->id,
            'pj_modul' => 'ZLNK',
        ]);

        try {
            // 1. Cek akurasi usageMap (kode mirip 'ZLN' tidak boleh ikut terdeteksi dari 'ZLNK')
            $map = Dosen::buildUsageMap(collect([$dosenLinked, $dosenClean, $dosenSimilar]));
            $this->assertTrue($map[$dosenLinked->id]['is_linked']);
            $this->assertEquals(1, $map[$dosenLinked->id]['modul_pj_count']);
            $this->assertEquals(1, $map[$dosenLinked->id]['jadwal_pengajar_count']);
            $this->assertEquals(1, $map[$dosenLinked->id]['jadwal_pengampu_utama_count']);
            $this->assertEquals(1, $map[$dosenLinked->id]['jadwal_pj_count']);
            $this->assertEquals(1, $map[$dosenLinked->id]['mata_kuliah_count']);
            $this->assertFalse($map[$dosenClean->id]['is_linked']);
            $this->assertFalse($map[$dosenSimilar->id]['is_linked']);

            // 2. Cek halaman index dosen menampilkan peringatan SweetAlert data-confirm-html
            $response = $this->actingAs($admin)->get(route('admin.dosens.index', ['search' => 'ZLNK']));
            $response->assertStatus(200);
            $response->assertSee('Peringatan: Data Dosen Tertaut!', false);
            $response->assertSee('Modul Semester (PJ / Koordinator)', false);
            $response->assertSee('Jadwal Kuliah (Dosen Pengajar / Pendamping)', false);
            $response->assertSee('Mata Kuliah / Materi Modul', false);
            $response->assertSee('akan memengaruhi tabel terkait', false);
        } finally {
            $jadwal->forceDelete();
            $mk->delete();
            $modul->delete();
            $dosenLinked->delete();
            $dosenClean->delete();
            $dosenSimilar->delete();
        }
    }

    public function test_semester_activation_and_filtering(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // Bersihkan dulu jika ada record sisa
        Modul::whereIn('kode', ['MDL_GANJIL', 'MDL_GENAP'])->delete();

        // 1. Buat modul Ganjil dan Genap
        $modulGanjil = Modul::create([
            'kode' => 'MDL_GANJIL',
            'nama' => 'Modul Semester Ganjil',
            'tipe_semester' => 'Ganjil',
            'termin' => 'Termin 1',
            'semester' => 'Semester Ganjil 2026/2027',
            'warna' => '#4f46e5',
        ]);

        $modulGenap = Modul::create([
            'kode' => 'MDL_GENAP',
            'nama' => 'Modul Semester Genap',
            'tipe_semester' => 'Genap',
            'termin' => 'Termin 2',
            'semester' => 'Semester Genap 2026/2027',
            'warna' => '#10b981',
        ]);

        // 2. Buat jadwal untuk masing-masing modul
        $jadwalGanjil = Jadwal::create([
            'modul_id' => $modulGanjil->id,
            'nama_kuliah' => 'Kuliah Khusus Ganjil',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-09',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
        ]);

        $jadwalGenap = Jadwal::create([
            'modul_id' => $modulGenap->id,
            'nama_kuliah' => 'Kuliah Khusus Genap',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-10',
            'jam_mulai' => '07:30',
            'jam_selesai' => '09:10',
        ]);

        try {
            // 3. Admin aktifkan semester Ganjil
            $response = $this->actingAs($admin)->post('/admin/settings/semester', [
                'semester' => 'Ganjil',
            ]);
            $response->assertRedirect();
            $this->assertEquals('Ganjil', \App\Models\Setting::getActiveSemester());

            // Di endpoint events FullCalendar, hanya jadwal semester ganjil yang muncul
            $responseEventsGanjil = $this->actingAs($admin)->getJson('/admin/jadwals/events');
            $responseEventsGanjil->assertStatus(200);
            $eventTitlesGanjil = collect($responseEventsGanjil->json())->pluck('title');
            $this->assertTrue($eventTitlesGanjil->contains('Kuliah Khusus Ganjil'));
            $this->assertFalse($eventTitlesGanjil->contains('Kuliah Khusus Genap'));

            // 4. Admin aktifkan semester Genap via kode tahun_semester 2026.2
            $response = $this->actingAs($admin)->post('/admin/settings/semester', [
                'tahun_semester' => '2026.2',
            ]);
            $response->assertRedirect();
            $this->assertEquals('Genap', \App\Models\Setting::getActiveSemester());
            $this->assertEquals('2026.2', \App\Models\Setting::getActiveTahunSemester());

            // Di endpoint events FullCalendar, sekarang hanya jadwal semester genap yang muncul
            $responseEventsGenap = $this->actingAs($admin)->getJson('/admin/jadwals/events');
            $responseEventsGenap->assertStatus(200);
            $eventTitlesGenap = collect($responseEventsGenap->json())->pluck('title');
            $this->assertFalse($eventTitlesGenap->contains('Kuliah Khusus Ganjil'));
            $this->assertTrue($eventTitlesGenap->contains('Kuliah Khusus Genap'));
        } finally {
            // Bersihkan data uji & kembalikan ke 2026.2 Genap
            $jadwalGanjil->delete();
            $jadwalGenap->delete();
            $modulGanjil->delete();
            $modulGenap->delete();
            \App\Models\Setting::setActiveTahunSemester('2026.2');
        }
    }

    public function test_mata_kuliah_crud(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();
        $dosen = Dosen::first();

        // 1. Index
        $response = $this->actingAs($admin)->get("/admin/moduls/{$modul->id}/mata-kuliahs");
        $response->assertStatus(200);
        $response->assertSee($modul->nama);

        // 2. Create Page
        $response = $this->actingAs($admin)->get("/admin/moduls/{$modul->id}/mata-kuliahs/create");
        $response->assertStatus(200);

        // 3. Store
        $response = $this->actingAs($admin)->post("/admin/moduls/{$modul->id}/mata-kuliahs", [
            'kode' => 'MK-TEST-01',
            'nama' => 'Mata Kuliah Uji Coba',
            'tipe_kegiatan' => 'Praktikum',
            'dosen_id' => $dosen->id,
            'ruangan' => 'Lab Komputer',
            'beban_jam' => '2 JP',
            'deskripsi' => 'Deskripsi materi uji coba',
        ]);
        $response->assertRedirect("/admin/moduls/{$modul->id}/mata-kuliahs");
        $this->assertDatabaseHas('mata_kuliahs', [
            'modul_id' => $modul->id,
            'nama' => 'Mata Kuliah Uji Coba',
        ]);

        $mk = MataKuliah::where('nama', 'Mata Kuliah Uji Coba')->first();

        // 4. Update
        $response = $this->actingAs($admin)->put("/admin/moduls/{$modul->id}/mata-kuliahs/{$mk->id}", [
            'kode' => 'MK-TEST-01-REV',
            'nama' => 'Mata Kuliah Uji Coba Direvisi',
            'tipe_kegiatan' => 'Kuliah',
        ]);
        $response->assertRedirect("/admin/moduls/{$modul->id}/mata-kuliahs");
        $this->assertDatabaseHas('mata_kuliahs', ['nama' => 'Mata Kuliah Uji Coba Direvisi']);

        // 5. Destroy
        $response = $this->actingAs($admin)->delete("/admin/moduls/{$modul->id}/mata-kuliahs/{$mk->id}");
        $response->assertRedirect("/admin/moduls/{$modul->id}/mata-kuliahs");
        $this->assertDatabaseMissing('mata_kuliahs', ['id' => $mk->id]);
    }

    public function test_termin_crud_and_activation(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Index termin
        $response = $this->actingAs($admin)->get('/admin/termins');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Jadwal Termin Perkuliahan');
        $response->assertSee('Termin 4 Genap');

        // 2. Create page
        $response = $this->actingAs($admin)->get('/admin/termins/create');
        $response->assertStatus(200);
        $response->assertSee('Tambah Jadwal Termin Baru');

        // 3. Store new termin
        $response = $this->actingAs($admin)->post('/admin/termins', [
            'nomor' => 9,
            'nama' => 'Termin 9 Uji Coba',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2027-01-25',
            'jumlah_minggu' => 6,
            'is_aktif' => 0,
            'keterangan' => 'Termin remedial/khusus',
        ]);
        $response->assertRedirect('/admin/termins?tipe=Ganjil');
        $this->assertDatabaseHas('termins', ['nama' => 'Termin 9 Uji Coba']);

        $termin = Termin::where('nama', 'Termin 9 Uji Coba')->first();
        $this->assertEquals(6, $termin->jumlah_minggu);
        $this->assertCount(6, $termin->daftar_minggu);

        // 4. Activate termin
        $response = $this->actingAs($admin)->post("/admin/termins/{$termin->id}/activate");
        $response->assertStatus(302);
        $this->assertTrue($termin->fresh()->is_aktif);
        $this->assertEquals('Ganjil', Setting::getActiveSemester());

        // 5. Update termin
        $response = $this->actingAs($admin)->put("/admin/termins/{$termin->id}", [
            'nomor' => 9,
            'nama' => 'Termin 9 Uji Coba Direvisi',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'tanggal_mulai' => '2027-01-25',
            'jumlah_minggu' => 6,
        ]);
        $response->assertRedirect('/admin/termins?tipe=Ganjil');
        $this->assertDatabaseHas('termins', ['nama' => 'Termin 9 Uji Coba Direvisi']);

        // 6. Reactivate Termin 4 so system stays on standard active termin
        $termin4 = Termin::where('nomor', 4)->where('tipe_semester', 'Genap')->first();
        Termin::setActive($termin4);

        // 7. Destroy non-active termin
        $response = $this->actingAs($admin)->delete("/admin/termins/{$termin->id}");
        $response->assertRedirect('/admin/termins?tipe=Ganjil');
        $this->assertDatabaseMissing('termins', ['id' => $termin->id]);

        // 8. Test Laporan Mengajar Dosen (Show & Export)
        $responseReport = $this->actingAs($admin)->get("/admin/termins/{$termin4->id}");
        $responseReport->assertStatus(200);
        $responseReport->assertSee('Laporan Beban Mengajar Dosen');
        $responseReport->assertSee('TOTAL LENGKAP final rev');
        $responseReport->assertSee('Minggu 1');
        $responseReport->assertSee('Kekurangan atau kelebihan Beban');

        $responseExport = $this->actingAs($admin)->get("/admin/termins/{$termin4->id}/export");
        $responseExport->assertStatus(200);
        $responseExport->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_semester_crud_and_activation(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        Semester::where('kode', '2028.1')->delete();

        // 1. Index semester
        $response = $this->actingAs($admin)->get('/admin/semesters');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Tahun Semester Akademik');
        $response->assertSee('2026.2');

        // 2. Create page
        $response = $this->actingAs($admin)->get('/admin/semesters/create');
        $response->assertStatus(200);
        $response->assertSee('Tambah Tahun Semester Baru');

        // 3. Store new semester
        $response = $this->actingAs($admin)->post('/admin/semesters', [
            'kode' => '2028.1',
            'nama' => 'Semester Ganjil 2028/2029',
            'tipe' => 'Ganjil',
            'tahun_ajaran' => '2028/2029',
            'is_aktif' => 0,
        ]);
        $response->assertRedirect('/admin/semesters');
        $this->assertDatabaseHas('semesters', ['kode' => '2028.1']);

        $semester = Semester::where('kode', '2028.1')->first();

        // 4. Activate semester
        $response = $this->actingAs($admin)->post("/admin/semesters/{$semester->id}/activate");
        $response->assertStatus(302);
        $this->assertEquals('2028.1', Setting::getActiveTahunSemester());
        $this->assertEquals('Ganjil', Setting::getActiveSemester());

        // 5. Update semester
        $response = $this->actingAs($admin)->put("/admin/semesters/{$semester->id}", [
            'kode' => '2028.1',
            'nama' => 'Semester Ganjil 2028/2029 (Revisi)',
            'tipe' => 'Ganjil',
            'tahun_ajaran' => '2028/2029',
        ]);
        $response->assertRedirect('/admin/semesters');
        $this->assertDatabaseHas('semesters', ['nama' => 'Semester Ganjil 2028/2029 (Revisi)']);

        // 6. Reactivate 2026.2 or other semester
        $otherSem = Semester::where('kode', '2026.2')->first() ?: Semester::where('kode', '!=', '2028.1')->first();
        if ($otherSem) {
            Semester::setActive($otherSem);
        }

        // 7. Delete non-active semester
        $response = $this->actingAs($admin)->delete("/admin/semesters/{$semester->id}");
        $response->assertRedirect('/admin/semesters');
        $this->assertDatabaseMissing('semesters', ['id' => $semester->id]);
    }

    public function test_jadwal_dosen_conflict_validation(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();
        
        // Bersihkan data tes jika ada sisa dari eksekusi sebelumnya
        Jadwal::whereIn('nama_kuliah', ['Kuliah Sesi Pagi 1', 'Kuliah Bentrok Utama', 'Kuliah Bentrok Pendamping', 'Kuliah Sesi Berikutnya Aman'])->delete();

        $dosen1 = Dosen::firstOrCreate(['kode' => 'DS1'], ['nama' => 'dr. Dosen Satu, Sp.A']);
        $dosen2 = Dosen::firstOrCreate(['kode' => 'DS2'], ['nama' => 'dr. Dosen Dua, Sp.PD']);

        // 1. Buat jadwal pertama: 08:20 - 10:00 dengan Dosen 1 sebagai utama
        $response = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'dosen_id' => $dosen1->id,
            'nama_kuliah' => 'Kuliah Sesi Pagi 1',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-25',
            'jam_mulai' => '08:20',
            'jam_selesai' => '10:00',
        ]);
        $response->assertRedirect('/admin/jadwals');
        $this->assertDatabaseHas('jadwals', ['nama_kuliah' => 'Kuliah Sesi Pagi 1']);

        // 2. Coba buat jadwal kedua dengan waktu bertubrukan (09:10 - 11:00) dan dosen utama sama (Dosen 1)
        $responseConflict1 = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'dosen_id' => $dosen1->id,
            'nama_kuliah' => 'Kuliah Bentrok Utama',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-25',
            'jam_mulai' => '09:10',
            'jam_selesai' => '11:00',
        ]);
        $responseConflict1->assertSessionHas('error');
        $responseConflict1->assertSessionHasErrors(['jam_mulai']);
        $this->assertDatabaseMissing('jadwals', ['nama_kuliah' => 'Kuliah Bentrok Utama']);

        // 3. Coba buat jadwal dengan Dosen 1 sebagai dosen pendamping pada waktu bertubrukan (08:20 - 09:10)
        $responseConflict2 = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'dosen_id' => $dosen2->id,
            'dosen_pendamping' => 'DS1',
            'nama_kuliah' => 'Kuliah Bentrok Pendamping',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-25',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);
        $responseConflict2->assertSessionHas('error');
        $this->assertDatabaseMissing('jadwals', ['nama_kuliah' => 'Kuliah Bentrok Pendamping']);

        // 4. Jadwal lanjutan tidak bertubrukan (10:10 - 11:00) untuk Dosen 1 harus berhasil
        $responseSuccess = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'dosen_id' => $dosen1->id,
            'nama_kuliah' => 'Kuliah Sesi Berikutnya Aman',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-25',
            'jam_mulai' => '10:10',
            'jam_selesai' => '11:00',
        ]);
        $responseSuccess->assertRedirect('/admin/jadwals');
        $this->assertDatabaseHas('jadwals', ['nama_kuliah' => 'Kuliah Sesi Berikutnya Aman']);

        // Bersihkan data tes
        Jadwal::whereIn('nama_kuliah', ['Kuliah Sesi Pagi 1', 'Kuliah Sesi Berikutnya Aman'])->delete();
        $dosen1->delete();
        $dosen2->delete();
    }

    public function test_jadwal_ruangan_conflict_validation(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();

        // 1. Buat jadwal di Ruang Anatomi A: 08:20 - 10:00
        $response = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Praktikum Anatomi Sesi 1',
            'tipe_kegiatan' => 'Praktikum',
            'ruangan' => 'Laboratorium Anatomi A',
            'tanggal' => '2026-11-26',
            'jam_mulai' => '08:20',
            'jam_selesai' => '10:00',
        ]);
        $response->assertRedirect('/admin/jadwals');
        $this->assertDatabaseHas('jadwals', ['nama_kuliah' => 'Praktikum Anatomi Sesi 1']);

        // 2. Coba buat jadwal di ruangan yang sama dengan jam bertubrukan (09:10 - 11:00)
        $resConflict = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Praktikum Fisiologi Bentrok Ruangan',
            'tipe_kegiatan' => 'Praktikum',
            'ruangan' => 'Laboratorium Anatomi A',
            'tanggal' => '2026-11-26',
            'jam_mulai' => '09:10',
            'jam_selesai' => '11:00',
        ]);
        $resConflict->assertSessionHas('error');
        $resConflict->assertSessionHasErrors(['ruangan']);
        $this->assertDatabaseMissing('jadwals', ['nama_kuliah' => 'Praktikum Fisiologi Bentrok Ruangan']);

        // 3. Endpoint API check-conflict mendeteksi bentrok ruangan
        $resApi = $this->actingAs($admin)->getJson(route('admin.jadwals.check-conflict', [
            'tanggal' => '2026-11-26',
            'jam_mulai' => '08:20',
            'jam_selesai' => '10:00',
            'ruangan' => 'Laboratorium Anatomi A',
        ]));
        $resApi->assertStatus(200);
        $resApi->assertJson([
            'has_conflict' => true,
        ]);
        $this->assertStringContainsString('Ruangan', $resApi->json('message'));

        // Bersihkan data tes
        Jadwal::where('nama_kuliah', 'Praktikum Anatomi Sesi 1')->delete();
    }

    public function test_modul_and_mata_kuliah_duplicate(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        
        // 1. Buat modul sumber (bersihkan terlebih dahulu jika ada sisa test sebelumnya)
        Modul::whereIn('kode', ['ORGDUP', 'ORGDUP_COPY'])->delete();
        $modul = Modul::create([
            'kode' => 'ORGDUP',
            'nama' => 'Modul Asli Uji Duplikasi',
            'semester' => 'Semester Genap 2026/2027',
            'tipe_semester' => 'Genap',
            'warna' => '#10b981',
        ]);

        // Buat materi mata kuliah di bawah modul sumber
        $mk = MataKuliah::create([
            'modul_id' => $modul->id,
            'kode' => 'ORGDUP',
            'nama' => 'Mata Kuliah Uji Duplikat',
            'tipe_kegiatan' => 'Kuliah',
        ]);

        // 2. Duplikasi Modul
        $response = $this->actingAs($admin)->post("/admin/moduls/{$modul->id}/duplicate");
        $response->assertRedirect('/admin/moduls');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('moduls', [
            'nama' => 'Modul Asli Uji Duplikasi (Salinan)',
            'kode' => 'ORGDUP_COPY',
        ]);

        $duplicatedModul = Modul::where('kode', 'ORGDUP_COPY')->first();
        $this->assertNotNull($duplicatedModul);

        // Pastikan mata kuliah di dalamnya ikut terduplikasi
        $this->assertDatabaseHas('mata_kuliahs', [
            'modul_id' => $duplicatedModul->id,
            'nama' => 'Mata Kuliah Uji Duplikat',
        ]);

        // 3. Duplikasi Mata Kuliah mandiri
        $responseMk = $this->actingAs($admin)->post("/admin/moduls/{$modul->id}/mata-kuliahs/{$mk->id}/duplicate");
        $responseMk->assertRedirect("/admin/moduls/{$modul->id}/mata-kuliahs");
        $responseMk->assertSessionHas('success');

        $this->assertDatabaseHas('mata_kuliahs', [
            'modul_id' => $modul->id,
            'nama' => 'Mata Kuliah Uji Duplikat (Salinan)',
        ]);

        // Bersihkan data
        $duplicatedModul->mataKuliahs()->delete();
        $duplicatedModul->delete();
        $modul->mataKuliahs()->delete();
        $modul->delete();
    }

    public function test_copy_moduls_from_another_academic_year(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        
        // Bersihkan modul uji coba jika ada
        Modul::where('tahun_ajaran', '2025')->delete();

        // 1. Kirim request salin modul dari 2026/2027 ke 2025
        $response = $this->actingAs($admin)->post('/admin/moduls/copy-from-year', [
            'source_tahun_ajaran' => '2026/2027',
            'target_tahun_ajaran' => '2025',
            'include_mata_kuliah' => '1',
        ]);

        $response->assertRedirect('/admin/moduls?tahun_ajaran=2025');
        $response->assertSessionHas('success');

        // Pastikan modul berhasil dibuat di TA 2025
        $count2025 = Modul::where('tahun_ajaran', '2025')->count();
        $this->assertGreaterThan(0, $count2025);

        // Pastikan kode BM1 ada di tahun 2025
        $modulBiomedis2025 = Modul::where('kode', 'BM1')->where('tahun_ajaran', '2025')->first();
        $this->assertNotNull($modulBiomedis2025);
        $this->assertGreaterThan(0, $modulBiomedis2025->mataKuliahs()->count());

        // Bersihkan data
        foreach (Modul::where('tahun_ajaran', '2025')->get() as $m2025) {
            $m2025->mataKuliahs()->delete();
            $m2025->delete();
        }
    }

    public function test_matrix_page_renders_correctly(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Tampilan default matriks
        $response = $this->actingAs($admin)->get('/admin/jadwals/matrix');
        $response->assertStatus(200);
        $response->assertSee('Matriks Jadwal Termin S1 Kedokteran');
        $response->assertSee('07.30 - 08.20');
        $response->assertSee('ISHOMA');
        $response->assertSee('Waktu / Sesi');

        // 2. Tampilan dengan filter semester Ganjil, minggu 1, dan hari senin
        $responseGanjil = $this->actingAs($admin)->get('/admin/jadwals/matrix?semester=Ganjil&minggu=1&hari=senin');
        $responseGanjil->assertStatus(200);
        $responseGanjil->assertSee('Semester Ganjil');
        $responseGanjil->assertSee('Minggu 1');
        $responseGanjil->assertSee('Senin');

        // 3. Tampilan dengan split_kelompok toggle
        $responseSplit = $this->actingAs($admin)->get('/admin/jadwals/matrix?semester=Ganjil&split_kelompok=1');
        $responseSplit->assertStatus(200);

        // 4. Default: split_kelompok tercentang secara default
        $responseGenap = $this->actingAs($admin)->get('/admin/jadwals/matrix?semester=Genap');
        $responseGenap->assertStatus(200);
        $this->assertTrue($responseGenap->viewData('splitKelompok'));

        // Dan jika user menonaktifkan centang (split_kelompok=0), kolom murni 1 modul = 1 kolom (hanya tahun ajaran tanggal aktif)
        $activeTahun = Setting::getActiveTahunAjaran();
        $modulsCount = Modul::where('tipe_semester', 'Genap')->where('tahun_ajaran', $activeTahun)->count();
        $responseNoSplit = $this->actingAs($admin)->get('/admin/jadwals/matrix?semester=Genap&split_kelompok=0');
        $responseNoSplit->assertStatus(200);
        $this->assertFalse($responseNoSplit->viewData('splitKelompok'));
        $this->assertCount($modulsCount, $responseNoSplit->viewData('columns'));

        // 5. Navigasi langsung ke tanggal via query parameter ?tanggal=2026-11-20 (Jum'at Minggu 3)
        $responseTanggal = $this->actingAs($admin)->get('/admin/jadwals/matrix?tanggal=2026-11-20&semester=Genap');
        $responseTanggal->assertStatus(200);
        $this->assertEquals(3, $responseTanggal->viewData('mingguNomor'));
        $this->assertEquals('jumat', $responseTanggal->viewData('hariSlug'));
        $this->assertEquals('2026-11-20', $responseTanggal->viewData('selectedDate'));
    }

    public function test_public_dashboard_and_events_api(): void
    {
        // 1. Dashboard publik tanpa autentikasi (guest) default ke tampilan kalender
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('SINAPS');
        $response->assertSee('S1 KEDOKTERAN');
        $response->assertSee('publicCalendar');
        $this->assertEquals('calendar', $response->viewData('currentView'));

        // Navigasi langsung dari klik kalender publik ke matriks via ?tanggal=2026-11-20
        $responseTanggalPublik = $this->get('/?view=matrix&tanggal=2026-11-20&semester=Genap');
        $responseTanggalPublik->assertStatus(200);
        $this->assertEquals('matrix', $responseTanggalPublik->viewData('currentView'));
        $this->assertEquals(3, $responseTanggalPublik->viewData('mingguNomor'));
        $this->assertEquals('jumat', $responseTanggalPublik->viewData('hariSlug'));
        $this->assertEquals('2026-11-20', $responseTanggalPublik->viewData('selectedDate'));

        // 2. Rute alias /jadwal default kalender
        $responseJadwal = $this->get('/jadwal');
        $responseJadwal->assertStatus(200);
        $this->assertEquals('calendar', $responseJadwal->viewData('currentView'));

        // 3. Endpoint API publik /api/public-events untuk FullCalendar
        $responseEvents = $this->get('/api/public-events');
        $responseEvents->assertStatus(200);
        $responseEvents->assertJsonStructure([
            '*' => [
                'id',
                'title',
                'start',
                'end',
                'backgroundColor',
                'extendedProps' => [
                    'nama_kuliah',
                    'modul_nama',
                    'dosen',
                    'ruangan',
                    'jam',
                ]
            ]
        ]);

        // 4. Verifikasi pencarian & filter berdasarkan dosen pengampu (meskipun bukan pengampu utama)
        $dosenPendamping = Dosen::where('kode', 'QRY')->first();
        if ($dosenPendamping) {
            $resDosen = $this->get('/api/public-events?semester=Ganjil&dosen_id=' . $dosenPendamping->id);
            $resDosen->assertStatus(200);
            $eventsDosen = $resDosen->json();
            $this->assertNotEmpty($eventsDosen);
            $this->assertEquals('KP. Wawancara Psikiatri', $eventsDosen[0]['extendedProps']['nama_kuliah']);
        }
    }

    public function test_public_portal_defaults_to_today_and_all_semesters(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Semua (Ganjil &amp; Genap)', false);
        $this->assertEquals('Semua', $response->viewData('semesterFilter'));
        $this->assertEquals(\Carbon\Carbon::today()->format('Y-m-d'), $response->viewData('calendarInitialDate'));

        $upcomingDay = $response->viewData('upcomingDay');
        $this->assertNotNull($upcomingDay);
        $this->assertGreaterThanOrEqual(\Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d'), $upcomingDay['date']);
        $response->assertDontSee('Jadwal Senin (02 Nov)', false);

        // Bahkan ketika query minggu/hari ikut dikirim dari dropdown semester, tetap utamakan hari ini / jadwal terdekat
        $resWithWeek = $this->get('/?view=calendar&minggu=1&hari=senin&semester=Semua');
        $resWithWeek->assertStatus(200);
        $this->assertNotNull($resWithWeek->viewData('upcomingDay'));
        $this->assertGreaterThanOrEqual(\Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d'), $resWithWeek->viewData('upcomingDay')['date']);

        $modulGanjil = Modul::create([
            'kode' => 'PUB-GNJ',
            'nama' => 'Modul Uji Publik Ganjil',
            'warna' => '#2563eb',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);
        $modulGenap = Modul::create([
            'kode' => 'PUB-GNP',
            'nama' => 'Modul Uji Publik Genap',
            'warna' => '#16a34a',
            'tipe_semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
        ]);

        $jadwalGanjil = Jadwal::create([
            'modul_id' => $modulGanjil->id,
            'nama_kuliah' => 'Uji Publik Ganjil Des',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-12-30',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);
        $jadwalGenap = Jadwal::create([
            'modul_id' => $modulGenap->id,
            'nama_kuliah' => 'Uji Publik Genap Jan',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2027-01-12',
            'jam_mulai' => '09:10',
            'jam_selesai' => '10:00',
        ]);

        try {
            // Default (tanpa param semester) menampilkan Ganjil dan Genap sekaligus dalam rentang Jan 2027
            $resAll = $this->getJson('/api/public-events?start=2026-12-28&end=2027-02-07');
            $resAll->assertStatus(200);
            $titlesAll = collect($resAll->json())->pluck('extendedProps.nama_kuliah');
            $this->assertTrue($titlesAll->contains('Uji Publik Ganjil Des'));
            $this->assertTrue($titlesAll->contains('Uji Publik Genap Jan'));

            // Filter eksplisit Genap tetap bekerja
            $resGenap = $this->getJson('/api/public-events?start=2026-12-28&end=2027-02-07&semester=Genap');
            $resGenap->assertStatus(200);
            $titlesGenap = collect($resGenap->json())->pluck('extendedProps.nama_kuliah');
            $this->assertFalse($titlesGenap->contains('Uji Publik Ganjil Des'));
            $this->assertTrue($titlesGenap->contains('Uji Publik Genap Jan'));

            // Filter eksplisit Ganjil tetap bekerja
            $resGanjil = $this->getJson('/api/public-events?start=2026-12-28&end=2027-02-07&semester=Ganjil');
            $resGanjil->assertStatus(200);
            $titlesGanjil = collect($resGanjil->json())->pluck('extendedProps.nama_kuliah');
            $this->assertTrue($titlesGanjil->contains('Uji Publik Ganjil Des'));
            $this->assertFalse($titlesGanjil->contains('Uji Publik Genap Jan'));
        } finally {
            $jadwalGanjil->forceDelete();
            $jadwalGenap->forceDelete();
            $modulGanjil->delete();
            $modulGenap->delete();
        }
    }

    public function test_public_panel_prefers_today_schedule_over_future_date(): void
    {
        $todayWib = \Carbon\Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $modulToday = Modul::create([
            'kode' => 'TDY-TST',
            'nama' => 'Modul Uji Hari Ini',
            'warna' => '#059669',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);
        $jadwalToday = Jadwal::create([
            'modul_id' => $modulToday->id,
            'nama_kuliah' => 'Uji Jadwal Hari Ini Panel',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => $todayWib,
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);

        try {
            $resToday = $this->get('/');
            $resToday->assertStatus(200);
            $resToday->assertSee('Jadwal Hari Ini:', false);
            $resToday->assertSee('Uji Jadwal Hari Ini Panel');
            $this->assertTrue($resToday->viewData('upcomingDay')['is_today']);
            $this->assertEquals($todayWib, $resToday->viewData('upcomingDay')['date']);
        } finally {
            $jadwalToday->forceDelete();
            $modulToday->delete();
        }
    }

    public function test_public_matrix_day_and_week_links_preserve_termin(): void
    {
        $terminJan = Termin::where('tipe_semester', 'Genap')
            ->whereDate('tanggal_mulai', '<=', '2027-01-04')
            ->whereDate('tanggal_selesai', '>=', '2027-01-04')
            ->first();
        $this->assertNotNull($terminJan);

        $resSenin = $this->get('/?view=matrix&tanggal=2027-01-04&semester=Semua');
        $resSenin->assertStatus(200);
        $this->assertEquals($terminJan->id, $resSenin->viewData('currentTermin')->id);
        $resSenin->assertSee('termin_id=' . $terminJan->id, false);
        $resSenin->assertSee('hari=selasa', false);

        // Klik tombol Selasa (05 Jan) dengan parameter termin_id yang dihasilkan link
        $resSelasa = $this->get('/?view=matrix&termin_id=' . $terminJan->id . '&semester=Semua&minggu=1&hari=selasa');
        $resSelasa->assertStatus(200);
        $this->assertEquals('2027-01-05', $resSelasa->viewData('selectedDate'));
        $this->assertEquals($terminJan->id, $resSelasa->viewData('currentTermin')->id);

        // Klik tab Minggu 2 tetap berada di Termin 1 Genap (bukan lompat ke November)
        $resMinggu2 = $this->get('/?view=matrix&termin_id=' . $terminJan->id . '&semester=Semua&minggu=2');
        $resMinggu2->assertStatus(200);
        $this->assertEquals(2, $resMinggu2->viewData('mingguNomor'));
        $this->assertEquals('2027-01-11', $resMinggu2->viewData('selectedDate'));
    }

    public function test_plot_and_edit_from_matrix_returns_to_same_date(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();
        $this->assertNotNull($modul);

        $returnUrl = '/admin/jadwals/matrix?tanggal=2027-01-05';

        // 1. Halaman matriks tanggal 5 Jan menyertakan return_to pada tombol tambah/plot
        $resMatrix = $this->actingAs($admin)->get($returnUrl);
        $resMatrix->assertStatus(200);
        $resMatrix->assertSee('return_to=', false);
        $resMatrix->assertSee('2027-01-05', false);

        // 2. Halaman create menerima dan menampilkan hidden input return_to
        $resCreate = $this->actingAs($admin)->get('/admin/jadwals/create?tanggal=2027-01-05&modul_id=' . $modul->id . '&return_to=' . urlencode($returnUrl));
        $resCreate->assertStatus(200);
        $resCreate->assertSee('name="return_to"', false);
        $resCreate->assertSee($returnUrl, false);

        $jadwal = null;
        try {
            // 3. Simpan plot baru mengarahkan kembali ke matriks tanggal 5 Jan
            $resStore = $this->actingAs($admin)->post('/admin/jadwals', [
                'modul_id' => $modul->id,
                'nama_kuliah' => 'Uji Return Matrix 5 Jan',
                'tipe_kegiatan' => 'Kuliah',
                'tanggal' => '2027-01-05',
                'jam_mulai' => '07:30',
                'jam_selesai' => '08:20',
                'return_to' => $returnUrl,
            ]);
            $resStore->assertRedirect($returnUrl);

            $jadwal = Jadwal::where('nama_kuliah', 'Uji Return Matrix 5 Jan')->first();
            $this->assertNotNull($jadwal);

            // 4. Update jadwal mengarahkan kembali ke matriks tanggal 5 Jan
            $resUpdate = $this->actingAs($admin)->put("/admin/jadwals/{$jadwal->id}", [
                'modul_id' => $modul->id,
                'nama_kuliah' => 'Uji Return Matrix 5 Jan Rev',
                'tipe_kegiatan' => 'Kuliah',
                'tanggal' => '2027-01-05',
                'jam_mulai' => '07:30',
                'jam_selesai' => '08:20',
                'return_to' => $returnUrl,
            ]);
            $resUpdate->assertRedirect($returnUrl);

            // 5. URL eksternal ditolak dan kembali ke default /admin/jadwals
            $resEvil = $this->actingAs($admin)->put("/admin/jadwals/{$jadwal->id}", [
                'modul_id' => $modul->id,
                'nama_kuliah' => 'Uji Return Matrix 5 Jan Rev',
                'tipe_kegiatan' => 'Kuliah',
                'tanggal' => '2027-01-05',
                'jam_mulai' => '07:30',
                'jam_selesai' => '08:20',
                'return_to' => 'https://evil.example/redirect',
            ]);
            $resEvil->assertRedirect('/admin/jadwals');
        } finally {
            if ($jadwal) {
                $jadwal->forceDelete();
            }
        }
    }

    public function test_ruangan_filter_on_admin_and_public_schedules(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();
        $this->assertNotNull($modul);

        $jadwalA = Jadwal::create([
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Uji Filter Ruangan A',
            'tipe_kegiatan' => 'Kuliah',
            'ruangan' => 'Ruang Uji Alpha 101',
            'tanggal' => '2027-01-19',
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:20',
        ]);
        $jadwalB = Jadwal::create([
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Uji Filter Ruangan B',
            'tipe_kegiatan' => 'Kuliah',
            'ruangan' => 'Ruang Uji Beta 202',
            'tanggal' => '2027-01-19',
            'jam_mulai' => '09:10',
            'jam_selesai' => '10:00',
        ]);

        try {
            // 1. Admin calendar view & events API
            $this->actingAs($admin)->get('/dashboard')
                ->assertStatus(200)
                ->assertSee('Semua Ruangan')
                ->assertSee('Ruang Uji Alpha 101');

            $resAdminApi = $this->actingAs($admin)->getJson('/admin/jadwals/events?start=2027-01-18&end=2027-01-20&semester=Semua&ruangan=' . urlencode('Ruang Uji Alpha 101'));
            $resAdminApi->assertStatus(200);
            $titlesAdmin = collect($resAdminApi->json())->pluck('extendedProps.nama_kuliah');
            $this->assertTrue($titlesAdmin->contains('Uji Filter Ruangan A'));
            $this->assertFalse($titlesAdmin->contains('Uji Filter Ruangan B'));

            // 2. Admin table view
            $this->actingAs($admin)->get('/admin/jadwals/table?semester=Semua&ruangan=' . urlencode('Ruang Uji Alpha 101'))
                ->assertStatus(200)
                ->assertSee('Uji Filter Ruangan A')
                ->assertDontSee('Uji Filter Ruangan B');

            // 3. Public portal view & events API
            $this->get('/')
                ->assertStatus(200)
                ->assertSee('Semua Ruangan')
                ->assertSee('Ruang Uji Beta 202');

            $resPublicApi = $this->getJson('/api/public-events?start=2027-01-18&end=2027-01-20&semester=Semua&ruangan=' . urlencode('Ruang Uji Beta 202'));
            $resPublicApi->assertStatus(200);
            $titlesPublic = collect($resPublicApi->json())->pluck('extendedProps.nama_kuliah');
            $this->assertFalse($titlesPublic->contains('Uji Filter Ruangan A'));
            $this->assertTrue($titlesPublic->contains('Uji Filter Ruangan B'));
        } finally {
            $jadwalA->forceDelete();
            $jadwalB->forceDelete();
        }
    }

    public function test_hide_external_dosen_ext_in_termin_report(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $termin = Termin::first();
        $modul = Modul::first();
        $this->assertNotNull($termin);
        $this->assertNotNull($modul);

        $dosenExt = Dosen::create([
            'kode' => 'EXT-UJI',
            'nama' => 'Departemen External Uji',
        ]);
        $dosenReg = Dosen::create([
            'kode' => 'REG-UJI',
            'nama' => 'Dosen Reguler Uji',
        ]);
        $jadwalDate = $termin->tanggal_mulai ? $termin->tanggal_mulai->format('Y-m-d') : '2026-11-02';
        $jadwalExt = Jadwal::create([
            'modul_id' => $modul->id,
            'dosen_id' => $dosenExt->id,
            'nama_kuliah' => 'Kuliah External Uji',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => $jadwalDate,
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:20',
        ]);
        $jadwalReg = Jadwal::create([
            'modul_id' => $modul->id,
            'dosen_id' => $dosenReg->id,
            'nama_kuliah' => 'Kuliah Reguler Uji',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => $jadwalDate,
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);

        try {
            // 1. Default menampilkan checkbox toggle & kedua dosen
            $this->actingAs($admin)->get("/admin/termins/{$termin->id}")
                ->assertStatus(200)
                ->assertSee('Sembunyikan Dosen External (EXT)')
                ->assertSee('EXT-UJI')
                ->assertSee('REG-UJI');

            // 2. Parameter hide_ext=1 menyembunyikan dosen berawalan EXT pada laporanDosen & halaman cetak
            $resHideExt = $this->actingAs($admin)->get("/admin/termins/{$termin->id}?hide_ext=1");
            $resHideExt->assertStatus(200);
            $kodesHideExt = collect($resHideExt->viewData('laporanDosen'))->pluck('kode');
            $this->assertFalse($kodesHideExt->contains('EXT-UJI'));
            $this->assertTrue($kodesHideExt->contains('REG-UJI'));

            $this->actingAs($admin)->get("/admin/termins/{$termin->id}/print?hide_ext=1")
                ->assertStatus(200)
                ->assertDontSee('EXT-UJI')
                ->assertSee('REG-UJI');
        } finally {
            $jadwalExt->forceDelete();
            $jadwalReg->forceDelete();
            $dosenExt->delete();
            $dosenReg->delete();
        }
    }

    public function test_public_matrix_hide_empty_columns(): void
    {
        $terminJan = Termin::where('tipe_semester', 'Genap')
            ->whereDate('tanggal_mulai', '<=', '2027-01-08')
            ->whereDate('tanggal_selesai', '>=', '2027-01-08')
            ->first();
        $this->assertNotNull($terminJan);

        $modulIsi = Modul::create([
            'kode' => 'EMP-ISI',
            'nama' => 'Modul Uji Berisi',
            'warna' => '#2563eb',
            'tipe_semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
            'termin' => 'Termin ' . $terminJan->nomor,
        ]);
        $modulKosong = Modul::create([
            'kode' => 'EMP-KSG',
            'nama' => 'Modul Uji Kosong',
            'warna' => '#16a34a',
            'tipe_semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
            'termin' => 'Termin ' . $terminJan->nomor,
        ]);
        $jadwal = Jadwal::create([
            'modul_id' => $modulIsi->id,
            'nama_kuliah' => 'Uji Kolom Terisi',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2027-01-08',
            'jam_mulai' => '07:30',
            'jam_selesai' => '08:20',
        ]);

        try {
            // Default menampilkan kedua kolom + checkbox Sembunyikan Jadwal Kosong
            $resDefault = $this->get('/?view=matrix&tanggal=2027-01-08&semester=Semua');
            $resDefault->assertStatus(200);
            $resDefault->assertSee('Sembunyikan Jadwal Kosong');
            $defaultKodes = collect($resDefault->viewData('columns'))->pluck('kode');
            $this->assertTrue($defaultKodes->contains('EMP-ISI'));
            $this->assertTrue($defaultKodes->contains('EMP-KSG'));

            // Saat hide_empty=1 di publik, kolom tanpa jadwal disembunyikan
            $resHide = $this->get('/?view=matrix&tanggal=2027-01-08&semester=Semua&hide_empty=1');
            $resHide->assertStatus(200);
            $hideKodes = collect($resHide->viewData('columns'))->pluck('kode');
            $this->assertTrue($hideKodes->contains('EMP-ISI'));
            $this->assertFalse($hideKodes->contains('EMP-KSG'));
            $this->assertGreaterThanOrEqual(1, $resHide->viewData('hiddenEmptyCount'));

            // Cek juga pada Matriks Admin
            $admin = User::where('email', 'admin@admin.com')->first();
            $resAdminDefault = $this->actingAs($admin)->get('/admin/jadwals/matrix?tanggal=2027-01-08&semester=Genap');
            $resAdminDefault->assertStatus(200)->assertSee('Sembunyikan Jadwal Kosong');
            $adminDefaultKodes = collect($resAdminDefault->viewData('columns'))->pluck('kode');
            $this->assertTrue($adminDefaultKodes->contains('EMP-ISI'));
            $this->assertTrue($adminDefaultKodes->contains('EMP-KSG'));

            $resAdminHide = $this->actingAs($admin)->get('/admin/jadwals/matrix?tanggal=2027-01-08&semester=Genap&hide_empty=1');
            $resAdminHide->assertStatus(200);
            $adminHideKodes = collect($resAdminHide->viewData('columns'))->pluck('kode');
            $this->assertTrue($adminHideKodes->contains('EMP-ISI'));
            $this->assertFalse($adminHideKodes->contains('EMP-KSG'));
            $this->assertGreaterThanOrEqual(1, $resAdminHide->viewData('hiddenEmptyCount'));
        } finally {
            $jadwal->forceDelete();
            $modulIsi->delete();
            $modulKosong->delete();
        }
    }

    public function test_drag_and_drop_move_jadwal_matrix_and_calendar(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $moduls = Modul::take(2)->get();
        $this->assertGreaterThanOrEqual(2, $moduls->count());
        $modul1 = $moduls[0];
        $modul2 = $moduls[1];
        $dosen = Dosen::first();
        $this->assertNotNull($dosen);

        $jadwal1 = Jadwal::create([
            'modul_id' => $modul1->id,
            'dosen_id' => $dosen->id,
            'nama_kuliah' => 'Uji Drag Drop 1',
            'tipe_kegiatan' => 'Kuliah',
            'kelompok' => 'A.1',
            'tanggal' => '2027-01-20',
            'jam_mulai' => '08:20',
            'jam_selesai' => '10:00',
        ]);
        $jadwalConflict = Jadwal::create([
            'modul_id' => $modul2->id,
            'dosen_id' => $dosen->id,
            'nama_kuliah' => 'Uji Drag Drop Bentrok',
            'tipe_kegiatan' => 'Kuliah',
            'kelompok' => 'A.1',
            'tanggal' => '2027-01-21',
            'jam_mulai' => '10:10',
            'jam_selesai' => '11:50',
        ]);

        try {
            // 0. Guest tidak bisa memindahkan jadwal
            $this->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'calendar',
                'tanggal' => '2027-01-22',
            ])->assertStatus(401);

            // 1. Geser 2 sesi (Sesi 2-3 -> Sesi 4) di matriks menjaga durasi (10:10 - 11:50) & pindah kelompok A.1 -> A.2
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'matrix',
                'tanggal' => '2027-01-20',
                'target_sesi' => 4,
                'target_modul_id' => $modul1->id,
                'target_kelompok' => 'A.2',
            ])->assertStatus(200)->assertJson(['ok' => true]);

            $jadwal1->refresh();
            $this->assertEquals('10:10', substr($jadwal1->jam_mulai, 0, 5));
            $this->assertEquals('11:50', substr($jadwal1->jam_selesai, 0, 5));
            $this->assertEquals('A.2', $jadwal1->kelompok);

            // 1b. Resize kurangi jumlah sesi (2 -> 1 sesi: 10:10 - 11:00)
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'matrix',
                'tanggal' => '2027-01-20',
                'target_sesi' => 4,
                'target_rowspan' => 1,
                'target_modul_id' => $modul1->id,
                'target_kelompok' => 'A.2',
            ])->assertStatus(200)->assertJson(['ok' => true]);
            $jadwal1->refresh();
            $this->assertEquals('10:10', substr($jadwal1->jam_mulai, 0, 5));
            $this->assertEquals('11:00', substr($jadwal1->jam_selesai, 0, 5));

            // 1c. Resize tolak jika melewati batas ISHOMA (Sesi 4 + 3 sesi -> melewati 11:50)
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'matrix',
                'tanggal' => '2027-01-20',
                'target_sesi' => 4,
                'target_rowspan' => 3,
                'target_modul_id' => $modul1->id,
                'target_kelompok' => 'A.2',
            ])->assertStatus(422)->assertJson(['ok' => false]);

            // 1d. Resize tambah kembali (1 -> 2 sesi: 10:10 - 11:50)
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'matrix',
                'tanggal' => '2027-01-20',
                'target_sesi' => 4,
                'target_rowspan' => 2,
                'target_modul_id' => $modul1->id,
                'target_kelompok' => 'A.2',
            ])->assertStatus(200)->assertJson(['ok' => true]);
            $jadwal1->refresh();
            $this->assertEquals('11:50', substr($jadwal1->jam_selesai, 0, 5));

            // 2. Tolak geser 2 sesi ke Sesi 5 (melewati batas ISHOMA 11:50)
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'matrix',
                'tanggal' => '2027-01-20',
                'target_sesi' => 5,
                'target_modul_id' => $modul1->id,
                'target_kelompok' => 'A.2',
            ])->assertStatus(422)->assertJson(['ok' => false]);

            // 3. Tolak geser lintas modul
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'matrix',
                'tanggal' => '2027-01-20',
                'target_sesi' => 1,
                'target_modul_id' => $modul2->id,
            ])->assertStatus(422)->assertJson(['ok' => false]);

            // 4. Tolak geser kalender yang bentrok dosen di tanggal 2027-01-21 jam 10:10 - 11:50
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'calendar',
                'tanggal' => '2027-01-21',
            ])->assertStatus(422)->assertJson(['ok' => false]);

            // 5. Geser kalender ke tanggal kosong 2027-01-22 berhasil & mempertahankan jam
            $this->actingAs($admin)->patchJson("/admin/jadwals/{$jadwal1->id}/move", [
                'mode' => 'calendar',
                'tanggal' => '2027-01-22',
            ])->assertStatus(200)->assertJson(['ok' => true]);

            $jadwal1->refresh();
            $this->assertEquals('2027-01-22', $jadwal1->tanggal->format('Y-m-d'));
            $this->assertEquals('10:10', substr($jadwal1->jam_mulai, 0, 5));
            $this->assertEquals('11:50', substr($jadwal1->jam_selesai, 0, 5));

            // 6. Audit trail tercatat
            $this->assertDatabaseHas('jadwal_histories', [
                'jadwal_id' => $jadwal1->id,
                'aksi' => 'diatur_ulang',
            ]);
        } finally {
            $jadwal1->histories()->delete();
            $jadwalConflict->histories()->delete();
            $jadwal1->forceDelete();
            $jadwalConflict->forceDelete();
        }
    }

    public function test_plot_create_form_preselects_module_across_semester_filter(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modulGenap = Modul::create([
            'kode' => 'PLT-GNP',
            'nama' => 'Modul Plot Genap Uji',
            'warna' => '#2563eb',
            'tipe_semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
            'termin' => 'Termin 1',
        ]);

        try {
            // Sesi admin berada di Ganjil, tetapi klik Plot pada modul Genap di 2027-01-12
            $res = $this->actingAs($admin)
                ->withSession(['admin_filter_semester' => 'Ganjil', 'admin_filter_tahun_semester' => '2026.1'])
                ->get("/admin/jadwals/create?modul_id={$modulGenap->id}&tanggal=2027-01-12&jam_mulai=08:20&jam_selesai=09:10&sesi=2");

            $res->assertStatus(200);
            $moduls = $res->viewData('moduls');
            $this->assertTrue($moduls->contains('id', $modulGenap->id));
            $res->assertSee('value="' . $modulGenap->id . '" selected', false);
            $res->assertSee('Modul Plot Genap Uji');
        } finally {
            $modulGenap->delete();
        }
    }

    public function test_admin_dashboard_defaults_to_today_and_all_semesters(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Semua (Ganjil &amp; Genap)', false);
        $this->assertEquals('Semua', $response->viewData('semesterFilter'));
        $this->assertEquals(\Carbon\Carbon::today()->format('Y-m-d'), $response->viewData('tanggal'));

        $modulGanjil = Modul::create([
            'kode' => 'ADM-GNJ',
            'nama' => 'Modul Uji Admin Ganjil',
            'warna' => '#2563eb',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
        ]);
        $modulGenap = Modul::create([
            'kode' => 'ADM-GNP',
            'nama' => 'Modul Uji Admin Genap',
            'warna' => '#16a34a',
            'tipe_semester' => 'Genap',
            'tahun_ajaran' => '2026/2027',
        ]);

        $jadwalGanjil = Jadwal::create([
            'modul_id' => $modulGanjil->id,
            'nama_kuliah' => 'Uji Admin Ganjil Des',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-12-30',
            'jam_mulai' => '08:20',
            'jam_selesai' => '09:10',
        ]);
        $jadwalGenap = Jadwal::create([
            'modul_id' => $modulGenap->id,
            'nama_kuliah' => 'Uji Admin Genap Jan',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2027-01-12',
            'jam_mulai' => '09:10',
            'jam_selesai' => '10:00',
        ]);

        try {
            $resAll = $this->actingAs($admin)->getJson('/admin/jadwals/events?start=2026-12-28&end=2027-02-07&semester=Semua');
            $resAll->assertStatus(200);
            $titlesAll = collect($resAll->json())->pluck('extendedProps.nama_kuliah');
            $this->assertTrue($titlesAll->contains('Uji Admin Ganjil Des'));
            $this->assertTrue($titlesAll->contains('Uji Admin Genap Jan'));

            $resGenap = $this->actingAs($admin)->getJson('/admin/jadwals/events?start=2026-12-28&end=2027-02-07&semester=Genap');
            $resGenap->assertStatus(200);
            $titlesGenap = collect($resGenap->json())->pluck('extendedProps.nama_kuliah');
            $this->assertFalse($titlesGenap->contains('Uji Admin Ganjil Des'));
            $this->assertTrue($titlesGenap->contains('Uji Admin Genap Jan'));
        } finally {
            $jadwalGanjil->forceDelete();
            $jadwalGenap->forceDelete();
            $modulGanjil->delete();
            $modulGenap->delete();
        }
    }

    public function test_pj_modul_multiple_and_separation_from_pengampu(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        Jadwal::withTrashed()->where('nama_kuliah', 'Kuliah Etika Kedokteran PJ')->forceDelete();
        Modul::where('kode', 'PJ-TEST')->delete();

        $dosens = Dosen::take(3)->get();
        $this->assertGreaterThanOrEqual(2, $dosens->count());
        $pj1 = $dosens[0];
        $pj2 = $dosens[1];
        $pengampu = $dosens->count() > 2 ? $dosens[2] : $dosens[0];

        // 1. Simpan Modul dengan multiple PJ Modul (lebih dari 1 orang)
        $response = $this->actingAs($admin)->post('/admin/moduls', [
            'kode' => 'PJ-TEST',
            'nama' => 'Modul Uji Coba PJ Modul',
            'tipe_semester' => 'Genap',
            'semester' => 'Semester 4',
            'tahun_semester' => '2026.2',
            'warna' => '#6366f1',
            'pj_modul' => [$pj1->kode, $pj2->kode],
        ]);
        $response->assertRedirect('/admin/moduls');

        $modul = Modul::where('kode', 'PJ-TEST')->first();
        $this->assertNotNull($modul);
        $this->assertCount(2, $modul->pj_modul_list);
        $this->assertTrue(str_contains($modul->pj_modul, $pj1->kode));
        $this->assertTrue(str_contains($modul->pj_modul, $pj2->kode));

        // 2. Simpan Jadwal dengan Modul tersebut
        // PJ Modul adalah koordinator (tidak otomatis mengajar), pengampu adalah $pengampu
        $responseJadwal = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'pj_modul' => $modul->pj_modul,
            'nama_kuliah' => 'Kuliah Etika Kedokteran PJ',
            'tipe_kegiatan' => 'Kuliah',
            'tanggal' => '2026-11-23',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:40',
            'ruangan' => 'R. 201',
            'dosen_id' => $pengampu->id,
        ]);
        $responseJadwal->assertRedirect('/admin/jadwals');

        $jadwal = Jadwal::where('nama_kuliah', 'Kuliah Etika Kedokteran PJ')->first();
        $this->assertNotNull($jadwal);
        $this->assertCount(2, $jadwal->pj_modul_list);

        // 3. Pastikan API events admin memuat pj_modul, pj_modul_list, dan dosen_pengampu_list
        $resEvents = $this->actingAs($admin)->getJson('/admin/jadwals/events?modul_id=' . $modul->id);
        $resEvents->assertStatus(200);
        $events = $resEvents->json();
        $this->assertNotEmpty($events);
        $this->assertArrayHasKey('pj_modul', $events[0]['extendedProps']);
        $this->assertArrayHasKey('pj_modul_list', $events[0]['extendedProps']);
        $this->assertArrayHasKey('dosen_pengampu_list', $events[0]['extendedProps']);
        $this->assertCount(2, $events[0]['extendedProps']['pj_modul_list']);
        $this->assertNotEmpty($events[0]['extendedProps']['dosen_pengampu_list']);

        // 4. Bersihkan data
        $jadwal->forceDelete();
        $modul->delete();
    }

    public function test_global_tahun_ajaran_and_semester_switcher(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Pastikan semester 2025.1 dan 2026.1 ada
        $sem2025 = Semester::firstOrCreate(
            ['kode' => '2025.1'],
            [
                'nama' => 'Semester Ganjil 2025/2026',
                'tipe' => 'Ganjil',
                'tahun_ajaran' => '2025/2026',
                'is_aktif' => false,
            ]
        );

        $sem2026 = Semester::firstOrCreate(
            ['kode' => '2026.1'],
            [
                'nama' => 'Semester Ganjil 2026/2027',
                'tipe' => 'Ganjil',
                'tahun_ajaran' => '2026/2027',
                'is_aktif' => false,
            ]
        );

        // 2. Aktifkan semester 2025.1 secara global
        $response = $this->actingAs($admin)->post(route('admin.semesters.activate', $sem2025));
        $response->assertStatus(302);

        $this->assertEquals('2025.1', Setting::getActiveTahunSemester());
        $this->assertEquals('Ganjil', Setting::getActiveSemester());
        $this->assertEquals('2025/2026', Setting::getActiveTahunAjaran());

        // 3. Akses halaman admin/moduls tanpa query param tahun_ajaran
        // Halaman harus otomatis merender modul T.A. 2025/2026
        $resModuls = $this->actingAs($admin)->get(route('admin.moduls.index'));
        $resModuls->assertStatus(200);
        $resModuls->assertSee('T.A. 2025/2026');

        // 4. Kembalikan ke semester 2026.1
        $this->actingAs($admin)->post(route('admin.semesters.activate', $sem2026));
        $this->assertEquals('2026.1', Setting::getActiveTahunSemester());
        $this->assertEquals('2026/2027', Setting::getActiveTahunAjaran());
    }

    public function test_session_filter_does_not_affect_public_page_or_other_users(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Pastikan sistem resmi berada di 2026.1 (Ganjil, 2026/2027)
        $sem2026 = Semester::firstOrCreate(['kode' => '2026.1'], [
            'nama' => 'Semester Ganjil 2026/2027',
            'tipe' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'is_aktif' => true,
        ]);
        Semester::setActive($sem2026);
        $officialTahun = Setting::getActiveTahunAjaran();
        $this->assertEquals('2026/2027', $officialTahun);

        // 2. Admin A memfilter sesinya ke 2025.2 (Genap 2025/2026) via context.switch
        Semester::firstOrCreate(['kode' => '2025.2'], [
            'nama' => 'Semester Genap 2025/2026',
            'tipe' => 'Genap',
            'tahun_ajaran' => '2025/2026',
            'is_aktif' => false,
        ]);

        $resSwitch = $this->actingAs($admin)->post(route('admin.context.switch'), [
            'tahun_semester' => '2025.2',
        ]);
        $resSwitch->assertStatus(302);
        $resSwitch->assertSessionHas('admin_filter_tahun_semester', '2025.2');
        $resSwitch->assertSessionHas('admin_filter_semester', 'Genap');
        $resSwitch->assertSessionHas('admin_filter_tahun_ajaran', '2025/2026');

        // 3. Database Setting TIDAK BERUBAH (tetap 2026.1 / 2026/2027)
        $this->assertEquals('2026.1', Setting::getActiveTahunSemester());
        $this->assertEquals('2026/2027', Setting::getActiveTahunAjaran());

        // 4. Halaman publik (Guest / mahasiswa) sama sekali TIDAK terpengaruh
        $resPublic = $this->get(route('home'));
        $resPublic->assertStatus(200);
        $resPublic->assertSee('2026/2027');

        // 5. Admin yang sedang memfilter sesi melihat T.A. 2025/2026 di Data Modul
        $resModul = $this->actingAs($admin)
            ->withSession([
                'admin_filter_tahun_semester' => '2025.2',
                'admin_filter_semester' => 'Genap',
                'admin_filter_tahun_ajaran' => '2025/2026',
            ])
            ->get(route('admin.moduls.index'));
        $resModul->assertStatus(200);
        $resModul->assertSee('T.A. 2025/2026');

        // 5b. Admin yang sedang memfilter sesi melihat T.A. 2025/2026 dan termin 2025.2 di Data Termin
        $resTermin = $this->actingAs($admin)
            ->withSession([
                'admin_filter_tahun_semester' => '2025.2',
                'admin_filter_semester' => 'Genap',
                'admin_filter_tahun_ajaran' => '2025/2026',
            ])
            ->get(route('admin.termins.index'));
        $resTermin->assertStatus(200);
        $resTermin->assertSee('T.A. 2025/2026');
        $resTermin->assertSee('2025.2');
        $resTermin->assertSee('Termin 4 Genap');
        $resTermin->assertSee('Tahun 2025/2026');
        $resTermin->assertDontSee('Tahun 2026/2027');

        // 6. Reset filter sesi mengembalikan tampilan admin ke periode resmi
        $resReset = $this->actingAs($admin)
            ->withSession([
                'admin_filter_tahun_semester' => '2025.2',
                'admin_filter_semester' => 'Genap',
                'admin_filter_tahun_ajaran' => '2025/2026',
            ])
            ->post(route('admin.context.reset'));
        $resReset->assertStatus(302);
        $resReset->assertSessionMissing('admin_filter_tahun_semester');
    }

    public function test_calendar_and_matrix_display_moduls_scoped_to_academic_year_by_date(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Tanggal di November 2026 (jangkauan T.A. 2026/2027)
        $date2026 = '2026-11-02';
        $res2026 = $this->actingAs($admin)->getJson(route('admin.jadwals.modules-for-date', ['date' => $date2026]));
        $res2026->assertStatus(200);
        $res2026->assertJson([
            'tahun_ajaran' => '2026/2027',
            'tipe_semester' => 'Ganjil',
        ]);
        $moduls2026 = $res2026->json('moduls');
        $this->assertNotEmpty($moduls2026);
        foreach ($moduls2026 as $m) {
            $this->assertEquals('2026/2027', $m['tahun_ajaran']);
        }

        // 2. Tanggal di 2025 (jangkauan T.A. 2025/2026 Termin 4 Ganjil: 12 Mei - 22 Jun 2025)
        $date2025 = '2025-05-15';
        $res2025 = $this->actingAs($admin)->getJson(route('admin.jadwals.modules-for-date', ['date' => $date2025]));
        $res2025->assertStatus(200);
        $res2025->assertJson([
            'tahun_ajaran' => '2025/2026',
            'tipe_semester' => 'Ganjil',
        ]);
        $moduls2025 = $res2025->json('moduls');
        $this->assertNotEmpty($moduls2025);
        foreach ($moduls2025 as $m) {
            $this->assertEquals('2025/2026', $m['tahun_ajaran']);
        }

        // 3. Kalender view: data modul yang di-pass ke view hanya milik T.A. 2026/2027
        $resCalendar = $this->actingAs($admin)->get(route('admin.jadwals.index'));
        $resCalendar->assertStatus(200);
        $viewModuls = $resCalendar->viewData('moduls');
        $this->assertNotEmpty($viewModuls);
        foreach ($viewModuls as $vm) {
            $this->assertEquals('2026/2027', $vm->tahun_ajaran);
        }
    }

    public function test_termin_export_xlsx_and_print_layout(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $termin = Termin::first();

        // 1. Uji export XLSX
        $resXlsx = $this->actingAs($admin)->get(route('admin.termins.export-xlsx', $termin));
        $resXlsx->assertStatus(200);
        $resXlsx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 2. Uji cetak dokumen resmi (KOP Surat Dekanat & Tanda Tangan)
        $resPrint = $this->actingAs($admin)->get(route('admin.termins.print', $termin));
        $resPrint->assertStatus(200);
        $resPrint->assertSee('KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI');
        $resPrint->assertSee('FAKULTAS KEDOKTERAN');
        $resPrint->assertSee('REKAPITULASI LAPORAN BEBAN MENGAJAR DOSEN');
        $resPrint->assertSee('Wakil Dekan I Bidang Akademik');
        $resPrint->assertSee('Ketua Program Studi Sarjana Kedokteran');
    }

    public function test_jadwal_audit_trail_and_reschedule_tracking(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $modul = Modul::first();

        // 1. Buat jadwal baru -> Harus otomatis membuat JadwalHistory 'dibuat'
        Jadwal::where('nama_kuliah', 'Kuliah Uji Audit Trail')->delete();

        $resCreate = $this->actingAs($admin)->post('/admin/jadwals', [
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Kuliah Uji Audit Trail',
            'tipe_kegiatan' => 'Kuliah',
            'ruangan' => 'Ruang Teori 1',
            'tanggal' => '2026-11-28',
            'jam_mulai' => '13:00',
            'jam_selesai' => '13:50',
        ]);
        $resCreate->assertRedirect('/admin/jadwals');

        $jadwal = Jadwal::where('nama_kuliah', 'Kuliah Uji Audit Trail')->first();
        $this->assertNotNull($jadwal);

        $this->assertDatabaseHas('jadwal_histories', [
            'jadwal_id' => $jadwal->id,
            'aksi' => 'dibuat',
        ]);

        // 2. Update jadwal dengan reschedule (geser jam dan ruangan)
        $resUpdate = $this->actingAs($admin)->put("/admin/jadwals/{$jadwal->id}", [
            'modul_id' => $modul->id,
            'nama_kuliah' => 'Kuliah Uji Audit Trail',
            'tipe_kegiatan' => 'Kuliah',
            'ruangan' => 'Auditorium Utama',
            'tanggal' => '2026-11-28',
            'jam_mulai' => '14:40',
            'jam_selesai' => '15:30',
            'alasan_perubahan' => 'Pindah ke sesi sore karena auditorium dipakai gladi bersih pagi.',
        ]);
        $resUpdate->assertRedirect('/admin/jadwals');

        $this->assertDatabaseHas('jadwal_histories', [
            'jadwal_id' => $jadwal->id,
            'aksi' => 'dijadwal_ulang',
            'keterangan' => 'Pindah ke sesi sore karena auditorium dipakai gladi bersih pagi.',
        ]);

        // 3. Pastikan halaman edit menampilkan riwayat perubahan
        $resEdit = $this->actingAs($admin)->get("/admin/jadwals/{$jadwal->id}/edit");
        $resEdit->assertStatus(200);
        $resEdit->assertSee('Riwayat Perubahan');
        $resEdit->assertSee('Audit Trail');
        $resEdit->assertSee('Pindah ke sesi sore karena auditorium dipakai gladi bersih pagi.');

        // 4. Bersihkan data
        $jadwal->delete();
    }

    public function test_matrix_with_date_opens_matching_termin_and_month(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Klik tanggal di Maret 2026 (2026-03-14) harus membuka Termin 2, bukan Termin 4 (November)
        $res = $this->actingAs($admin)->get('/admin/jadwals/matrix?tanggal=2026-03-14');
        $res->assertStatus(200);
        $res->assertSee('Termin 2');
        $res->assertSee('14 Maret 2026');
        $res->assertDontSee('November 2026');

        // 2. modules-for-date API untuk Maret 2026 mengembalikan termin_nama Termin 2
        $resApi = $this->actingAs($admin)->getJson('/admin/jadwals/modules-for-date?date=2026-03-15');
        $resApi->assertStatus(200);
        $resApi->assertJson([
            'termin_nama' => 'Termin 2',
        ]);
        $this->assertNotEmpty($resApi->json('daftar_minggu'));
    }

    public function test_roadmap_page_renders_successfully(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();
        $response = $this->actingAs($admin)->get(route('admin.roadmap.index'));
        $response->assertStatus(200);
        $response->assertSee('Roadmap Pengembangan Sistem');
        $response->assertSee('Navigasi Kalender Multi-Bulan');
        $response->assertSee('Sinkronisasi Termin Dinamis');
    }

    public function test_admin_guide_page_renders_successfully(): void
    {
        // Guest harus diarahkan ke login
        $this->get(route('admin.guide.index'))->assertRedirect(route('login'));

        $admin = User::where('email', 'admin@admin.com')->first();
        $response = $this->actingAs($admin)->get(route('admin.guide.index'));
        $response->assertStatus(200);
        $response->assertSee('Petunjuk Penggunaan Admin SINAPS');
        $response->assertSee('Alur Kerja Cepat');
        $response->assertSee('Referensi 9 Sesi Jam Kuliah Tetap');
        $response->assertSee('Tanya Jawab (FAQ)');
        $response->assertSee('Peringatan Hapus Data Dosen & Ruangan Tertaut', false);
        $response->assertSee('Buka Kotak Sampah Jadwal');
    }

    public function test_create_jadwal_dropdown_moduls_scoped_to_academic_year_without_duplicates(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // 1. Matriks tanggal 2026-11-14 harus Semester Ganjil & modul Ganjil (bukan Genap)
        $resMatrix = $this->actingAs($admin)->get(route('admin.jadwals.matrix', ['tanggal' => '2026-11-14']));
        $resMatrix->assertStatus(200);
        $resMatrix->assertSee('Semester Ganjil');
        $this->assertEquals('Ganjil', $resMatrix->viewData('semesterFilter'));

        // 2. Form Tambah Jadwal pada tanggal 2026-11-14 hanya berisi modul Ganjil
        $response = $this->actingAs($admin)->get(route('admin.jadwals.create', [
            'tanggal' => '2026-11-14',
        ]));
        $response->assertStatus(200);
        
        $modulsInView = $response->viewData('moduls');
        $this->assertNotEmpty($modulsInView);
        
        // Pastikan seluruh modul bertipe Ganjil
        foreach ($modulsInView as $m) {
            $this->assertEquals('Ganjil', $m->tipe_semester, "Modul {$m->kode} ({$m->nama}) seharusnya bertipe Ganjil, bukan Genap");
        }

        // Pastikan tidak ada modul Genap (seperti KRD atau RSP)
        $kodes = $modulsInView->pluck('kode')->all();
        $this->assertNotContains('KRD', $kodes);
        $this->assertNotContains('RSP', $kodes);

        // Pastikan tidak ada ID atau kode modul yang duplikat
        $ids = $modulsInView->pluck('id')->all();
        $this->assertEquals(count($ids), count(array_unique($ids)), 'Daftar ID modul pada dropdown tidak boleh memiliki duplikat');
        $this->assertEquals(count($kodes), count(array_unique($kodes)), 'Daftar kode modul pada dropdown tidak boleh memiliki duplikat');
    }

    public function test_moduls_filtered_by_termin_on_calendar_api_and_matrix(): void
    {
        $admin = User::where('email', 'admin@admin.com')->first();

        // Buat 3 modul dengan termin berbeda pada T.A. 2026/2027 Semester Ganjil
        $mTermin1 = Modul::create([
            'kode' => 'UT-T1',
            'nama' => 'Modul Khusus Termin 1',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 1',
            'warna' => '#f97316',
        ]);

        $mTermin23 = Modul::create([
            'kode' => 'UT-T23',
            'nama' => 'Modul Lintas Termin 2-3',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 2 - 3',
            'warna' => '#06b6d4',
        ]);

        $mAllTermin = Modul::create([
            'kode' => 'UT-ALL',
            'nama' => 'Modul Sepanjang Semester',
            'tipe_semester' => 'Ganjil',
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Semester Ganjil',
            'termin' => 'Termin 1 - 4 (Sepanjang Semester)',
            'warna' => '#84cc16',
        ]);

        try {
            // 1. Cek tanggal di Termin 1 Ganjil (2026-01-15) -> UT-T1 & UT-ALL tampil, UT-T23 & modul Termin 4 TIDAK tampil
            $resT1 = $this->actingAs($admin)->getJson(route('admin.jadwals.modules-for-date', ['date' => '2026-01-15']));
            $resT1->assertStatus(200);
            $kodesT1 = collect($resT1->json('moduls'))->pluck('kode')->all();
            $this->assertContains('UT-T1', $kodesT1);
            $this->assertContains('UT-ALL', $kodesT1);
            $this->assertNotContains('UT-T23', $kodesT1);
            $this->assertNotContains('BM1', $kodesT1);

            // 2. Cek tanggal di Termin 3 Ganjil (2026-04-15) -> UT-T23 & UT-ALL tampil, UT-T1 & modul Termin 4 TIDAK tampil
            $resT3 = $this->actingAs($admin)->getJson(route('admin.jadwals.modules-for-date', ['date' => '2026-04-15']));
            $resT3->assertStatus(200);
            $kodesT3 = collect($resT3->json('moduls'))->pluck('kode')->all();
            $this->assertContains('UT-T23', $kodesT3);
            $this->assertContains('UT-ALL', $kodesT3);
            $this->assertNotContains('UT-T1', $kodesT3);
            $this->assertNotContains('BM1', $kodesT3);

            // 3. Cek tampilan Matriks pada Termin 3 Ganjil (2026-04-15) -> modul yang tampil sesuai Termin 3
            $resMatrixT3 = $this->actingAs($admin)->get(route('admin.jadwals.matrix', ['tanggal' => '2026-04-15']));
            $resMatrixT3->assertStatus(200);
            $matrixKodesT3 = $resMatrixT3->viewData('moduls')->pluck('kode')->all();
            $this->assertContains('UT-T23', $matrixKodesT3);
            $this->assertContains('UT-ALL', $matrixKodesT3);
            $this->assertNotContains('UT-T1', $matrixKodesT3);
            $this->assertNotContains('BM1', $matrixKodesT3);
        } finally {
            $mTermin1->delete();
            $mTermin23->delete();
            $mAllTermin->delete();
        }
    }
}



