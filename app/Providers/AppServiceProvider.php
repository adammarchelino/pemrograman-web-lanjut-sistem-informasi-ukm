<?php

namespace App\Providers;

use App\Models\Kegiatan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('kelola-presensi', function (User $user, Kegiatan $kegiatan): bool {
            return $user->isPengurusUkm()
                && (int) $user->ukm_id === (int) $kegiatan->ukm_id;
        });

        $this->promosikanKemahasiswaanDariEnv();
    }

    /**
     * Promosikan akun dengan email pada env KEMAHASISWAAN_EMAIL menjadi
     * Kemahasiswaan secara otomatis. Memudahkan setup produksi tanpa SSH.
     */
    protected function promosikanKemahasiswaanDariEnv(): void
    {
        $email = env('KEMAHASISWAAN_EMAIL');

        if (blank($email)) {
            return;
        }

        // Jangan menyentuh database saat build (config:cache) atau saat DB
        // belum siap; semua akses DB dibungkus try/catch. Query hanya menyentuh
        // baris yang belum menjadi Kemahasiswaan agar tidak menulis setiap request.
        try {
            User::query()
                ->where('email', $email)
                ->where(function ($query) {
                    $query->where('role', '!=', User::ROLE_KEMAHASISWAAN)
                        ->orWhere('akun_aktif', false);
                })
                ->update([
                    'role' => User::ROLE_KEMAHASISWAAN,
                    'akun_aktif' => true,
                ]);
        } catch (\Throwable $e) {
            // Abaikan jika database belum siap; akan dicoba lagi saat boot berikutnya.
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // Railway dan hosting lain mengakhiri HTTPS di proxy, sehingga aplikasi
        // melihat permintaan sebagai http. Paksa skema https agar aset dan tautan
        // absolut tidak diblokir browser sebagai mixed content.
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
