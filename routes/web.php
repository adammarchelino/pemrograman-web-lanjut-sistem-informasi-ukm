<?php

use App\Http\Controllers\Auth\VerifikasiKodeEmailController;
use App\Livewire\Account\ChangePassword;
use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Kemahasiswaan\PengajuanAnggota as KemahasiswaanPengajuanAnggota;
use App\Livewire\Mahasiswa\DaftarTiket;
use App\Livewire\Mahasiswa\DetailTiket;
use App\Livewire\Mahasiswa\Kegiatan\KatalogKegiatan;
use App\Livewire\Mahasiswa\PendaftaranAnggota as MahasiswaPendaftaranAnggota;
use App\Livewire\Pengurus\Kegiatan\ManajemenKegiatan;
use App\Livewire\Pengurus\PendaftaranAnggota as PengurusPendaftaranAnggota;
use App\Livewire\Pengurus\PresensiIndex;
use App\Livewire\Pengurus\PresensiKegiatan;
use App\Livewire\Ukm\Catalog as UkmCatalog;
use App\Livewire\Ukm\Index as UkmIndex;
use App\Livewire\Ukm\Profile as UkmProfile;
use App\Livewire\Ukm\Team as UkmTeam;
use App\Livewire\Users\Index as UserIndex;
use App\Models\Keanggotaan;
use App\Models\Ukm;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    // Halaman depan paling sering dibuka. Simpan hasil query sebentar dan
    // bersihkan cache dari model Ukm/Keanggotaan setiap ada perubahan data.
    $data = Cache::remember('landing:data', now()->addMinute(), function (): array {
        $ukmAktif = Ukm::query()
            ->where('status', Ukm::STATUS_AKTIF)
            ->with(['divisi' => fn ($query) => $query->orderBy('nama')])
            ->withCount(['keanggotaan as anggota_aktif_count' => fn ($query) => $query->where('status', 'aktif')])
            ->orderBy('nama')
            ->get([
                'id',
                'nama',
                'logo',
                'deskripsi',
                'status_pendaftaran_anggota',
                'pendaftaran_anggota_dibuka_pada',
                'pendaftaran_anggota_ditutup_pada',
            ]);

        // Kartu contoh di hero memakai unit yang benar-benar sedang membuka penerimaan.
        $ukmSorotan = $ukmAktif->first(fn (Ukm $ukm): bool => $ukm->isPendaftaranDibuka())
            ?? $ukmAktif->first();

        return [
            'ukm' => $ukmAktif,
            'ukmSorotan' => $ukmSorotan,
            'contohDivisi' => $ukmSorotan?->divisi->take(3) ?? collect(),
            'totalUkm' => Ukm::query()->count(),
            'totalAktif' => $ukmAktif->count(),
            'anggotaAktif' => Keanggotaan::query()->where('status', 'aktif')->distinct()->count('user_id'),
            'pendaftaranDibuka' => $ukmAktif->filter(fn (Ukm $ukm): bool => $ukm->isPendaftaranDibuka())->count(),
        ];
    });

    return view('welcome', $data);
})->name('home');

