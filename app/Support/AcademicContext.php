<?php

namespace App\Support;

use App\Models\Semester;
use App\Models\Setting;
use App\Models\Termin;

class AcademicContext
{
    /**
     * Cek apakah sesi admin saat ini sedang memfilter tahun ajaran / semester / termin tertentu.
     */
    public static function isSessionFiltered(): bool
    {
        return session()->has('admin_filter_tahun_semester')
            || session()->has('admin_filter_semester')
            || session()->has('admin_filter_tahun_ajaran')
            || session()->has('admin_filter_termin_id');
    }

    /**
     * Ambil semester aktif saat ini ('Ganjil' atau 'Genap').
     * Jika admin memfilter di sesinya, kembalikan nilai filter sesi admin.
     * Jika halaman publik atau tidak ada filter sesi, kembalikan pengaturan resmi sistem.
     */
    public static function getActiveSemester(): string
    {
        if (static::isAdminArea()) {
            if (session()->has('admin_filter_semester')) {
                return session('admin_filter_semester');
            }
            if (session()->has('admin_filter_tahun_semester')) {
                $code = session('admin_filter_tahun_semester');
                return str_ends_with(trim($code), '.2') ? 'Genap' : 'Ganjil';
            }
        }
        return Setting::getActiveSemester();
    }

    /**
     * Ambil kode tahun semester aktif saat ini (misal: '2026.1').
     */
    public static function getActiveTahunSemester(): string
    {
        if (static::isAdminArea()) {
            if (session()->has('admin_filter_tahun_semester')) {
                return session('admin_filter_tahun_semester');
            }
        }
        return Setting::getActiveTahunSemester();
    }

    /**
     * Ambil tahun ajaran aktif saat ini (misal: '2026/2027').
     */
    public static function getActiveTahunAjaran(): string
    {
        if (static::isAdminArea()) {
            if (session()->has('admin_filter_tahun_ajaran')) {
                return session('admin_filter_tahun_ajaran');
            }
            if (session()->has('admin_filter_tahun_semester')) {
                $sem = Semester::where('kode', session('admin_filter_tahun_semester'))->first();
                if ($sem && $sem->tahun_ajaran) {
                    return $sem->tahun_ajaran;
                }
            }
        }
        return Setting::getActiveTahunAjaran();
    }

    /**
     * Ambil termin aktif saat ini.
     */
    public static function getActiveTermin(): ?Termin
    {
        if (static::isAdminArea()) {
            $activeTs = session('admin_filter_tahun_semester');
            $activeTa = session('admin_filter_tahun_ajaran');

            if (session()->has('admin_filter_termin_id')) {
                $t = Termin::find(session('admin_filter_termin_id'));
                if ($t) {
                    $isMatch = true;
                    if ($activeTs && $t->tahun_semester !== $activeTs) {
                        $isMatch = false;
                    } elseif ($activeTa && $t->tahun_ajaran !== $activeTa) {
                        $isMatch = false;
                    }
                    if ($isMatch) {
                        return $t;
                    }
                }
            }
            // Jika semester/tahun difilter, cari termin yang cocok dengan filter tersebut
            if ($activeTs) {
                $term = Termin::where('tahun_semester', $activeTs)->where('nomor', 4)->first()
                    ?: Termin::where('tahun_semester', $activeTs)->first();
                if ($term) {
                    session(['admin_filter_termin_id' => $term->id]);
                    return $term;
                }
            }
            if ($activeTa) {
                $semTipe = session('admin_filter_semester') ?: static::getActiveSemester();
                $term = Termin::where('tahun_ajaran', $activeTa)->where('tipe_semester', $semTipe)->where('nomor', 4)->first()
                    ?: Termin::where('tahun_ajaran', $activeTa)->where('tipe_semester', $semTipe)->first()
                    ?: Termin::where('tahun_ajaran', $activeTa)->first();
                if ($term) {
                    session(['admin_filter_termin_id' => $term->id]);
                    return $term;
                }
            }
            if (session()->has('admin_filter_semester')) {
                $semTipe = session('admin_filter_semester');
                $term = Termin::where('tipe_semester', $semTipe)->where('is_aktif', true)->first()
                    ?: Termin::where('tipe_semester', $semTipe)->first();
                if ($term) {
                    return $term;
                }
            }
        }
        return Termin::getActiveTermin();
    }

