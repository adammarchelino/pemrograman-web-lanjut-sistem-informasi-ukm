<?php

namespace App\Livewire\Mahasiswa;

use App\Models\TiketKegiatan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Tiket Acara')]
class DetailTiket extends Component
{
    #[Locked]
    public TiketKegiatan $tiket;

    public function mount(string $kode_tiket): void
    {
        $user = Auth::user();

        abort_unless($user instanceof User && $user->isMahasiswaMurni(), 403);

        $this->tiket = TiketKegiatan::with([
            'registrasiKegiatan.kegiatan.ukm',
            'registrasiKegiatan.user',
            'registrasiKegiatan.presensi',
        ])
            ->where('kode_tiket', $kode_tiket)
            ->firstOrFail();

        $this->authorize('view', $this->tiket);
    }

    public function render()
    {
        return view('livewire.mahasiswa.detail-tiket');
    }
}
