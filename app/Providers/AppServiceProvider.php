<?php

namespace App\Providers;

use App\Models\Semester;
use App\Models\Setting;
use App\Models\Termin;
use App\Support\AcademicContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set locale bahasa Indonesia untuk tanggal dan waktu Carbon
        \Carbon\Carbon::setLocale('id');
        app()->setLocale('id');

        // Super Admin secara otomatis memiliki seluruh izin akses Spatie (bypass)
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        // Bagikan variabel semester & termin aktif secara global ke seluruh tampilan Blade
        View::composer('*', function ($view) {
            $allTermins = collect();
            $allSemesters = collect();
            $availableTahunSemesters = ['2026.1', '2026.2'];

            $officialSemester = 'Ganjil';
            $officialTahunSemester = '2026.1';
            $officialTahunAjaran = '2026/2027';
            $officialTermin = null;

            $activeSemester = 'Ganjil';
            $activeTahunSemester = '2026.1';
            $activeTahunAjaran = '2026/2027';
            $activeTermin = null;
            $isSessionFiltered = false;

            try {
                if (Schema::hasTable('semesters')) {
                    if (!app()->runningUnitTests()) {
                        Semester::syncActiveSemester();
                    }
                    $allSemesters = Semester::orderBy('tahun_ajaran', 'desc')->orderBy('kode', 'asc')->get();
                    if ($allSemesters->isNotEmpty()) {
                        $availableTahunSemesters = $allSemesters->pluck('kode')->toArray();
                    }
                }
                if (Schema::hasTable('termins')) {
                    $allTermins = Termin::orderBy('nomor')->get();
                    $officialTermin = Termin::getActiveTermin();
                }
                if (Schema::hasTable('settings')) {
                    $officialSemester = Setting::getActiveSemester();
                    $officialTahunSemester = Setting::getActiveTahunSemester();
                    $officialTahunAjaran = Setting::getActiveTahunAjaran();
                }

                $activeSemester = AcademicContext::getActiveSemester();
                $activeTahunSemester = AcademicContext::getActiveTahunSemester();
                $activeTahunAjaran = AcademicContext::getActiveTahunAjaran();
                $activeTermin = AcademicContext::getActiveTermin();
                $isSessionFiltered = AcademicContext::isSessionFiltered();

            } catch (\Throwable $e) {
                // Abaikan jika migrasi belum selesai berjalan
            }

            $view->with([
                'activeSemester' => $activeSemester,
                'activeTahunSemester' => $activeTahunSemester,
                'activeTahunAjaran' => $activeTahunAjaran,
                'activeTermin' => $activeTermin,
                'officialSemester' => $officialSemester,
                'officialTahunSemester' => $officialTahunSemester,
                'officialTahunAjaran' => $officialTahunAjaran,
                'officialTermin' => $officialTermin,
                'isSessionFiltered' => $isSessionFiltered,
                'availableTahunSemesters' => $availableTahunSemesters,
                'allSemesters' => $allSemesters,
                'allTermins' => $allTermins,
            ]);
        });
    }
}
