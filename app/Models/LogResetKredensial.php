<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit log pengelolaan kredensial keluarga (B-17, B-18, B-44).
 * Tidak pernah menyimpan password atau PIN dalam bentuk plaintext.
 */
class LogResetKredensial extends Model
{
    use HasFactory;

    protected $table = 'log_reset_kredensial';

    protected $fillable = [
        'id_keluarga',
        'target_type',
        'target_id',
        'target_username',
        'aksi',
        'pelaku_id',
        'pelaku_nama',
        'pelaku_role',
        'ip_address',
        'catatan',
    ];

    protected $casts = [
        'id_keluarga' => 'integer',
        'target_id' => 'integer',
        'pelaku_id' => 'integer',
    ];
}
