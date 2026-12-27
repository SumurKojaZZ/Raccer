<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MateriSesi extends Model
{
    use HasFactory;

    protected $table = 'materi_sesi';

    protected $fillable = [
        'id_jadwal',
        'judul_topik',
        'deskripsi',
        'is_tuntas',
        'tuntas_pada',
        'modul_path',
        'modul_nama_asli',
        'modul_mime',
        'modul_ukuran',
        'dibuat_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_tuntas' => 'boolean',
            'tuntas_pada' => 'datetime',
            'modul_ukuran' => 'integer',
        ];
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'id_jadwal');
    }

    public function isImage(): bool
    {
        if (empty($this->modul_mime)) {
            return false;
        }

        return str_starts_with(strtolower($this->modul_mime), 'image/');
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->modul_mime) === 'application/pdf';
    }

    public function hasModul(): bool
    {
        return ! empty($this->modul_path);
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) ($this->modul_ukuran ?? 0);
        if ($bytes <= 0) {
            return '0 KB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }
}
