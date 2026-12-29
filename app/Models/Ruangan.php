<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Ruangan extends Model
{
    use HasFactory;

    protected $table = 'ruangans';

    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'kapasitas',
        'lokasi',
        'keterangan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'kapasitas' => 'integer',
        ];
    }

    /**
     * Scope untuk menyaring hanya ruangan aktif.
     */
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    /**
     * Jadwal kuliah yang menggunakan ruangan ini (berdasarkan nama ruangan).
     */
    public function jadwals()
    {
        return $this->hasMany(Jadwal::class, 'ruangan', 'nama');
    }

    /**
     * Mata kuliah / materi modul yang menggunakan ruangan ini sebagai ruangan default.
     */
    public function mataKuliahs()
    {
        return $this->hasMany(MataKuliah::class, 'ruangan', 'nama');
    }

    /**
     * Hitung keterkaitan sekumpulan ruangan ke tabel lain tanpa N+1 query.
     *
     * @param  Collection<int, self>  $ruangans
     * @return array<int, array<string, mixed>>
     */
    public static function buildUsageMap(Collection $ruangans): array
    {
        if ($ruangans->isEmpty()) {
            return [];
        }

        $jadwals = Jadwal::withTrashed()
            ->whereNotNull('ruangan')
            ->where('ruangan', '!=', '')
            ->select('id', 'ruangan', 'deleted_at')
            ->get();

        $mataKuliahs = MataKuliah::whereNotNull('ruangan')
            ->where('ruangan', '!=', '')
            ->select('id', 'ruangan')
            ->get();

        $map = [];

        foreach ($ruangans as $ruangan) {
            $id = (int) $ruangan->id;
            $namaLower = mb_strtolower(trim((string) $ruangan->nama));
            $kodeLower = mb_strtolower(trim((string) $ruangan->kode));

            $matches = function (?string $value) use ($namaLower, $kodeLower): bool {
                $v = mb_strtolower(trim((string) $value));
                if ($v === '') {
                    return false;
                }
                if ($namaLower !== '' && $v === $namaLower) {
                    return true;
                }
                if ($kodeLower !== '' && $v === $kodeLower) {
                    return true;
                }
                return false;
            };

            $jadwalCount = 0;
            $jadwalTrashCount = 0;
            $mataKuliahCount = 0;

            foreach ($jadwals as $j) {
                if (!$matches($j->ruangan)) {
                    continue;
                }
                if ($j->trashed()) {
                    $jadwalTrashCount++;
                } else {
                    $jadwalCount++;
                }
            }

            foreach ($mataKuliahs as $mk) {
                if ($matches($mk->ruangan)) {
                    $mataKuliahCount++;
                }
            }

            $items = [];
            if ($jadwalCount > 0) {
                $items[] = [
                    'table' => 'Jadwal Kuliah Aktif',
                    'count' => $jadwalCount,
                    'unit' => 'sesi',
                ];
            }
            if ($mataKuliahCount > 0) {
                $items[] = [
                    'table' => 'Mata Kuliah / Materi Modul',
                    'count' => $mataKuliahCount,
                    'unit' => 'materi',
                ];
            }
            if ($jadwalTrashCount > 0) {
                $items[] = [
                    'table' => 'Jadwal di Kotak Sampah',
                    'count' => $jadwalTrashCount,
                    'unit' => 'sesi',
                ];
            }

            $total = $jadwalCount + $mataKuliahCount + $jadwalTrashCount;

            $map[$id] = [
                'id' => $id,
                'kode' => $ruangan->kode,
                'nama' => $ruangan->nama,
                'jadwal_count' => $jadwalCount,
                'mata_kuliah_count' => $mataKuliahCount,
                'jadwal_trash_count' => $jadwalTrashCount,
                'total' => $total,
                'is_linked' => $total > 0,
                'items' => $items,
            ];
        }

        return $map;
    }

    /**
     * Ringkasan keterkaitan satu ruangan ke tabel lain.
     *
     * @return array<string, mixed>
     */
    public function getUsageSummary(): array
    {
        $map = self::buildUsageMap(collect([$this]));
        return $map[(int) $this->id];
    }

    /**
     * Daftar nama ruangan unik & terurut untuk filter jadwal (gabungan master aktif & riwayat jadwal).
     */
    public static function getFilterOptions(): Collection
    {
        $masterNames = static::aktif()->pluck('nama');
        $jadwalNames = Jadwal::whereNotNull('ruangan')
            ->where('ruangan', '!=', '')
            ->distinct()
            ->pluck('ruangan');

        return $masterNames
            ->merge($jadwalNames)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique(fn ($name) => mb_strtolower($name))
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Format label badge tipe ruangan.
     */
    public function getBadgeClassAttribute(): string
    {
        return match ($this->tipe) {
            'Laboratorium' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'Ruang Diskusi' => 'bg-purple-50 text-purple-700 border-purple-200',
            default => 'bg-brand-50 text-brand-700 border-brand-200',
        };
    }
}

