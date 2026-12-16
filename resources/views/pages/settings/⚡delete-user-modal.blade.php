<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        $user = Auth::user();

        if (
            $user->isKemahasiswaan()
            && ! User::query()
                ->where('role', User::ROLE_KEMAHASISWAAN)
                ->where('akun_aktif', true)
                ->whereKeyNot($user->id)
                ->exists()
        ) {
            $this->addError('password', 'Akun Bagian Kemahasiswaan terakhir tidak dapat dihapus.');

            return;
        }

        $punyaRiwayat = $user->pendaftaranAnggota()->exists()
            || $user->keputusanPendaftaranAnggota()->exists()
            || $user->keanggotaan()->exists()
            || $user->registrasiKegiatan()->exists()
            || $user->presensiDicatat()->exists();

        if ($punyaRiwayat) {
            $this->addError('password', 'Akun tidak dapat dihapus karena memiliki riwayat pengajuan, keanggotaan, pendaftaran acara, atau presensi. Hubungi Bagian Kemahasiswaan untuk menonaktifkan akun.');

            return;
        }

        if ($user->foto_profil) {
            Storage::disk('public')->delete($user->foto_profil);
        }

        tap($user, $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">Yakin ingin menghapus akunmu?</flux:heading>

            <flux:subheading>
Setelah dihapus, data akun hilang permanen. Akun dengan riwayat keanggotaan atau acara tidak dapat dihapus. Masukkan kata sandi untuk mengonfirmasi.
            </flux:subheading>
        </div>

        <flux:input wire:model="password" label="Kata sandi" type="password" viewable />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">Batal</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                Hapus akun
            </flux:button>
        </div>
    </form>
</flux:modal>