Route::get('sitemap.xml', function () {
    $lastmod = Ukm::query()->max('updated_at');
    $lastmod = $lastmod ? Carbon::parse($lastmod)->toAtomString() : now()->toAtomString();
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
        .'  <url>'."\n"
        .'    <loc>'.e(route('home')).'</loc>'."\n"
        .'    <lastmod>'.$lastmod.'</lastmod>'."\n"
        .'    <changefreq>daily</changefreq>'."\n"
        .'    <priority>1.0</priority>'."\n"
        .'  </url>'."\n"
        .'</urlset>'."\n";

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// Ganti password akun
Route::middleware(['auth', 'account.active', 'verified'])
    ->get('account/password/change', ChangePassword::class)
    ->name('account.password.change');

// Verifikasi email memakai kode 6 digit yang dikirim ke email pengguna.
Route::middleware(['auth'])
    ->post('email/verify-code', VerifikasiKodeEmailController::class)
    ->middleware('throttle:6,1')
    ->name('verification.code.verify');

// Halaman yang memerlukan autentikasi
Route::middleware([
    'auth',
    'account.active',
    'verified',
    'password.ready',
])->group(function () {

    // Dashboard
    Route::get('dashboard', DashboardIndex::class)
        ->name('dashboard');

    // Katalog UKM
    Route::get('katalog-ukm', UkmCatalog::class)
        ->name('ukm.catalog');

    // Pendaftaran anggota UKM oleh mahasiswa
    Route::get('pendaftaran-anggota', MahasiswaPendaftaranAnggota::class)
        ->name('pendaftaran-anggota.create');

    // Pengelolaan pengajuan anggota oleh pengurus UKM
    Route::get('pengurus/pengajuan-anggota', PengurusPendaftaranAnggota::class)
        ->name('pengurus.pengajuan-anggota');

    // Pengelolaan UKM
    Route::get('ukm', UkmIndex::class)
        ->middleware('can:viewAny,App\Models\Ukm')
        ->name('ukm.index');

    Route::get('ukm/profil', UkmProfile::class)
        ->name('ukm.profile');

    Route::get('ukm/tim', UkmTeam::class)
        ->name('ukm.team');

    // Pengelolaan pengguna
    Route::get('users', UserIndex::class)
        ->name('users.index');

    // Pemantauan pengajuan anggota lintas UKM (Kemahasiswaan, hanya-baca)
    Route::get('kemahasiswaan/pengajuan-anggota', KemahasiswaanPengajuanAnggota::class)
        ->name('kemahasiswaan.pengajuan-anggota');

    // Manajemen Kegiatan UKM

    // Pintu masuk kegiatan berdasarkan hak akses pengguna.
    Route::get('/kegiatan', function () {

        /** @var User|null $user */
        $user = Auth::user();

        abort_unless(
            $user instanceof User && $user->isActive(),
            403
        );

        if (
            $user->isPengurusUkm()
            && $user->ukm_id !== null
        ) {
            return redirect()->route('kegiatan.pengurus');
        }

        return redirect()->route('kegiatan.mahasiswa');
    })->name('kegiatan.index');

    // Manajemen kegiatan khusus pengurus UKM.
    Route::get(
        '/pengurus/kegiatan',
        ManajemenKegiatan::class
    )->name('kegiatan.pengurus');

    // Katalog kegiatan publik dan pendaftaran mahasiswa.
    Route::get(
        '/mahasiswa/kegiatan',
        KatalogKegiatan::class
    )->name('kegiatan.mahasiswa');

    // Tiket mahasiswa
    Route::get('/tiket-saya', DaftarTiket::class)
        ->name('tiket.index');

    Route::get('/tiket-saya/{kode_tiket}', DetailTiket::class)
        ->name('tiket.show');

    // Daftar acara untuk presensi pengurus UKM
    Route::get('/pengurus/presensi', PresensiIndex::class)
        ->name('pengurus.presensi.index');

    // Validasi dan rekap presensi pengurus UKM
    Route::get(
        '/pengurus/kegiatan/{kegiatan}/presensi',
        PresensiKegiatan::class
    )->name('pengurus.kegiatan.presensi');
});

// Dokumen SK disimpan pada disk privat; hanya Kemahasiswaan dan pengurus
// UKM terkait yang boleh membukanya.

Route::middleware(['auth', 'account.active', 'verified'])
    ->get('ukm/{ukm}/sk', function (Ukm $ukm) {

        /** @var User|null $user */
        $user = Auth::user();
        $bolehAkses = $user instanceof User
            && ($user->isKemahasiswaan()
                || (int) $user->ukm_id === (int) $ukm->id);
        abort_unless($bolehAkses, 403);
        $path = $ukm->sk_path;
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_if(
            $path === null || ! $disk->exists($path),
            404
        );

        return $disk->response($path);
    })->name('ukm.sk.show');

require __DIR__.'/settings.php';
