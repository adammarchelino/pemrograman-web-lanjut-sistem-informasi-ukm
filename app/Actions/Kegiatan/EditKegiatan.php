<?php

namespace App\Actions\Kegiatan;

use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditKegiatan
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        int $id,
        User $user,
        array $data
    ): Kegiatan {

        // Memastikan pengguna memiliki hak akses.
        abort_unless(
            $user->isActive()
                && $user->isPengurusUkm()
                && $user->ukm_id !== null,
            403
        );

        // UKM ditentukan dari akun pengurus.
        $data['ukm_id'] = $user->ukm_id;

        return DB::transaction(function () use ($id, $user, $data) {

            // Cari dan kunci kegiatan milik UKM pengurus.
            $kegiatan = Kegiatan::query()
                ->where('ukm_id', $user->ukm_id)
                ->lockForUpdate()
                ->findOrFail($id);

            // Hitung jumlah peserta aktif.
            $jumlahPeserta = $kegiatan
                ->registrasiKegiatan()
                ->where('status', 'terdaftar')
                ->count();

            // Kapasitas tidak boleh kurang dari peserta aktif.
            if ((int) $data['kapasitas'] < $jumlahPeserta) {
                throw ValidationException::withMessages([
                    'kapasitas' => "Kapasitas tidak boleh kurang dari {$jumlahPeserta} peserta yang sudah terdaftar.",
                ]);
            }

            // Perbarui data kegiatan.
            $kegiatan->update($data);

            return $kegiatan;

        }, 3);
    }
}
