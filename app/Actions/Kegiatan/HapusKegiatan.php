<?php

namespace App\Actions\Kegiatan;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class HapusKegiatan
{
    public function execute(int $id, User $user): bool
    {
        // Memastikan pengguna memiliki hak akses.
        abort_unless(
            $user->isActive()
                && $user->isPengurusUkm()
                && $user->ukm_id !== null,
            403
        );

        return DB::transaction(function () use ($id, $user) {

            // Cari kegiatan milik UKM pengurus.
            $kegiatan = Kegiatan::query()
                ->where('ukm_id', $user->ukm_id)
                ->lockForUpdate()
                ->findOrFail($id);

            // Periksa seluruh riwayat registrasi.
            if ($kegiatan->registrasiKegiatan()->exists()) {
                return false;
            }

            // Hapus kegiatan jika tidak memiliki registrasi.
            $kegiatan->delete();

            return true;

        }, 3);
    }
}
