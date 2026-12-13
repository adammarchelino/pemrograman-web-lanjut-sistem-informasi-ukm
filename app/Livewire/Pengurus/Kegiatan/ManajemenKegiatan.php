<?php

namespace App\Livewire\Pengurus\Kegiatan;

use App\Actions\Kegiatan\TambahKegiatan;
use App\Actions\Kegiatan\EditKegiatan;
use App\Actions\Kegiatan\HapusKegiatan;
use App\Actions\Kegiatan\BatalkanRegistrasi;
use App\Models\Kegiatan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Manajemen Kegiatan · SIP-UKM')]
class ManajemenKegiatan extends Component
{
    use DetailKegiatan;
    use DaftarPeserta;

    public FormKegiatan $form;

    public bool $tampilkanForm = false;

    public ?int $editKegiatanId = null;

    // Pemeriksaan hak akses pengurus.
    private function penggunaAktif(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User
                && $user->isActive()
                && $this->bolehKelola($user),
            403
        );

        return $user;
    }

    private function bolehKelola(User $user): bool
    {
        return $user->isPengurusUkm()
            && $user->ukm_id !== null;
    }

    public function mount(): void
    {
        $this->penggunaAktif();
    }

    // Pengelolaan formulir kegiatan.
    public function bukaForm(): void
    {
        $this->penggunaAktif();

        $this->tutupForm();
        $this->tutupDetail();

        $this->tampilkanForm = true;
    }

    public function tutupForm(): void
    {
        $this->form->reset();
        $this->resetValidation();

        $this->editKegiatanId = null;
        $this->tampilkanForm = false;
    }

    public function updatedTampilkanForm(bool $value): void
    {
        if (! $value) {
            $this->tutupForm();
        }
    }

    // Membuka formulir edit.
    public function editKegiatan(int $id): void
    {
        $user = $this->penggunaAktif();

        $kegiatan = Kegiatan::query()
            ->where('ukm_id', $user->ukm_id)
            ->findOrFail($id);

        $this->resetValidation();

        $this->editKegiatanId = $kegiatan->id;

        $this->form->isiData($kegiatan);

        $this->tutupDetail();
        $this->tampilkanForm = true;
    }

    // Menyimpan kegiatan.
    public function simpan(): void
    {
        $user = $this->penggunaAktif();

        $data = $this->form->dataTervalidasi();

        if ($this->editKegiatanId === null) {

            app(TambahKegiatan::class)
                ->execute($user, $data);

            $pesan = 'Kegiatan berhasil ditambahkan!';

        } else {

            try {
                app(EditKegiatan::class)
                    ->execute(
                        $this->editKegiatanId,
                        $user,
                        $data
                    );

            } catch (ValidationException $e) {

                foreach ($e->errors() as $field => $messages) {
                    foreach ($messages as $message) {
                        $this->addError(
                            'form.' . $field,
                            $message
                        );
                    }
                }

                return;
            }

            $pesan = 'Kegiatan berhasil diperbarui!';
        }

        $this->tutupForm();

        session()->flash('success', $pesan);
    }

    // Menghapus kegiatan.
    public function hapusKegiatan(int $id): void
    {
        $user = $this->penggunaAktif();

        $berhasil = app(HapusKegiatan::class)
            ->execute($id, $user);

        if (! $berhasil) {
            $this->addError(
                'hapus',
                'Kegiatan tidak dapat dihapus karena sudah memiliki riwayat pendaftaran peserta.'
            );

            return;
        }

        $this->tutupDetail();
        $this->tutupForm();
        $this->tutupPeserta();

        $this->resetValidation();

        session()->flash(
            'success',
            'Kegiatan berhasil dihapus!'
        );
    }

    // Membatalkan registrasi peserta UKM.
    public function batalkanRegistrasi(
        int $registrasiId
    ): void {

        $user = $this->penggunaAktif();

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

    // Menampilkan halaman pengurus.
    public function render()
    {
        $user = $this->penggunaAktif();

        $kegiatan = Kegiatan::query()
            ->with('ukm')
            ->where('ukm_id', $user->ukm_id)
            ->withCount([
                'registrasiKegiatan as jumlah_peserta' =>
                    fn ($query) => $query
                        ->where('status', 'terdaftar'),
            ])
            ->orderByDesc('mulai_pada')
            ->get();

        $detail = $this->ambilDetailKegiatan($user);
        $dataPeserta = $this->ambilDataPeserta($user);

        return view(
            'livewire.pengurus.kegiatan.manajemen-kegiatan',
            [
                'kegiatan' => $kegiatan,
                'detail' => $detail,
                'bolehKelola' => true,
                'bolehDaftar' => false,
                'pendaftaranSaya' => [],
                'kegiatanPeserta' =>
                    $dataPeserta['kegiatanPeserta'],
                'daftarPeserta' =>
                    $dataPeserta['daftarPeserta'],
                'jumlahTerdaftar' =>
                    $dataPeserta['jumlahTerdaftar'],
            ]
        );
    }
}
