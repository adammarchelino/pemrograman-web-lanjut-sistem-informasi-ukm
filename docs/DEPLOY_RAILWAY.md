# Deploy SIP-UKM ke Railway

Panduan langkah demi langkah untuk plan **Free** Railway: $0 per bulan, tanpa kartu kredit.

## Kenapa Railway

Railway mendeteksi Laravel otomatis lewat Railpack. Yang dikerjakan otomatis saat build dan start:

- `composer install`
- `npm install` dan `npm run build` (karena ada `package.json`)
- `php artisan migrate --force`
- `php artisan storage:link`
- `php artisan optimize`

Tidak perlu Dockerfile.

## Versi PHP

Railpack membaca versi PHP dari `composer.json` (`require.php`). Nilainya sekarang `^8.4`, jadi build memakai PHP 8.4 terbaru di frankenphp. Ini wajib karena `composer.lock` berisi paket yang butuh PHP 8.4.1 atau lebih baru (symfony 8.2, phpunit 13). `composer.json` juga menyebut `ext-pdo_mysql` supaya driver MySQL pasti terpasang di image.

Kalau `composer.json` diubah, jalankan `composer update --lock` agar `content-hash` di `composer.lock` ikut berubah, lalu commit keduanya.

## Batasan plan Free

- Layanan tidur saat tidak dipakai. Buka pertama lambat.
- Tanpa domain sendiri. Hanya `*.up.railway.app`.
- 1 project, maksimal 3 service.
- 1 volume 0.5 GB dan 1 bucket 10 GB.
- Pemakaian $5 per bulan. Kalau habis, layanan berhenti. Tidak ada tagihan karena tidak ada kartu.

## Hal yang wajib diubah

### 1. SMTP diblokir

Railway memblokir SMTP keluar di plan Free, Trial, dan Hobby. Gmail SMTP tidak akan jalan, sehingga kode verifikasi email tidak terkirim.

Solusinya Resend lewat HTTPS. Paket `resend/resend-php` sudah ada di `composer.json`, dan `config/mail.php` sudah punya mailer `resend`.

Langkah:

1. Daftar di https://resend.com. Plan gratis memberi 3.000 email per bulan.
2. Buka **API Keys**, buat key baru, salin nilainya.
3. Tanpa domain terverifikasi, pengirim harus `onboarding@resend.dev` dan penerima hanya email pemilik akun Resend.
4. Untuk kirim ke alamat lain, tambahkan domain di **Domains**, lalu pasang record DNS yang diminta.

### 2. Penyimpanan berkas

Logo UKM, foto profil, dan dokumen SK disimpan di disk aplikasi. Tanpa volume, berkas hilang setiap redeploy.

Pasang volume pada service aplikasi dengan mount path `/app/storage/app`. Disk `local` dan `public` sama-sama berada di bawah folder itu.

## Langkah deploy

1. Buka https://railway.com, masuk dengan akun GitHub plan Free.
2. Klik **New Project**, lalu **Deploy from GitHub repo**. Pilih repo ini.
3. Tambahkan database: klik kanan kanvas, pilih **Database**, lalu **MySQL**.
4. Buka service aplikasi, lalu **Variables**. Tambahkan variabel di bawah.
5. Buka **Settings > Networking**, klik **Generate Domain**. Salin URL-nya.
6. Buka **Variables** lagi, isi `APP_URL` dengan URL itu.
7. Pasang volume: klik ruang kosong di kanvas, atau tekan `Ctrl+K`, ketik `volume`, pilih **Create Volume**. Pilih service aplikasi, lalu isi mount path `/app/storage/app`. Volume tidak ada di tab Settings service.
8. Klik **Deploy**.

## Variabel lingkungan

| Variabel | Nilai |
| --- | --- |
| `APP_NAME` | `"SIP UKM"` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | hasil `php artisan key:generate --show` |
| `APP_URL` | `https://domain.up.railway.app` |
| `DB_CONNECTION` | `mysql` |
| `DB_URL` | `${{MySQL.MYSQL_URL}}` |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `LOG_CHANNEL` | `stderr` |
| `MAIL_MAILER` | `resend` |
| `RESEND_API_KEY` | key dari Resend |
| `MAIL_FROM_ADDRESS` | `onboarding@resend.dev` atau alamat domain sendiri |
| `MAIL_FROM_NAME` | `"SIP UKM"` |

