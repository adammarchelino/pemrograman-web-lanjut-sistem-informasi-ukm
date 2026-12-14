<x-ui.page>
    <x-ui.page-header
        eyebrow="Interoperabilitas"
        title="Integrasi Data UKM"
        description="Halaman ini membaca dan mengubah data UKM melalui REST API, bukan langsung ke database. Data yang diubah dari aplikasi mobile akan terlihat di sini setelah ditekan Muat Ulang."
    >
        <x-slot:actions>
            <flux:button variant="subtle" icon="arrow-path" wire:click="muat">Muat Ulang</flux:button>
            <flux:button variant="primary" icon="plus" wire:click="bukaForm">Tambah UKM</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.panel>
        <div class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-sm text-slate-600 dark:text-zinc-300">
                <p>
                    Sumber data:
                    <span class="font-semibold text-slate-950 dark:text-white">
                        {{ config('services.sip_ukm_api.base_url') ?: 'belum diatur (SIP_UKM_API_URL)' }}
                    </span>
                </p>
                <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">
                    Endpoint: GET /api/ukm · POST /api/ukm · PUT /api/ukm/{id} · Autentikasi: Bearer JWT
                </p>
            </div>

            <div class="flex items-center gap-2">
                @if ($status === 'berhasil')
                    <x-ui.badge tone="positive">Terhubung</x-ui.badge>
                @elseif ($status === 'memuat')
                    <x-ui.badge tone="warning">Memuat</x-ui.badge>
                @elseif ($status === 'kosong')
                    <x-ui.badge tone="neutral">Kosong</x-ui.badge>
                @elseif ($status === 'gagal')
                    <x-ui.badge tone="negative">Gagal</x-ui.badge>
                @else
                    <x-ui.badge tone="neutral">Belum dimuat</x-ui.badge>
                @endif
            </div>
        </div>
    </x-ui.panel>

    @if ($pesanSukses !== '')
        <div class="rounded-lg border border-moss-700/25 bg-moss-50 px-4 py-3 text-sm text-moss-700 dark:border-moss-700/50 dark:bg-moss-700/20 dark:text-moss-50">
            {{ $pesanSukses }}
        </div>
    @endif

    @if ($pesan !== '')
        <div class="rounded-lg border border-red-600/25 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-500/40 dark:bg-red-950/50 dark:text-red-200">
            {{ $pesan }}
        </div>
    @endif

    @if ($formTerbuka)
        <x-ui.panel>
            <form wire:submit="simpan" class="space-y-4 p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-950 dark:text-white">
                        {{ $idTerpilih === null ? 'Tambah UKM melalui API' : 'Ubah UKM melalui API' }}
                    </h2>
                    <flux:button type="button" variant="subtle" size="sm" wire:click="tutupForm">Batal</flux:button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama" class="mb-1 block text-sm font-medium text-slate-700 dark:text-zinc-200">Nama UKM</label>
                        <flux:input id="nama" wire:model="form.nama" maxlength="150" placeholder="Contoh: Mapala" />
                        @error('form.nama') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="deskripsi" class="mb-1 block text-sm font-medium text-slate-700 dark:text-zinc-200">Deskripsi</label>
                        <textarea
                            id="deskripsi"
                            wire:model="form.deskripsi"
                            rows="3"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:outline-none dark:border-white/15 dark:bg-zinc-900 dark:text-white"
                        ></textarea>
                        @error('form.deskripsi') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email_kontak" class="mb-1 block text-sm font-medium text-slate-700 dark:text-zinc-200">Email kontak</label>
                        <flux:input id="email_kontak" type="email" wire:model="form.email_kontak" placeholder="opsional" />
                        @error('form.email_kontak') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="nomor_kontak" class="mb-1 block text-sm font-medium text-slate-700 dark:text-zinc-200">Nomor kontak</label>
                        <flux:input id="nomor_kontak" wire:model="form.nomor_kontak" maxlength="30" placeholder="opsional" />
                        @error('form.nomor_kontak') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="status" class="mb-1 block text-sm font-medium text-slate-700 dark:text-zinc-200">Status organisasi</label>
                        <select
                            id="status"
                            wire:model="form.status"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-white/15 dark:bg-zinc-900 dark:text-white"
                        >
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                        @error('form.status') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="status_pendaftaran" class="mb-1 block text-sm font-medium text-slate-700 dark:text-zinc-200">Pendaftaran anggota</label>
                        <select
                            id="status_pendaftaran"
                            wire:model="form.status_pendaftaran_anggota"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 dark:border-white/15 dark:bg-zinc-900 dark:text-white"
                        >
                            <option value="dibuka">Dibuka</option>
                            <option value="ditutup">Ditutup</option>
                        </select>
                        @error('form.status_pendaftaran_anggota') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2 border-t border-slate-200 pt-4 dark:border-white/10">
                    <flux:button type="submit" variant="primary">Simpan ke API</flux:button>
                </div>
            </form>
        </x-ui.panel>
    @endif

    <x-ui.panel flush>
        @if ($status === 'memuat' || $status === 'awal')
            <p class="p-6 text-sm text-slate-600 dark:text-zinc-300">Memuat data dari REST API...</p>
        @elseif ($status === 'gagal')
            <div class="p-6">
                <p class="text-sm font-semibold text-slate-950 dark:text-white">Data tidak dapat diambil dari API.</p>
                <p class="mt-1 text-sm text-slate-600 dark:text-zinc-300">
                    Periksa backend, nilai SIP_UKM_API_URL, dan kredensial klien web di berkas .env.
                </p>
                <flux:button class="mt-3" variant="subtle" icon="arrow-path" wire:click="muat">Coba Lagi</flux:button>
            </div>
        @elseif ($status === 'kosong')
            <p class="p-6 text-sm text-slate-600 dark:text-zinc-300">
                API belum mengembalikan data UKM. Tambahkan satu data untuk menguji integrasi.
            </p>
        @else
            <div class="overflow-x-auto px-4">
                <table class="w-full min-w-[820px] table-fixed text-left text-sm">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                            <th scope="col" class="w-[30%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Nama UKM</th>
                            <th scope="col" class="w-[20%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Kontak</th>
                            <th scope="col" class="w-[15%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Status</th>
                            <th scope="col" class="w-[20%] border-b border-slate-200 py-3 pe-3 text-start font-semibold dark:border-white/10">Pendaftaran</th>
                            <th scope="col" class="w-[15%] border-b border-slate-200 py-3 text-end font-semibold dark:border-white/10">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($daftar as $ukm)
                            <tr wire:key="integrasi-ukm-{{ $ukm['id'] }}" class="border-b border-slate-100 last:border-0 dark:border-white/5">
                                <td class="py-3 pe-3 align-top">
                                    <div class="font-semibold text-slate-950 dark:text-white">{{ $ukm['nama'] }}</div>
                                    <div class="line-clamp-2 text-xs text-slate-500 dark:text-zinc-400">{{ $ukm['deskripsi'] }}</div>
                                </td>
                                <td class="py-3 pe-3 align-top text-xs text-slate-600 dark:text-zinc-300">
                                    <div>{{ $ukm['email_kontak'] ?? '—' }}</div>
                                    <div>{{ $ukm['nomor_kontak'] ?? '—' }}</div>
                                </td>
                                <td class="py-3 pe-3 align-top">
                                    @if ($ukm['status'] === 'aktif')
                                        <x-ui.badge tone="positive">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="negative">Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-3 pe-3 align-top">
                                    @if ($ukm['status_pendaftaran_anggota'] === 'dibuka')
                                        <x-ui.badge tone="positive">Dibuka</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="negative">Ditutup</x-ui.badge>
                                    @endif
                                </td>
                                <td class="py-3 text-end align-top">
                                    <flux:button size="sm" variant="subtle" icon="pencil-square" wire:click="bukaForm({{ $ukm['id'] }})">
                                        Ubah
                                    </flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="border-t border-slate-200 px-4 py-3 text-xs text-slate-500 dark:border-white/10 dark:text-zinc-400">
                {{ count($daftar) }} UKM diterima dari API.
            </p>
        @endif
    </x-ui.panel>
</x-ui.page>
