<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AiClient
{
    private string $baseUrl;

    public function __construct(string $baseUrl, private string $apiKey)
    {
        $this->baseUrl = self::normalizeBaseUrl($baseUrl);
    }

    public static function normalizeBaseUrl(string $baseUrl): string
    {
        $url = rtrim(trim($baseUrl), '/');
        foreach (['/chat/completions', '/models'] as $suffix) {
            if (str_ends_with($url, $suffix)) {
                $url = substr($url, 0, -strlen($suffix));
            }
        }

        return rtrim($url, '/');
    }

    /** @return array<int, string> */
    public function models(): array
    {
        $response = $this->send(fn (PendingRequest $http) => $http
            ->timeout((int) config('ai.models_timeout', 15))
            ->get($this->baseUrl.'/models'));

        $ids = collect($this->decode($response)['data'] ?? [])
            ->map(fn ($item) => is_array($item) ? ($item['id'] ?? null) : null)
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->sort()
            ->take(300)
            ->values()
            ->all();

        if ($ids === []) {
            throw new AiException('Provider tidak mengembalikan daftar model. Periksa base URL dan API key, atau isi nama model manual.');
        }

        return $ids;
    }

    /** @param array<int, array{role: string, content: string}> $messages */
    public function chat(array $messages, string $model, float $temperature): string
    {
        $body = ['model' => $model, 'messages' => $messages, 'temperature' => $temperature];
        if (config('ai.max_tokens') !== null) {
            $body['max_tokens'] = (int) config('ai.max_tokens');
        }

        $response = $this->send(fn (PendingRequest $http) => $http
            ->timeout((int) config('ai.chat_timeout', 60))
            ->post($this->baseUrl.'/chat/completions', $body));

        $content = data_get($this->decode($response), 'choices.0.message.content');
        if (! is_string($content) || trim($content) === '') {
            throw new AiException('Provider mengirim balasan kosong atau formatnya tidak dikenali.');
        }

        return trim($content);
    }

    private function send(callable $callback): Response
    {
        try {
            $http = Http::acceptJson()->asJson()->withToken($this->apiKey);
            $caBundle = self::caBundlePath();
            if ($caBundle !== null) {
                $http = $http->withOptions(['verify' => $caBundle]);
            }

            return $callback($http);
        } catch (ConnectionException $exception) {
            throw new AiException($this->connectionErrorMessage($exception->getMessage()));
        }
    }

    /**
     * php.ini bisa menunjuk berkas CA yang hilang (mis. instalasi Laragon tanpa cacert.pem),
     * jadi pakai hanya path yang benar-benar ada; AI_CA_BUNDLE menang atas nilai php.ini.
     */
    public static function caBundlePath(): ?string
    {
        $candidates = [
            config('ai.ca_bundle'),
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function connectionErrorMessage(string $detail): string
    {
        $host = parse_url($this->baseUrl, PHP_URL_HOST) ?: $this->baseUrl;
        $lower = strtolower($detail);

        if (str_contains($lower, 'trust anchor') || str_contains($lower, 'ca bundle') || str_contains($lower, 'curl error 77')) {
            return 'Verifikasi SSL gagal: berkas CA bundle di php.ini (curl.cainfo) tidak ditemukan atau tidak valid. Unduh https://curl.se/ca/cacert.pem lalu perbaiki curl.cainfo, atau isi AI_CA_BUNDLE di .env dengan path berkas tersebut.';
        }

        if (str_contains($lower, 'could not resolve host') || str_contains($lower, 'name or service not known')) {
            return "Host \"{$host}\" tidak ditemukan (DNS gagal). Periksa ejaan base URL, contoh yang benar: https://api.openai.com/v1.";
        }

        if (str_contains($lower, 'timed out')) {
            return "Koneksi ke {$host} melebihi batas waktu. Periksa koneksi internet atau naikkan AI_CHAT_TIMEOUT / AI_MODELS_TIMEOUT.";
        }

        if (str_contains($lower, 'ssl') || str_contains($lower, 'certificate')) {
            return "Sertifikat SSL {$host} tidak bisa diverifikasi. Periksa CA bundle (curl.cainfo) pada php.ini.";
        }

        return "Tidak bisa terhubung ke layanan AI ({$host}). Periksa base URL atau koneksi internet.";
    }

    /** @return array<string, mixed> */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            throw new AiException($this->errorMessage($response->status()), $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new AiException('Respons provider tidak valid (bukan JSON). Periksa base URL.');
        }

        return $payload;
    }

    private function errorMessage(int $status): string
    {
        return match (true) {
            $status === 401, $status === 403 => 'API key ditolak provider (HTTP '.$status.'). Periksa kembali API key.',
            $status === 404 => 'Endpoint AI tidak ditemukan (HTTP 404). Periksa base URL, biasanya diakhiri /v1.',
            $status === 429 => 'Kuota atau rate limit provider habis (HTTP 429). Coba lagi beberapa saat.',
            $status >= 500 => 'Layanan provider sedang bermasalah (HTTP '.$status.'). Coba lagi nanti.',
            default => 'Permintaan ke provider gagal (HTTP '.$status.'). Periksa pengaturan AI.',
        };
    }
}
