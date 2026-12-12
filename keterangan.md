# Keterangan Landing Page — SIP-UKM

Dokumen kerja untuk desain landing page. Bagian yang bertanda **TODO** perlu kamu isi atau konfirmasi; sisanya sudah saya isi dari kondisi aplikasi saat ini (`resources/views/welcome.blade.php`, `resources/css/app.css`).

Status dokumen: **draf** — menunggu referensi desain dari kamu.

---

## 1. Identitas Brand & Visual

| Item | Isi |
| --- | --- |
| Nama brand | **SIP-UKM** (Sistem Informasi Pengelolaan UKM) |
| Institusi | Politeknik Negeri Banyuwangi |
| Tagline | **TODO** — belum ada tagline resmi. Usulan: "Satu pintu untuk seluruh UKM kampus." |
| Deskripsi singkat | Sistem informasi yang menghubungkan mahasiswa, pengurus UKM, dan Bagian Kemahasiswaan: direktori UKM, pengajuan keanggotaan, kegiatan, tiket acara, dan presensi dalam satu akun. |
| Nada bahasa | Bahasa Indonesia, sapa **"kamu"**, kalimat pendek, tanpa istilah teknis. Mengikuti copy aplikasi yang sudah ada. |
| Karakter visual saat ini | Editorial "kertas": latar paper, garis tipis, aksen sunrise, tanpa kartu membulat, tanpa foto. |

### Palet warna (dari `resources/css/app.css`)

| Token | Hex | Pemakaian |
| --- | --- | --- |
| `navy-950` | `#081525` | Tinta utama, blok penutup, header |
| `navy-900` | `#0e1f36` | Latar gelap sekunder |
| `navy-800` | `#172c49` | Hover tombol navy |
| `navy-500` | `#3a6396` | Aksen informasi (opsional) |
| `paper` | `#f6f2e9` | Latar utama halaman publik |
| `paper-deep` | `#efe9dc` | Latar section bergantian |
| `sunrise-700` | `#9a4a06` | Tombol CTA utama |
| `sunrise-500` | `#d97706` | Aksen/garis |
| `sunrise-300` | `#f2c185` | CTA di atas latar navy |
| `moss-700` | `#2f5a26` | Status hijau: penerimaan dibuka, anggota aktif |
| `rust-700` | `#8a2418` | Status merah: penerimaan ditutup, nonaktif |
| `white` | `#ffffff` | Teks di atas navy |

Catatan: warna status tidak boleh dipakai sebagai dekorasi — hijau selalu berarti berhasil/aktif, merah berarti berhenti/gagal.

### Tipografi

- Font: **Instrument Sans** (400, 500, 600), fallback `ui-sans-serif, system-ui`.
- Token: `--font-sans` di `resources/css/app.css`.
- **TODO:** apakah desain baru tetap memakai Instrument Sans atau ada font lain?

### Logo & aset visual

- `resources/views/components/app-logo-icon.blade.php` — ikon logo (inline SVG).
- `public/images/logo-poliwangi.svg` — logo institusi.
- `public/favicon.svg`, `public/apple-touch-icon.png`.
- **TODO:** apakah ada logo versi khusus landing, foto kampus, atau ilustrasi?

---

## 2. Teks & Konten Utama (Copywriting)

### Hero Section

- Headline (sudah dipakai): **"Temukan UKM yang cocok di Poliwangi."**
- Sub-headline (sudah dipakai): "Setiap unit kegiatan mahasiswa mencantumkan profil dan status penerimaan anggotanya, jadi kamu tahu kapan bisa mengajukan keanggotaan. Pengurus mengelola anggota dan divisi dari akun masing-masing."
- CTA utama: **"Masuk ke akun SIP-UKM"** (jika sudah login: "Buka dashboard").
- CTA sekunder: **"Lihat direktori UKM"** (anchor ke daftar UKM).
- Baris statistik di bawah hero: `X UKM aktif dari Y terdaftar, Z sedang membuka penerimaan anggota` — diambil live dari database.

