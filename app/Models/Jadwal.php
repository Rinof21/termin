<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jadwal extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jadwals';

    protected $fillable = [
        'modul_id',
        'pj_modul',
        'dosen_id',
        'mata_kuliah_id',
        'nama_kuliah',
        'tipe_kegiatan',
        'kelompok',
        'ruangan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'dosen_pendamping',
        'catatan',
    ];

    protected $appends = [
        'pj_modul_list',
        'dosen_pendamping_details',
        'dosen_pengampu_list',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    /**
     * Modul pembelajaran terkait.
     */
    public function modul()
    {
        return $this->belongsTo(Modul::class, 'modul_id');
    }

    /**
     * Dosen utama pengampu kuliah.
     */
    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'dosen_id');
    }

    /**
     * Daftar objek Dosen yang menjadi PJ Modul untuk jadwal ini.
     * Jika tidak diisi secara khusus, otomatis mewarisi dari Modul terkait.
     * PJ Modul bisa lebih dari 1 orang dosen.
     */
    public function getPjModulListAttribute()
    {
        $kodes = [];
        if (!empty($this->pj_modul)) {
            $kodes = array_filter(array_map('trim', explode(',', $this->pj_modul)));
        } elseif ($this->modul) {
            return $this->modul->pj_modul_list;
        }

        if (empty($kodes)) {
            return collect();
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
     * String terformat dari seluruh PJ Modul untuk jadwal ini.
     */
    public function getPjModulFormattedAttribute(): string
    {
        $list = $this->pj_modul_list;
        if ($list->isEmpty()) {
            return '-';
        }
        return $list->map(fn($d) => "[{$d->kode}] {$d->nama}")->implode(', ');
    }

    /**
     * Data master mata kuliah / topik.
     */
    public function mataKuliah()
    {
        return $this->belongsTo(MataKuliah::class, 'mata_kuliah_id');
    }

    /**
     * Mendapatkan daftar rincian dosen pendamping (inisial / kode & nama lengkap).
     */
    public function getDosenPendampingDetailsAttribute(): array
    {
        if (empty($this->dosen_pendamping)) {
            return [];
        }

        $kodes = array_filter(array_map('trim', explode(',', $this->dosen_pendamping)));
        if (empty($kodes)) {
            return [];
        }

        static $dosenCache = null;
        if ($dosenCache === null) {
            $dosenCache = Dosen::all()->keyBy('kode');
        }

        $result = [];
        foreach ($kodes as $kode) {
            $d = $dosenCache->get($kode);
            $nama = $d ? $d->nama : '';
            $result[] = [
                'id' => $d ? $d->id : null,
                'kode' => $kode,
                'nama' => $nama,
                'label' => $nama ? "[{$kode}] {$nama}" : "[{$kode}]",
            ];
        }

        return $result;
    }

    /**
     * Seluruh Dosen Pengampu pada jadwal ini (posisi sejajar, tidak dipisahkan utama/pendamping).
     */
    public function getDosenPengampuListAttribute(): array
    {
        $list = [];
        if ($this->dosen) {
            $list[] = [
                'id' => $this->dosen->id,
                'kode' => $this->dosen->kode,
                'nama' => $this->dosen->nama,
                'label' => "[{$this->dosen->kode}] {$this->dosen->nama}",
            ];
        }
        foreach ($this->dosen_pendamping_details as $dp) {
            if (!$this->dosen || $dp['kode'] !== $this->dosen->kode) {
                $list[] = $dp;
            }
        }
        return $list;
    }

    /**
     * Scope untuk menyaring jadwal berdasarkan dosen (baik sebagai Dosen Utama maupun Dosen Pengampu Pendamping).
     */
    public function scopeForDosen($query, $dosenId)
    {
        if (empty($dosenId)) {
            return $query;
        }

        $dosen = is_numeric($dosenId) ? Dosen::find($dosenId) : Dosen::where('kode', $dosenId)->first();

        return $query->where(function ($q) use ($dosen, $dosenId) {
            if ($dosen) {
                $kode = trim($dosen->kode);
                $q->where('dosen_id', $dosen->id)
                  ->orWhere('dosen_pendamping', $kode)
                  ->orWhere('dosen_pendamping', 'like', "{$kode},%")
                  ->orWhere('dosen_pendamping', 'like', "%, {$kode},%")
                  ->orWhere('dosen_pendamping', 'like', "%,{$kode},%")
                  ->orWhere('dosen_pendamping', 'like', "%, {$kode}")
                  ->orWhere('dosen_pendamping', 'like', "%,{$kode}")
                  ->orWhere('dosen_pendamping', 'like', "%{$kode}%");

                if (!empty($dosen->nama)) {
                    $q->orWhere('dosen_pendamping', 'like', "%{$dosen->nama}%");
                }
            } else {
                $q->where('dosen_id', $dosenId)
                  ->orWhere('dosen_pendamping', 'like', "%{$dosenId}%");
            }
        });
    }

    /**
     * Riwayat perubahan jadwal / reschedule audit trail.
     */
    public function histories()
    {
        return $this->hasMany(JadwalHistory::class, 'jadwal_id')->orderBy('created_at', 'desc');
    }
}

