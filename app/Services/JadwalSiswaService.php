<?php

namespace App\Services;

use App\Models\Siswa;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Service untuk menyusun data jadwal kelas dan tautan masuk kelas online
 * khusus Portal Siswa (B-58, B-59, B-57).
 */
class JadwalSiswaService
{
    /**
     * Ambil daftar jadwal kelas yang diikuti siswa beserta status presensi dan link kelas online.
     *
     * @return Collection<int, object>
     */
    public function getJadwalUntukSiswa(?Siswa $siswa): Collection
    {
        if (!$siswa || !Schema::hasTable('peserta_jadwal') || !Schema::hasTable('jadwal')) {
            return collect();
        }

        $rows = DB::table('peserta_jadwal')
            ->join('jadwal', 'peserta_jadwal.id_jadwal', '=', 'jadwal.id')
            ->where('peserta_jadwal.id_siswa', $siswa->id_siswa)
            ->select([
                'jadwal.id as id_jadwal',
                'jadwal.program',
                'jadwal.kelas',
                'jadwal.tipe_kelas',
                'jadwal.lokasi',
                'jadwal.tutor',
                'jadwal.tutor_pengampu',
                'jadwal.tanggal',
                'jadwal.jam_mulai',
                'jadwal.jam_selesai',
                'jadwal.waktu_mulai',
                'jadwal.waktu_selesai',
                'jadwal.moda',
                'jadwal.link_kelas',
                'jadwal.status as status_jadwal',
                'peserta_jadwal.id_peserta_jadwal',
                'peserta_jadwal.status_kehadiran',
                'peserta_jadwal.catatan',
            ])
            ->orderBy('jadwal.tanggal', 'asc')
            ->orderBy('jadwal.waktu_mulai', 'asc')
            ->get();

        return $rows->map(function (object $row): object {
            $linkKelas = trim((string) ($row->link_kelas ?? ''));
            $isValidUrl = $linkKelas !== '' && filter_var($linkKelas, FILTER_VALIDATE_URL) !== false
                && preg_match('/^https?:\/\//i', $linkKelas) === 1;

            $moda = $row->moda ?: ($isValidUrl ? 'Online' : 'Offline');
            $isOnline = strcasecmp($moda, 'Online') === 0 || $isValidUrl;
            $statusKehadiran = $row->status_kehadiran ?: 'Terdaftar';

            $row->nama_kelas = $row->kelas ?: ($row->program ?: 'Kelas Robotika');
            $row->nama_tutor = $row->tutor_pengampu ?: ($row->tutor ?: 'Tutor Pembina');
            $row->jam_mulai_tampil = $row->jam_mulai ?: ($row->waktu_mulai ?: '09:00');
            $row->jam_selesai_tampil = $row->jam_selesai ?: ($row->waktu_selesai ?: '10:30');
            $row->moda_tampil = $moda;
            $row->is_online = $isOnline;
            $row->can_join_online = $isOnline && $isValidUrl;
            $row->status_kehadiran = $statusKehadiran;
            $row->sudah_presensi_mandiri = strcasecmp($statusKehadiran, 'Menunggu Konfirmasi') === 0;
            $row->sudah_dikonfirmasi_tutor = in_array($statusKehadiran, PresensiService::STATUS_FINAL_TUTOR, true);
            $row->hari_tanggal_tampil = $this->formatTanggalAnak($row->tanggal ?? null);

            return $row;
        });
    }

    /**
     * Format tanggal menjadi ramah anak (Hari, dd Mmm yyyy).
     */
    private function formatTanggalAnak(?string $tanggal): string
    {
        if (empty($tanggal)) {
            return 'Jadwal Mendatang';
        }

        try {
            $date = \Carbon\Carbon::parse($tanggal);
            if ($date->isToday()) {
                return 'Hari Ini · ' . $date->locale('id')->isoFormat('D MMM Y');
            }
            if ($date->isTomorrow()) {
                return 'Besok · ' . $date->locale('id')->isoFormat('D MMM Y');
            }

            return $date->locale('id')->isoFormat('dddd, D MMM Y');
        } catch (\Throwable $e) {
            return $tanggal;
        }
    }
}
