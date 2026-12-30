<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class TipeKegiatan extends Model
{
    use HasFactory;

    protected $table = 'tipe_kegiatans';

    protected $fillable = [
        'nama',
        'keterangan',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    /**
     * Default bawaan jika tabel belum dimigrasi.
     *
     * @return array<int, string>
     */
    public static function defaultNames(): array
    {
        return [
            'Kuliah',
            'Praktikum',
            'Diskusi Kelompok (DK)',
            'Pleno',
            'Team-Based Learning (TBL)',
            'Ujian/Formatif',
            'Keterampilan Klinis (FCP)',
        ];
    }

    /**
     * Scope hanya tipe kegiatan aktif.
     */
    public function scopeAktif($query)
    {
        return $query->where('is_aktif', true);
    }

    /**
     * Daftar opsi dropdown tipe kegiatan (termasuk nilai lama jika sedang diedit).
     *
     * @return array<int, string>
     */
    public static function getOptions(?string $includeNama = null): array
    {
        try {
            if (!Schema::hasTable('tipe_kegiatans')) {
                $options = self::defaultNames();
            } else {
                $options = static::aktif()
                    ->orderBy('urutan')
                    ->orderBy('nama')
                    ->pluck('nama')
                    ->all();
            }
        } catch (\Throwable $e) {
            $options = self::defaultNames();
        }

        if ($includeNama) {
            $clean = trim($includeNama);
            $exists = collect($options)->contains(fn ($v) => strcasecmp(trim((string) $v), $clean) === 0);
            if ($clean !== '' && !$exists) {
                $options[] = $clean;
            }
        }

        return $options;
    }

    /**
     * Hitung keterkaitan sekumpulan tipe kegiatan ke tabel jadwals & mata_kuliahs tanpa N+1 query.
     *
     * @param  Collection<int, self>  $items
     * @return array<int, array<string, mixed>>
     */
    public static function buildUsageMap(Collection $items): array
    {
        if ($items->isEmpty()) {
            return [];
        }

        $jadwals = Jadwal::withTrashed()
            ->whereNotNull('tipe_kegiatan')
            ->where('tipe_kegiatan', '!=', '')
            ->select('id', 'tipe_kegiatan', 'deleted_at')
            ->get();

        $mataKuliahs = MataKuliah::whereNotNull('tipe_kegiatan')
            ->where('tipe_kegiatan', '!=', '')
            ->select('id', 'tipe_kegiatan')
            ->get();

        $map = [];
        foreach ($items as $item) {
            $id = (int) $item->id;
            $target = mb_strtolower(trim((string) $item->nama));

            $jadwalAktif = 0;
            $jadwalTrash = 0;
            foreach ($jadwals as $j) {
                if (mb_strtolower(trim((string) $j->tipe_kegiatan)) === $target) {
                    if ($j->deleted_at !== null) {
                        $jadwalTrash++;
                    } else {
                        $jadwalAktif++;
                    }
                }
            }

            $mkCount = 0;
            foreach ($mataKuliahs as $mk) {
                if (mb_strtolower(trim((string) $mk->tipe_kegiatan)) === $target) {
                    $mkCount++;
                }
            }

            $jadwalTotal = $jadwalAktif + $jadwalTrash;
            $total = $jadwalTotal + $mkCount;

            $parts = [];
            if ($jadwalTotal > 0) {
                $label = $jadwalTrash > 0
                    ? "Jadwal Kuliah ({$jadwalAktif} aktif, {$jadwalTrash} di kotak sampah)"
                    : "Jadwal Kuliah ({$jadwalTotal} sesi)";
                $parts[] = $label;
            }
            if ($mkCount > 0) {
                $parts[] = "Mata Kuliah Modul ({$mkCount} materi)";
            }

            $map[$id] = [
                'is_linked' => $total > 0,
                'total' => $total,
                'jadwal_aktif' => $jadwalAktif,
                'jadwal_trash' => $jadwalTrash,
                'jadwal_total' => $jadwalTotal,
                'mata_kuliah' => $mkCount,
                'details' => $parts,
            ];
        }

        return $map;
    }

    /**
     * Ringkasan keterkaitan untuk satu tipe kegiatan.
     *
     * @return array<string, mixed>
     */
    public function getUsageSummary(): array
    {
        $map = self::buildUsageMap(collect([$this]));
        return $map[(int) $this->id];
    }
}
