<x-ui.page>
    <x-ui.page-header
        eyebrow="Tiket acara"
        title="Tiket Acara Saya"
        description="Daftar e-tiket acara UKM yang kamu ikuti. Tunjukkan kode atau QR tiket kepada pengurus saat check-in."
    />

    @if ($daftarTiket->isEmpty())
        <x-ui.panel>
            <x-ui.empty
                icon="ticket"
                title="Belum ada tiket acara"
                description="Tiket muncul di sini setelah pengurus UKM menerbitkannya untuk pendaftaranmu."
            />
        </x-ui.panel>
    @else
        <section class="grid gap-4 md:grid-cols-2">
            @foreach ($daftarTiket as $tiket)
                @php
                    $registrasi = $tiket->registrasiKegiatan;
                    $kegiatan = $registrasi?->kegiatan;
                    $sudahHadir = $registrasi?->presensi !== null;
                @endphp

                <article wire:key="tiket-{{ $tiket->id }}" class="flex h-full flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-zinc-900">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">
                                {{ $kegiatan?->ukm?->nama ?? 'UKM' }}
                            </span>

                            @if ($sudahHadir)
                                <x-ui.badge tone="positive">Sudah Hadir</x-ui.badge>
                            @elseif ($tiket->status === 'aktif')
                                <x-ui.badge tone="positive">Aktif</x-ui.badge>
                            @else
                                <x-ui.badge tone="negative">Dibatalkan</x-ui.badge>
                            @endif
                        </div>

                        <h2 class="text-base font-semibold text-slate-950 dark:text-white">{{ $kegiatan?->nama ?? 'Acara UKM' }}</h2>
                        <p class="font-mono text-xs break-all text-slate-600 dark:text-zinc-300">{{ $tiket->kode_tiket }}</p>
                        @if ($kegiatan?->mulai_pada)
                            <p class="text-xs text-slate-500 dark:text-zinc-400">
                                {{ $kegiatan->mulai_pada->format('d M Y, H:i') }} · {{ $kegiatan->lokasi ?: 'Lokasi menyusul' }}
                            </p>
                        @endif
                    </div>

                    <flux:button href="{{ route('tiket.show', $tiket->kode_tiket) }}" variant="primary" class="w-full" wire:navigate>
                        Lihat detail tiket
                    </flux:button>
                </article>
            @endforeach
        </section>
    @endif
</x-ui.page>
