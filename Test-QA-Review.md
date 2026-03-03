# 🧪 Dokumen Hasil Testing (Test-QA-Review)

Dokumen ini berisi hasil _integration test_ menyeluruh terhadap seluruh _endpoint_ Backend Nova Wallet, mencakup skenario sukses (Positive) dan gagal (Negative), beserta hasil _Response Payload_ aslinya.

---

## 1. Register API (`POST /api/register`)

### 1.1 Positive: Register Success

**Status:** `201`
**Response:**

```json
{
    "success": true,
    "message": "Registration successful",
    "data": {
        "user": {
            "id": 2,
            "account_number": "9838822324",
            "full_name": "User Test 1",
            "username": "usertest1",
            "email": "user1@test.com"
        }
    }
}
```

### 1.2 Negative: Invalid Email Format

**Status:** `422`
**Response:**

```json
{
    "success": false,
    "message": "Validation Error",
    "errors": {
        "username": ["The username has already been taken."],
        "email": ["The email field must be a valid email address."],
        "phone": ["The phone has already been taken."]
    }
}
```

## 2. Login API (`POST /api/login`)

### 2.1 Positive: Login Success

**Status:** `200`
**Response:**

```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 2,
            "account_number": "9838822324",
            "full_name": "User Test 1",
            "username": "usertest1"
        }
    }
}
```

## 3. Wallet API (`GET /api/wallet`)

### 3.1 Positive: Get Wallet Balance

**Status:** `200`
**Response:**

```json
{
    "success": true,
    "message": "Wallet fetched successfully",
    "data": {
        "wallet": {
            "id": 2,
            "currency": "IDR",
            "balance": 0,
            "locked_balance": 0
        }
    }
}
```

## 4. Topup API (`POST /api/topup`)

### 4.1 Positive: Topup Success

**Status:** `200`
**Response:**

```json
{
    "success": true,
    "message": "Topup successful",
    "data": {
        "transaction": {
            "id": 1,
            "reference_code": "TRX-TP-20260303122808-Evq6Lc",
            "amount": 50000,
            "status": "success"
        }
    }
}
```

### 4.2 Negative: Topup String Amount

**Status:** `422`
**Response:**

```json
{
    "success": false,
    "message": "Validation Error",
    "errors": {
        "amount": ["The amount field must be an integer."]
    }
}
```

### 4.3 Negative: Topup Dibawah Batas Minimum (Contoh: 5000)

**Status:** `422`
**Response:**

```json
{
    "success": false,
    "message": "Validation Error",
    "errors": {
        "amount": ["The amount field must be at least 10000."]
    }
}
```

## 5. Transfer API (`POST /api/transfer`)

### 5.1 Positive: Transfer Success

**Status:** `200`
**Response:**

```json
{
    "success": true,
    "message": "Transfer successful",
    "data": {
        "transaction": {
            "id": 2,
            "reference_code": "TRX-TR-20260303122809-IHKw9P",
            "amount": 15000,
            "status": "success"
        }
    }
}
```

### 5.2 Negative: Transfer Dibawah Batas Minimum (Contoh: 5000)

**Status:** `422`
**Response:**

```json
{
    "success": false,
    "message": "Validation Error",
    "errors": {
        "amount": ["The amount field must be at least 10000."]
    }
}
```

### 5.3 Negative: Transfer Insufficient Balance

**Status:** `400`
**Response:**

```json
{
    "success": false,
    "message": "Transfer failed: Insufficient balance."
}
```
