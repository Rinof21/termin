<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

