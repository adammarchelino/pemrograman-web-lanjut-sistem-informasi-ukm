<?php

namespace App\Actions\Kegiatan;

use App\Models\Kegiatan;
use App\Models\RegistrasiKegiatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DaftarKegiatan
{
    public function execute(int $id, User $user): void
    {
        // Memastikan pengguna merupakan mahasiswa aktif.
        abort_unless(
            $user->isActive()
                && $user->isMahasiswaMurni(),
            403
        );

        DB::transaction(function () use ($id, $user) {

            // Kunci kegiatan selama proses pendaftaran.
            $kegiatan = Kegiatan::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Kegiatan harus sudah dipublikasikan.
            if ($kegiatan->status !== 'dipublikasikan') {
                throw ValidationException::withMessages([
                    'pendaftaran' =>
                        'Kegiatan belum dipublikasikan.',
                ]);
            }

            // Pastikan jadwal pendaftaran tersedia.
            if (
                $kegiatan->pendaftaran_dibuka_pada === null
                || $kegiatan->pendaftaran_ditutup_pada === null
            ) {
                throw ValidationException::withMessages([
                    'pendaftaran' =>
                        'Jadwal pendaftaran belum tersedia.',
                ]);
            }

            $sekarang = now();

            // Periksa waktu pembukaan pendaftaran.
            if (
                $sekarang->lt(
                    $kegiatan->pendaftaran_dibuka_pada
                )
            ) {
                throw ValidationException::withMessages([
                    'pendaftaran' =>
                        'Pendaftaran belum dibuka.',
                ]);
            }

            // Periksa waktu penutupan pendaftaran.
            if (
                $sekarang->gt(
                    $kegiatan->pendaftaran_ditutup_pada
                )
                || $sekarang->gte($kegiatan->mulai_pada)
            ) {
                throw ValidationException::withMessages([
                    'pendaftaran' =>
                        'Pendaftaran sudah ditutup.',
                ]);
            }

            // Cegah pendaftaran ganda.
            $sudahTerdaftar = RegistrasiKegiatan::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('user_id', $user->id)
                ->where('status', 'terdaftar')
                ->exists();

            if ($sudahTerdaftar) {
                throw ValidationException::withMessages([
                    'pendaftaran' =>
                        'Kamu sudah terdaftar pada kegiatan ini.',
                ]);
            }

            // Hitung jumlah peserta aktif.
            $jumlahPeserta = RegistrasiKegiatan::query()
                ->where('kegiatan_id', $kegiatan->id)
                ->where('status', 'terdaftar')
                ->count();

            // Pastikan kuota masih tersedia.
            if ($jumlahPeserta >= $kegiatan->kapasitas) {
                throw ValidationException::withMessages([
                    'pendaftaran' =>
                        'Kuota kegiatan sudah penuh.',
                ]);
            }

            // Simpan data registrasi mahasiswa.
            RegistrasiKegiatan::create([
                'kegiatan_id' => $kegiatan->id,
                'user_id' => $user->id,
                'jenis_peserta' => 'mahasiswa_poliwangi',
                'nama_peserta' => $user->name,
                'email_peserta' => $user->email,
                'nomor_kontak' => null,
                'nim' => $user->nim,
                'status' => 'terdaftar',
                'terdaftar_pada' => now(),
            ]);

        }, 3);
    }
}
