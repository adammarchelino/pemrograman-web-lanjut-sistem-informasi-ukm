# Kontrak REST API SIP-UKM

Dokumen kerja antara klien web (Laravel) dan backend (Node.js/Express).
Dipakai oleh: Wildan (backend), Adam (klien web), Rizky (klien mobile).

Status: **usulan awal**. Perubahan harus disetujui pemilik endpoint.

## 1. Aturan umum

- Format data: JSON (`Content-Type: application/json`).
- Alamat dasar (development): `http://127.0.0.1:3000`.
- Semua endpoint kecuali `/api/login` wajib memakai header
  `Authorization: Bearer <token>`.
- Respons sukses selalu memakai bentuk:

```json
{
  "status": "success",
  "data": { }
}
```

- Respons daftar boleh memakai `"data": [ ... ]` atau bentuk paginator
  Laravel `"data": { "data": [ ... ], "current_page": 1 }`. Klien web
  menerima keduanya.
- Respons gagal memakai bentuk:

```json
{
  "status": "error",
  "message": "Data tidak valid",
  "errors": { "nama": ["Nama wajib diisi"] }
}
```

- Kode status yang dipakai: `200`, `201`, `400`, `401`, `403`, `404`,
  `422`, `500`.

## 2. Autentikasi

### POST /api/login

Request:

```json
{ "email": "web@sip-ukm.test", "password": "rahasia" }
```

Response `200`:

```json
{
  "status": "success",
  "data": {
    "token": "<jwt>",
    "token_type": "Bearer",
    "expires_in": 3600,
    "user": { "id": 9, "name": "Klien Web", "role": "kemahasiswaan" }
  }
}
```

Catatan: klien web memakai akun layanan (role `kemahasiswaan`), bukan akun
pribadi, karena password Laravel disimpan sebagai hash.

## 3. Data UKM

Model data (kolom database `ukm`):

| Kolom | Tipe | Aturan |
| --- | --- | --- |
| `id` | integer | dibaca saja |
| `nama` | string(150) | wajib, unik |
| `deskripsi` | text | wajib |
| `email_kontak` | string | opsional |
| `nomor_kontak` | string(30) | opsional |
| `status` | enum | `aktif` atau `nonaktif` |
| `status_pendaftaran_anggota` | enum | `dibuka` atau `ditutup` |

### GET /api/ukm

Query opsional: `?search=&status=&status_pendaftaran_anggota=`.
Akses: `kemahasiswaan`, `pengurus_ukm`, `mahasiswa` (hanya baca).

### GET /api/ukm/{id}

Akses: semua role yang login. `404` bila tidak ada.

### POST /api/ukm

Akses: `kemahasiswaan`. Response `201` berisi data baru.

### PUT /api/ukm/{id}

Akses: `kemahasiswaan`. Response `200` berisi data terbaru.

Tidak ada `DELETE /api/ukm/{id}` karena aplikasi web juga tidak menyediakan
hapus UKM (hanya aktif/nonaktif).

## 4. Rencana endpoint lanjutan

Endpoint ini milik anggota lain. Klien web hanya memakainya bila disetujui.

| Method | Endpoint | Fungsi | Pemilik data |
| --- | --- | --- | --- |
| GET | `/api/acara` | Daftar acara UKM | Tri |
| POST | `/api/acara/{id}/registrasi` | Pendaftaran peserta dari mobile | Tri |
| POST | `/api/presensi/verify` | Validasi tiket dan catat kehadiran | Hasbi |

## 5. Pemetaan ke kode klien web

| Berkas | Fungsi |
| --- | --- |
| `config/services.php` → `sip_ukm_api` | alamat, timeout, kredensial, umur token |
| `app/Services/Api/ApiClient.php` | HTTP, token, ubah galat jadi `ApiException` |
| `app/Services/Api/AuthApiService.php` | login ke `/api/login`, simpan token di cache |
| `app/Services/Api/UkmApiService.php` | baca dan tulis data UKM lewat API |
| `app/Livewire/Integrasi/Ukm.php` | halaman `/integrasi/ukm` |
