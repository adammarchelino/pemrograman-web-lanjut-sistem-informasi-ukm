<?php

namespace App\Services\Api;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Pembungkus tipis untuk HTTP client Laravel yang menuju REST API SIP-UKM.
 *
 * Semua respons diubah menjadi array. Semua kegagalan diubah menjadi
 * ApiException, sehingga komponen web tidak perlu memeriksa kode status.
 */
class ApiClient
{
    private ?string $token = null;

    /** @var (Closure(): ?string)|null */
    private ?Closure $refresher = null;

    public function __construct(
        private readonly ?string $baseUrl,
        private readonly int $timeout = 10,
    ) {}

    public static function fromConfig(): self
    {
        $config = config('services.sip_ukm_api', []);
        $baseUrl = is_array($config) ? ($config['base_url'] ?? null) : null;

        return new self(
            baseUrl: is_string($baseUrl) && $baseUrl !== '' ? rtrim($baseUrl, '/') : null,
            timeout: is_array($config) ? (int) ($config['timeout'] ?? 10) : 10,
        );
    }

    public function withToken(?string $token): self
    {
        $this->token = $token;

        return $this;
    }

    /**
     * Dipanggil sekali ketika API membalas 401, untuk mengambil token baru.
     *
     * @param  (Closure(): ?string)|null  $refresher
     */
    public function withRefresher(?Closure $refresher): self
    {
        $this->refresher = $refresher;

        return $this;
    }

    public function get(string $path, array $query = []): array
    {
        return $this->kirim('GET', $path, $query);
    }

    public function post(string $path, array $data = []): array
    {
        return $this->kirim('POST', $path, $data);
    }

    public function put(string $path, array $data = []): array
    {
        return $this->kirim('PUT', $path, $data);
    }

    public function delete(string $path): array
    {
        return $this->kirim('DELETE', $path);
    }

    private function kirim(string $method, string $path, array $payload = [], bool $sudahDiulang = false): array
    {
        if ($this->baseUrl === null) {
            throw new ApiException('Alamat API belum diatur. Isi SIP_UKM_API_URL di berkas .env.');
        }

        try {
            $permintaan = Http::baseUrl($this->baseUrl)
                ->acceptJson()
                ->asJson()
                ->timeout($this->timeout);

            if ($this->token !== null) {
                $permintaan = $permintaan->withToken($this->token);
            }

            $response = match ($method) {
                'GET' => $permintaan->get($path, $payload),
                'POST' => $permintaan->post($path, $payload),
                'PUT' => $permintaan->put($path, $payload),
                'DELETE' => $permintaan->delete($path, $payload),
                default => throw new ApiException('Method HTTP tidak didukung: '.$method),
            };
        } catch (ConnectionException $e) {
            throw new ApiException(
                'Tidak dapat terhubung ke API di '.$this->baseUrl.'. Pastikan backend berjalan.',
                0,
            );
        }

        if ($response->status() === 401 && ! $sudahDiulang && $this->refresher !== null) {
            $tokenBaru = ($this->refresher)();

            if (is_string($tokenBaru) && $tokenBaru !== '') {
                $this->token = $tokenBaru;

                return $this->kirim($method, $path, $payload, true);
            }
        }

        if (! $response->successful()) {
            throw $this->galatDari($response);
        }

        return $this->uraikan($response);
    }

    private function galatDari(Response $response): ApiException
    {
        $badan = $response->json();
        $payload = is_array($badan) ? $badan : [];
        $pesan = $payload['message'] ?? $payload['error'] ?? null;

        return new ApiException(
            is_string($pesan) && $pesan !== ''
                ? $pesan
                : 'Permintaan ke API gagal (HTTP '.$response->status().').',
            $response->status(),
            $payload,
        );
    }

    private function uraikan(Response $response): array
    {
        if ($response->body() === '') {
            return [];
        }

        $badan = $response->json();

        if (! is_array($badan)) {
            throw new ApiException('Respons API bukan JSON yang valid.', $response->status());
        }

        return $badan;
    }
}
