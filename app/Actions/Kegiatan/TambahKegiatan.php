<?php

namespace App\Actions\Kegiatan;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TambahKegiatan
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): Kegiatan
    {
        // Memastikan pengguna memiliki hak akses.
        abort_unless(
            $user->isActive()
                && $user->isPengurusUkm()
                && $user->ukm_id !== null,
            403
        );

        // UKM ditentukan berdasarkan akun pengurus.
        $data['ukm_id'] = $user->ukm_id;

        // Simpan kegiatan ke database.
        return DB::transaction(function () use ($data) {
            return Kegiatan::create($data);
        }, 3);
    }
}
