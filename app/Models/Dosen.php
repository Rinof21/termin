<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Dosen extends Model
{
    use HasFactory;

    protected $table = 'dosens';

    protected $fillable = [
        'kode',
        'nama',
        'nip',
        'email',
        'no_hp',
    ];

    /**
     * Jadwal kuliah yang diampu dosen ini.
     */
    public function jadwals()
    {
        return $this->hasMany(Jadwal::class);
    }

    /**
     * Modul yang dikoordinatori dosen ini.
     */
    public function modulKoordinator()
    {
        return $this->hasMany(Modul::class, 'koordinator_id');
    }

    /**
     * Mata kuliah / materi modul yang mengacu ke dosen ini.
     */
    public function mataKuliahs()
    {
        return $this->hasMany(MataKuliah::class, 'dosen_id');
    }

    /**
     * Periksa apakah daftar kode dipisah koma mengandung kode tertentu secara persis (case-insensitive).
     */
    public static function codeListContains(?string $list, string $targetKodeUpper): bool
    {
        if (!$list || $targetKodeUpper === '') {
            return false;
        }

        $tokens = preg_split('/[,;]+/', $list);
        foreach ($tokens as $token) {
            if (strtoupper(trim($token)) === $targetKodeUpper) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hitung keterkaitan sekumpulan dosen ke tabel lain tanpa N+1 query.
     *
     * @param  Collection<int, self>  $dosens
     * @return array<int, array<string, mixed>>
     */
    public static function buildUsageMap(Collection $dosens): array
    {
        if ($dosens->isEmpty()) {
            return [];
        }

        $moduls = Modul::select('id', 'kode', 'nama', 'koordinator_id', 'pj_modul')->get();
        $jadwals = Jadwal::withTrashed()->select('id', 'dosen_id', 'dosen_pendamping', 'pj_modul', 'deleted_at')->get();
        $mataKuliahs = MataKuliah::select('id', 'dosen_id', 'dosen_pendamping')->get();

        $map = [];

        foreach ($dosens as $dosen) {
            $id = (int) $dosen->id;
            $kodeUpper = strtoupper(trim((string) $dosen->kode));

            $modulPjCount = 0;
            $jadwalPengampuUtamaCount = 0;
            $jadwalPengajarCount = 0;
            $jadwalPjCount = 0;
            $jadwalTrashCount = 0;
            $mataKuliahCount = 0;

            foreach ($moduls as $m) {
                if ((int) $m->koordinator_id === $id || self::codeListContains($m->pj_modul, $kodeUpper)) {
                    $modulPjCount++;
                }
            }

            foreach ($jadwals as $j) {
                $isMain = (int) $j->dosen_id === $id;
                $isPendamping = self::codeListContains($j->dosen_pendamping, $kodeUpper);
                $isPj = self::codeListContains($j->pj_modul, $kodeUpper);

                if ($j->trashed()) {
                    if ($isMain || $isPendamping || $isPj) {
                        $jadwalTrashCount++;
                    }
                    continue;
                }

                if ($isMain) {
                    $jadwalPengampuUtamaCount++;
                }
                if ($isMain || $isPendamping) {
                    $jadwalPengajarCount++;
                }
                if ($isPj) {
                    $jadwalPjCount++;
                }
            }

            foreach ($mataKuliahs as $mk) {
                if ((int) $mk->dosen_id === $id || self::codeListContains($mk->dosen_pendamping, $kodeUpper)) {
                    $mataKuliahCount++;
                }
            }

            $items = [];
            if ($modulPjCount > 0) {
                $items[] = [
                    'table' => 'Modul Semester (PJ / Koordinator)',
                    'count' => $modulPjCount,
                    'unit' => 'modul',
                ];
            }
            if ($jadwalPengajarCount > 0) {
                $items[] = [
                    'table' => 'Jadwal Kuliah (Dosen Pengajar / Pendamping)',
                    'count' => $jadwalPengajarCount,
                    'unit' => 'sesi',
                ];
            }
            if ($jadwalPjCount > 0) {
                $items[] = [
                    'table' => 'Jadwal Kuliah (PJ Modul)',
                    'count' => $jadwalPjCount,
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

            $total = $modulPjCount + $jadwalPengajarCount + $jadwalPjCount + $mataKuliahCount + $jadwalTrashCount;

            $map[$id] = [
                'id' => $id,
                'kode' => $dosen->kode,
                'nama' => $dosen->nama,
                'modul_pj_count' => $modulPjCount,
                'jadwal_pengampu_utama_count' => $jadwalPengampuUtamaCount,
                'jadwal_pengajar_count' => $jadwalPengajarCount,
                'jadwal_pj_count' => $jadwalPjCount,
                'jadwal_trash_count' => $jadwalTrashCount,
                'mata_kuliah_count' => $mataKuliahCount,
                'total' => $total,
                'is_linked' => $total > 0,
                'items' => $items,
            ];
        }

        return $map;
    }

    /**
     * Ringkasan keterkaitan satu dosen ke tabel lain.
     *
     * @return array<string, mixed>
     */
    public function getUsageSummary(): array
    {
        $map = self::buildUsageMap(collect([$this]));
        return $map[(int) $this->id];
    }
}

