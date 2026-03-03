# 🏦 Nova Wallet – Backend Documentation

## 📌 Overview App

**Nova Wallet** adalah aplikasi Financial Technology (FinTech) berbasis E-Wallet yang dirancang sebagai platform keuangan digital modern dan scalable.

Nama “Nova” memiliki arti *ledakan finansial digital* — merepresentasikan transformasi sistem keuangan tradisional menuju ekosistem finansial berbasis teknologi.

Nova Wallet terinspirasi dari aplikasi seperti:

* Dana
* OVO
* GoPay

Namun dikembangkan dengan pendekatan arsitektur modern yang:

* Scalable
* Secure
* Fintech-grade accounting
* Web3-ready (future crypto integration)

Fokus utama:

* Security first
* Daily financial use
* Strict validation
* Transaction safety
* Double-entry ledger system

---

# ⚙ Tech Stack

| Layer          | Technology                     |
| -------------- | ------------------------------ |
| Backend        | PHP 8.2                        |
| Framework      | Laravel 12.x                   |
| Database       | MySQL                          |
| Auth           | Laravel Sanctum                |
| Frontend       | Next.js (React JSX) + Tailwind |
| Code Formatter | Laravel Pint 1.24              |

---

# 🏗 System Architecture Overview

Nova Wallet menggunakan pendekatan modular:

* Auth Module
* Wallet Service
* Transaction Service
* Ledger Service
* Payment Service (V2 scalable)
* Webhook Handler (future)
* Database ACID Transaction

Core principle:

> Semua perubahan saldo wajib melalui ledger dan database transaction.

---

# 📂 Important Folder Structure (Laravel)

```
app/
 ├── Http/
 │    ├── Controllers/
 │    ├── Requests/
 │    └── Middleware/
 ├── Models/
 ├── Services/
 ├── Exceptions/
database/
 ├── migrations/
routes/
 ├── api.php
```

### 📌 Folder Explanation

### app/Models

Berisi:

* User
* Wallet
* Transaction
* LedgerEntry
* TopupRequest
* Withdrawal

### app/Services

Berisi business logic:

* WalletService
* TransferService
* TransactionService
* PaymentService

Business logic tidak ditulis langsung di controller.

---

### app/Http/Requests

Form validation class:

* RegisterRequest
* TransferRequest
* TopupRequest

Validation dipisah dari controller.

---

### app/Http/Controllers

Hanya meng-handle:

* Request
* Response
* Call service layer

Tidak berisi logic transaksi berat.

---

### routes/api.php

Semua endpoint API didefinisikan di sini dan diproteksi Sanctum middleware.

---



# 🧾 Database Design Summary

Menggunakan:

* BIGINT UNSIGNED untuk semua nominal (integer only)
* Double-entry accounting
* Idempotency key
* Locked balance
* ACID transaction
* Foreign key constraint

Saldo tidak boleh minus karena:

* Tipe unsigned
* Validasi backend
* DB transaction
* Row locking

---

# 🔐 Authentication (Requirement 1)

### Register

POST /api/register

Validation:

* email harus valid
* password minimal 8 karakter
* username unique

Response:

* 201 Created
* Sanctum Token

---

### Login

POST /api/login

Response:

* 200 OK
* Sanctum Token

Protected Routes:

* /api/wallet
* /api/topup
* /api/transfer
* /api/transactions

Menggunakan:

```
auth:sanctum
```

---

# 💰 Wallet (Requirement 1)

### GET /api/wallet

Menampilkan saldo user yang sedang login.

User tidak bisa melihat wallet user lain.

---

# 💵 Topup (Requirement 1 & 2)

### POST /api/topup

Validasi:

* required
* integer
* min:1
* tidak boleh negatif
* tidak boleh string
* tidak boleh kosong

Flow:

1. Buat transaction (pending atau success untuk MVP)
2. Insert ledger entry (credit)
3. Update wallet balance
4. Commit DB transaction

---

# 🔄 Transfer (WAJIB DB TRANSACTION)

### POST /api/transfer

Validasi:

