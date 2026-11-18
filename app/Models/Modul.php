<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
}

