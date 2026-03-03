# 🏦 Nova Wallet Backend

Nova Wallet adalah aplikasi Financial Technology (FinTech) berbasis E-Wallet yang dirancang dengan prinsip:

- Security First
- ACID Compliance
- Double-Entry Accounting
- Idempotent Financial Processing
- Scalable Architecture

Backend dibangun menggunakan Laravel 12.x dan dirancang untuk memenuhi seluruh Requirement Exam serta arsitektur produksi fintech-grade.

---

# 📌 1. Overview

Nova Wallet adalah sistem e-wallet modern yang mendukung:

- Registrasi dan Login
- Manajemen Saldo
- Top-up
- Transfer antar user
- Riwayat transaksi
- Sistem ledger double-entry
- Pencegahan double spending

---

# ⚙️ 2. Tech Stack

| Layer                  | Technology                    |
| ---------------------- | ----------------------------- |
| Backend                | PHP 8.2                       |
| Framework              | Laravel 12.x                  |
| Database               | MySQL / SQLite                |
| Authentication         | Laravel Sanctum               |
| Code Style             | PSR-12 + Laravel Pint         |
| Frontend (Integration) | Next.js(React JSX) + Tailwind |

---

# 🏗 3. System Architecture

## 3.1 Architecture Principles

- Service Layer Pattern
- Thin Controller
- ACID Transaction
- Pessimistic Locking
- Double-Entry Ledger
- Idempotent API

---

## 3.2 Core Modules

- Auth Module
- Wallet Service
- Transaction Service
- Ledger Service
- Idempotency Guard
- Exception Handler

---

# 🗄 4. Database Design

## 4.1 Money Representation

Semua nominal menggunakan:

```

BIGINT UNSIGNED

```

Alasan:

- Tidak ada floating-point error
- Integer only sesuai requirement
- Fintech standard practice

---

## 4.2 Tables Overview

### users

- id
- full_name
- username (unique)
- email (unique)
- phone
- password_hash
- pin_hash
- status
- timestamps
- soft delete

---

### wallets

- id
- user_id (unique)
- currency
- balance (bigint unsigned)
- locked_balance (bigint unsigned)
- timestamps

---

### transactions

- id
- user_id
- type (topup, transfer, withdrawal, payment)
- amount (bigint unsigned)
- fee (bigint unsigned)
- status (pending, success, failed)
- reference_code (unique)
- idempotency_key (unique)
- description
- timestamps

---

### ledger_entries

- id
- transaction_id
- wallet_id
- entry_type (debit / credit)
- amount
- balance_after
- description
- timestamp

---

### topup_requests (V2 ready)

### withdrawals

### payment_providers

### payment_methods

---

# 💰 5. Double-Entry Accounting Model

Semua transaksi menghasilkan minimal 2 ledger entry:

### Topup (External Funding)

- User Wallet → Credit
  _(Debit dicatat di level Gateway External, tidak membatasi/memotong likuiditas System Internal)_

### Transfer

- Sender Wallet → Debit
- Receiver Wallet → Credit

Total Debit = Total Credit (Always Balanced)

---

# 🔁 6. Idempotency Strategy

## 6.1 Purpose

Mencegah double execution akibat:

- Double click
- Network retry
- Timeout

## 6.2 Implementation

- Frontend mengirim UUID `idempotency_key`
- Dicek sebelum DB Transaction
- Field UNIQUE di database
- Jika sudah ada → return existing transaction

---

# 🔐 7. Concurrency & ACID Compliance

## 7.1 Database Transaction

Semua mutasi uang menggunakan:

```

DB::transaction()

```

Rollback otomatis jika terjadi exception.

---

## 7.2 Row Locking

Digunakan:

```

->lockForUpdate()

```

Untuk mencegah:

- Race condition
- Negative balance
- Double spending

---

# 🔑 8. Authentication & Security

## 8.1 Laravel Sanctum

- Login & Register
- Protected route: auth:sanctum

---

## 8.2 HttpOnly Cookie Strategy

- Token tidak dikirim di response body
- Disimpan sebagai httpOnly cookie
- Aman dari XSS

Frontend wajib menggunakan:

```

withCredentials: true

```

---

# 🛡 9. Validation Rules

Strict Validation:

- required
- integer
- min:1
- tidak boleh negatif
- tidak boleh string
- saldo tidak boleh kurang

---

# 📦 10. Standard API Response Format

## Success Response

```json
{
  "success": true,
  "message": "Transfer success",
  "data": {...}
}
```

## Error Response

```json
{
    "success": false,
    "message": "Validation Error",
    "errors": {
        "amount": ["Amount must be greater than 0."]
    }
}
```

---

# 🌐 11. API Endpoints

| Method | Endpoint          | Description         | Auth |
| ------ | ----------------- | ------------------- | ---- |
| POST   | /api/register     | Register user       | No   |
| POST   | /api/login        | Login user          | No   |
| GET    | /api/user         | Get user data       | Yes  |
| GET    | /api/wallet       | Get wallet balance  | Yes  |
| POST   | /api/topup        | Topup balance       | Yes  |
| POST   | /api/transfer     | Transfer to user    | Yes  |
| GET    | /api/transactions | Transaction history | Yes  |

### Request Payload Details (For Frontend Integration)

**1. POST `/api/register`**

```json
{
    "full_name": "John Doe",
    "username": "johndoe",
    "email": "john@example.com",
    "phone": "+6281234567890",
    "password": "password123",
    "pin": "123456"
}
```

**2. POST `/api/login`**

```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

**3. POST `/api/topup`**

> ⚠️ **Wajib:** Frontend harus men-generate UUID secara lokal untuk `idempotency_key` setiap kali user submit.

```json
{
    "amount": 50000,
    "idempotency_key": "123e4567-e89b-12d3-a456-426614174000"
}
```

**4. POST `/api/transfer`**

> ⚠️ **Wajib:** Generate `idempotency_key` baru untuk mencegah double transfer.

```json
{
    "to_account_number": "7880635037",
    "amount": 15000,
    "idempotency_key": "987e6543-e21b-34d3-b789-426614174111",
    "description": "Bayar makan siang"
}
```

---

# 🚀 12. Setup & Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed --seeder=SystemUserSeeder
php artisan serve
```

---

# 🧪 13. Testing Strategy

- Manual API Testing (Postman / Thunder Client)
- Concurrency scenario test
- Double click simulation
- Insufficient balance test

---

# 🏆 14. Requirement Compliance Checklist

## Requirement 1

- [x] Auth
- [x] Wallet
- [x] Topup
- [x] Transfer
- [x] DB Transaction
- [x] Validation ketat
- [x] Middleware auth
- [x] HTTP status standard

## Requirement 2

- [x] BIGINT monetary
- [x] Double-entry ledger
- [x] Idempotency
- [x] Row locking
- [x] HttpOnly cookie
- [x] Service layer

---

# 📈 15. Scalability Plan (Future V2)

- Payment Gateway Integration
- Webhook Handler
- Multi-currency
- Withdrawal Automation
- Audit Log Expansion
- Fraud Detection Layer

---

# 📌 16. Conclusion

Nova Wallet backend telah dibangun dengan prinsip keamanan, konsistensi data, dan integritas finansial yang tinggi.

Sistem ini:

- ACID compliant
- Race-condition safe
- Double-spend protected
- Audit-ready
- Production-scalable