Nilai `${{MySQL.XXX}}` adalah referensi variabel Railway. Nilainya diisi otomatis dari service MySQL. Ganti `MySQL` dengan nama service database kamu.

Service MySQL di Railway hanya menyediakan `MYSQL_URL`, `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, dan `MYSQLDATABASE`. Tidak ada variabel `DATABASE_URL`. Kalau `DB_URL` memakai nama yang salah, Laravel kembali ke nilai bawaan `127.0.0.1` dan `laravel`.

Aplikasi juga membaca nama variabel MariaDB sendiri. `config/database.php` mencari `DB_URL`, lalu `MYSQL_URL`, lalu `MARIADB_PRIVATE_URL`. Untuk host, port, nama database, user, dan password, ia mencoba `DB_*`, lalu `MYSQL*`, lalu `MARIADB_*`. Jadi cukup salah satu nama ada di service aplikasi, dan `DB_CONNECTION` pun tidak wajib diisi.

Tetap isi `DB_*` kalau kamu mau nilai yang pasti. Jangan isi nama variabel yang tidak ada di service database, misalnya `MySQL.DATABASE_URL`, karena hasilnya kosong.

### Gejala env database salah

Log berulang berisi:

```
SQLSTATE[HY000] [2002] Connection refused (Connection: mysql, Host: 127.0.0.1, Port: 3306, Database: laravel)
Running migrations and seeding database ...
```

Artinya container tidak tahu alamat database. Alamat `127.0.0.1` dan nama `laravel` adalah nilai bawaan `config/database.php`, bukan alamat MySQL Railway. Perbaiki variabel `DB_*`, lalu klik **Redeploy**. MySQL Railway tetap hidup di host privat, jadi tidak bisa dihubungi lewat `127.0.0.1`.

Jangan pakai `APP_KEY` dari `.env` lokal. Buat kunci baru untuk produksi.

## Akun Kemahasiswaan pertama

Seeder akun demo (password `password`) tidak dijalankan di produksi. Yang diisi otomatis hanya daftar UKM referensi, lewat migrasi saat deploy.

Langkah aman:

1. Daftar akun dengan email asli lewat halaman daftar, lalu verifikasi kodenya.
2. Buka service aplikasi di Railway, lalu **Variables**. Tambahkan:
   ```
   KEMAHASISWAAN_EMAIL=emailkamu@gmail.com
   ```
3. Klik **Redeploy**. Saat aplikasi boot, akun dengan email itu otomatis menjadi `kemahasiswaan` dan aktif.
4. Masuk dengan akun itu. Menu **Kelola User & Role** sudah terbuka.
5. (Opsional) Hapus variabel `KEMAHASISWAAN_EMAIL` setelah selesai agar tidak dipakai lagi.

Jangan jalankan `php artisan db:seed` di produksi; seeder membuat akun demo dengan kata sandi `password`.

## Pemeriksaan setelah deploy

1. Halaman utama terbuka dengan HTTPS.
2. Daftar akun baru. Kode verifikasi masuk ke email lewat Resend.
3. Masuk sebagai Kemahasiswaan, buat UKM, unggah SK.
4. Unggah logo UKM, lalu buka gambarnya.
5. Klik **Redeploy**, lalu pastikan logo dan SK masih ada. Ini membuktikan volume bekerja.
6. Jalankan `php artisan migrate:status` lewat `railway ssh`.

## Catatan

- Ukuran unggahan maksimal 5 MB. Kalau unggahan ditolak, tambahkan file `php.ini` di root proyek berisi `upload_max_filesize = 8M` dan `post_max_size = 10M`.
- Volume 0.5 GB cukup untuk demo. Untuk pemakaian nyata, pindah ke bucket S3. Paket `league/flysystem-aws-s3-v3` sudah terpasang.
- Notifikasi verifikasi email dikirim langsung, tidak masuk antrean. Worker tidak wajib.
- Database Free plan bersifat single node. Tidak ada cadangan otomatis. Jalankan `railway connect` lalu `mysqldump` bila perlu cadangan.
- Untuk mematikan layanan, hapus project di **Settings > Danger**. Plan Free tidak menagih, jadi tidak perlu cancel subscription.
