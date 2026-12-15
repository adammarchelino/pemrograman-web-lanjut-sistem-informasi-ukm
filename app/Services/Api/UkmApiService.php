<?php

namespace App\Services\Api;

/**
 * Operasi data UKM melalui REST API.
 *
 * Kontrak yang dipakai (lihat docs/INTEGRASI_API.md):
 *   GET    /api/ukm
 *   GET    /api/ukm/{id}
 *   GET    /api/ukm/{id}/divisi
 *   GET    /api/ukm/{id}/kegiatan
 *   POST   /api/ukm
 *   PUT    /api/ukm/{id}
 *   DELETE /api/ukm/{id}
 */
class UkmApiService
{
    private const JALUR = '/api/ukm';

    public function __construct(private readonly AuthApiService $auth) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function daftar(): array
    {
        $payload = $this->auth->client()->get(self::JALUR);

        return $this->kumpulan($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(int $id): array
    {
        $payload = $this->auth->client()->get(self::JALUR.'/'.$id);

        return $this->rapikan($this->satu($payload));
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

    public function hapus(int $id): void
    {
        $this->auth->client()->delete(self::JALUR.'/'.$id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function divisi(int $id): array
    {
        $payload = $this->auth->client()->get(self::JALUR.'/'.$id.'/divisi');

        $hasil = [];

        foreach ($this->kumpulan($payload) as $baris) {
            $hasil[] = [
                'id' => (int) ($baris['id'] ?? 0),
                'nama' => (string) ($baris['nama'] ?? ''),
            ];
        }

        return $hasil;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function kegiatan(int $id): array
    {
        $payload = $this->auth->client()->get(self::JALUR.'/'.$id.'/kegiatan');

        $hasil = [];

        foreach ($this->kumpulan($payload) as $baris) {
            $hasil[] = [
                'id' => (int) ($baris['id'] ?? 0),
                'nama' => (string) ($baris['nama'] ?? ''),
                'lokasi' => $this->teksAtauNull($baris['lokasi'] ?? null),
                'mulai_pada' => $this->teksAtauNull($baris['mulai_pada'] ?? null),
                'kapasitas' => (int) ($baris['kapasitas'] ?? 0),
            ];
        }

        return $hasil;
    }

    /**
     * Ambil daftar dari pembungkus {success, message, data}.
     *
     * @return array<int, array<string, mixed>>
     */
    private function kumpulan(array $payload): array
    {
        $data = $payload['data'] ?? $payload;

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
            'deskripsi' => $this->teksAtauNull($baris['deskripsi'] ?? null),
            'visi' => $this->teksAtauNull($baris['visi'] ?? null),
            'misi' => $this->teksAtauNull($baris['misi'] ?? null),
            'sk_nomor' => $this->teksAtauNull($baris['sk_nomor'] ?? null),
            'sk_tanggal' => $this->teksAtauNull($baris['sk_tanggal'] ?? null),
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