* amount integer
* min:1
* saldo tidak boleh kurang
* user penerima harus ada

Flow Aman:

1. DB::beginTransaction()
2. Lock wallet pengirim (SELECT FOR UPDATE)
3. Cek saldo >= amount
4. Lock wallet penerima
5. Insert transaction
6. Insert ledger debit (sender)
7. Insert ledger credit (receiver)
8. Update wallet balances
9. Commit
10. Jika gagal → rollback

---

# 📊 Transactions History

GET /api/transactions

Menampilkan hanya transaksi milik user berdasarkan user_id dari token.

---

# 🛡 Strict Validation Rules (Requirement 1)

Handled by:

Laravel validation:

```
required
integer
min:1
```

Skenario invalid yang ditolak:

* ""
* "abc"
* -100
* 10.5
* simbol
* saldo tidak cukup

Return:

* 422 Unprocessable Entity
* 400 Bad Request (logic error)
* 401 Unauthorized

---

# 🔁 Idempotency (Requirement 2)

Digunakan untuk:

* Prevent double transfer
* Prevent duplicate topup

Field:

```
idempotency_key UNIQUE
```

Jika key sama:
→ system tidak memproses ulang.

---

# 📦 Standard Error Response Format

Semua error response mengikuti format:

{
  "success": false,
  "message": "Deskripsi error",
  "errors": {
    "field": ["detail error"]
  }
}

# 🔒 Security Rules

1. Semua endpoint keuangan wajib auth middleware
2. Tidak ada query berdasarkan user_id dari request
3. Selalu ambil user dari auth()->user()
4. Gunakan DB transaction untuk monetary operation
5. Gunakan row locking untuk transfer
6. Wallet row dikunci menggunakan SELECT FOR UPDATE untuk mencegah race condition.

---

# 🔐 Token Storage Strategy (Security Best Practice)

Nova Wallet menerapkan strategi penyimpanan token yang aman untuk mencegah serangan seperti:

* XSS (Cross-Site Scripting)
* Token leakage
* Session hijacking

## 🔹 Implementation Strategy

Token autentikasi disimpan menggunakan **httpOnly cookie** yang di-set langsung oleh backend Laravel.

Token **tidak disimpan di localStorage atau sessionStorage**.

---

## 🔹 Implementation Flow

1. User login melalui endpoint `/api/login`
2. Backend menghasilkan Sanctum token
3. Backend mengirim token dalam response header sebagai:

   * httpOnly cookie
   * secure (jika production HTTPS)
   * sameSite=Strict/Lax
4. Frontend tidak menyimpan token secara manual.
5. Axios dikonfigurasi menggunakan:

```
withCredentials: true
```

---

## 🔹 Security Flags

| Flag     | Function                             |
| -------- | ------------------------------------ |
| httpOnly | Mencegah akses token dari JavaScript |
| secure   | Hanya dikirim melalui HTTPS          |
| sameSite | Mencegah CSRF attack                 |

---

## 🔹 Compliance With Requirement

Requirement:

> Token Storage Strategy 

Nova Wallet:

* Tidak menyimpan token di localStorage
* Menggunakan httpOnly cookie
* Mengikuti best practice SPA security

# 🎨 Coding Style & Naming Conventions

## Naming Convention

* Table: plural snake_case
* Column: snake_case
* Model: PascalCase (User, Wallet)
* Controller: PascalCaseController
* Service: PascalCaseService
* Method: camelCase

---

## Coding Standard

* PSR-12
* Laravel Pint auto format
* No business logic di controller
* Validation dipisah ke FormRequest
* Gunakan Service Layer Pattern

---

# 📜 Rules

1. Semua perubahan saldo wajib lewat DB transaction.
2. Tidak boleh update balance langsung tanpa ledger.
3. Nominal harus integer (BIGINT UNSIGNED).
4. Tidak boleh saldo minus.
5. Semua transaksi harus memiliki reference_code unik.
6. Semua request monetary harus memiliki validation ketat.
7. User tidak boleh mengakses data user lain.
8. Gunakan locking saat transfer.

---
