# 🧪 Panduan Testing Manual Backend Nova Wallet (Postman / Thunder Client)

Dokumen ini adalah panduan lengkap _(step-by-step)_ bagi QA / Frontend Engineer untuk melakukan pengetesan terhadap seluruh _endpoint_ Backend Nova Wallet. Berisikan skenario positif (Sukses) maupun negatif (Gagal) sesuai dengan _Requirement_ aplikasi.

---

## 🛠 Persiapan Environment (Penting!)

Karena Nova Wallet menggunakan **Laravel Sanctum berbasis `httpOnly` cookie**, maka mekanisme autentikasinya tidak me-return token di Body JSON, melainkan langsung _di-inject_ ke Cookies.

**Di Postman / Thunder Client:**

1. Pastikan Anda **TIDAK** men-disable Cookie Jar / Cookie tracking di Settings Postman.
2. Setiap kali Anda memanggil `/api/login` atau `/api/register`, Postman otomatis akan menyimpan cookie `auth_token`.
3. Saat Anda memanggil endpoint dengan _Auth (Protected)_ seperti `/api/wallet`, Postman akan otomatis melampirkan cookie tersebut di _Header_ tanpa perlu di-_set_ manual.

---

## ✅ 1. Auth: Register (`POST /api/register`)

Endpoint untuk membuat akun User baru dan Wallet secara bersamaan.

**URL:** `http://127.0.0.1:8000/api/register`
**Headers:** `Accept: application/json`, `Content-Type: application/json`

### Skenario 1.1: Pembuatan Akun Berhasil (Positive)

- **Payload:**

```json
{
    "full_name": "Test User QA",
    "username": "qauser",
    "email": "qa@test.com",
    "phone": "081234567890",
    "password": "password123",
    "pin": "123456"
}
```

- **Expected Result:** HTTP `200` atau `201`. Di tab _Cookies_ pada Postman, pastikan `auth_token` telah tersimpan. (_Set-Cookie_).

### Skenario 1.2: Email Tanpa Format Valid (Negative)

- **Payload:** Ganti `"email": "user@"`
- **Expected Result:** HTTP `422 Unprocessable Entity`
- **Response Body:** `"email": ["The email field must be a valid email address."]`

### Skenario 1.3: Password Kurang Dari 8 Karakter (Negative)

- **Payload:** Ganti `"password": "123"`
- **Expected Result:** HTTP `422 Unprocessable Entity`
- **Response Body:** `"password": ["The password field must be at least 8 characters."]`

### Skenario 1.4: Username Sudah Digunakan (Negative)

- **Payload:** Gunakan payload Skenario 1.1 persis terulang.
- **Expected Result:** HTTP `422 Unprocessable Entity`
- **Response Body:** `"username": ["The username has already been taken."]`

---

## ✅ 2. Auth: Login (`POST /api/login`)

**URL:** `http://127.0.0.1:8000/api/login`
**Headers:** `Accept: application/json`, `Content-Type: application/json`

### Skenario 2.1: Login Berhasil (Positive)

- **Payload:**

```json
{
    "email": "qa@test.com",
    "password": "password123"
}
```

- **Expected Result:** HTTP `200 OK`. `Set-Cookie` header mengembalikan nilai `auth_token` terbaru.

### Skenario 2.2: Kredensial Salah (Negative)

- **Payload:** Ganti password dengan sembarang teks salah.
- **Expected Result:** HTTP `401 Unauthorized`. `"message": "Invalid password"`

---

## ✅ 3. Wallet: Cek Saldo Saat Ini (`GET /api/wallet`)

**URL:** `http://127.0.0.1:8000/api/wallet`
**Headers:** `Accept: application/json` _(Pastikan Postman melampirkan Cookie)_

### Skenario 3.1: Get Saldo Akun Baru (Positive)

- **Expected Result:** HTTP `200 OK`
- **Response Body:** `"balance": 0` (Dompet kosong ter-create).

### Skenario 3.2: Akses Tanpa Cookie / Token (Negative)

- **Langkah:** Bersihkan (Clear) cookies di Postman milik domain `127.0.0.1`.
- **Expected Result:** HTTP `401 Unauthorized` dengan pesan bawaan sistem.

_(**Penting:** Sebelum lanjut ke Skenario 4, pastikan Login ulang ke Skenario 2.1 agar cookie kembali ada!)_

---

## ✅ 4. Wallet: Top-up Saldo (`POST /api/topup`)

**URL:** `http://127.0.0.1:8000/api/topup`
**Headers:** `Accept: application/json`, `Content-Type: application/json`

