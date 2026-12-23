<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class MasterModul extends Model
{
    use HasFactory;

    protected $table = 'master_moduls';

    protected $fillable = [
        'kode',
        'nama',
        'warna',
        'keterangan',
    ];

    /**
     * Seluruh modul yang pernah dibuka / di-plotting ke semester berdasarkan master modul ini.
     */
    public function moduls(): HasMany
    {
        return $this->hasMany(Modul::class, 'master_modul_id');
    }

    /**
     * Hitung keterkaitan sekumpulan master modul katalog ke tabel lain tanpa N+1 query.
     *
     * @param  Collection<int, self>  $masterModuls
     * @return array<int, array<string, mixed>>
     */
    public static function buildUsageMap(Collection $masterModuls): array
    {
        if ($masterModuls->isEmpty()) {
            return [];
        }

        $masterIds = $masterModuls->pluck('id')->all();

        $moduls = Modul::whereIn('master_modul_id', $masterIds)
            ->select('id', 'master_modul_id', 'kode', 'nama', 'tahun_ajaran', 'tipe_semester')
            ->get();

        $modulIds = $moduls->pluck('id')->all();

        $mataKuliahCounts = [];
        $jadwalCounts = [];
        $jadwalTrashCounts = [];

        if (!empty($modulIds)) {
            $mataKuliahCounts = MataKuliah::whereIn('modul_id', $modulIds)
                ->selectRaw('modul_id, COUNT(*) as total')
                ->groupBy('modul_id')
                ->pluck('total', 'modul_id')
                ->all();

            $jadwals = Jadwal::withTrashed()
                ->whereIn('modul_id', $modulIds)
                ->select('modul_id', 'deleted_at')
                ->get();

            foreach ($jadwals as $j) {
                $mId = (int) $j->modul_id;
                if ($j->trashed()) {
                    $jadwalTrashCounts[$mId] = ($jadwalTrashCounts[$mId] ?? 0) + 1;
                } else {
                    $jadwalCounts[$mId] = ($jadwalCounts[$mId] ?? 0) + 1;
                }
            }
        }

        $modulsByMaster = $moduls->groupBy('master_modul_id');
        $map = [];

        foreach ($masterModuls as $mm) {
            $id = (int) $mm->id;
            $linkedModuls = $modulsByMaster->get($id, collect());

            $modulCount = $linkedModuls->count();
            $mataKuliahCount = 0;
            $jadwalCount = 0;
            $jadwalTrashCount = 0;

            foreach ($linkedModuls as $m) {
                $mId = (int) $m->id;
                $mataKuliahCount += (int) ($mataKuliahCounts[$mId] ?? 0);
                $jadwalCount += (int) ($jadwalCounts[$mId] ?? 0);
                $jadwalTrashCount += (int) ($jadwalTrashCounts[$mId] ?? 0);
            }

            $items = [];
            if ($modulCount > 0) {
                $items[] = [
                    'table' => 'Modul Semester (Plotting)',
                    'count' => $modulCount,
                    'unit' => 'plotting',
                ];
            }
            if ($mataKuliahCount > 0) {
                $items[] = [
                    'table' => 'Mata Kuliah / Materi Modul',
                    'count' => $mataKuliahCount,
                    'unit' => 'materi',
                ];
            }
            if ($jadwalCount > 0) {
                $items[] = [
                    'table' => 'Jadwal Kuliah Aktif',
                    'count' => $jadwalCount,
                    'unit' => 'sesi',
                ];
            }
            if ($jadwalTrashCount > 0) {
                $items[] = [
                    'table' => 'Jadwal di Kotak Sampah',
                    'count' => $jadwalTrashCount,
                    'unit' => 'sesi',
                ];
            }

            $total = $modulCount + $mataKuliahCount + $jadwalCount + $jadwalTrashCount;

            $map[$id] = [
                'id' => $id,
                'kode' => $mm->kode,
                'nama' => $mm->nama,
                'modul_count' => $modulCount,
                'mata_kuliah_count' => $mataKuliahCount,
                'jadwal_count' => $jadwalCount,
                'jadwal_trash_count' => $jadwalTrashCount,
                'total' => $total,
                'is_linked' => $total > 0,
                'items' => $items,
            ];
        }

        return $map;
    }

    /**
     * Ringkasan keterkaitan satu master modul katalog ke tabel lain.
     *
     * @return array<string, mixed>
     */
    public function getUsageSummary(): array
    {
        $map = self::buildUsageMap(collect([$this]));
        return $map[(int) $this->id];
    }
}

