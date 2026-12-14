<?php

namespace App\Services\Api;

/**
 * Operasi data UKM melalui REST API.
 *
 * Kontrak yang dipakai (lihat docs/INTEGRASI_API.md):
 *   GET  /api/ukm
 *   GET  /api/ukm/{id}
 *   POST /api/ukm
 *   PUT  /api/ukm/{id}
 */
class UkmApiService
{
    private const JALUR = '/api/ukm';

    /** Kolom yang dipakai halaman web. */
    private const KOLOM = [
        'id',
        'nama',
        'deskripsi',
        'email_kontak',
        'nomor_kontak',
        'status',
        'status_pendaftaran_anggota',
    ];

    public function __construct(private readonly AuthApiService $auth) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftar(): array
    {
        $payload = $this->auth->client()->get(self::JALUR);

        $data = $payload['data'] ?? $payload;

        // Dukung bentuk paginator Laravel: {"data": {"data": [...]}}.
        if (is_array($data) && isset($data['data']) && is_array($data['data'])) {
            $data = $data['data'];
        }

        if (! is_array($data)) {
            return [];
        }

        $hasil = [];

        foreach ($data as $baris) {
            if (is_array($baris)) {
                $hasil[] = $this->rapikan($baris);
            }
        }

        return $hasil;
    }

    /**
     * @return array<string, mixed>
     */
    public function simpan(array $data): array
    {
        $payload = $this->auth->client()->post(self::JALUR, $data);

        return $this->rapikan($this->satu($payload));
    }

    /**
     * @return array<string, mixed>
     */
    public function perbarui(int $id, array $data): array
    {
        $payload = $this->auth->client()->put(self::JALUR.'/'.$id, $data);

        return $this->rapikan($this->satu($payload));
    }

    /**
     * @return array<string, mixed>
     */
    private function satu(array $payload): array
    {
        $data = $payload['data'] ?? $payload;

        return is_array($data) ? $data : [];
    }

    /**
     * Samakan bentuk data dari API agar view tidak bergantung pada detail backend.
     *
     * @return array<string, mixed>
     */
    private function rapikan(array $baris): array
    {
        return [
            'id' => (int) ($baris['id'] ?? 0),
            'nama' => (string) ($baris['nama'] ?? ''),
            'deskripsi' => (string) ($baris['deskripsi'] ?? ''),
            'email_kontak' => $this->teksAtauNull($baris['email_kontak'] ?? null),
            'nomor_kontak' => $this->teksAtauNull($baris['nomor_kontak'] ?? null),
            'status' => (string) ($baris['status'] ?? ''),
            'status_pendaftaran_anggota' => (string) ($baris['status_pendaftaran_anggota'] ?? ''),
        ];
    }

    private function teksAtauNull(mixed $nilai): ?string
    {
        if (! is_string($nilai)) {
            return null;
        }

        $teks = trim($nilai);

        return $teks === '' ? null : $teks;
    }
}
