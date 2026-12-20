<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LogKoreksiPresensi extends Model
{
    use HasFactory;

    protected $table = 'log_koreksi_presensi';

    protected $fillable = [
        'id_jadwal',
        'id_siswa',
        'id_peserta_jadwal',
        'status_lama',
        'status_baru',
        'delta_sesi',
        'alasan',
        'pelaku_id',
        'pelaku_nama',
        'pelaku_role',
    ];
}
