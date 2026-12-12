<?php

namespace App\Policies;

use App\Models\TiketKegiatan;
use App\Models\User;

class TiketKegiatanPolicy
{
    public function view(User $user, TiketKegiatan $tiket): bool
    {
        return $user->isMahasiswaMurni()
            && (int) $tiket->registrasiKegiatan?->user_id === (int) $user->id;
    }
}