    /**
     * Setel filter sesi admin (hanya berlaku pada sesi admin yang login, tidak mengubah database).
     */
    public static function setSessionFilter(?string $tahunSemester, ?int $terminId = null): void
    {
        if ($tahunSemester) {
            $sem = Semester::where('kode', $tahunSemester)->first();
            if ($sem) {
                // Pastikan termin untuk semester ini tersedia
                Termin::ensureTerminsForSemester($sem);

                session([
                    'admin_filter_tahun_semester' => $sem->kode,
                    'admin_filter_semester' => $sem->tipe,
                    'admin_filter_tahun_ajaran' => $sem->tahun_ajaran,
                ]);

                // Sinkronkan termin aktif sesi dengan tahun semester ini
                if (!$terminId) {
                    $matchingTermin = Termin::where('tahun_semester', $sem->kode)->where('nomor', 4)->first()
                        ?: Termin::where('tahun_semester', $sem->kode)->first();
                    if ($matchingTermin) {
                        session(['admin_filter_termin_id' => $matchingTermin->id]);
                    } else {
                        session()->forget('admin_filter_termin_id');
                    }
                }
            }
        }

        if ($terminId) {
            $termin = Termin::find($terminId);
            if ($termin) {
                session(['admin_filter_termin_id' => $termin->id]);
                if ($termin->tipe_semester) {
                    session(['admin_filter_semester' => $termin->tipe_semester]);
                }
                if ($termin->tahun_semester) {
                    session(['admin_filter_tahun_semester' => $termin->tahun_semester]);
                }
                if ($termin->tahun_ajaran) {
                    session(['admin_filter_tahun_ajaran' => $termin->tahun_ajaran]);
                }
            }
        }
    }

    /**
     * Hapus filter sesi admin (kembalikan ke pengaturan resmi sistem).
     */
    public static function clearSessionFilter(): void
    {
        session()->forget([
            'admin_filter_tahun_semester',
            'admin_filter_semester',
            'admin_filter_tahun_ajaran',
            'admin_filter_termin_id',
        ]);
    }

    /**
     * Dapatkan Tahun Ajaran (misal: '2026/2027') yang jangkauan tanggalnya mencakup tanggal $date.
     */
    public static function getTahunAjaranForDate($date): ?string
    {
        if (!$date) {
            return null;
        }

        try {
            $cDate = $date instanceof \Carbon\CarbonInterface 
                ? $date 
                : \Carbon\Carbon::parse(substr((string)$date, 0, 10));
            $dateStr = $cDate->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }

        // 1. Cek semester yang rentang tanggalnya mencakup tanggal ini
        $sem = Semester::whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->orderByDesc('is_aktif')
            ->first();
        if ($sem && $sem->tahun_ajaran) {
            return $sem->tahun_ajaran;
        }

        // 2. Cek termin yang rentang tanggalnya mencakup tanggal ini
        $termin = Termin::whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->orderByDesc('is_aktif')
            ->first();
        if ($termin && $termin->tahun_ajaran) {
            return $termin->tahun_ajaran;
        }

        // 3. Fallback: cari semester terdekat secara rentang kalender
        $closestSem = Semester::orderByRaw('ABS(DATEDIFF(tanggal_mulai, ?))', [$dateStr])->first();
        if ($closestSem && $closestSem->tahun_ajaran) {
            return $closestSem->tahun_ajaran;
        }

        // 4. Fallback siklus tahun akademik Indonesia (Juli N s/d Juni N+1)
        $year = $cDate->year;
        if ($cDate->month >= 7) {
            return $year . '/' . ($year + 1);
        } else {
            return ($year - 1) . '/' . $year;
        }
    }

    /**
     * Dapatkan Tipe Semester ('Ganjil' atau 'Genap') berdasarkan tanggal.
     */
    public static function getSemesterTipeForDate($date): ?string
    {
        if (!$date) {
            return null;
        }

        try {
            $cDate = $date instanceof \Carbon\CarbonInterface 
                ? $date 
                : \Carbon\Carbon::parse(substr((string)$date, 0, 10));
            $dateStr = $cDate->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }

        $sem = Semester::whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->orderByDesc('is_aktif')
            ->first();
        if ($sem && $sem->tipe) {
            return $sem->tipe;
        }

        $termin = Termin::whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->orderByDesc('is_aktif')
            ->first();
        if ($termin && $termin->tipe_semester) {
            return $termin->tipe_semester;
        }

        return ($cDate->month >= 7) ? 'Ganjil' : 'Genap';
    }

