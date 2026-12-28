<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Katalog jenis program kelas pembelajaran (B-05).
 */
class ProgramKelas extends Model
{
    use HasFactory;

    protected $table = 'program_kelas';

    protected $primaryKey = 'id_program';

    protected $fillable = [
        'nama_program',
        'jenjang',
        'deskripsi',
        'status_aktif',
        'urutan',
    ];

    protected $casts = [
        'status_aktif' => 'boolean',
        'urutan' => 'integer',
    ];
}
