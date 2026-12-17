<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model kriteria rubrik capaian belajar (B-36).
 */
class KriteriaRubrik extends Model
{
    use HasFactory;

    protected $table = 'kriteria_rubrik';
    protected $primaryKey = 'id_kriteria';

    protected $fillable = [
        'program',
        'nama_aspek',
        'deskripsi',
        'skala_1',
        'skala_2',
        'skala_3',
        'skala_4',
        'urutan',
        'is_aktif',
        'dibuat_oleh',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_aktif' => 'boolean',
        'dibuat_oleh' => 'integer',
    ];

    public function labelUntukTingkat(int $tingkat): string
    {
        return match ($tingkat) {
            1 => $this->skala_1 ?: 'Mulai Berkembang',
            2 => $this->skala_2 ?: 'Berkembang',
            3 => $this->skala_3 ?: 'Cakap',
            4 => $this->skala_4 ?: 'Mahir',
            default => 'Berkembang',
        };
    }
}
