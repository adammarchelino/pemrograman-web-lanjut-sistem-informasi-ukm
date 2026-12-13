<?php

namespace App\Livewire\Mahasiswa\Kegiatan;

use App\Actions\Kegiatan\DaftarKegiatan;
use App\Actions\Kegiatan\BatalkanRegistrasi;

trait PendaftaranKegiatan
{
    public function daftarKegiatan(int $id): void
    {
        $user = $this->penggunaAktif();

        abort_unless($this->bolehDaftar($user), 403);

        app(DaftarKegiatan::class)
            ->execute($id, $user);

        $this->resetValidation();

        session()->flash(
            'success',
            'Pendaftaran kegiatan berhasil! Tiket diterbitkan oleh pengurus UKM.'
        );
    }

    public function batalkanRegistrasi(
        int $registrasiId
    ): void {

        $user = $this->penggunaAktif();

        abort_unless($this->bolehDaftar($user), 403);

        $pesanError = app(BatalkanRegistrasi::class)
            ->execute($registrasiId, $user);

        if ($pesanError !== null) {
            $this->addError(
                'pembatalan',
                $pesanError
            );

            return;
        }

        session()->flash(
            'success',
            'Registrasi berhasil dibatalkan.'
        );
    }
}
