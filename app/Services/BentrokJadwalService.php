<?php

namespace App\Services;

use App\Models\Jadwal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BentrokJadwalService
{
    /**
     * Status jadwal yang dikecualikan dari pemeriksaan bentrok waktu.
     *
     * @var array<int, string>
     */
    public const EXCLUDED_STATUSES = [
        'Dibatalkan',
        'Batal',
        'Diganti',
        'Rescheduled',
    ];

    /**
     * Periksa apakah Tutor memiliki jadwal aktif yang bertabrakan dengan slot waktu baru.
     */
    public function cekBentrokTutor(
        string $tutor,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludeJadwalId = null
    ): ?Jadwal {
        if (! Schema::hasTable('jadwal')) {
            return null;
        }

        $tutorNormalized = mb_strtolower(trim($tutor));
        if ($tutorNormalized === '') {
            return null;
        }

        $startMinutes = $this->parseTimeToMinutes($jamMulai);
        $endMinutes = $this->parseTimeToMinutes($jamSelesai);
        if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
            return null;
        }

        $normalizedDate = $this->normalizeDate($tanggal);

        $candidates = Jadwal::query()
            ->whereDate('tanggal', $normalizedDate)
            ->when($excludeJadwalId !== null, fn ($q) => $q->where('id', '!=', $excludeJadwalId))
            ->get();

        foreach ($candidates as $jadwal) {
            if ($this->isExcludedStatus($jadwal->status)) {
                continue;
            }

            $jadwalTutor = mb_strtolower(trim((string) ($jadwal->tutor_pengampu ?: $jadwal->tutor)));
            if ($jadwalTutor === '' || $jadwalTutor !== $tutorNormalized) {
                continue;
            }

            $existStart = $this->parseTimeToMinutes((string) ($jadwal->jam_mulai ?: $jadwal->waktu_mulai));
            $existEnd = $this->parseTimeToMinutes((string) ($jadwal->jam_selesai ?: $jadwal->waktu_selesai));

            if ($existStart !== null && $existEnd !== null && $this->isOverlap($startMinutes, $endMinutes, $existStart, $existEnd)) {
                return $jadwal;
            }
        }

        return null;
    }

    /**
     * Periksa apakah Siswa sudah terdaftar di jadwal aktif lain yang bertabrakan.
     */
    public function cekBentrokSiswa(
        int $idSiswa,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludeJadwalId = null
    ): ?Jadwal {
        if (! Schema::hasTable('jadwal') || ! Schema::hasTable('peserta_jadwal')) {
            return null;
        }

        $startMinutes = $this->parseTimeToMinutes($jamMulai);
        $endMinutes = $this->parseTimeToMinutes($jamSelesai);
        if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
            return null;
        }

        $normalizedDate = $this->normalizeDate($tanggal);

        $jadwalIds = DB::table('peserta_jadwal')
            ->where('id_siswa', $idSiswa)
            ->when($excludeJadwalId !== null, fn ($q) => $q->where('id_jadwal', '!=', $excludeJadwalId))
            ->pluck('id_jadwal')
            ->unique()
            ->values();

        if ($jadwalIds->isEmpty()) {
            return null;
        }

        $candidates = Jadwal::query()
            ->whereIn('id', $jadwalIds)
            ->whereDate('tanggal', $normalizedDate)
            ->get();

        foreach ($candidates as $jadwal) {
            if ($this->isExcludedStatus($jadwal->status)) {
                continue;
            }

            $existStart = $this->parseTimeToMinutes((string) ($jadwal->jam_mulai ?: $jadwal->waktu_mulai));
            $existEnd = $this->parseTimeToMinutes((string) ($jadwal->jam_selesai ?: $jadwal->waktu_selesai));

            if ($existStart !== null && $existEnd !== null && $this->isOverlap($startMinutes, $endMinutes, $existStart, $existEnd)) {
                return $jadwal;
            }
        }

        return null;
    }

    /**
     * Periksa apakah Ruangan/Lokasi (untuk kelas Offline/Hybrid) sudah dipakai jadwal aktif lain.
     */
    public function cekBentrokLokasi(
        string $lokasi,
        string $moda,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $excludeJadwalId = null
    ): ?Jadwal {
        if (! Schema::hasTable('jadwal')) {
            return null;
        }

        if (strcasecmp(trim($moda), 'Online') === 0) {
            return null;
        }

        $lokasiNormalized = mb_strtolower(trim($lokasi));
        if ($lokasiNormalized === '' || str_contains($lokasiNormalized, 'google meet') || str_contains($lokasiNormalized, 'zoom') || str_contains($lokasiNormalized, 'daring')) {
            return null;
        }

        $startMinutes = $this->parseTimeToMinutes($jamMulai);
        $endMinutes = $this->parseTimeToMinutes($jamSelesai);
        if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
            return null;
        }

        $normalizedDate = $this->normalizeDate($tanggal);

        $candidates = Jadwal::query()
            ->whereDate('tanggal', $normalizedDate)
            ->when($excludeJadwalId !== null, fn ($q) => $q->where('id', '!=', $excludeJadwalId))
            ->get();

        foreach ($candidates as $jadwal) {
            if ($this->isExcludedStatus($jadwal->status)) {
                continue;
            }

            if (strcasecmp(trim((string) $jadwal->moda), 'Online') === 0) {
                continue;
            }

            $jadwalLokasi = mb_strtolower(trim((string) $jadwal->lokasi));
            if ($jadwalLokasi === '' || $jadwalLokasi !== $lokasiNormalized) {
                continue;
            }

            $existStart = $this->parseTimeToMinutes((string) ($jadwal->jam_mulai ?: $jadwal->waktu_mulai));
            $existEnd = $this->parseTimeToMinutes((string) ($jadwal->jam_selesai ?: $jadwal->waktu_selesai));

            if ($existStart !== null && $existEnd !== null && $this->isOverlap($startMinutes, $endMinutes, $existStart, $existEnd)) {
                return $jadwal;
            }
        }

        return null;
    }

    /**
     * Format pesan peringatan bentrok jadwal yang jelas dan informatif.
     */
    public function formatPesanBentrokTutor(string $tutor, Jadwal $bentrok): string
    {
        $program = $bentrok->program ?: $bentrok->kelas ?: 'Kelas';
        $mulai = $bentrok->jam_mulai ?: $bentrok->waktu_mulai;
        $selesai = $bentrok->jam_selesai ?: $bentrok->waktu_selesai;
        $tanggal = $this->normalizeDate((string) $bentrok->tanggal);

        return "Bentrok jadwal Tutor: {$tutor} sudah mengajar kelas \"{$program}\" pada {$tanggal} pukul {$mulai}–{$selesai}.";
    }

    /**
     * Format pesan peringatan bentrok jadwal siswa.
     */
    public function formatPesanBentrokSiswa(string $namaSiswa, Jadwal $bentrok): string
    {
        $program = $bentrok->program ?: $bentrok->kelas ?: 'Kelas';
        $mulai = $bentrok->jam_mulai ?: $bentrok->waktu_mulai;
        $selesai = $bentrok->jam_selesai ?: $bentrok->waktu_selesai;
        $tanggal = $this->normalizeDate((string) $bentrok->tanggal);

        return "Bentrok jadwal Siswa: {$namaSiswa} sudah terdaftar di kelas \"{$program}\" pada {$tanggal} pukul {$mulai}–{$selesai}.";
    }

    /**
     * Format pesan peringatan bentrok ruangan/lokasi.
     */
    public function formatPesanBentrokLokasi(string $lokasi, Jadwal $bentrok): string
    {
        $program = $bentrok->program ?: $bentrok->kelas ?: 'Kelas';
        $tutor = $bentrok->tutor_pengampu ?: $bentrok->tutor ?: 'Tutor';
        $mulai = $bentrok->jam_mulai ?: $bentrok->waktu_mulai;
        $selesai = $bentrok->jam_selesai ?: $bentrok->waktu_selesai;
        $tanggal = $this->normalizeDate((string) $bentrok->tanggal);

        return "Bentrok Ruangan: {$lokasi} sudah digunakan kelas \"{$program}\" ({$tutor}) pada {$tanggal} pukul {$mulai}–{$selesai}.";
    }

    /**
     * Cek dua rentang menit bertabrakan (slot berurutan seperti 09:00–10:00 dan 10:00–11:00 dianggap TIDAK bentrok).
     */
    public function isOverlap(int $startA, int $endA, int $startB, int $endB): bool
    {
        return $startA < $endB && $endA > $startB;
    }

    /**
     * Konversi string waktu ("09:00", "09.30 WIB", "09:00:00") menjadi total menit sejak 00:00.
     */
    public function parseTimeToMinutes(?string $time): ?int
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        if (preg_match('/(\d{1,2})[:.](\d{2})/', $time, $matches) !== 1) {
            return null;
        }

        $hours = (int) $matches[1];
        $minutes = (int) $matches[2];

        return ($hours * 60) + $minutes;
    }

    private function isExcludedStatus(?string $status): bool
    {
        if ($status === null || trim($status) === '') {
            return false;
        }

        foreach (self::EXCLUDED_STATUSES as $excluded) {
            if (strcasecmp(trim($status), $excluded) === 0) {
                return true;
            }
        }

        return false;
    }

    private function normalizeDate(string $tanggal): string
    {
        try {
            return Carbon::parse($tanggal)->toDateString();
        } catch (\Throwable) {
            return $tanggal;
        }
    }
}
