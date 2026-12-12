<x-layouts::auth :title="__('Verifikasi email')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            title="Verifikasi email"
            :description="'Kami mengirim kode 6 digit ke '.auth()->user()->email.'. Masukkan kode itu untuk mengaktifkan akunmu.'"
        />

        @if (session('status') == 'verification-link-sent')
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-300">
                Kode verifikasi baru sudah dikirim. Periksa kotak masuk dan folder spam.
            </div>
        @endif

        <form method="POST" action="{{ route('verification.code.verify') }}" class="flex flex-col gap-5">
            @csrf

            <flux:input
                name="kode"
                label="Kode verifikasi"
                type="text"
                inputmode="numeric"
                maxlength="6"
                pattern="[0-9]{6}"
                placeholder="123456"
                autocomplete="one-time-code"
                required
                autofocus
            />

            <flux:button type="submit" variant="primary" class="w-full">
                Verifikasi akun
            </flux:button>
        </form>

        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm leading-6 text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-zinc-300">
            Kode berlaku {{ \App\Models\User::KODE_VERIFIKASI_BERLAKU_MENIT }} menit dan hanya bisa dipakai sekali. Kalau belum masuk, periksa folder spam atau minta kode baru.
        </div>

        <div class="flex flex-col gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <flux:button type="submit" variant="filled" class="w-full">
                    Kirim ulang kode verifikasi
                </flux:button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <flux:button variant="ghost" type="submit" class="w-full cursor-pointer text-sm" data-test="logout-button">
                    Keluar dari akun
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::auth>
