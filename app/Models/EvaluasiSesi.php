<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model evaluasi rubrik capaian & catatan ulasan per sesi (B-37).
 */
class EvaluasiSesi extends Model
{
    use HasFactory;

    protected $table = 'evaluasi_sesi';
    protected $primaryKey = 'id_evaluasi';

    protected $fillable = [
        'id_jadwal',
        'id_siswa',
        'id_paket_siswa',
        'id_tutor',
        'nilai_rubrik',
        'catatan_ulasan',
        'pesan_penyemangat',
    ];

    protected $casts = [
        'id_jadwal' => 'integer',
        'id_siswa' => 'integer',
        'id_paket_siswa' => 'integer',
        'id_tutor' => 'integer',
        'nilai_rubrik' => 'array',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'id_jadwal', 'id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function paketSiswa(): BelongsTo
    {
        return $this->belongsTo(PaketSiswa::class, 'id_paket_siswa', 'id_paket_siswa');
    }
}