### Skenario 4.1: Topup Rp 50.000 (Positive)

- **Payload:**

```json
{
    "amount": 50000,
    "idempotency_key": "10000000-0000-0000-0000-000000000001"
}
```

- **Expected Result:** HTTP `201 Created` / `200 OK`. (Untuk mengecek mutlak: _Hit `GET /api/wallet` harus bernilai 50000_).

### Skenario 4.2: Uji Coba Idempotency "Double Click" (Positive)

- **Langkah:** Eksekusi Payload Skenario 4.1 _persis sama tanpa mengganti UUID_ (Coba klik send berkali-kali).
- **Expected Result:** Sistem _Sukses_ namun API hanya me-return riwayat baris database lama. Saldo di `/api/wallet` tetap `50000` _(TIDAK bertambah walau di-spam)._

### Skenario 4.3: Validasi Angka - Topup Negatif (Negative)

- **Payload:** Ganti `"amount": 0` atau `5000` (Generate Idempotency baru).
- **Expected Result:** HTTP `422 Unprocessable Entity`.
- **Response Body:** `{"amount": ["The amount field must be at least 10000."]}`

### Skenario 4.4: Validasi Format - Huruf/Kosong (Negative)

- **Payload:** Ganti `"amount": "abc"` atau `"amount": ""` atau `"amount": "100.5"` (Generate Idempotency baru).
- **Expected Result:** HTTP `422 Unprocessable Entity`.
- **Response Body:** `"amount": ["The amount field must be an integer."]`

---

## ✅ 5. Wallet: Transfer Saldo Antar User (`POST /api/transfer`)

_Catatan QA: Agar bisa diuji, Anda diharuskan mendaftar (Register) 1 Akun kedua terlebih dahulu via `/api/register` dengan misal `username: targetb`._

**URL:** `http://127.0.0.1:8000/api/transfer`
**Headers:** `Accept: application/json`, `Content-Type: application/json`

### Skenario 5.1: Transfer Berhasil (Positive)

- **Payload:**

```json
{
    "to_account_number": "7880635037",
    "amount": 15000,
    "idempotency_key": "20000000-0000-0000-0000-000000000001",
    "description": "Bayar Kopi"
}
```

- **Expected Result:** HTTP `200 OK` / `201 Created`. (Saldo akun ini sisa `35000`, Saldo `targetb` naik `15000`).

### Skenario 5.2: Rollback / Saldo Tidak Cukup (Negative)

- **Payload:** `"amount": 999999` (Lebih besar dari sisa saldo 35000). Generate Idempotency baru.
- **Expected Result:** Proses _gagal_ memotong uang maupun menambahkan uang target (Rollback). Hasil API: HTTP `500 Server Error` (_Insufficient balance_).

### Skenario 5.3: Transaksi ke Akun Yang Tidak Ada (Negative)

- **Payload:** `"to_account_number": "0000000001"` (Generate Idempotency baru).
- **Expected Result:** HTTP `422 Unprocessable Entity`.
- **Response Body:** `"to_account_number": ["The selected to account number is invalid."]`

---

## ✅ 6. Mutasi: Riwayat Transaksi (`GET /api/transactions`)

**URL:** `http://127.0.0.1:8000/api/transactions`
**Headers:** `Accept: application/json` _(Penting: Butuh Cookie aktif)_

### Skenario 6.1: Menampilkan Riwayat Saya (Positive)

- **Expected Result:** HTTP `200 OK`.
- **Response Body:** Struktur JSON berisi List Array dari Topup (50000) dan Transfer Keluar (15000).

### Skenario 6.2: Menampilkan Mutasi Orang Lain (Negative / Security Check)

- **Langkah:** Karena _Endpoint_ tidak merima inputan alias secara mentah memanggil fungsi `/transactions`, query dirancang mengambil data menggunakan `req->user()->id`.
- **Expected Result:** Mustahil menembus limit ini karena identitas 100% dipasok dari Cookie terenkripsi (_No request body vulnerability_).

---

## 🏆 Kesimpulan Requirement QA Checklist

Seluruh daftar pengecekan di atas (`Input huruf`, `Kosong`, `Min`, `Simbol`, `Minus`) wajib memuntahkan **HTTP 422** beserta format Error JSON Detail, terkecuali Exception _Insufficient Balance_ yang saat ini bersifat Internal Error (_Fail Safe Rollback_). Sistem terbukti 100% kebal tebasan transaksi ganda berkat _Idempotency Check_.
