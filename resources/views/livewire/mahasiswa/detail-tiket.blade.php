@php
    $registrasi = $tiket->registrasiKegiatan;
    $kegiatan = $registrasi->kegiatan;
    $presensi = $registrasi->presensi;
    $namaPeserta = $registrasi->user?->name ?? $registrasi->nama_peserta;
    $nim = $registrasi->user?->nim ?? $registrasi->nim;
@endphp

<x-ui.page width="2xl">
    <div class="flex items-center justify-between gap-3">
        <flux:link :href="route('tiket.index')" wire:navigate class="inline-flex items-center gap-1.5 text-sm font-medium">
            &larr; Kembali ke Tiket Saya
        </flux:link>

        @if ($presensi)
            <x-ui.badge tone="positive">Hadir ({{ $presensi->hadir_pada->format('d M Y H:i') }})</x-ui.badge>
        @elseif ($tiket->status === 'aktif')
            <x-ui.badge tone="positive">Tiket Aktif</x-ui.badge>
        @else
            <x-ui.badge tone="negative">Dibatalkan</x-ui.badge>
        @endif
    </div>

    <x-ui.panel>
        <div class="mx-auto max-w-md space-y-6 text-center">
            <div class="space-y-1">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500 dark:text-zinc-400">{{ $kegiatan->ukm->nama ?? 'UKM' }}</p>
                <h1 class="text-xl font-semibold text-slate-950 dark:text-white">{{ $kegiatan->nama }}</h1>
                <p class="text-sm text-slate-600 dark:text-zinc-300">{{ $kegiatan->lokasi ?: 'Lokasi menyusul' }}</p>
                @if ($kegiatan->mulai_pada)
                    <p class="text-xs text-slate-500 dark:text-zinc-400">
                        {{ $kegiatan->mulai_pada->format('d M Y, H:i') }}@if ($kegiatan->selesai_pada) s.d. {{ $kegiatan->selesai_pada->format('H:i') }}@endif
                    </p>
                @endif
            </div>

            {{-- Wadah QR Code yang dirender oleh JavaScript di app.js --}}
            <div class="flex justify-center rounded-xl border border-slate-100 bg-white py-4 dark:border-white/10" wire:ignore>
                <canvas id="qr-tiket-canvas"></canvas>
                <p id="qr-tiket-canvas-gagal" role="alert" hidden
                    class="mx-4 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">
                    QR Code gagal ditampilkan. Tunjukkan atau salin kode tiket di bawah ini kepada pengurus.
                </p>
            </div>

            <div class="space-y-1">
                <p class="text-xs text-slate-500 dark:text-zinc-400">Kode Tiket</p>
                <p id="kode-tiket" class="font-mono text-sm font-semibold break-all select-all text-slate-950 dark:text-white">{{ $tiket->kode_tiket }}</p>
                <flux:button type="button" size="sm" variant="outline" data-salin="kode-tiket" wire:ignore>Salin kode</flux:button>
            </div>

            <div class="space-y-2 border-t border-slate-200 pt-4 text-left text-sm dark:border-white/10">
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500 dark:text-zinc-400">Nama Peserta</span>
                    <span class="font-medium text-slate-950 dark:text-white">{{ $namaPeserta }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500 dark:text-zinc-400">NIM</span>
                    <span class="font-medium text-slate-950 dark:text-white">{{ $nim ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-slate-500 dark:text-zinc-400">Diterbitkan Pada</span>
                    <span class="font-medium text-slate-950 dark:text-white">{{ $tiket->diterbitkan_pada?->format('d M Y, H:i') ?? '-' }}</span>
                </div>
            </div>
        </div>
    </x-ui.panel>
</x-ui.page>

@script
<script>
    window.renderTiketQr('qr-tiket-canvas', @js($tiket->kode_tiket));
</script>
@endscript
