# Kontrak REST API SIP-UKM (Express)

Dokumen kerja antara klien web (Laravel) dan klien mobile (Flutter) terhadap
backend Express. Sumber kebenaran: `openapi_sip_ukm.yaml` dan
`express_js/docs/ENDPOINTS.md`.

Status: **sesuai kode Express yang ada di repo**.

## 1. Aturan umum

- Format data: JSON (`Content-Type: application/json`).
- Alamat dasar (development): `http://127.0.0.1:3000`.
- Path lengkap memakai awalan `/api`, jadi klien memanggil
  `http://127.0.0.1:3000/api/ukm`.
- Emulator Android memakai `http://10.0.2.2:3000/api`.
- Respons sukses:

```json
{ "success": true, "message": "Daftar UKM berhasil diambil.", "data": [] }
```

- Respons gagal:

```json
{ "success": false, "message": "UKM tidak ditemukan." }
```

- `data` berisi array langsung untuk daftar, dan objek langsung untuk detail.
  Tidak ada pembungkus paginator.
- Kode status yang dipakai: `200`, `201`, `400`, `401`, `403`, `404`, `409`,
  `422`, `500`.
- Ada rate limit 300 permintaan per 15 menit untuk seluruh `/api`.

## 2. Autentikasi

### POST /api/auth/login

Request:

```json
{ "email": "pengurus@contoh.test", "password": "rahasia" }
```

Response `200`:

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token": "<jwt>",
    "token_type": "Bearer",
    "expires_in": "8h",
    "user": { "id": 5, "name": "Nama", "role": "mahasiswa" }
  }
}
```

- `401` bila email atau password salah.
- `403` bila akun dinonaktifkan.
- Password diperiksa dengan `bcrypt.compare`, jadi klien web memakai akun
  layanan (role sesuai kebutuhan), bukan akun pribadi yang hash-nya tidak
  diketahui.

### Endpoint berpelindung

Kirim header `Authorization: Bearer <token>`.
`401` bila token hilang, salah, atau kedaluwarsa.

- `GET /api/auth/me`
- `POST /api/auth/logout`

## 3. Data UKM

### GET /api/ukm

Publik (tanpa token). Hanya UKM dengan `status = 'aktif'`, urut nama.
Response `data` berisi array objek UKM.

### GET /api/ukm/{id}

Publik. `404` bila tidak ada atau tidak aktif.

### GET /api/ukm/{id}/divisi

Daftar divisi: `{ "id", "ukm_id", "nama" }`. `404` bila UKM tidak ada.

### GET /api/ukm/{id}/kegiatan

Kegiatan UKM yang berstatus `dipublikasikan`.

### Model data UKM

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | integer | dibaca saja |
| `nama` | string | nama UKM |
| `logo` | string/null | |
| `sk_nomor` | string/null | |
| `sk_tanggal` | date/null | |
| `deskripsi` | text/null | |
| `visi` | text/null | |
| `misi` | text/null | |
| `email_kontak` | string/null | |
| `nomor_kontak` | string/null | |
| `status` | string | `aktif` atau `nonaktif` |
| `status_pendaftaran_anggota` | string | `dibuka` atau `ditutup` |
| `pendaftaran_anggota_dibuka_pada` | datetime/null | |
| `pendaftaran_anggota_ditutup_pada` | datetime/null | |
| `created_at`, `updated_at` | datetime | hanya pada daftar |

**Endpoint tulis (role `kemahasiswaan`):**

- `POST /api/ukm` → `201`, data UKM baru.
- `PUT /api/ukm/{id}` → `200`, data terbaru. Field yang tidak dikirim memakai nilai lama.
- `DELETE /api/ukm/{id}` → `200`. `409` bila UKM masih punya kegiatan, pendaftaran, keanggotaan, atau divisi.

Validasi: `nama` wajib (maks 150), `deskripsi` wajib, `email_kontak` harus email,
`nomor_kontak` maks 30, `status` ∈ {aktif, nonaktif}, `status_pendaftaran_anggota`
∈ {dibuka, ditutup}. Pelanggaran → `422`.

Jalur bukti dua arah:
- Web → mobile: UKM ditambah/diubah/dihapus lewat halaman web `/integrasi/ukm`
  (memakai API), lalu tampil di aplikasi mobile.
- Mobile → web: mahasiswa mengajukan keanggotaan atau mendaftar kegiatan lewat
  mobile (API), lalu data tampil di halaman web.

## 4. Endpoint lain

| Method | Endpoint | Akses | Fungsi |
| --- | --- | --- | --- |
| GET | `/api/health` | publik | cek API dan database |
| GET | `/api/kegiatan` | publik | daftar kegiatan; filter `ukm_id`, `search` |
| GET | `/api/kegiatan/{id}` | publik | detail kegiatan |
| POST | `/api/pendaftaran-anggota` | mahasiswa | ajukan keanggotaan; `ukm_id`, `jawaban_formulir` |
| GET | `/api/pendaftaran-anggota/saya` | mahasiswa | riwayat pengajuan |
| GET | `/api/pendaftaran-anggota/{id}` | mahasiswa | detail pengajuan |
| POST | `/api/registrasi-kegiatan` | mahasiswa | daftar kegiatan; `kegiatan_id` |
| GET | `/api/registrasi-kegiatan/saya` | mahasiswa | riwayat registrasi |
| GET | `/api/tiket` | mahasiswa | tiket milik sendiri |
| GET | `/api/tiket/{kode}` | mahasiswa | detail tiket |
| GET | `/api/profil` | token | profil sendiri |
| PUT | `/api/profil` | token | ubah nama profil |

Jalur bukti dari mobile ke web: `POST /api/pendaftaran-anggota` menulis ke
database yang sama, lalu data pengajuan tampil di halaman web
`/kemahasiswaan/pengajuan-anggota`.

## 5. Pemetaan ke kode klien web

| Berkas | Fungsi |
| --- | --- |
| `config/services.php` → `sip_ukm_api` | alamat, timeout, kredensial, umur token |
| `app/Services/Api/ApiClient.php` | HTTP, token, ubah galat jadi `ApiException` |
| `app/Services/Api/AuthApiService.php` | login ke `/api/auth/login`, simpan token di cache |
| `app/Services/Api/UkmApiService.php` | baca dan tulis UKM, divisi, dan kegiatan lewat API |
| `app/Livewire/Integrasi/Ukm.php` | halaman `/integrasi/ukm` |

## 6. Isi `.env` klien web

```env
SIP_UKM_API_URL=http://127.0.0.1:3000
SIP_UKM_API_EMAIL=akun-layanan@contoh.test
SIP_UKM_API_PASSWORD=rahasia
```
