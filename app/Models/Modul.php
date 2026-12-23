<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Modul extends Model
{
    use HasFactory;

    protected $table = 'moduls';

    protected $fillable = [
        'master_modul_id',
        'kode',
        'nama',
        'semester',
        'tipe_semester',
        'tahun_ajaran',
        'tahun_semester',
        'termin',
        'termin_id',
        'warna',
        'koordinator_id',
        'pj_modul',
        'keterangan',
    ];

    protected $appends = [
        'pj_modul_list',
    ];

    /**
     * Kode tahun semester (misal: '2026.1' atau '2026.2').
     */
    public function getKodeTahunSemesterAttribute(): string
    {
        if ($this->tahun_semester) {
            return $this->tahun_semester;
        }
        if ($this->terminModel && $this->terminModel->tahun_semester) {
            return $this->terminModel->tahun_semester;
        }
        return '2026' . ($this->tipe_semester === 'Genap' ? '.2' : '.1');
    }

    /**
     * Daftar objek Dosen yang menjadi PJ Modul (Penanggung Jawab Modul).
     * PJ Modul bisa lebih dari 1 orang dosen.
     */
    public function getPjModulListAttribute()
    {
        $kodes = [];
        if (!empty($this->pj_modul)) {
            $kodes = array_filter(array_map('trim', explode(',', $this->pj_modul)));
        }

        if (empty($kodes)) {
            return $this->koordinator ? collect([$this->koordinator]) : collect();
        }

        static $dosenByKode = null;
        if ($dosenByKode === null) {
            $dosenByKode = Dosen::all()->keyBy(fn($d) => strtoupper(trim($d->kode)));
        }

        $list = collect();
        foreach ($kodes as $k) {
            $kUpper = strtoupper($k);
            if ($d = $dosenByKode->get($kUpper)) {
                $list->push($d);
            } else {
                $list->push((object)[
                    'id' => null,
                    'kode' => $k,
                    'nama' => $k,
                ]);
            }
        }

        return $list;
    }

    /**
     * Daftar inisial / kode PJ Modul dalam bentuk array.
     */
    public function getPjModulKodesAttribute(): array
    {
        if (!empty($this->pj_modul)) {
            return array_values(array_filter(array_map('trim', explode(',', $this->pj_modul))));
        }
        if ($this->koordinator && $this->koordinator->kode) {
            return [$this->koordinator->kode];
        }
        return [];
    }

    /**
     * String terformat dari seluruh PJ Modul untuk ditampilkan di tabel / label.
     * Contoh: "[IF] dr. Iit Fitrianingrum, [EFI] dr. Efi Indawati"
     */
    public function getPjModulFormattedAttribute(): string
    {
        $list = $this->pj_modul_list;
        if ($list->isEmpty()) {
            return 'Belum Ditentukan';
        }
        return $list->map(function ($d) {
            return "[{$d->kode}] {$d->nama}";
        })->implode(', ');
    }

    /**
     * Relasi ke master data modul kurikulum (Katalog Modul).
     */
    public function masterModul()
    {
        return $this->belongsTo(MasterModul::class, 'master_modul_id');
    }

    /**
     * Daftar nomor termin (1..4) yang dicakup oleh modul ini berdasarkan kolom `termin`.
     * Mengembalikan null jika modul berlaku untuk seluruh termin (Sepanjang Semester / Lintas Termin / tidak diset).
     */
    public function getTerminNumbersAttribute(): ?array
    {
        $str = trim((string) $this->termin);

        if ($str === '') {
            if ($this->termin_id && $this->terminModel) {
                return [(int) $this->terminModel->nomor];
            }
            return null;
        }

        if (preg_match('/sepanjang\s+semester|lintas\s+termin|semua\s+termin/i', $str)) {
            return null;
        }

        // Tangani format rentang: "Termin 1 - 3", "Termin 2-4", "Termin 1 s/d 3"
        if (preg_match('/(\d+)\s*(?:-|–|—|s\/d|s\.d\.?|sampai)\s*(\d+)/i', $str, $rangeMatch)) {
            $start = (int) $rangeMatch[1];
            $end = (int) $rangeMatch[2];
            if ($start >= 1 && $start <= 10 && $end >= 1 && $end <= 10) {
                return range(min($start, $end), max($start, $end));
            }
        }

        // Tangani angka tunggal atau daftar: "Termin 3", "Termin 1, 3", "Termin 3 Ganjil"
        if (preg_match_all('/\d+/', $str, $matches)) {
            $nums = array_values(array_unique(array_filter(
                array_map('intval', $matches[0]),
                fn ($n) => $n >= 1 && $n <= 10
            )));
            if (!empty($nums)) {
                sort($nums);
                return $nums;
            }
        }

        if ($this->termin_id && $this->terminModel) {
            return [(int) $this->terminModel->nomor];
        }

        return null;
    }

    /**
     * Periksa apakah modul ini tampil/aktif pada nomor termin tertentu.
     */
    public function matchesTerminNumber(?int $terminNomor): bool
    {
        if ($terminNomor === null) {
            return true;
        }

        $numbers = $this->termin_numbers;
        if ($numbers === null) {
            return true;
        }

        return in_array($terminNomor, $numbers, true);
    }

    /**
     * Periksa apakah modul ini tampil/aktif pada objek Termin tertentu.
     */
    public function matchesTermin(?Termin $termin): bool
    {
        if (!$termin) {
            return true;
        }

        return $this->matchesTerminNumber((int) $termin->nomor);
    }

    /**
     * Relasi ke periode termin akademik.
     */
    public function terminModel()
    {
        return $this->belongsTo(Termin::class, 'termin_id');
    }

    /**
     * Scope modul berdasarkan semester aktif (Ganjil / Genap).
     */
    public function scopeSemesterTipe($query, $tipe = null)
    {
        if ($tipe) {
            return $query->where('tipe_semester', $tipe);
        }
        return $query;
    }

    /**
     * Dosen koordinator modul.
     */
    public function koordinator()
    {
        return $this->belongsTo(Dosen::class, 'koordinator_id');
    }

    /**
     * Daftar mata kuliah / materi dalam modul ini.
     */
    public function mataKuliahs()
    {
        return $this->hasMany(MataKuliah::class, 'modul_id')->orderBy('nama');
    }

    /**
     * Jadwal kuliah dalam modul ini.
     */
    public function jadwals()
    {
        return $this->hasMany(Jadwal::class);
    }

    /**
     * Hitung keterkaitan sekumpulan modul semester ke tabel lain tanpa N+1 query.
     *
     * @param  Collection<int, self>  $moduls
     * @return array<int, array<string, mixed>>
     */
    public static function buildUsageMap(Collection $moduls): array
    {
        if ($moduls->isEmpty()) {
            return [];
        }

        $modulIds = $moduls->pluck('id')->all();

        $mataKuliahCounts = MataKuliah::whereIn('modul_id', $modulIds)
            ->selectRaw('modul_id, COUNT(*) as total')
            ->groupBy('modul_id')
            ->pluck('total', 'modul_id')
            ->all();

        $jadwals = Jadwal::withTrashed()
            ->whereIn('modul_id', $modulIds)
            ->select('modul_id', 'deleted_at')
            ->get();

        $jadwalCounts = [];
        $jadwalTrashCounts = [];
        foreach ($jadwals as $j) {
            $mId = (int) $j->modul_id;
            if ($j->trashed()) {
                $jadwalTrashCounts[$mId] = ($jadwalTrashCounts[$mId] ?? 0) + 1;
            } else {
                $jadwalCounts[$mId] = ($jadwalCounts[$mId] ?? 0) + 1;
            }
        }

        $map = [];
        foreach ($moduls as $modul) {
            $id = (int) $modul->id;
            $mataKuliahCount = (int) ($mataKuliahCounts[$id] ?? 0);
            $jadwalCount = (int) ($jadwalCounts[$id] ?? 0);
            $jadwalTrashCount = (int) ($jadwalTrashCounts[$id] ?? 0);

            $items = [];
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

            $total = $mataKuliahCount + $jadwalCount + $jadwalTrashCount;

            $map[$id] = [
                'id' => $id,
                'kode' => $modul->kode,
                'nama' => $modul->nama,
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
     * Ringkasan keterkaitan satu modul semester ke tabel lain.
     *
     * @return array<string, mixed>
     */
    public function getUsageSummary(): array
    {
        $map = self::buildUsageMap(collect([$this]));
        return $map[(int) $this->id];
    }
}

