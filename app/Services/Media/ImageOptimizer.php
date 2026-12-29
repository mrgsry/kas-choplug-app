<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Konversi gambar upload ke WebP berukuran wajar memakai GD bawaan PHP
 * (tanpa dependency tambahan). Bila GD/WebP tidak tersedia atau file tidak
 * bisa didekode, pemanggil tetap mendapat file asli (fallback store()).
 */
class ImageOptimizer
{
    public const MAX_WIDTH_GALLERY = 1400;

    public const MAX_WIDTH_MEMBER = 480;

    public const MAX_WIDTH_AVATAR = 320;

    public const QUALITY = 78;

    public function store(UploadedFile $file, string $directory, int $maxWidth = self::MAX_WIDTH_GALLERY, int $quality = self::QUALITY): string
    {
        $directory = trim($directory, '/');
        $source = $file->getRealPath();
        $binary = $source ? $this->render($source, $maxWidth, $quality) : null;

        if ($binary !== null) {
            $path = $directory.'/'.Str::random(40).'.webp';

            if (Storage::disk('public')->put($path, $binary) !== false) {
                return $path;
            }

            Log::warning('Gagal menyimpan foto WebP hasil optimasi, memakai file asli.', ['directory' => $directory]);
        }

        $path = $file->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan foto.');
        }

        return $path;
    }

    public function renderStoredFile(string $path, int $maxWidth, int $quality = self::QUALITY): ?string
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'webp') {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        return $this->render($disk->path($path), $maxWidth, $quality);
    }

    public function writeWebp(string $sourcePath, string $targetPath, int $maxWidth, int $quality = self::QUALITY): bool
    {
        $binary = is_file($sourcePath) ? $this->render($sourcePath, $maxWidth, $quality) : null;

        if ($binary === null) {
            return false;
        }

        $directory = dirname($targetPath);

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return false;
        }

        return file_put_contents($targetPath, $binary) !== false;
    }

    private function render(string $sourcePath, int $maxWidth, int $quality): ?string
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $info = @getimagesize($sourcePath);

        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            return null;
        }

        $contents = @file_get_contents($sourcePath);
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if ($image === false) {
            return null;
        }

        $image = $this->applyOrientation($image, $sourcePath, $info[2]);

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > $maxWidth) {
            $targetWidth = $maxWidth;
            $targetHeight = max(1, (int) round($height * $maxWidth / $width));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);

            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

            imagedestroy($image);
            $image = $resized;
        }

        ob_start();
        $encoded = imagewebp($image, null, max(1, min(100, $quality)));
        $binary = ob_get_clean();
        imagedestroy($image);

        return $encoded && is_string($binary) && $binary !== '' ? $binary : null;
    }

    /**
     * Foto ponsel sering menyimpan rotasi di EXIF. Tanpa koreksi ini gambar
     * hasil WebP akan tampil miring karena metadata EXIF ikut terbuang.
     */
    private function applyOrientation(\GdImage $image, string $sourcePath, int $type): \GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($sourcePath, 'IFD0');
        $orientation = (int) ($exif['Orientation'] ?? 1);

        if (! in_array($orientation, [2, 3, 4, 6, 8], true)) {
            return $image;
        }

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if ($rotated === false) {
            return $image;
        }

        if ($orientation === 2) {
            imageflip($rotated, IMG_FLIP_HORIZONTAL);
        } elseif ($orientation === 4) {
            imageflip($rotated, IMG_FLIP_VERTICAL);
        }

        if ($rotated !== $image) {
            imagedestroy($image);
        }

        return $rotated;
    }
}
