<x-ui.page>
    <x-ui.page-header
        eyebrow="Presensi acara"
        title="Presensi Acara"
        :description="'Validasi tiket peserta ' . $kegiatan->nama . ' dan pantau rekapitulasi kehadiran.'"
    >
        <x-slot:actions>
            <flux:button variant="subtle" icon="arrow-left" :href="route('pengurus.presensi.index')" wire:navigate>
                Daftar acara
            </flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="grid grid-cols-1 gap-3 sm:grid-cols-3" aria-label="Ringkasan kehadiran">
        <x-ui.stat label="Total Peserta Terdaftar" :value="$totalTerdaftar" note="Pendaftaran berstatus terdaftar" icon="users" tone="navy" />
        <x-ui.stat label="Hadir" :value="$totalHadir" note="Sudah check-in" icon="check-circle" tone="emerald" />
        <x-ui.stat label="Kehadiran (%)" :value="$persentaseKehadiran" note="Persentase peserta yang sudah check-in" icon="chart-bar" tone="blue" />
    </section>

    <x-ui.panel title="Validasi tiket acara" description="Masukkan kode tiket atau pindai QR peserta." icon="qr-code">
        <div x-data="pemindaiQr" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600 dark:text-zinc-300">
                    Kode tiket berawalan <span class="font-mono">TKT-</span>.
                </p>

                <flux:button type="button" variant="outline" icon="qr-code" x-on:click="toggle()">
                    <span x-text="aktif ? 'Tutup Kamera' : 'Scan QR Kamera'">Scan QR Kamera</span>
                </flux:button>
            </div>

            {{-- Area kamera: wire:ignore agar video tidak diganggu saat Livewire render ulang --}}
            <div wire:ignore>
                <div x-show="aktif" x-cloak class="space-y-2">
                    <div class="relative mx-auto max-w-sm overflow-hidden rounded-lg bg-black">
                        <video x-ref="video" class="block w-full" muted playsinline></video>
                    </div>
                    <p class="text-center text-sm text-slate-500 dark:text-zinc-400" role="status"
                        x-text="memproses ? 'Memproses tiket...' : 'Arahkan kamera ke QR tiket peserta.'"></p>
                </div>

                <p x-show="pesanError" x-cloak x-text="pesanError" role="alert"
                    class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-200"></p>
            </div>

            <form wire:submit="prosesCheckIn" class="flex flex-col gap-3 sm:flex-row sm:items-start">
                <div class="w-full sm:flex-1">
                    <flux:input
                        wire:model="kodeTiket"
                        label="Kode tiket"
                        placeholder="Masukkan atau pindai kode tiket (contoh: TKT-...)"
                        autofocus
                    />
                    <flux:error name="kodeTiket" />
                </div>

                <div class="sm:pt-6">
                    <flux:button type="submit" variant="primary" class="w-full sm:w-auto">
                        Validasi dan catat hadir
                    </flux:button>
                </div>
            </form>
        </div>
    </x-ui.panel>

    <x-ui.panel flush>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 p-4 dark:border-white/10">
            <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter status kehadiran">
                @foreach (['semua' => 'Semua', 'hadir' => 'Hadir', 'tidak_hadir' => 'Belum hadir'] as $value => $label)
                    <button
                        type="button"
                        wire:click="$set('filterStatus', '{{ $value }}')"
                        aria-pressed="{{ $filterStatus === $value ? 'true' : 'false' }}"
                        @class([
                            'inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition-colors',
                            'border-navy-950 bg-navy-950 text-white dark:border-white dark:bg-white dark:text-navy-950' => $filterStatus === $value,
                            'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900 dark:border-white/10 dark:bg-transparent dark:text-zinc-300 dark:hover:border-white/25 dark:hover:text-white' => $filterStatus !== $value,
                        ])
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <p class="text-sm text-slate-600 dark:text-zinc-300">
                <span class="text-xl font-semibold tabular-nums text-navy-950 dark:text-white">{{ $pesertaTampil->count() }}</span>
                peserta ditampilkan
            </p>
        </div>

        <div class="overflow-x-auto px-4">
            <table class="w-full min-w-[820px] table-fixed text-left text-sm">
                <thead>
                    <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                        <th scope="col" class="w-[4%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">No</th>
                        <th scope="col" class="w-[24%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Nama</th>
                        <th scope="col" class="w-[14%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">NIM</th>
                        <th scope="col" class="w-[13%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Waktu Presensi</th>
                        <th scope="col" class="w-[14%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Status</th>
                        <th scope="col" class="w-[14%] border-b border-slate-200 py-3 text-start font-semibold dark:border-white/10">Tiket</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($pesertaTampil as $item)
                        <tr wire:key="presensi-peserta-{{ $item->id }}" class="border-b border-slate-100 last:border-0 dark:border-white/5">
                            <td class="py-3.5 pe-3 align-middle text-xs tabular-nums text-slate-500 dark:text-zinc-400">{{ $loop->iteration }}</td>
                            <td class="py-3.5 pe-3 align-middle text-sm font-medium text-slate-950 dark:text-white">
                                {{ $item->user?->name ?? $item->nama_peserta ?? '-' }}
                            </td>
                            <td class="py-3.5 pe-3 align-middle text-xs text-slate-700 dark:text-zinc-300">
                                {{ $item->user?->nim ?? $item->nim ?? '-' }}
                            </td>
                            <td class="py-3.5 pe-3 align-middle text-xs tabular-nums text-slate-700 dark:text-zinc-300">
                                {{ $item->presensi ? $item->presensi->hadir_pada->format('H:i') : '-' }}
                            </td>
                            <td class="py-3.5 pe-3 align-middle">
                                @if ($item->presensi)
                                    <x-ui.badge tone="positive">Hadir</x-ui.badge>
                                @else
                                    <x-ui.badge tone="warning">Belum hadir</x-ui.badge>
                                @endif
                            </td>
                            <td class="py-3.5 align-middle">
                                @if ($item->tiketKegiatan)
                                    <x-ui.badge tone="neutral">Terbit</x-ui.badge>
                                @else
                                    <flux:button size="xs" variant="filled" wire:click="terbitkanTiket({{ $item->id }})">
                                        Terbitkan
                                    </flux:button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-0">
                                <x-ui.empty
                                    icon="users"
                                    title="Belum ada peserta"
                                    description="Belum ada peserta yang cocok dengan filter ini."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.panel>
</x-ui.page>
