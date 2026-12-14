<?php

namespace App\Services\Api;

use RuntimeException;

/**
 * Galat komunikasi dengan REST API SIP-UKM.
 *
 * Status 0 berarti permintaan tidak pernah sampai ke API (alamat kosong,
 * kredensial kosong, atau koneksi gagal).
 */
class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly array $payload = [],
    ) {
        parent::__construct($message);
    }

    /**
     * Pesan singkat berbahasa Indonesia untuk ditampilkan di layar.
     */
    public function pesanUntukPengguna(): string
    {
        return match (true) {
            $this->status === 0 => $this->getMessage(),
            $this->status === 401 => 'Token API ditolak. Periksa kredensial klien web di berkas .env.',
            $this->status === 403 => 'Akun web ini tidak punya hak akses pada API untuk aksi tersebut.',
            $this->status === 404 => 'Data tidak ditemukan pada API.',
            $this->status === 422 => $this->pesanValidasi(),
            $this->status >= 500 => 'Server API sedang bermasalah. Coba lagi beberapa saat.',
            default => 'Permintaan ke API gagal (HTTP '.$this->status.').',
        };
    }

    private function pesanValidasi(): string
    {
        $errors = $this->payload['errors'] ?? null;

        if (is_array($errors) && $errors !== []) {
            $pesan = [];

            foreach ($errors as $daftarPesan) {
                foreach ((array) $daftarPesan as $satuPesan) {
                    $pesan[] = (string) $satuPesan;
                }
            }

            if ($pesan !== []) {
                return 'Data ditolak API: '.implode(' ', array_slice($pesan, 0, 3));
            }
        }

        return 'Data ditolak API karena tidak lolos validasi.';
    }
}
