<?php

namespace App\Actions\Kegiatan;

use App\Models\Kegiatan;
use App\Models\RegistrasiKegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BatalkanRegistrasi
{
    public function execute(
        int $registrasiId,
        User $user
    ): ?string {

        // Pastikan akun masih aktif.
        abort_unless($user->isActive(), 403);

        return DB::transaction(function () use ($registrasiId, $user) {

            // Ambil data registrasi awal.
            $registrasiAwal = RegistrasiKegiatan::query()
                ->findOrFail($registrasiId);

            // Kunci kegiatan terlebih dahulu.
            $kegiatan = Kegiatan::query()
                ->lockForUpdate()
                ->findOrFail($registrasiAwal->kegiatan_id);

            // Kunci data registrasi.
            $registrasi = RegistrasiKegiatan::query()
                ->lockForUpdate()
                ->findOrFail($registrasiId);

            // Pastikan registrasi masih milik kegiatan tersebut.
            abort_unless(
                (int) $registrasi->kegiatan_id === (int) $kegiatan->id,
                409
            );

            // Mahasiswa hanya boleh membatalkan miliknya sendiri.
            $pemilik = $user->isMahasiswaMurni()
                && (int) $registrasi->user_id === (int) $user->id;

            // Pengurus hanya boleh mengelola peserta UKM sendiri.
            $pengurus = $user->isPengurusUkm()
                && $user->ukm_id !== null
                && (int) $user->ukm_id === (int) $kegiatan->ukm_id;

            // Periksa hak akses.
            abort_unless($pemilik || $pengurus, 403);

            // Periksa status registrasi.
            if ($registrasi->status !== 'terdaftar') {
                return 'Registrasi ini sudah dibatalkan.';
            }

            // Cegah pembatalan jika sudah memiliki tiket atau presensi.
            if (
                $registrasi->tiketKegiatan()->exists()
                || $registrasi->presensi()->exists()
            ) {
                return 'Registrasi tidak bisa dibatalkan karena sudah memiliki tiket atau presensi.';
            }

            // Ubah status registrasi.
            $registrasi->update([
                'status' => 'dibatalkan',
            ]);

            return null;

        }, 3);
    }
}
