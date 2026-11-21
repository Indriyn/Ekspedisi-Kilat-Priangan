# API CONTRACT
## Sistem Informasi Ekspedisi Kilat Priangan

---

## 1. Informasi API

| Keterangan | Nilai |
|---|---|
| Nama API | REST API Kurir |
| Base URL | `http://127.0.0.1:8000/api` |
| Format komunikasi | JSON |
| Autentikasi | Laravel Sanctum |
| Metode autentikasi | Bearer Token |
| Pengguna API | Kurir |

### Ketentuan Umum

1. Endpoint login dapat diakses tanpa autentikasi.
2. Endpoint selain login membutuhkan Bearer Token.
3. Kurir wajib mengganti password pertama kali sebelum menggunakan fitur operasional.
4. Token dikirim melalui header `Authorization: Bearer {token}`.
5. Request dan response menggunakan format JSON.
6. Pemeriksaan hak akses dan aturan bisnis dilakukan di sisi server.

### Header Request

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer {token}
```

Header `Authorization` hanya digunakan pada endpoint yang membutuhkan autentikasi.

---

## 2. Daftar Endpoint

| No. | Method | Endpoint | Fungsi | Autentikasi |
|---|---|---|---|---|
| 1 | POST | `/kurir/login` | Login kurir | Tidak |
| 2 | PUT | `/kurir/password/pertama` | Mengganti password pertama | Ya |
| 3 | PUT | `/kurir/password` | Mengganti password | Ya |
| 4 | POST | `/kurir/logout` | Logout kurir | Ya |
| 5 | GET | `/kurir/paket` | Melihat daftar paket aktif | Ya |
| 6 | GET | `/kurir/paket/{id}` | Melihat detail paket | Ya |
| 7 | PUT | `/kurir/paket/{id}/terkirim` | Menandai paket terkirim | Ya |
| 8 | PUT | `/kurir/paket/{id}/gagal-kirim` | Melaporkan gagal kirim | Ya |
| 9 | GET | `/kurir/cod` | Melihat rekap COD kurir | Ya |

---

## 3. Detail Endpoint

### API-01. Login Kurir

**Method:** `POST`

**URL:** `/kurir/login`

**Autentikasi:** Tidak diperlukan.

**Request Body:**

```json
{
    "kode_kurir": "KUR-001",
    "password": "password123"
}
```

**Validasi:**

- `kode_kurir` wajib diisi dan berupa string.
- `password` wajib diisi dan berupa string.
- Akun harus terdaftar, memiliki role Kurir, dan berstatus aktif.

**Response Berhasil (200):**

```json
{
    "success": true,
    "message": "Login berhasil. Silakan ganti password terlebih dahulu.",
    "data": {
        "access_token": "TOKEN",
        "token_type": "Bearer",
        "force_change_password": true,
        "kurir": {
            "id": 1,
            "kode_kurir": "KUR-001",
            "nama": "Nama Kurir"
        }
    }
}
```

Jika kurir sudah pernah mengganti password pertama, nilai `force_change_password` adalah `false` dan pesan respons menyesuaikan kondisi akun.

**Response Gagal (401):**

```json
{
    "success": false,
    "message": "Kode kurir atau password salah, atau akun tidak aktif.",
    "data": null
}
```

### API-02. Ganti Password Pertama

**Method:** `PUT`

**URL:** `/kurir/password/pertama`

**Autentikasi:** Bearer Token.

**Request Body:**

```json
{
    "password": "passwordbaru123",
    "password_confirmation": "passwordbaru123"
}
```

**Validasi:**

- `password` wajib diisi.
- Password minimal 8 karakter.
- `password_confirmation` harus sesuai dengan password baru.
- Hanya berlaku ketika akun masih diwajibkan mengganti password pertama.

**Response Berhasil (200):**

```json
{
    "success": true,
    "message": "Password pertama berhasil diganti.",
    "data": {
        "force_change_password": false
    }
}
```

**Response Gagal (409):**

```json
{
    "success": false,
    "message": "Password pertama sudah pernah diganti.",
    "data": null
}
```

### API-03. Ganti Password

**Method:** `PUT`

**URL:** `/kurir/password`

**Autentikasi:** Bearer Token.

**Request Body:**

```json
{
    "password_lama": "password123",
    "password": "passwordbaru123",
    "password_confirmation": "passwordbaru123"
}
```

**Validasi:**

- `password_lama` wajib diisi.
- Password lama harus sesuai dengan password akun.
- `password` wajib diisi dan minimal 8 karakter.
- `password_confirmation` harus sesuai dengan password baru.
- Kurir harus sudah mengganti password pertama.

**Response Berhasil (200):**

```json
{
    "success": true,
    "message": "Password berhasil diperbarui.",
    "data": null
}
```

### API-04. Logout Kurir

**Method:** `POST`

**URL:** `/kurir/logout`

**Autentikasi:** Bearer Token.

**Response Berhasil (200):**

```json
{
    "success": true,
    "message