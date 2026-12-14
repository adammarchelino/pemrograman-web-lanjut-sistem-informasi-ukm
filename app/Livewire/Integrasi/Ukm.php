<?php

namespace App\Livewire\Integrasi;

use App\Models\Ukm as ModelUkm;
use App\Services\Api\ApiException;
use App\Services\Api\UkmApiService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Halaman bukti integrasi: data UKM dibaca dan ditulis melalui REST API,
 * bukan melalui Eloquent.
 */
#[Layout('layouts.app')]
#[Title('Integrasi Data UKM — SIP-UKM')]
class Ukm extends Component
{
    /** awal | memuat | berhasil | kosong | gagal */
    public string $status = 'awal';

    public string $pesan = '';

    public string $pesanSukses = '';

    /** @var array<int, array<string, mixed>> */
    public array $daftar = [];

    public bool $formTerbuka = false;

    public ?int $idTerpilih = null;

    /** @var array<string, string> */
    public array $form = [
        'nama' => '',
        'deskripsi' => '',
        'email_kontak' => '',
        'nomor_kontak' => '',
        'status' => 'nonaktif',
        'status_pendaftaran_anggota' => 'ditutup',
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', ModelUkm::class);
        $this->muat();
    }

    public function muat(): void
    {
        $this->status = 'memuat';
        $this->pesan = '';

        try {
            $this->daftar = app(UkmApiService::class)->daftar();
            $this->status = $this->daftar === [] ? 'kosong' : 'berhasil';
        } catch (ApiException $e) {
            $this->daftar = [];
            $this->status = 'gagal';
            $this->pesan = $e->pesanUntukPengguna();
        }
    }

    public function bukaForm(?int $id = null): void
    {
        $this->resetValidation();
        $this->pesanSukses = '';
        $this->pesan = '';
        $this->idTerpilih = $id;
        $this->formTerbuka = true;

        if ($id === null) {
            $this->form = $this->formKosong();

            return;
        }

        foreach ($this->daftar as $baris) {
            if ((int) $baris['id'] !== $id) {
                continue;
            }

            $this->form = [
                'nama' => (string) $baris['nama'],
                'deskripsi' => (string) $baris['deskripsi'],
                'email_kontak' => (string) ($baris['email_kontak'] ?? ''),
                'nomor_kontak' => (string) ($baris['nomor_kontak'] ?? ''),
                'status' => (string) $baris['status'],
                'status_pendaftaran_anggota' => (string) $baris['status_pendaftaran_anggota'],
            ];

            return;
        }

        $this->formTerbuka = false;
        $this->idTerpilih = null;
        $this->pesan = 'Data yang dipilih tidak ada di daftar. Tekan Muat Ulang.';
    }

    public function tutupForm(): void
    {
        $this->formTerbuka = false;
        $this->idTerpilih = null;
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $this->pesan = '';
        $this->pesanSukses = '';

        /** @var array<string, string> $data */
        $data = $this->validate([
            'form.nama' => ['required', 'string', 'max:150'],
            'form.deskripsi' => ['required', 'string'],
            'form.email_kontak' => ['nullable', 'email', 'max:255'],
            'form.nomor_kontak' => ['nullable', 'string', 'max:30'],
            'form.status' => ['required', 'in:aktif,nonaktif'],
            'form.status_pendaftaran_anggota' => ['required', 'in:dibuka,ditutup'],
        ])['form'];

        foreach ($data as $kunci => $nilai) {
            $data[$kunci] = is_string($nilai) ? trim($nilai) : $nilai;
        }

        $api = app(UkmApiService::class);
        $id = $this->idTerpilih;

        try {
            if ($id === null) {
                $api->simpan($data);
                $this->pesanSukses = 'Data UKM dikirim ke REST API (POST /api/ukm).';
            } else {
                $api->perbarui($id, $data);
                $this->pesanSukses = 'Perubahan data UKM dikirim ke REST API (PUT /api/ukm/'.$id.').';
            }
        } catch (ApiException $e) {
            $this->pesan = $e->pesanUntukPengguna();

            return;
        }

        $this->formTerbuka = false;
        $this->idTerpilih = null;
        $this->muat();
    }

    public function render(): View
    {
        return view('livewire.integrasi.ukm');
    }

    /** @return array<string, string> */
    private function formKosong(): array
    {
        return [
            'nama' => '',
            'deskripsi' => '',
            'email_kontak' => '',
            'nomor_kontak' => '',
            'status' => 'nonaktif',
            'status_pendaftaran_anggota' => 'ditutup',
        ];
    }
}
