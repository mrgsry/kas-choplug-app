<?php

namespace App\Console\Commands;

use App\Models\Activity;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Services\Media\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class OptimizeStoredImages extends Command
{
    protected $signature = 'media:optimize
        {--max-width=1400 : Lebar maksimum hasil konversi (px)}
        {--quality=78 : Kualitas WebP 1-100}
        {--min-kb=200 : Hanya file lebih besar dari nilai ini yang diproses (kB)}
        {--apply : Tulis file WebP dan arahkan data ke file baru (default: laporan saja)}
        {--delete-originals : Hapus file lama setelah WebP tersimpan}
        {--include-unreferenced : Ikutkan file besar yang tidak dipakai baris data mana pun}';

    protected $description = 'Konversi gambar tersimpan berukuran besar menjadi WebP tanpa menghapus file asli';

    public function handle(ImageOptimizer $optimizer): int
    {
        $maxWidth = max(200, (int) $this->option('max-width'));
        $quality = max(1, min(100, (int) $this->option('quality')));
        $minBytes = max(0, (int) $this->option('min-kb')) * 1024;
        $apply = (bool) $this->option('apply');

        $disk = Storage::disk('public');
        $candidates = $this->candidates($minBytes, (bool) $this->option('include-unreferenced'));

        if ($candidates === []) {
            $this->info('Tidak ada gambar yang perlu dioptimasi.');

            return self::SUCCESS;
        }

        $rows = [];
        $orphans = [];

        foreach ($candidates as $path => $references) {
            $before = $disk->size($path);
            $binary = $optimizer->renderStoredFile($path, $maxWidth, $quality);

            if ($binary === null) {
                $rows[] = [$path, $this->kilobytes($before), '-', 'dilewati (tidak bisa didekode)'];

                continue;
            }

            $after = strlen($binary);
            $newPath = $this->webpPath($path);

            if ($after >= $before) {
                $rows[] = [$path, $this->kilobytes($before), $this->kilobytes($after), 'dilewati (tidak lebih kecil)'];

                continue;
            }

            if ($apply && $disk->put($newPath, $binary) === false) {
                $rows[] = [$path, $this->kilobytes($before), $this->kilobytes($after), 'gagal menulis '.$newPath];

                continue;
            }

            if ($references === []) {
                $orphans[] = $newPath;
                $rows[] = [$path, $this->kilobytes($before), $this->kilobytes($after), 'orphan: disalin ke '.$newPath];

                continue;
            }

            if ($apply) {
                $this->pointData($path, $newPath);

                if ($this->option('delete-originals') && ! $this->stillReferenced($path)) {
                    $disk->delete($path);
                }
            }

            $rows[] = [$path, $this->kilobytes($before), $this->kilobytes($after), $apply ? 'diarahkan ke '.$newPath : 'siap dikonversi'];
        }

        $this->table(['Path', 'Sebelum (kB)', 'Sesudah (kB)', 'Status'], $rows);

        if (! $apply) {
            $this->line('Mode laporan: tidak ada file atau data yang diubah. Jalankan ulang dengan --apply untuk menerapkan.');
        }

        if ($orphans !== []) {
            $this->warn('File tanpa rujukan data (tidak dihapus otomatis): '.implode(', ', $orphans));
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, array<int, string>> path => daftar sumber rujukan
     */
    private function candidates(int $minBytes, bool $includeUnreferenced): array
    {
        $disk = Storage::disk('public');
        $map = [];

        foreach (GalleryItem::query()->whereNotNull('path')->pluck('path') as $path) {
            $map[$path]['gallery'] = true;
        }

        foreach (Activity::query()->whereNotNull('photo_path')->pluck('photo_path') as $path) {
            $map[$path]['activity'] = true;
        }

        foreach (Member::query()->whereNotNull('photo_path')->pluck('photo_path') as $path) {
            $map[$path]['member'] = true;
        }

        $result = [];

        foreach ($map as $path => $references) {
            if (! $this->isCandidate($disk->exists($path), $disk->size($path), $minBytes, strtolower(pathinfo($path, PATHINFO_EXTENSION)))) {
                continue;
            }

            $result[$path] = array_keys($references);
        }

        if (! $includeUnreferenced) {
            return $result;
        }

        foreach (['gallery', 'activities', 'members'] as $directory) {
            foreach ($disk->files($directory) as $path) {
                if (isset($map[$path]) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'webp') {
                    continue;
                }

                if ($disk->size($path) > $minBytes) {
                    $result[$path] = [];
                }
            }
        }

        return $result;
    }

    private function isCandidate(bool $exists, int $size, int $minBytes, string $extension): bool
    {
        return $exists && $size > $minBytes && $extension !== 'webp';
    }

    private function webpPath(string $path): string
    {
        return preg_replace('/\.[^.\/]+$/', '', $path).'.webp';
    }

    private function pointData(string $oldPath, string $newPath): void
    {
        GalleryItem::query()->where('path', $oldPath)->update(['path' => $newPath]);
        Activity::query()->where('photo_path', $oldPath)->update(['photo_path' => $newPath]);
        Member::query()->where('photo_path', $oldPath)->update(['photo_path' => $newPath]);
    }

    private function stillReferenced(string $path): bool
    {
        return GalleryItem::query()->where('path', $path)->exists()
            || Activity::query()->where('photo_path', $path)->exists()
            || Member::query()->where('photo_path', $path)->exists();
    }

    private function kilobytes(int $bytes): string
    {
        return number_format($bytes / 1024, 1, ',', '.');
    }
}
