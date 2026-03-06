# 🏦 Nova Wallet Backend

Nova Wallet adalah aplikasi Financial Technology (FinTech) berbasis E-Wallet yang berfokus pada **Transaction Integrity, Security, dan ACID Compliance**. Backend ini dibangun menggunakan **Laravel 12.x** dengan prinsip arsitektur yang menjamin keamanan saldo pengguna dan standar aplikasi finansial profesional.

---

## 📌 1. Scope & Core Features

### 🔐 A. Authentication (Laravel Sanctum)

Sistem menggunakan autentikasi berbasis token dari **Laravel Sanctum**. Login dan Register akan menghasilkan Sanctum Token yang wajib disertakan pada request selanjutnya.

**Strict Validation Rules:**

- **Email:** Wajib berformat valid (contoh sistem menolak format seperti `user@`).
- **Password:** Minimal 8 karakter (`min:8`).
- **Username:** Wajib bersifat unik. Sistem menolak nama pengguna yang sudah terdaftar.

### 💰 B. Wallet Core Endpoints

Semua endpoint finansial dilindungi dengan middleware `auth:sanctum`. Akses secara ketat dibatasi berdasarkan `user_id` pemilik token (User A tidak dapat melihat saldo atau mutasi User B).

| Method | Endpoint            | Deskripsi                                                                                   |
| ------ | ------------------- | ------------------------------------------------------------------------------------------- |
| `GET`  | `/api/wallet`       | Melihat saldo saat ini (difilter sesuai pengguna login).                                    |
| `POST` | `/api/topup`        | Menambahkan saldo melalui payment gateway.                                                  |
| `POST` | `/api/transfer`     | Memindahkan saldo ke user lain berdasarkan nomor rekening (`account_number`).               |
| `GET`  | `/api/transactions` | Melihat riwayat mutasi (uang masuk & keluar) secara kronologis untuk pengguna bersangkutan. |

---

## 🛡 2. Security & Application Logic Requirements

### Database Transactions & ACID Compliance

Fitur Transfer dan Top-Up secara ketat dibungkus dalam blok `DB::transaction()`. Saat proses **Transfer** berlangsung, pemotongan saldo pengirim, penambahan saldo penerima, dan riwayat ledger _semuanya_ harus berhasil.
**Requirement:** Jika saldo pengirim terpotong tetapi karena suatu kegagalan / masalah jaringan uang tersebut gagal masuk ke penerima, maka sistem akan secara otomatis memicu fungsi **Rollback** mengembalikan saldo awal pengirim.

### Strict Validation (Cegah Exploitasi)

Sistem Mencegah berbagai macam kecurangan finansial:

- Saldo **tidak boleh minus** (Double-entry accounting / unsigned bigint database design).
- **Validasi Nominal Transfer / Top-Up:**
    - Menolak _string_ huruf (`abc`), mengembalikan pesan: _“Nominal harus berupa angka.”_
    - Menolak request kosong (`""`), mengembalikan pesan: _“Nominal tidak boleh kosong.”_
    - Menolak simbol non-angka (seperti titik desimal/koma/kurung). Nominal diawasi agar bernilai bilangan bulat asli (_integer_).
    - Menolak _negative input_ (Top-up/Transfer nominal negatif).
    - Terdapat limitasi untuk mencegah transfer over-limit dengan pesan: _“Nominal melebihi batas maksimum transaksi.”_
- Secara sistem arsitektur, **Tombol Submit (Frontend)** maupun Controller **tidak akan memproses transaksi** atau menyimpan data ke database jika gagal melewati validasi _FormRequest_.

### Pessimistic Locking & Idempotency

- Menggunakan `lockForUpdate()` untuk mencegah _Race Condition_ (menghindari fenomena _Double Spending_ bila pengguna secara jahat nge-spam request secara bersamaan).
- Menerapkan `idempotency_key` (berbasis `UUID`) untuk mengidentifikasi request duplikat jika terjadi kendala jaringan (API mencegah penyimpanan _Double Entry_ pada mutasi).

---

## ⚡ 3. 3rd-Party Integrations (Mail & Payment)

### 📧 Mail Notifications (Mailtrap HTTP API)

Proyek ini mengimplementasikan notifikasi email mandiri menggunakan **Mailtrap Sandbox API**.
Setiap kali terjadi proses _Top-Up_ yang dikonfirmasi atau _Transfer_ berhasil, Backend akan me-manggil API Mailtrap melalui HTTP Client (`Http::withToken()`) untuk segera mengirim notifikasi mutasi/invoice tanpa nge-block eksekusi sistem (berbayar SMTP limit ISP lokal dilewati menggunakan akses HTTP API Token).

### 💳 Payment Gateway (Midtrans Sandbox)

Layanan Top-Up dan aliran uang eksternal menggunakan **Midtrans Sandbox**.
Setiap request `POST /api/topup` akan di-hubungkan dengan API Midtrans (via Snap Server Key) untuk menghasilkan URL Pembayaran. Setelah pembayaran dikonfirmasi, Midtrans menembak Webhook ke sistem Nova-Wallet guna menyelesaikan siklus transaksi (menambah _balance_).

---

## 🚨 4. HTTP Standard Error Handlings

API merespons format standar saat terjadi kegagalan:

- **`400 Bad Request`**: Terjadi ketika pelanggaran bisnis terdeteksi (Misal: Saldo tidak cukup untuk transfer / Rekening tujuan sama dengan pengirim).
- **`401 Unauthorized`**: Pengguna belum terautentikasi (Token Sanctum tidak valid/hilang).
- **`422 Unprocessable Entity`**: Terjadi apabila validasi Input gagal.

**Format Error Response JSON:** (Detail error dijabarkan dengan spesifik dan terstruktur)

```json
{
    "success": false,
    "message": "Validasi Gagal",
    "errors": {
        "amount": [
            "Nominal tidak boleh kosong.",
            "Nominal harus berupa angka integer."
        ]
    }
}
```

---

## 🚀 5. Quick Setup & Installation

1. Clone repository backend dan jalankan installasi paket:
    ```bash
    composer install
    ```
2. Setup environment (pastikan mengisi credential `Midtrans` & `Mailtrap`):
    ```bash
    cp .env.example .env
    php artisan key:generate
    ```
3. Konfigurasi Database (MySQL/SQLite) dan Execute Logics:
    ```bash
    php artisan migrate:fresh --seed
    ```
4. Jalankan Service Server:
    ```bash
    php artisan serve
    ```
    _Note: Pada saat lokal jangan lupa untuk menyalakan NGROK/Expose untuk Midtrans Webhooks (jika diperlukan)._

---

### _Performance Note: Mengatasi N+1 Queries Problem_

Sistem ini dengan sengaja mengoptimalkan pemanggilan Database dalam memproses histori transaksi dengan menggunakan standar _Eager Loading_ `->with(['sender', 'receiver'])`. Hal ini berhasil meringankan beban puluhan query (`N+1`) yang biasanya sering dijumpai ketika developer mengambil relasi data `user` penerima saat menampilkan puluhan baris _Transactions Array_.