    /**
     * Cari objek Termin yang menaungi tanggal tertentu (memprioritaskan tipe semester & status aktif).
     */
    public static function getTerminForDate($date = null, $semesterFilter = null, $tahunAjaran = null): ?Termin
    {
        if (!$date) {
            return static::getActiveTermin();
        }

        try {
            $dateStr = $date instanceof \Carbon\CarbonInterface
                ? $date->format('Y-m-d')
                : \Carbon\Carbon::parse(substr((string) $date, 0, 10))->format('Y-m-d');
        } catch (\Throwable $e) {
            return static::getActiveTermin();
        }

        // 1. Cari termin yang rentang tanggalnya mencakup tanggal & cocok dengan semester terpilih
        if ($semesterFilter && $semesterFilter !== 'Semua') {
            $termin = Termin::whereDate('tanggal_mulai', '<=', $dateStr)
                ->whereDate('tanggal_selesai', '>=', $dateStr)
                ->where('tipe_semester', $semesterFilter)
                ->orderByDesc('is_aktif')
                ->first();
            if ($termin) {
                return $termin;
            }
        }

        // 2. Cari termin mana saja yang mencakup tanggal ini
        $termin = Termin::whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->orderByDesc('is_aktif')
            ->first();
        if ($termin) {
            return $termin;
        }

        // 3. Fallback: termin dalam tahun ajaran & tipe semester yang sama
        $ta = $tahunAjaran ?: static::getTahunAjaranForDate($dateStr);
        if ($ta && $semesterFilter && $semesterFilter !== 'Semua') {
            $termin = Termin::where('tahun_ajaran', $ta)
                ->where('tipe_semester', $semesterFilter)
                ->orderByDesc('is_aktif')
                ->orderBy('nomor')
                ->first();
            if ($termin) {
                return $termin;
            }
        }

        return null;
    }

    /**
     * Ambil daftar modul yang berada pada jangkauan tahun ajaran, semester, dan termin berdasarkan tanggal yang ditentukan.
     */
    public static function getModulsForDate($date = null, $semesterFilter = null, ?Termin $termin = null)
    {
        $tahunAjaran = null;
        if ($termin && $termin->tahun_ajaran) {
            $tahunAjaran = $termin->tahun_ajaran;
        } elseif ($date) {
            $tahunAjaran = static::getTahunAjaranForDate($date);
        }

        if (!$tahunAjaran && static::isAdminArea() && session()->has('admin_filter_tahun_ajaran')) {
            $tahunAjaran = session('admin_filter_tahun_ajaran');
        }

        if (!$tahunAjaran) {
            $tahunAjaran = static::getActiveTahunAjaran();
        }

        if (!$semesterFilter) {
            if ($termin && $termin->tipe_semester) {
                $semesterFilter = $termin->tipe_semester;
            } elseif ($date) {
                $semesterFilter = static::getSemesterTipeForDate($date) ?: static::getActiveSemester();
            } elseif (static::isAdminArea() && session()->has('admin_filter_semester')) {
                $semesterFilter = session('admin_filter_semester');
            } else {
                $semesterFilter = static::getActiveSemester();
            }
        }

        $targetTermin = $termin ?: static::getTerminForDate($date, $semesterFilter, $tahunAjaran);

        $moduls = \App\Models\Modul::with('terminModel')
            ->where(function ($q) use ($tahunAjaran) {
                $q->where('tahun_ajaran', $tahunAjaran)
                  ->orWhereNull('tahun_ajaran');
            })
            ->when($semesterFilter && $semesterFilter !== 'Semua', function ($q) use ($semesterFilter) {
                $q->where('tipe_semester', $semesterFilter);
            })
            ->orderBy('nama')
            ->get();

        if ($targetTermin) {
            $moduls = $moduls->filter(function (\App\Models\Modul $m) use ($targetTermin) {
                return $m->matchesTermin($targetTermin);
            })->values();
        }

        return $moduls;
    }

    /**
     * Cek apakah saat ini berada dalam area admin (dashboard / admin routes).
     */
    public static function isAdminArea(): bool
    {
        return request()->is('admin*') || request()->is('dashboard*') || request()->is('api/admin*') || auth()->check();
    }
}

