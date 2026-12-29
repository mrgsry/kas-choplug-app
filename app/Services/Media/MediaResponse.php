<?php

namespace App\Services\Media;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Respons file dari disk "public" dengan header cache jangka panjang.
 * Tanpa header eksplisit Symfony mengirim "Cache-Control: no-cache, private"
 * sehingga setiap kunjungan mengunduh ulang gambar ber-nama acak.
 */
class MediaResponse
{
    public const MAX_AGE_MONTH = 2592000;

    public const MAX_AGE_DAY = 86400;

    public function __construct(private Request $request) {}

    public function cached(string $path, int $maxAge = self::MAX_AGE_MONTH, ?string $name = null): Response|StreamedResponse
    {
        $disk = Storage::disk('public');
        $modifiedAt = $disk->lastModified($path);
        $etag = '"'.sha1($path.'|'.$disk->size($path).'|'.$modifiedAt).'"';
        $cacheControl = 'public, max-age='.$maxAge.', stale-while-revalidate=86400';

        if ($this->isFresh($etag, $modifiedAt)) {
            return new Response('', 304, ['Cache-Control' => $cacheControl, 'ETag' => $etag]);
        }

        return $disk->response($path, $name, [
            'Cache-Control' => $cacheControl,
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $modifiedAt).' GMT',
        ]);
    }

    private function isFresh(string $etag, int $modifiedAt): bool
    {
        $ifNoneMatch = $this->request->headers->get('If-None-Match');

        if (filled($ifNoneMatch)) {
            $candidates = array_map('trim', explode(',', (string) $ifNoneMatch));

            return in_array('*', $candidates, true) || in_array($etag, $candidates, true);
        }

        $ifModifiedSince = $this->request->headers->get('If-Modified-Since');

        if (filled($ifModifiedSince)) {
            $since = strtotime((string) $ifModifiedSince);

            return $since !== false && $modifiedAt <= $since;
        }

        return false;
    }
}
