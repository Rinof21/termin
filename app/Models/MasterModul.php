<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}

