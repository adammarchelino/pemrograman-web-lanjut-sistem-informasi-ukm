<?php

use App\Livewire\Account\ChangePassword;
use App\Livewire\Mahasiswa\PendaftaranAnggota as FormPendaftaran;
use App\Livewire\Users\Index as UserIndex;
use App\Models\PendaftaranAnggota;
use App\Models\Ukm;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

function ukmPendaftaranDibuka(array $atribut = []): Ukm
{
    return Ukm::factory()->create(array_merge([
        'status' => 'aktif',
        'status_pendaftaran_anggota' => 'dibuka',
        'pendaftaran_anggota_dibuka_pada' => now()->subDay(),
        'pendaftaran_anggota_ditutup_pada' => now()->addDay(),
    ], $atribut));
}

it('menolak pengurus divisi membuka formulir pengajuan anggota', function () {
    $ukm = ukmPendaftaranDibuka();
    $pengurusDivisi = User::factory()->create([
        'role' => User::ROLE_MAHASISWA,
        'ukm_id' => $ukm->id,
        'jabatan_ukm' => 'divisi',
    ]);

    $this->actingAs($pengurusDivisi)
        ->get(route('pendaftaran-anggota.create'))
        ->assertForbidden();

    expect(PendaftaranAnggota::query()->count())->toBe(0);
});

it('menyembunyikan ukm yang periode pendaftarannya sudah berakhir', function () {
    $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

    ukmPendaftaranDibuka(['nama' => 'UKM Masih Membuka']);
    ukmPendaftaranDibuka([
        'nama' => 'UKM Sudah Menutup',
        'pendaftaran_anggota_dibuka_pada' => now()->subDays(10),
        'pendaftaran_anggota_ditutup_pada' => now()->subDay(),
    ]);

    Livewire::actingAs($mahasiswa)
        ->test(FormPendaftaran::class)
        ->assertSee('UKM Masih Membuka')
        ->assertDontSee('UKM Sudah Menutup');
});

it('mencegah kemahasiswaan terakhir menurunkan perannya sendiri', function () {
    $admin = User::factory()->create(['role' => User::ROLE_KEMAHASISWAAN]);

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('openEditModal', $admin->id)
        ->set('form.role', User::ROLE_MAHASISWA)
        ->call('save')
        ->assertHasErrors(['form.role']);

    expect($admin->fresh()->role)->toBe(User::ROLE_KEMAHASISWAAN);

    // Dengan pengelola lain yang aktif, perubahan peran diizinkan.
    User::factory()->create(['role' => User::ROLE_KEMAHASISWAAN]);

    Livewire::actingAs($admin)
        ->test(UserIndex::class)
        ->call('openEditModal', $admin->id)
        ->set('form.role', User::ROLE_MAHASISWA)
        ->call('save')
        ->assertHasNoErrors();

    expect($admin->fresh()->role)->toBe(User::ROLE_MAHASISWA);
});

it('menerima login walau email diketik dengan huruf besar', function () {
    User::factory()->create(['email' => 'adit@example.test']);

    $this->post(route('login.store'), [
        'email' => 'ADIT@Example.TEST',
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

it('mewajibkan kata sandi saat ini untuk mengganti kata sandi', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ChangePassword::class)
        ->set('current_password', 'kata-sandi-salah')
        ->set('password', 'kata-sandi-baru-123')
        ->set('password_confirmation', 'kata-sandi-baru-123')
        ->call('save')
        ->assertHasErrors(['current_password']);

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();

    Livewire::actingAs($user)
        ->test(ChangePassword::class)
        ->set('current_password', 'password')
        ->set('password', 'kata-sandi-baru-123')
        ->set('password_confirmation', 'kata-sandi-baru-123')
        ->call('save')
        ->assertHasNoErrors();

    expect(Hash::check('kata-sandi-baru-123', $user->fresh()->password))->toBeTrue();
});
