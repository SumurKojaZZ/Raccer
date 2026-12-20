<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengumuman extends Model
{
    use HasFactory;

    protected $table = 'pengumuman';

    protected $fillable = [
        'judul',
        'konten',
        'gambar',
        'kategori',
        'is_penting',
        'tanggal',
        'tanggal_tayang',
        'target_audiens',
        'status',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_penting' => 'boolean',
            'tanggal_tayang' => 'date',
        ];
    }
}

