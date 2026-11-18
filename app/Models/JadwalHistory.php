<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalHistory extends Model
{
    use HasFactory;

    protected $table = 'jadwal_histories';

    protected $fillable = [
        'jadwal_id',
        'user_id',
        'user_name',
        'aksi',
        'perubahan',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'perubahan' => 'array',
        ];
    }

    public function jadwal()
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

