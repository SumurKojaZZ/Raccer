<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reschedule extends Model
{
    use HasFactory;

    protected $table = 'reschedule';

    protected $fillable = [
        'jadwal_id',
        'nama_siswa',
        'inisial',
        'kelas',
        'tutor',
        'jadwal_lama',
        'tanggal_lama',
        'jadwal_baru',
        'tanggal_baru',
        'alasan',
        'pelaku_id',
        'pelaku_nama',
        'pelaku_role',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lama' => 'date',
            'tanggal_baru' => 'date',
        ];
    }
}

