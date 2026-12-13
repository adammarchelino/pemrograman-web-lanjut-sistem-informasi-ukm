<?php

namespace App\Livewire\Pengurus\Kegiatan;

use App\Models\Kegiatan;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Form;

class FormKegiatan extends Form
{
    public string $nama = '';

    public string $deskripsi = '';

    public string $mulai_pada = '';

    public string $selesai_pada = '';

    public string $lokasi = '';

    public string $kapasitas = '';

    public string $audiens = 'mahasiswa_poliwangi';

    public string $pendaftaran_dibuka_pada = '';

    public string $pendaftaran_ditutup_pada = '';

    public string $status = 'draf';

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'mulai_pada' => ['required', 'date'],
            'selesai_pada' => [
                'required',
                'date',
                'after:mulai_pada',
            ],
            'lokasi' => ['required', 'string', 'max:255'],
            'kapasitas' => ['required', 'integer', 'min:1'],
            'audiens' => [
                'required',
                Rule::in(['mahasiswa_poliwangi', 'umum']),
            ],
            'pendaftaran_dibuka_pada' => [
                'nullable',
                'date',
                'before_or_equal:pendaftaran_ditutup_pada',
            ],
            'pendaftaran_ditutup_pada' => [
                'nullable',
                'date',
                'before_or_equal:mulai_pada',
            ],
            'status' => [
                'required',
                Rule::in(['draf', 'dipublikasikan']),
            ],
        ];
    }

    public function isiData(Kegiatan $kegiatan): void
    {
        $this->nama = $kegiatan->nama;
        $this->deskripsi = $kegiatan->deskripsi ?? '';

        $this->mulai_pada = Carbon::parse($kegiatan->mulai_pada)
            ->format('Y-m-d\TH:i');

        $this->selesai_pada = Carbon::parse($kegiatan->selesai_pada)
            ->format('Y-m-d\TH:i');

        $this->lokasi = $kegiatan->lokasi;
        $this->kapasitas = (string) $kegiatan->kapasitas;
        $this->audiens = $kegiatan->audiens;

        $this->pendaftaran_dibuka_pada = $kegiatan->pendaftaran_dibuka_pada === null
            ? ''
            : Carbon::parse($kegiatan->pendaftaran_dibuka_pada)->format('Y-m-d\TH:i');

        $this->pendaftaran_ditutup_pada = $kegiatan->pendaftaran_ditutup_pada === null
            ? ''
            : Carbon::parse($kegiatan->pendaftaran_ditutup_pada)->format('Y-m-d\TH:i');

        $this->status = $kegiatan->status;
    }

    /**
     * @return array<string, mixed>
     */
    public function dataTervalidasi(): array
    {
        $data = $this->validate();

        $data['pendaftaran_dibuka_pada'] =
            $data['pendaftaran_dibuka_pada'] ?: null;

        $data['pendaftaran_ditutup_pada'] =
            $data['pendaftaran_ditutup_pada'] ?: null;

        return $data;
    }
}
