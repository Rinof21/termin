<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Termin extends Model
{
    use HasFactory;

    protected $table = 'termins';

    protected $fillable = [
        'nomor',
        'nama',
        'tipe_semester',
        'tahun_semester',
        'tahun_ajaran',
        'tanggal_mulai',
        'tanggal_selesai',
        'jumlah_minggu',
        'is_aktif',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_aktif' => 'boolean',
            'nomor' => 'integer',
            'jumlah_minggu' => 'integer',
        ];
    }

    /**
     * Modul pembelajaran yang berjalan pada termin ini.
     */
    public function moduls()
    {
        return $this->hasMany(Modul::class);
    }

    /**
     * Seluruh jadwal perkuliahan dalam termin ini melalui modul.
     */
    public function jadwals()
    {
        return $this->hasManyThrough(Jadwal::class, Modul::class);
    }

    /**
     * Format rentang tanggal termin.
     */
    public function getRentangTanggalAttribute(): string
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return '-';
        }
        return $this->tanggal_mulai->translatedFormat('d M Y') . ' s/d ' . $this->tanggal_selesai->translatedFormat('d M Y');
    }

    /**
     * Hitung dan sediakan rincian 6 minggu dalam termin ini.
     */
    public function getDaftarMingguAttribute(): array
    {
        $mingguList = [];
        $start = Carbon::parse($this->tanggal_mulai);
        $totalMinggu = $this->jumlah_minggu ?: 6;

        for ($i = 1; $i <= $totalMinggu; $i++) {
            $weekStart = (clone $start)->addWeeks($i - 1)->startOfWeek(Carbon::MONDAY);
            $weekEnd = (clone $weekStart)->addDays(6);

            $mingguList[] = [
                'nomor' => $i,
                'label' => 'Minggu ' . $i,
                'tanggal_mulai' => $weekStart->format('Y-m-d'),
                'tanggal_selesai' => $weekEnd->format('Y-m-d'),
                'rentang' => $weekStart->translatedFormat('d M') . ' - ' . $weekEnd->translatedFormat('d M Y'),
            ];
        }

        return $mingguList;
    }

    /**
     * Kode singkatan tahun semester (contoh: '2026.1', '2026.2', '2027.1').
     */
    public function getKodeTahunSemesterAttribute(): string
    {
        if ($this->tahun_semester) {
            return $this->tahun_semester;
        }

        $tahun = substr($this->tahun_ajaran ?: '2026', 0, 4);
        return $tahun . ($this->tipe_semester === 'Genap' ? '.2' : '.1');
    }

    /**
     * Ambil Termin yang sedang aktif di sistem.
     */
    public static function getActiveTermin(): ?self
    {
        $activeTahunSemester = Setting::getActiveTahunSemester();
        $activeSemester = Setting::getActiveSemester();

        // Cari termin yang aktif dan cocok dengan tahun_semester atau semester aktif
        $termin = static::where('is_aktif', true)
            ->where(function ($q) use ($activeTahunSemester, $activeSemester) {
                $q->where('tahun_semester', $activeTahunSemester)
                  ->orWhere('tipe_semester', $activeSemester);
            })
            ->first();

        // Jika tidak ada yang aktif pada semester tersebut, ambil Termin 4 (atau termin pertama)
        if (!$termin) {
            $termin = static::where('tipe_semester', $activeSemester)
                ->where('nomor', 4)
                ->first()
                ?: static::where('tipe_semester', $activeSemester)->first();

            if ($termin) {
                static::setActive($termin);
            }
        }

        return $termin;
    }

    /**
     * Setel termin tertentu sebagai aktif.
     */
    public static function setActive(self $termin): void
    {
        $kodeTahunSem = $termin->tahun_semester ?: (substr($termin->tahun_ajaran ?: '2026', 0, 4) . ($termin->tipe_semester === 'Genap' ? '.2' : '.1'));

        // Nonaktifkan semua termin lain di sistem
        static::where('id', '!=', $termin->id)->update(['is_aktif' => false]);

        $termin->update([
            'is_aktif' => true,
            'tahun_semester' => $kodeTahunSem,
        ]);

        // Pastikan semester aktif sistem sinkron dengan tipe_semester dan tahun_semester termin ini
        Setting::setActiveTahunSemester($kodeTahunSem);
        Setting::set('active_termin_id', $termin->id);
    }

    /**
     * Pastikan 4 termin standar (Termin 1 - 4) tersedia untuk semester tertentu.
     */
    public static function ensureTerminsForSemester(Semester $semester): void
    {
        $existingCount = static::where('tahun_semester', $semester->kode)->count();
        if ($existingCount >= 4) {
            return;
        }

        $startDate = null;
        if ($semester->tanggal_mulai) {
            $startDate = Carbon::parse($semester->tanggal_mulai);
            if ($startDate->dayOfWeek !== Carbon::MONDAY) {
                $startDate = $startDate->next(Carbon::MONDAY);
            }
        } else {
            $parts = explode('.', $semester->kode);
            $year = (int) ($parts[0] ?? 2026);
            $sub = (int) ($parts[1] ?? ($semester->tipe === 'Genap' ? 2 : 1));
            if ($sub === 2 || $semester->tipe === 'Genap') {
                $startDate = Carbon::create($year, 7, 1)->startOfWeek(Carbon::MONDAY);
            } else {
                $startDate = Carbon::create($year, 1, 1)->startOfWeek(Carbon::MONDAY);
            }
        }

        for ($nomor = 1; $nomor <= 4; $nomor++) {
            $existing = static::where('tahun_semester', $semester->kode)->where('nomor', $nomor)->first();
            if (!$existing) {
                $tStart = (clone $startDate)->addWeeks(($nomor - 1) * 6);
                $tEnd = (clone $tStart)->addWeeks(6)->subDay();

                static::create([
                    'nomor' => $nomor,
                    'nama' => "Termin {$nomor} {$semester->tipe}",
                    'tipe_semester' => $semester->tipe,
                    'tahun_semester' => $semester->kode,
                    'tahun_ajaran' => $semester->tahun_ajaran,
                    'tanggal_mulai' => $tStart->format('Y-m-d'),
                    'tanggal_selesai' => $tEnd->format('Y-m-d'),
                    'jumlah_minggu' => 6,
                    'is_aktif' => false,
                    'keterangan' => "Blok Pembelajaran Termin {$nomor} {$semester->tipe} (6 Minggu Berjalan: {$tStart->translatedFormat('d M Y')} s/d {$tEnd->translatedFormat('d M Y')})",
                ]);
            }
        }
    }

    /**
     * Pastikan seluruh semester di database memiliki termin lengkap.
     */
    public static function ensureTerminsForAllSemesters(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('semesters') || !\Illuminate\Support\Facades\Schema::hasTable('termins')) {
                return;
            }
            foreach (Semester::all() as $semester) {
                static::ensureTerminsForSemester($semester);
            }
        } catch (\Throwable $e) {
            // Abaikan saat migrasi belum selesai
        }
    }
}

