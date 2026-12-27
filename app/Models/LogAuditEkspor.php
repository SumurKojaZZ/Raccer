<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail setiap pengunduhan berkas ekspor sensitif oleh Admin (S-03).
 */
class LogAuditEkspor extends Model
{
    use HasFactory;

    protected $table = 'log_audit_ekspor';

    protected $fillable = [
        'jenis_ekspor',
        'nama_berkas',
        'jumlah_baris',
        'filter_aktif',
        'admin_id',
        'admin_username',
        'admin_nama',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'filter_aktif' => 'array',
            'jumlah_baris' => 'integer',
            'admin_id' => 'integer',
        ];
    }
}
