<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model rapor akhir paket: rangkuman capaian rubrik, kesimpulan ulasan, & pesan penyemangat (B-38, B-53, B-60).
 */
class RaporAkhirPaket extends Model
{
    use HasFactory;

    protected $table = 'rapor_akhir_paket';
    protected $primaryKey = 'id_rapor';

    protected $fillable = [
        'id_siswa',
        'id_paket_siswa',
        'program',
        'rangkuman_rubrik',
        'kesimpulan_ulasan',
        'pesan_penyemangat',
        'status_rapor',
        'dipublikasikan_pada',
        'dibuat_oleh',
    ];

    protected $casts = [
        'id_siswa' => 'integer',
        'id_paket_siswa' => 'integer',
        'rangkuman_rubrik' => 'array',
        'dipublikasikan_pada' => 'datetime',
        'dibuat_oleh' => 'integer',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    public function paketSiswa(): BelongsTo
    {
        return $this->belongsTo(PaketSiswa::class, 'id_paket_siswa', 'id_paket_siswa');
    }
}
