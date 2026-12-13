<?php

namespace App\Livewire\Pengurus\Kegiatan;

use App\Models\Kegiatan;
use App\Models\User;

trait DetailKegiatan
{
    public bool $tampilkanDetail = false;

    public ?int $detailKegiatanId = null;

    public function lihatDetail(int $id): void
    {
        $user = $this->penggunaAktif();

        $kegiatan = Kegiatan::query()
            ->where('ukm_id', $user->ukm_id)
            ->findOrFail($id);

        $this->detailKegiatanId = $kegiatan->id;
        $this->tampilkanDetail = true;
    }

    public function tutupDetail(): void
    {
        $this->detailKegiatanId = null;
        $this->tampilkanDetail = false;
    }

    public function updatedTampilkanDetail(bool $value): void
    {
        if (! $value) {
            $this->detailKegiatanId = null;
        }
    }

    protected function ambilDetailKegiatan(
        User $user
    ): ?Kegiatan {

        if ($this->detailKegiatanId === null) {
            return null;
        }

        return Kegiatan::query()
            ->with('ukm')
            ->where('ukm_id', $user->ukm_id)
            ->find($this->detailKegiatanId);
    }
}
