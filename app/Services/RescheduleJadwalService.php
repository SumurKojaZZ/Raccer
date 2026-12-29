<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\Reschedule;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class RescheduleJadwalService
{
    public function __construct(
        private readonly BentrokJadwalService $bentrokService
    ) {}

    /**
     * Ubah jadwal kelas ke slot pengganti dengan validasi bentrok (B-12) dan tanpa memotong kuota ganda.
     *
     * @param  array{
     *     tanggal_baru: string,
     *     jam_mulai_baru: string,
     *     jam_selesai_baru: string,
     *     lokasi_baru?: string|null,
     *     moda_baru?: string|null,
     *     alasan: string
     * }  $data
     * @return array{jadwal: Jadwal, log: Reschedule}
     */
    public function reschedule(Jadwal $jadwal, array $data, User $pelaku): array
    {
        $startMinutes = $this->bentrokService->parseTimeToMinutes($data['jam_mulai_baru']);
        $endMinutes = $this->bentrokService->parseTimeToMinutes($data['jam_selesai_baru']);

        if ($startMinutes === null || $endMinutes === null || $endMinutes <= $startMinutes) {
            throw ValidationException::withMessages([
                'jam_selesai_baru' => ['Jam selesai baru harus lebih besar dari jam mulai baru.'],
            ]);
        }

        $tutor = (string) ($jadwal->tutor_pengampu ?: $jadwal->tutor);
        $modaBaru = ! empty($data['moda_baru']) ? (string) $data['moda_baru'] : ($jadwal->moda ?: 'Offline');
        $lokasiBaru = trim((string) ($data['lokasi_baru'] ?? '')) ?: (string) ($jadwal->lokasi ?: 'Lab Robotika 1');
        $tanggalBaru = Carbon::parse($data['tanggal_baru'])->toDateString();

        // 1. Cek bentrok Tutor (kecualikan jadwal ini sendiri)
        if ($tutor !== '') {
            $bentrokTutor = $this->bentrokService->cekBentrokTutor(
                $tutor,
                $tanggalBaru,
                $data['jam_mulai_baru'],
                $data['jam_selesai_baru'],
                (int) $jadwal->id
            );

            if ($bentrokTutor !== null) {
                $pesan = $this->bentrokService->formatPesanBentrokTutor($tutor, $bentrokTutor);
                throw ValidationException::withMessages([
                    'jadwal_bentrok' => [$pesan],
                ]);
            }
        }

        // 2. Cek bentrok Ruangan/Lokasi untuk Offline/Hybrid (kecualikan jadwal ini sendiri)
        $bentrokLokasi = $this->bentrokService->cekBentrokLokasi(
            $lokasiBaru,
            $modaBaru,
            $tanggalBaru,
            $data['jam_mulai_baru'],
            $data['jam_selesai_baru'],
            (int) $jadwal->id
        );

        if ($bentrokLokasi !== null) {
            $pesan = $this->bentrokService->formatPesanBentrokLokasi($lokasiBaru, $bentrokLokasi);
            throw ValidationException::withMessages([
                'jadwal_bentrok' => [$pesan],
            ]);
        }

        // 3. Cek bentrok setiap Siswa terdaftar pada jadwal ini (kecualikan jadwal ini sendiri)
        $pesertaIds = Schema::hasTable('peserta_jadwal')
            ? DB::table('peserta_jadwal')->where('id_jadwal', $jadwal->id)->pluck('id_siswa')->unique()->values()
            : collect();

        foreach ($pesertaIds as $idSiswa) {
            $bentrokSiswa = $this->bentrokService->cekBentrokSiswa(
                (int) $idSiswa,
                $tanggalBaru,
                $data['jam_mulai_baru'],
                $data['jam_selesai_baru'],
                (int) $jadwal->id
            );

            if ($bentrokSiswa !== null) {
                $siswa = Siswa::find((int) $idSiswa);
                $namaSiswa = $siswa ? ($siswa->nama_lengkap ?: $siswa->nama) : "Siswa #{$idSiswa}";
                $pesan = $this->bentrokService->formatPesanBentrokSiswa($namaSiswa, $bentrokSiswa);

                throw ValidationException::withMessages([
                    'jadwal_bentrok' => [$pesan],
                ]);
            }
        }

        return DB::transaction(function () use ($jadwal, $data, $pelaku, $tutor, $modaBaru, $lokasiBaru, $tanggalBaru, $pesertaIds): array {
            $tanggalLamaRaw = $jadwal->tanggal ? Carbon::parse($jadwal->tanggal)->toDateString() : now()->toDateString();
            $jamMulaiLama = $jadwal->jam_mulai ?: $jadwal->waktu_mulai ?: '-';
            $jamSelesaiLama = $jadwal->jam_selesai ?: $jadwal->waktu_selesai ?: '-';
            $jadwalLamaLabel = Carbon::parse($tanggalLamaRaw)->format('d/m/Y')." {$jamMulaiLama}-{$jamSelesaiLama}";
            $jadwalBaruLabel = Carbon::parse($tanggalBaru)->format('d/m/Y')." {$data['jam_mulai_baru']}-{$data['jam_selesai_baru']}";

            $namaKelas = $jadwal->kelas ?: $jadwal->program ?: 'Kelas';
            $jumlahPeserta = $pesertaIds->count();
            $namaRingkas = $jumlahPeserta > 0 ? "{$jumlahPeserta} Siswa Terdaftar" : 'Seluruh Peserta';

            $updatePayload = [
                'tanggal' => $tanggalBaru,
                'jam_mulai' => $data['jam_mulai_baru'],
                'jam_selesai' => $data['jam_selesai_baru'],
                'waktu_mulai' => $data['jam_mulai_baru'],
                'waktu_selesai' => $data['jam_selesai_baru'],
                'lokasi' => $lokasiBaru,
                'moda' => $modaBaru,
                'status' => 'Terjadwal',
            ];

            if (Schema::hasColumn('jadwal', 'is_rescheduled')) {
                $updatePayload['is_rescheduled'] = true;
            }
            if (Schema::hasColumn('jadwal', 'alasan_reschedule')) {
                $updatePayload['alasan_reschedule'] = trim($data['alasan']);
            }

            $jadwal->update($updatePayload);

            $logPayload = [
                'nama_siswa' => $namaRingkas,
                'inisial' => 'RS',
                'kelas' => $namaKelas,
                'jadwal_lama' => $jadwalLamaLabel,
                'jadwal_baru' => $jadwalBaruLabel,
                'status' => 'Disetujui',
            ];

            if (Schema::hasColumn('reschedule', 'jadwal_id')) {
                $logPayload['jadwal_id'] = $jadwal->id;
            }
            if (Schema::hasColumn('reschedule', 'tutor')) {
                $logPayload['tutor'] = $tutor;
            }
            if (Schema::hasColumn('reschedule', 'tanggal_lama')) {
                $logPayload['tanggal_lama'] = $tanggalLamaRaw;
            }
            if (Schema::hasColumn('reschedule', 'tanggal_baru')) {
                $logPayload['tanggal_baru'] = $tanggalBaru;
            }
            if (Schema::hasColumn('reschedule', 'alasan')) {
                $logPayload['alasan'] = trim($data['alasan']);
            }
            if (Schema::hasColumn('reschedule', 'pelaku_id')) {
                $logPayload['pelaku_id'] = $pelaku->id;
            }
            if (Schema::hasColumn('reschedule', 'pelaku_nama')) {
                $logPayload['pelaku_nama'] = $pelaku->name;
            }
            if (Schema::hasColumn('reschedule', 'pelaku_role')) {
                $logPayload['pelaku_role'] = $pelaku->role ?: session('role', 'Admin');
            }

            $log = Reschedule::query()->create($logPayload);

            return [
                'jadwal' => $jadwal->fresh(),
                'log' => $log,
            ];
        });
    }

    /**
     * Ambil log riwayat reschedule untuk audit Admin (B-25) dengan filter opsional tanggal & tutor.
     *
     * @return Collection<int, Reschedule>
     */
    public function getRiwayat(?string $tanggal = null, ?string $tutor = null): Collection
    {
        if (! Schema::hasTable('reschedule')) {
            return new Collection;
        }

        $query = Reschedule::query()->orderByDesc('id');

        if ($tanggal !== null && trim($tanggal) !== '') {
            if (Schema::hasColumn('reschedule', 'tanggal_baru')) {
                $query->where(function ($sub) use ($tanggal): void {
                    $sub->whereDate('tanggal_baru', $tanggal)
                        ->orWhereDate('tanggal_lama', $tanggal)
                        ->orWhereDate('created_at', $tanggal);
                });
            } else {
                $query->whereDate('created_at', $tanggal);
            }
        }

        if ($tutor !== null && trim($tutor) !== '' && Schema::hasColumn('reschedule', 'tutor')) {
            $query->where('tutor', 'like', '%'.trim($tutor).'%');
        }

        return $query->get();
    }

    /**
     * B-40: Ambil log riwayat reschedule khusus kelas yang diampu oleh Tutor yang sedang login.
     */
    public function getRiwayatUntukTutor(User $user, ?string $tanggal = null): Collection
    {
        if (! Schema::hasTable('reschedule')) {
            return new Collection;
        }

        $identifiers = app(RubrikRaporService::class)->getTutorIdentifiers($user);
        if (empty($identifiers)) {
            return new Collection;
        }

        $jadwalIds = new Collection;
        if (Schema::hasTable('jadwal')) {
            $jadwalIds = Jadwal::query()
                ->where(function ($q) use ($identifiers): void {
                    foreach ($identifiers as $ident) {
                        $needle = '%'.mb_strtolower($ident).'%';
                        $q->orWhereRaw('LOWER(COALESCE(tutor, "")) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(COALESCE(tutor_pengampu, "")) LIKE ?', [$needle]);
                    }
                })
                ->pluck('id')
                ->unique()
                ->values();
        }

        $query = Reschedule::query()
            ->where(function ($q) use ($identifiers, $jadwalIds): void {
                if ($jadwalIds->isNotEmpty()) {
                    $q->whereIn('jadwal_id', $jadwalIds->all());
                }
                if (Schema::hasColumn('reschedule', 'tutor')) {
                    foreach ($identifiers as $ident) {
                        $needle = '%'.mb_strtolower($ident).'%';
                        $q->orWhereRaw('LOWER(COALESCE(tutor, "")) LIKE ?', [$needle]);
                    }
                }
            })
            ->orderByDesc('id');

        if ($tanggal !== null && trim($tanggal) !== '') {
            if (Schema::hasColumn('reschedule', 'tanggal_baru')) {
                $query->where(function ($sub) use ($tanggal): void {
                    $sub->whereDate('tanggal_baru', $tanggal)
                        ->orWhereDate('tanggal_lama', $tanggal)
                        ->orWhereDate('created_at', $tanggal);
                });
            } else {
                $query->whereDate('created_at', $tanggal);
            }
        }

        return $query->get();
    }

    /**
     * Ambil daftar jadwal sesi aktif untuk 1 siswa beserta status jadwal pengganti (B-47).
     *
     * @return Collection<int, Jadwal>
     */
    public function getJadwalUntukSiswa(int $idSiswa): Collection
    {
        if (! Schema::hasTable('jadwal') || ! Schema::hasTable('peserta_jadwal')) {
            return new Collection;
        }

        $jadwalIds = DB::table('peserta_jadwal')
            ->where('id_siswa', $idSiswa)
            ->pluck('id_jadwal')
            ->unique()
            ->values();

        if ($jadwalIds->isEmpty()) {
            return new Collection;
        }

        return Jadwal::query()
            ->whereIn('id', $jadwalIds)
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->get();
    }
}