**TODO:** apakah headline dan sub-headline ini dipertahankan, atau mau versi baru untuk landing?

### Fitur / Layanan

Semua fitur di bawah **sudah ada** di aplikasi, jadi aman dijadikan isi landing.

| Fitur | Deskripsi singkat |
| --- | --- |
| Direktori & profil UKM | Daftar UKM aktif lengkap dengan deskripsi, visi, misi, dan divisi, plus status penerimaan anggota. |
| Pengajuan keanggotaan | Mahasiswa mengirim pengajuan saat penerimaan dibuka, lalu memantau statusnya sampai diterima atau ditolak. |
| Pengelolaan anggota & divisi | Pengurus UKM mengatur anggota, divisi, dan pengurus lain langsung dari akun masing-masing. |
| Kegiatan UKM | Pengurus membuat dan mempublikasikan kegiatan; mahasiswa mendaftar selama jadwal pendaftaran dibuka dan kuota tersedia. |
| Tiket & presensi | Setiap peserta mendapat tiket acara, dan pengurus mencatat kehadiran lewat kode tiket/QR. |
| Pemantauan Kemahasiswaan | Bagian Kemahasiswaan memantau pengajuan anggota lintas UKM dalam satu halaman hanya-baca. |
| Akun & keamanan | Registrasi mandiri, verifikasi email, reset password, autentikasi dua faktor, dan passkey. |

**TODO:** fitur mana yang mau ditonjolkan (maksimal 6), dan apakah perlu tambahan seperti "tema terang/gelap" atau "multi-perangkat"?

### Social Proof

- Statistik dinamis yang sudah tersedia: total UKM, UKM aktif, jumlah yang membuka penerimaan.
- Daftar UKM terdaftar bisa dipakai sebagai "partner" (diambil dari database, bukan karangan).
- Testimoni: **TODO** — belum ada. Jangan diisi fiktif; kalau perlu, kumpulkan 2–3 kutipan asli dari pengurus/mahasiswa.
- Angka lain (jumlah anggota, kegiatan, tiket): **TODO** — bisa dihitung dari database kalau mau ditampilkan.

### FAQ

Usulan pertanyaan (jawaban sudah sesuai alur aplikasi, tinggal dikonfirmasi):

1. **Apa itu SIP-UKM?** Sistem informasi pengelolaan UKM Politeknik Negeri Banyuwangi.
2. **Siapa yang boleh membuat akun?** Mahasiswa, pengurus UKM, dan Bagian Kemahasiswaan; pendaftaran akun terbuka dari halaman masuk.
3. **Apakah pendaftaran UKM berbayar?** Tidak. Layanan ini bagian dari sistem kampus.
4. **Kapan saya bisa mengajukan anggota?** Hanya saat UKM membuka penerimaan anggota; statusnya terlihat di direktori.
5. **Bagaimana cara mendapat tiket acara?** Daftar kegiatan saat pendaftaran dibuka; tiket diterbitkan pengurus UKM dan muncul di menu "Tiket Saya".
6. **Lupa password?** Gunakan tautan reset password di halaman masuk.

**TODO:** tambah/ubah pertanyaan sesuai kebutuhan, dan konfirmasi jawaban nomor 3.

### Pricing

Tidak ada paket harga — aplikasi internal kampus dan gratis untuk mahasiswa. **TODO:** apakah tetap perlu section "Gratis untuk mahasiswa Poliwangi" atau section ini dihilangkan?

### Footer

- Tautan yang sudah ada: Katalog UKM, Masuk, Buat akun.
- **TODO:** tautan tambahan yang belum tersedia di aplikasi: Kebijakan Privasi, Kontak Bagian Kemahasiswaan (email/telepon), Instagram kampus.
- Copyright saat ini: "SIP-UKM, Sistem Informasi Pengelolaan UKM — Politeknik Negeri Banyuwangi, {tahun}".

