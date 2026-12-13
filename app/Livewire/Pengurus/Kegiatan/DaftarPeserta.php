<?php

namespace App\Livewire\Pengurus\Kegiatan;

use App\Models\Kegiatan;
use App\Models\User;

trait DaftarPeserta
{
    public bool $tampilkanPeserta = false;

    public ?int $pesertaKegiatanId = null;

    public function lihatPeserta(int $id): void
    {
        $user = $this->penggunaAktif();

        abort_unless($this->bolehKelola($user), 403);

        // Pastikan kegiatan milik UKM pengurus.
        $kegiatan = Kegiatan::query()
            ->where('ukm_id', $user->ukm_id)
            ->findOrFail($id);

        $this->pesertaKegiatanId = $kegiatan->id;
        $this->tampilkanPeserta = true;
    }

    public function tutupPeserta(): void
    {
        $this->tampilkanPeserta = false;
        $this->pesertaKegiatanId = null;
    }

    public function updatedTampilkanPeserta(bool $value): void
    {
        if (! $value) {
            $this->pesertaKegiatanId = null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function ambilDataPeserta(User $user): array
    {
        $kegiatanPeserta = null;
        $daftarPeserta = collect();
        $jumlahTerdaftar = 0;

        if (
            $this->pesertaKegiatanId !== null
            && $this->bolehKelola($user)
        ) {

            $kegiatanPeserta = Kegiatan::query()
                ->where('ukm_id', $user->ukm_id)
                ->find($this->pesertaKegiatanId);

            if ($kegiatanPeserta !== null) {

                // Mengambil seluruh riwayat registrasi.
                $daftarPeserta = $kegiatanPeserta
                    ->registrasiKegiatan()
                    ->with(['tiketKegiatan', 'presensi'])
                    ->orderByDesc('terdaftar_pada')
                    ->get();

                // Menghitung peserta yang masih aktif.
                $jumlahTerdaftar = $daftarPeserta
                    ->where('status', 'terdaftar')
                    ->count();
            }
        }

        return [
            'kegiatanPeserta' => $kegiatanPeserta,
            'daftarPeserta' => $daftarPeserta,
            'jumlahTerdaftar' => $jumlahTerdaftar,
        ];
    }
}
