<?php

namespace App\Services\Api;

use Illuminate\Support\Facades\Cache;

/**
 * Mengurus token JWT dari REST API untuk klien web.
 *
 * Web memakai akun layanan (service account) yang diatur di .env karena
 * password pengguna Laravel disimpan sebagai hash dan tidak bisa dikirim
 * ulang ke API.
 */
class AuthApiService
{
    public function __construct(private readonly ApiClient $client) {}

    /**
     * Client siap pakai: sudah membawa token dan bisa memperbarui token sendiri.
     */
    public function client(): ApiClient
    {
        return $this->client
            ->withToken($this->token())
            ->withRefresher(fn (): ?string => $this->masuk(true));
    }

    public function token(): ?string
    {
        $tersimpan = Cache::get($this->kunciCache());

        if (is_string($tersimpan) && $tersimpan !== '') {
            return $tersimpan;
        }

        return $this->masuk();
    }

    public function lupakanToken(): void
    {
        Cache::forget($this->kunciCache());
    }

    private function masuk(bool $paksa = false): ?string
    {
        if ($paksa) {
            $this->lupakanToken();
        }

        $email = (string) config('services.sip_ukm_api.email', '');
        $password = (string) config('services.sip_ukm_api.password', '');

        if ($email === '' || $password === '') {
            throw new ApiException(
                'Kredensial API belum diatur. Isi SIP_UKM_API_EMAIL dan SIP_UKM_API_PASSWORD di berkas .env.',
            );
        }

        $payload = $this->client->post('/api/auth/login', [
            'email' => $email,
            'password' => $password,
        ]);

        $token = $this->ambilToken($payload);

        if ($token === null) {
            throw new ApiException('Respons login API tidak memuat token.');
        }

        Cache::put(
            $this->kunciCache(),
            $token,
            (int) config('services.sip_ukm_api.token_ttl', 3000),
        );

        return $token;
    }

    /**
     * Menerima bentuk {"data": {"token": ...}}, {"token": ...}, atau {"access_token": ...}.
     */
    private function ambilToken(array $payload): ?string
    {
        $kandidat = [
            $payload['token'] ?? null,
            $payload['access_token'] ?? null,
            $payload['data']['token'] ?? null,
            $payload['data']['access_token'] ?? null,
        ];

        foreach ($kandidat as $nilai) {
            if (is_string($nilai) && $nilai !== '') {
                return $nilai;
            }
        }

        return null;
    }

    private function kunciCache(): string
    {
        return 'integrasi-api:token:'.(auth()->id() ?? 'tamu');
    }
}