---

## 3. Target Audiens & Tujuan

| Audiens | Kebutuhan utama | Aksi yang diinginkan |
| --- | --- | --- |
| Mahasiswa | Menemukan UKM yang cocok, tahu kapan penerimaan dibuka, mendaftar kegiatan | Buat akun / masuk, lalu ajukan keanggotaan |
| Pengurus UKM | Mengelola anggota, divisi, kegiatan, peserta, dan presensi | Masuk ke dashboard pengurus |
| Bagian Kemahasiswaan | Memantau pengajuan dan data UKM lintas unit | Masuk ke dashboard Kemahasiswaan |

- **Aksi utama landing page:** registrasi akun baru (untuk pengunjung) dan masuk (untuk pengguna lama).
- **Aksi sekunder:** melihat direktori UKM tanpa akun (datanya sudah tampil publik di halaman ini).
- **TODO:** metrik keberhasilan, misalnya jumlah akun baru per bulan atau jumlah pengajuan anggota.

---

## 4. Struktur / Kode Saat Ini

File: `resources/views/welcome.blade.php` (sudah berfungsi, memakai data nyata dari database).

Urutan section saat ini:

1. Header lengket: logo, toggle tema, tautan Masuk/Buat akun.
2. Hero: headline, sub-headline, dua CTA, statistik UKM.
3. Direktori UKM: daftar dua kolom dengan logo/inisial dan label penerimaan (hijau dibuka, merah ditutup).
4. Alur 3 langkah: buat akun → baca profil UKM → kirim pengajuan.
5. Penutup blok navy: ajakan masuk, CTA "Masuk" dan "Buat akun".
6. Footer: nama sistem dan institusi.

Yang belum ada: foto/ilustrasi, testimoni, halaman kebijakan privasi, halaman kontak, dan pricing.

**TODO:** apakah landing page baru **menggantikan** `welcome.blade.php`, atau halaman terpisah (mis. `/promo`)? Data live (statistik + direktori) sebaiknya tetap dipertahankan.

---

## 5. Referensi Desain (diisi nanti)

Tempel tautan atau nama file referensi di sini, lalu tulis bagian mana yang disukai.

| Referensi | Jenis (link/gambar) | Yang disukai | Catatan |
| --- | --- | --- | --- |
|  |  |  |  |
|  |  |  |  |

Hal yang perlu kamu tentukan dari referensi:

- [ ] Gaya layout: editorial bergaris (seperti sekarang), kartu, atau full-bleed?
- [ ] Ada foto/ilustrasi atau tetap tipografi saja?
- [ ] Warna: tetap paper/navy/sunrise, atau palet baru?
- [ ] Panjang halaman: satu layar, atau lengkap (hero → fitur → social proof → FAQ → CTA)?
- [ ] Perlu versi tema gelap?

---

## 6. Checklist Sebelum Mulai Desain

- [ ] Tagline final
- [ ] Headline & sub-headline final
- [ ] CTA utama disepakati (daftar akun vs masuk)
- [ ] Daftar fitur final (maksimal 6)
- [ ] Statistik/angka yang boleh ditampilkan
- [ ] Testimoni asli (atau diputuskan tidak ada)
- [ ] FAQ final
- [ ] Keputusan section pricing
- [ ] Tautan footer & kontak resmi
- [ ] Referensi desain dilampirkan
- [ ] Keputusan: ganti `welcome.blade.php` atau halaman baru

---

## 7. Keputusan yang Saya Butuhkan dari Kamu

1. Tagline dan headline final.
2. Aksi utama: **buat akun** atau **masuk**?
3. Apakah ada foto/aset visual yang akan dipakai?
4. Apakah testimoni dan pricing ditampilkan?
5. Landing page menggantikan halaman publik sekarang atau halaman terpisah?
6. Referensi desain yang kamu maksud (link atau gambar).
