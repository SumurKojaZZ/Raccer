<?php

namespace App\Services;

use App\Models\Pengumuman;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PengumumanService
{
    public const STATUS_DRAFT = 'Draft';

    public const STATUS_PUBLIKASI = 'Publikasi';

    /**
     * Ambil seluruh pengumuman untuk manajemen Admin.
     *
     * @return Collection<int, Pengumuman>
     */
    public function listUntukAdmin(): Collection
    {
        if (! Schema::hasTable('pengumuman')) {
            return new Collection();
        }

        return Pengumuman::query()
            ->orderByDesc('is_penting')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Ambil pengumuman aktif & terpublikasi sesuai target audiens.
     *
     * @return Collection<int, Pengumuman>
     */
    public function listPublikUntukAudiens(string $audiens = 'Orang_Tua', int $limit = 10): Collection
    {
        if (! Schema::hasTable('pengumuman')) {
            return new Collection();
        }

        $query = Pengumuman::query();

        if (Schema::hasColumn('pengumuman', 'status')) {
            $query->where('status', self::STATUS_PUBLIKASI);
        }

        if (Schema::hasColumn('pengumuman', 'tanggal_tayang')) {
            $today = Carbon::today()->toDateString();
            $query->where(function ($subQuery) use ($today): void {
                $subQuery->whereNull('tanggal_tayang')
                    ->orWhereDate('tanggal_tayang', '<=', $today);
            });
        }

        if (Schema::hasColumn('pengumuman', 'target_audiens')) {
            $allowed = ['Semua'];
            if ($audiens !== 'Semua') {
                $allowed[] = $audiens;
            }
            $query->whereIn('target_audiens', $allowed);
        }

        return $query
            ->orderByDesc('is_penting')
            ->orderByDesc('id')
            ->take($limit)
            ->get();
    }

    /**
     * Simpan pengumuman baru atau perbarui pengumuman yang ada.
     *
     * @param  array{
     *     judul: string,
     *     konten: string,
     *     kategori?: string|null,
     *     is_penting?: bool,
     *     tanggal_tayang?: string|null,
     *     target_audiens?: string|null,
     *     status?: string|null
     * }  $data
     */
    public function simpan(array $data, ?int $id = null, ?int $userId = null, ?UploadedFile $gambar = null): Pengumuman
    {
        $tanggalTayang = $data['tanggal_tayang'] ?? now()->toDateString();
        $tanggalLabel = Carbon::parse($tanggalTayang)->translatedFormat('d M Y');

        $payload = [
            'judul' => trim($data['judul']),
            'konten' => trim($data['konten']),
            'kategori' => trim((string) ($data['kategori'] ?? 'Umum')) ?: 'Umum',
            'is_penting' => (bool) ($data['is_penting'] ?? false),
            'tanggal' => $tanggalLabel,
        ];

        if (Schema::hasColumn('pengumuman', 'tanggal_tayang')) {
            $payload['tanggal_tayang'] = $tanggalTayang;
        }

        if (Schema::hasColumn('pengumuman', 'target_audiens')) {
            $payload['target_audiens'] = $data['target_audiens'] ?? 'Semua';
        }

        if (Schema::hasColumn('pengumuman', 'status')) {
            $payload['status'] = $data['status'] ?? self::STATUS_PUBLIKASI;
        }

        if ($id !== null) {
            $pengumuman = Pengumuman::query()->findOrFail($id);

            if ($gambar !== null && Schema::hasColumn('pengumuman', 'gambar')) {
                if ($pengumuman->gambar) {
                    Storage::disk('public')->delete($pengumuman->gambar);
                }
                $payload['gambar'] = $gambar->store('pengumuman', 'public');
            }

            $pengumuman->update($payload);

            return $pengumuman->fresh();
        }

        if ($gambar !== null && Schema::hasColumn('pengumuman', 'gambar')) {
            $payload['gambar'] = $gambar->store('pengumuman', 'public');
        }

        if ($userId !== null && Schema::hasColumn('pengumuman', 'dibuat_oleh')) {
            $payload['dibuat_oleh'] = $userId;
        }

        return Pengumuman::query()->create($payload);
    }

    /**
     * Ubah status publikasi pengumuman (Draft <-> Publikasi).
     */
    public function ubahStatus(Pengumuman $pengumuman, string $status): Pengumuman
    {
        if (Schema::hasColumn('pengumuman', 'status')) {
            $pengumuman->update(['status' => $status]);
        }

        return $pengumuman->fresh();
    }

    /**
     * Hapus pengumuman secara permanen.
     */
    public function hapus(Pengumuman $pengumuman): void
    {
        if (! empty($pengumuman->gambar)) {
            Storage::disk('public')->delete($pengumuman->gambar);
        }

        $pengumuman->delete();
    }
}
