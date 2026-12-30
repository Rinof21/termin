<?php

use App\Http\Controllers\AcademicContextController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\MasterModulController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\ModulController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicScheduleController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RuanganController;
use App\Http\Controllers\SemesterController;
use App\Http\Controllers\TerminController;
use App\Http\Controllers\TipeKegiatanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Schedule Dashboard (Bisa diakses mahasiswa, dosen & umum tanpa login)
Route::get('/', [PublicScheduleController::class, 'index'])->name('home');
Route::get('/jadwal', [PublicScheduleController::class, 'index'])->name('public.jadwal');
Route::get('/api/public-events', [PublicScheduleController::class, 'events'])->name('public.events');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Admin & Spatie Permission Management
    Route::prefix('admin')->name('admin.')->group(function () {
        // Users CRUD
        Route::resource('users', UserController::class);

        // Roles CRUD
        Route::resource('roles', RoleController::class);

        // Permissions CRUD
        Route::resource('permissions', PermissionController::class);

        // Jadwal Termin & Kalender
        Route::get('jadwals', [JadwalController::class, 'index'])->name('jadwals.index');
        Route::get('jadwals/table', [JadwalController::class, 'table'])->name('jadwals.table');
        Route::get('jadwals/matrix', [JadwalController::class, 'matrix'])->name('jadwals.matrix');
        Route::get('jadwals/events', [JadwalController::class, 'events'])->name('jadwals.events');
        Route::get('jadwals/modules-for-date', [JadwalController::class, 'modulesForDate'])->name('jadwals.modules-for-date');
        Route::get('jadwals/check-conflict', [JadwalController::class, 'checkConflictApi'])->name('jadwals.check-conflict');
        Route::post('jadwals/bulk-delete', [JadwalController::class, 'bulkDelete'])->name('jadwals.bulk-delete');
        Route::post('jadwals/bulk-restore', [JadwalController::class, 'bulkRestore'])->name('jadwals.bulk-restore');
        Route::post('jadwals/bulk-force-delete', [JadwalController::class, 'bulkForceDelete'])->name('jadwals.bulk-force-delete');
        Route::post('jadwals/empty-trash', [JadwalController::class, 'emptyTrash'])->name('jadwals.empty-trash');
        Route::patch('jadwals/{jadwal}/move', [JadwalController::class, 'move'])->name('jadwals.move');
        Route::post('jadwals/{id}/restore', [JadwalController::class, 'restore'])->name('jadwals.restore');
        Route::delete('jadwals/{id}/force-delete', [JadwalController::class, 'forceDelete'])->name('jadwals.force-delete');
        Route::resource('jadwals', JadwalController::class)->except(['index']);

        // Filter Konteks Akademik Sesi Admin (T.A. / Semester / Termin lokal sesi)
        Route::post('context/switch', [AcademicContextController::class, 'switch'])->name('context.switch');
        Route::post('context/reset', [AcademicContextController::class, 'reset'])->name('context.reset');

        // Pengaturan Sistem (Semester Aktif)
        Route::post('settings/semester', [ModulController::class, 'switchSemester'])->name('settings.semester');

        // Master Data Tahun Semester (2026.1, 2026.2, 2027.1, dst)
        Route::post('semesters/bulk-delete', [SemesterController::class, 'bulkDelete'])->name('semesters.bulk-delete');
        Route::post('semesters/{semester}/activate', [SemesterController::class, 'activate'])->name('semesters.activate');
        Route::resource('semesters', SemesterController::class);

        // Jadwal Termin Akademik (6-8 Termin per Semester)
        Route::post('termins/bulk-delete', [TerminController::class, 'bulkDelete'])->name('termins.bulk-delete');
        Route::post('termins/{termin}/activate', [TerminController::class, 'activate'])->name('termins.activate');
        Route::get('termins/{termin}/export', [TerminController::class, 'export'])->name('termins.export');
        Route::get('termins/{termin}/export-xlsx', [TerminController::class, 'exportXlsx'])->name('termins.export-xlsx');
        Route::get('termins/{termin}/print', [TerminController::class, 'printLaporan'])->name('termins.print');
        Route::resource('termins', TerminController::class);

        // Katalog Master Modul Kurikulum (Independen, Pilihan B)
        Route::post('master-moduls/bulk-delete', [MasterModulController::class, 'bulkDelete'])->name('master-moduls.bulk-delete');
        Route::resource('master-moduls', MasterModulController::class);

        // Data Modul & Mata Kuliah di dalam Modul (Plotting Semester Berjalan)
        Route::post('moduls/copy-from-year', [ModulController::class, 'copyFromYear'])->name('moduls.copy-from-year');
        Route::post('moduls/store-from-katalog', [ModulController::class, 'storeFromKatalog'])->name('moduls.store-from-katalog');
        Route::post('moduls/{modul}/duplicate', [ModulController::class, 'duplicate'])->name('moduls.duplicate');
        Route::post('moduls/{modul}/mata-kuliahs/{mata_kuliah}/duplicate', [MataKuliahController::class, 'duplicate'])->name('moduls.mata-kuliahs.duplicate');
        Route::post('moduls/{modul}/mata-kuliahs/bulk-delete', [MataKuliahController::class, 'bulkDelete'])->name('moduls.mata-kuliahs.bulk-delete');
        Route::resource('moduls.mata-kuliahs', MataKuliahController::class);
        Route::resource('moduls', ModulController::class);

        // Data Dosen
        Route::get('dosens/export-xlsx', [DosenController::class, 'exportXlsx'])->name('dosens.export-xlsx');
        Route::get('dosens/template-xlsx', [DosenController::class, 'templateXlsx'])->name('dosens.template-xlsx');
        Route::post('dosens/import-xlsx', [DosenController::class, 'importXlsx'])->name('dosens.import-xlsx');
        Route::post('dosens/quick-store', [DosenController::class, 'quickStore'])->name('dosens.quick-store');
        Route::post('dosens/bulk-delete', [DosenController::class, 'bulkDelete'])->name('dosens.bulk-delete');
        Route::resource('dosens', DosenController::class);

        // Data Ruangan (Master Ruang Kuliah & Laboratorium FK)
        Route::post('ruangans/bulk-delete', [RuanganController::class, 'bulkDelete'])->name('ruangans.bulk-delete');
        Route::resource('ruangans', RuanganController::class);

        // Master Tipe / Bentuk Kegiatan Perkuliahan
        Route::resource('tipe-kegiatans', TipeKegiatanController::class)->except(['show']);

        // Informasi Roadmap Pengembangan & Changelog Fitur
        Route::get('roadmap', [RoadmapController::class, 'index'])->name('roadmap.index');

        // Petunjuk Penggunaan / Panduan Admin SINAPS
        Route::get('petunjuk-penggunaan', [GuideController::class, 'index'])->name('guide.index');
    });
});
