<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Semester extends Model
{
    use HasFactory;

    protected $table = 'semesters';

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'tahun_ajaran',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_aktif',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Semester $semester) {
            Termin::ensureTerminsForSemester($semester);
        });
    }

    /**
     * Seluruh termin yang terhubung dengan semester ini.
     */
    public function termins()
    {
        return $this->hasMany(Termin::class, 'tahun_semester', 'kode');
    }

    /**
     * Seluruh modul pembelajaran dalam semester ini (berdasarkan tipe semester: Ganjil / Genap).
     */
    public function moduls()
    {
        return $this->hasMany(Modul::class, 'tipe_semester', 'tipe');
    }

    /**
     * Format rentang tanggal semester.
     */
    public function getRentangTanggalAttribute(): string
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return '-';
        }
        return $this->tanggal_mulai->translatedFormat('d M Y') . ' s/d ' . $this->tanggal_selesai->translatedFormat('d M Y');
    }

    /**
     * Apakah tanggal hari ini berada dalam rentang semester ini (periode berjalan otomatis).
     */
    public function getIsCurrentAttribute(): bool
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return false;
        }
        $today = now()->format('Y-m-d');
        return $today >= $this->tanggal_mulai->format('Y-m-d') && $today <= $this->tanggal_selesai->format('Y-m-d');
    }

    /**
     * Status periode semester otomatis berdasarkan rentang tanggal kalender.
     */
    public function getStatusPeriodeAttribute(): string
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return 'Belum Diatur';
        }
        $today = now()->format('Y-m-d');
        $start = $this->tanggal_mulai->format('Y-m-d');
        $end = $this->tanggal_selesai->format('Y-m-d');

        if ($today < $start) {
            return 'Akan Datang';
        } elseif ($today > $end) {
            return 'Selesai';
        } else {
            return 'Periode Berjalan';
        }
    }

    /**
     * Deteksi otomatis semester akademik berjalan berdasarkan tanggal (default: hari ini).
     * Konsep: tidak ada lagi aktivasi manual, semester terdeteksi otomatis dari tanggal kalender.
     */
    public static function detectCurrent($date = null): ?self
    {
        try {
            $targetDate = $date ? \Carbon\Carbon::parse($date)->format('Y-m-d') : now()->format('Y-m-d');

            // 1. Cari semester yang rentang tanggal_mulai s/d tanggal_selesai mencakup targetDate
            $semester = static::whereNotNull('tanggal_mulai')
                ->whereNotNull('tanggal_selesai')
                ->whereDate('tanggal_mulai', '<=', $targetDate)
                ->whereDate('tanggal_selesai', '>=', $targetDate)
                ->first();

            // 2. Jika tidak ada yang persis mencakup targetDate (misal masa libur antar semester),
            // cari semester terdekat berdasarkan selisih hari
            if (!$semester) {
                $past = static::whereNotNull('tanggal_selesai')
                    ->whereDate('tanggal_selesai', '<', $targetDate)
                    ->orderBy('tanggal_selesai', 'desc')
                    ->first();

                $upcoming = static::whereNotNull('tanggal_mulai')
                    ->whereDate('tanggal_mulai', '>', $targetDate)
                    ->orderBy('tanggal_mulai', 'asc')
                    ->first();

                if ($past && $upcoming) {
                    $diffPast = abs(\Carbon\Carbon::parse($past->tanggal_selesai)->diffInDays(\Carbon\Carbon::parse($targetDate)));
                    $diffUpcoming = abs(\Carbon\Carbon::parse($upcoming->tanggal_mulai)->diffInDays(\Carbon\Carbon::parse($targetDate)));
                    $semester = $diffPast <= $diffUpcoming ? $past : $upcoming;
                } else {
                    $semester = $past ?: ($upcoming ?: static::orderBy('kode', 'asc')->first());
                }
            }

            return $semester;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Sinkronisasi semester aktif di sistem.
     * Jika admin telah memilih semester aktif tertentu (manual/global switcher), hormati pilihan tersebut.
     * Jika belum ada yang aktif, sistem mendeteksi otomatis dari tanggal kalender.
     */
    public static function syncActiveSemester($date = null): ?self
    {
        // 1. Cek semester yang sudah berstatus is_aktif = true
        $current = static::where('is_aktif', true)->first();

        // 2. Jika belum ada di tabel, cek dari Setting active_tahun_semester
        if (!$current) {
            $activeCode = Setting::get('active_tahun_semester');
            if ($activeCode) {
                $current = static::where('kode', $activeCode)->first();
                if ($current) {
                    static::query()->where('id', '!=', $current->id)->where('is_aktif', true)->update(['is_aktif' => false]);
                    $current->update(['is_aktif' => true]);
                }
            }
        }

        // 3. Jika sudah ada semester aktif, sinkronkan nilai ke Setting
        if ($current) {
            Setting::set('active_tahun_semester', $current->kode);
            Setting::set('active_semester', $current->tipe);
            if ($current->tahun_ajaran) {
                Setting::set('active_tahun_ajaran', $current->tahun_ajaran);
            }
            return $current;
        }

        // 4. Jika benar-benar belum ada semester aktif, deteksi otomatis dari kalender
        $detected = static::detectCurrent($date);
        if ($detected) {
            static::query()->where('id', '!=', $detected->id)->where('is_aktif', true)->update(['is_aktif' => false]);
            $detected->update(['is_aktif' => true]);
            Setting::set('active_tahun_semester', $detected->kode);
            Setting::set('active_semester', $detected->tipe);
            if ($detected->tahun_ajaran) {
                Setting::set('active_tahun_ajaran', $detected->tahun_ajaran);
            }
            return $detected;
        }

        return static::first();
    }

    /**
     * Ambil semester yang saat ini berstatus aktif.
     */
    public static function getActive(): ?self
    {
        $current = static::where('is_aktif', true)->first();
        if ($current) {
            return $current;
        }

        $activeCode = Setting::getActiveTahunSemester();
        $byCode = static::where('kode', $activeCode)->first();
        if ($byCode) {
            return $byCode;
        }

        return static::syncActiveSemester();
    }

    /**
     * Aktifkan salah satu semester secara global.
     */
    public static function setActive(self $semester): void
    {
        static::query()->update(['is_aktif' => false]);
        $semester->update(['is_aktif' => true]);

        Setting::setActiveTahunSemester($semester->kode);
        if ($semester->tipe) {
            Setting::set('active_semester', $semester->tipe);
        }
        if ($semester->tahun_ajaran) {
            Setting::set('active_tahun_ajaran', $semester->tahun_ajaran);
        }
    }
}

