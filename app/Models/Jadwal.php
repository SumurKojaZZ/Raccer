<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jadwal extends Model
{
    use HasFactory;

    protected $table = 'jadwal';

    protected $appends = [
        'formatted_tanggal',
        'tipe_kelas',
        'max_kapasitas',
    ];

    protected $fillable = [
        'program',
        'kelas',
        'tipe_kelas',
        'lokasi',
        'link_kelas',
        'tutor',
        'tutor_pengampu',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'moda',
        'link_kelas',
        'status',
        'is_rescheduled',
        'alasan_reschedule',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_rescheduled' => 'boolean',
        ];
    }

    /**
     * Accessor untuk tipe kelas (Privat atau Reguler).
     */
    public function getTipeKelasAttribute(?string $value): string
    {
        if (!empty($value)) {
            return $value;
        }

        $text = ($this->attributes['kelas'] ?? '') . ' ' . ($this->attributes['program'] ?? '');
        if (stripos($text, 'Privat') !== false || stripos($text, 'Private') !== false) {
            return 'Privat';
        }

        return 'Reguler';
    }

    /**
     * Accessor untuk kapasitas maksimal peserta:
     * Privat = 1, Reguler = 8.
     */
    public function getMaxKapasitasAttribute(): int
    {
        return (strcasecmp($this->tipe_kelas, 'Privat') === 0 || strcasecmp($this->tipe_kelas, 'Private') === 0) ? 1 : 8;
    }

    /**
     * Format tampilan tanggal relatif sesuai kalender:
     * - Tanggal hari ini -> 'Hari ini'
     * - Tanggal besok -> 'Besok'
     * - Tanggal lainnya -> 'dd/mm/yyyy' (contoh: 30/11/2026)
     */
    public function getFormattedTanggalAttribute(): string
    {
        if (empty($this->tanggal)) {
            return 'Hari ini';
        }

        try {
            $date = \Carbon\Carbon::parse($this->tanggal)->startOfDay();
            $today = \Carbon\Carbon::today();

            if ($date->isSameDay($today)) {
                return 'Hari ini';
            }

            if ($date->isSameDay($today->copy()->addDay())) {
                return 'Besok';
            }

            return $date->format('d/m/Y');
        } catch (\Throwable $e) {
            return (string) $this->tanggal;
        }
    }

    /**
     * Relasi ke entitas PesertaJadwal
     */
    public function pesertaJadwal()
    {
        return $this->hasMany(PesertaJadwal::class, 'id_jadwal', 'id');
    }

    /**
     * Relasi many-to-many ke Siswa
     */
    public function siswaPeserta()
    {
        return $this->belongsToMany(Siswa::class, 'peserta_jadwal', 'id_jadwal', 'id_siswa')
            ->withPivot(['id_peserta_jadwal', 'id_paket_siswa', 'status_kehadiran', 'catatan'])
            ->withTimestamps();
    }
}

