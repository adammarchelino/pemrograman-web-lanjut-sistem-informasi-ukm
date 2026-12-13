<?php

namespace App\Livewire\Mahasiswa\Kegiatan;

use App\Models\Kegiatan;
use App\Models\RegistrasiKegiatan;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Katalog Kegiatan · SIP-UKM')]
class KatalogKegiatan extends Component
{
    use PendaftaranKegiatan;

    public bool $tampilkanDetail = false;

    public ?int $detailKegiatanId = null;

    private function penggunaAktif(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User && $user->isActive(),
            403
        );

        return $user;
    }

    private function bolehDaftar(User $user): bool
    {
        return $user->isMahasiswaMurni();
    }

    public function lihatDetail(int $id): void
    {
        $this->penggunaAktif();

        $kegiatan = Kegiatan::query()
            ->where('status', 'dipublikasikan')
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

    public function render(): View
    {
        $user = $this->penggunaAktif();

        // Menampilkan kegiatan yang sudah dipublikasikan.
        $kegiatan = Kegiatan::query()
            ->with('ukm')
            ->where('status', 'dipublikasikan')
            ->withCount([
                'registrasiKegiatan as jumlah_peserta' => fn ($query) => $query
                    ->where('status', 'terdaftar'),
            ])
            ->orderByDesc('mulai_pada')
            ->get();

        // Mengambil detail kegiatan.
        $detail = null;

        if ($this->detailKegiatanId !== null) {
            $detail = Kegiatan::query()
                ->with('ukm')
                ->where('status', 'dipublikasikan')
                ->find($this->detailKegiatanId);
        }

        // Mengambil registrasi aktif mahasiswa.
        $pendaftaranSaya = [];

        if ($this->bolehDaftar($user)) {
            $pendaftaranSaya = RegistrasiKegiatan::query()
                ->where('user_id', $user->id)
                ->where('status', 'terdaftar')
                ->pluck('id', 'kegiatan_id')
                ->all();
        }

        return view(
            'livewire.mahasiswa.kegiatan.katalog-kegiatan',
            [
                'kegiatan' => $kegiatan,
                'detail' => $detail,
                'bolehKelola' => false,
                'bolehDaftar' => $this->bolehDaftar($user),
                'pendaftaranSaya' => $pendaftaranSaya,
            ]
        );
    }
}
