# Deploy SIP-UKM ke Laravel Cloud

Panduan langkah demi langkah untuk menaikkan aplikasi ke Laravel Cloud.

## Yang sudah disiapkan di repo

- `league/flysystem-aws-s3-v3` sudah ada di `composer.json`. Paket ini wajib untuk object storage.
- `.env.example` memakai `MAIL_SCHEME=null`. Nilai `tls` ditolak Symfony Mailer.
- `php artisan optimize` lulus, termasuk cache route, config, dan view.
- Semua tes lulus: `php artisan test` (120 tes).

## Prasyarat

1. Repo ada di GitHub dan branch `main` sudah ter-push.
2. Akun Laravel Cloud aktif.
3. Akun Gmail dengan App Password untuk pengiriman email.

## Langkah deploy

1. Buka https://cloud.laravel.com. Buat **Application**, hubungkan repo GitHub, pilih branch `main`.
2. Pilih **PHP 8.4** di General Settings. Proyek membutuhkan PHP `^8.3`.
3. Isi **Build Commands**:
   ```
   composer install --no-dev --optimize-autoloader && npm ci --audit false && npm run build && php artisan optimize
   ```
4. Isi **Deploy Commands**:
   ```
   php artisan migrate --force
   ```
5. Tambahkan **Database** (Laravel MySQL) pada kanvas environment.
6. Tambahkan **Bucket** privat. Isi disk name `local`, lalu jadikan disk default.
7. Tambahkan **Bucket** publik. Isi disk name `public`.
8. Isi variabel lingkungan (lihat bagian berikut), lalu deploy.

Jangan jalankan `storage:link` atau `optimize:clear` di deploy command. Cloud menangani keduanya.

## Variabel lingkungan

| Variabel | Nilai |
| --- | --- |
| `APP_NAME` | `"SIP UKM"` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_URL` | `https://domain-kamu` |
| `DB_CONNECTION` | `mysql` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `MAIL_MAILER` | `smtp` |
| `MAIL_SCHEME` | `null` |
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_USERNAME` | alamat Gmail |
| `MAIL_PASSWORD` | App Password Gmail |
| `MAIL_FROM_ADDRESS` | alamat Gmail |

`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan kredensial bucket diisi otomatis oleh Cloud.

Jangan pakai `APP_KEY` dari `.env` lokal. Buat kunci baru untuk produksi.

## Object storage

Cloud menimpa disk di `config/filesystems.php` dengan nama disk yang sama. Jadi kode tidak perlu diubah:

- Bucket privat dengan disk name `local` menggantikan disk `local`. Berkas SK tersimpan di sini dan hanya bisa dibuka lewat route ber-otorisasi.
- Bucket publik dengan disk name `public` menggantikan disk `public`. Logo UKM dan foto profil tersimpan di sini.

Tanpa bucket, berkas unggahan hilang setiap deploy. Filesystem Cloud bersifat sementara.

## Akun Kemahasiswaan pertama

Jangan jalankan `php artisan db:seed` di produksi. Seeder membuat akun demo dengan kata sandi `password`.

Langkah aman:

1. Daftar akun dengan email asli lewat halaman daftar, lalu verifikasi kodenya.
2. Buka tab **Commands** di environment Cloud, jalankan:
   ```
   php artisan tinker --execute="\App\Models\User::where('email', 'emailkamu@gmail.com')->update(['role' => 'kemahasiswaan', 'akun_aktif' => true]);"
   ```
3. Masuk dengan akun itu. Menu **Kelola User & Role** sudah terbuka.

Jangan hapus akun demo sebelum akun asli berjalan. Nonaktifkan saja.

## Pemeriksaan setelah deploy

1. Halaman utama terbuka dengan HTTPS.
2. Daftar akun baru, kode verifikasi masuk ke email.
3. Masuk sebagai Kemahasiswaan, buat UKM, unggah SK.
4. Unggah logo UKM, lalu buka gambarnya.
5. Deploy ulang, lalu pastikan logo dan SK masih ada.
6. Jalankan `php artisan migrate:status` di tab Commands.

## Perubahan kode otomatis sinkron?

Ya. Push ke branch `main` langsung memicu deploy baru. Opsi ini aktif secara default di **Settings > Deployments**, sama seperti Vercel.

- Build berjalan, lalu rilis tanpa downtime.
- Rollback: buka **Deployments**, pilih deploy lama, klik **Rollback**.
- Deploy manual: tombol **Deploy** di dashboard.
- Preview per pull request: aktifkan **Preview Environments**.

## Catatan

- Gmail membatasi sekitar 500 email per hari. Untuk pemakaian nyata, pindah ke penyedia email transaksional.
- Notifikasi verifikasi email dikirim langsung, tidak masuk antrean. Worker tidak wajib.
- Kalau nanti memakai antrean, tambahkan **Queue** di kanvas dan set `QUEUE_CONNECTION=cloud`.
- Ukuran unggahan maksimal 5 MB. Periksa `upload_max_filesize` di runtime Cloud bila unggahan ditolak.
- Environment bisa di-stop saat tidak dipakai. Kompute berhenti ditagih, resource tetap ditagih.
