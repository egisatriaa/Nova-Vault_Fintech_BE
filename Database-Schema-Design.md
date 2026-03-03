Table users {
id bigint [pk, increment]
account_number varchar(10) [unique, not null]
full_name varchar(100) [not null]
username varchar(50) [not null, unique]
email varchar(150) [not null, unique]
phone varchar(20) [unique]
password_hash varchar(255) [not null] // renamed from 'password' for clarity
pin_hash varchar(255) [not null] // 6-digit PIN for transaction authorization
status varchar(20) [default: "active"] // active, suspended
created_at timestamp
updated_at timestamp
deleted_at timestamp [null] // soft delete
}

Table wallets {
id bigint [pk, increment]
user_id bigint [not null, unique]
currency varchar(10) [default: "IDR"]
balance bigint unsigned [not null, default: 0] // in smallest currency unit (sen)
locked_balance bigint unsigned [not null, default: 0] // for pending transactions
version int [default: 0] // optimistic locking
created_at timestamp
updated_at timestamp
}

Table transactions {
id bigint [pk, increment]
user_id bigint [not null] // initiator of the transaction
type varchar(30) [not null] // topup, transfer_out, transfer_in, withdrawal, payment
amount bigint unsigned [not null]
fee bigint unsigned [default: 0]
status varchar(20) [not null] // pending, success, failed
reference_code varchar(150) [unique] // global unique transaction code
idempotency_key varchar(150) [unique] // prevent duplicate requests
description varchar(255)
created_at timestamp
updated_at timestamp
}

Table ledger_entries {
id bigint [pk, increment]
transaction_id bigint [not null]
wallet_id bigint [not null]
entry_type varchar(10) [not null] // debit, credit
amount bigint unsigned [not null]
balance_after bigint unsigned [not null] // snapshot saldo setelah entry ini
description varchar(255)
created_at timestamp
}

Table payment_providers {
id bigint [pk, increment]
name varchar(100) [not null] // Midtrans, Xendit, etc.
merchant_id varchar(100)
api_key_encrypted text [null] // encrypted credentials
is_sandbox boolean [default: true]
is_active boolean [default: true]
created_at timestamp
updated_at timestamp
}

Table payment_methods {
id bigint [pk, increment]
provider_id bigint [not null]
name varchar(100) [not null] // VA BCA, QRIS, Gopay, etc.
code varchar(50) [unique] // internal code: 'midtrans_va_bca', 'midtrans_qris'
is_active boolean [default: true]
created_at timestamp
}

Table topup_requests {
id bigint [pk, increment]
user_id bigint [not null]
transaction_id bigint [unique] // one-to-one with transactions
provider_id bigint [not null]
method_id bigint [not null]
external_id varchar(150) [unique] // Midtrans order_id
snap_token varchar(255) [null] // for Snap UI
payment_type varchar(50) [null] // bank_transfer, gopay, qris
va_number varchar(50) [null] // virtual account number
amount bigint unsigned [not null]
status varchar(20) [not null] // pending, success, expired, failed
expired_at timestamp [null]
signature_key varchar(255) [null] // for webhook verification
raw_response json [null] // log Midtrans webhook payload
created_at timestamp
updated_at timestamp
}

Table withdrawals {
id bigint [pk, increment]
user_id bigint [not null]
transaction_id bigint [unique]
bank_name varchar(100) [not null]
account_number varchar(50) [not null]
account_holder_name varchar(100) [not null]
amount bigint unsigned [not null]
fee bigint unsigned [default: 0]
status varchar(20) [not null] // pending, processed, rejected
proof_image_url varchar(255) [null] // admin upload bukti transfer
processed_by bigint [null] // admin user ID who processed
processed_at timestamp [null]
created_at timestamp
updated_at timestamp
}

// Relationships
Ref: wallets.user_id > users.id
Ref: transactions.user_id > users.id
Ref: ledger_entries.transaction_id > transactions.id
Ref: ledger_entries.wallet_id > wallets.id
Ref: payment_methods.provider_id > payment_providers.id
Ref: topup_requests.user_id > users.id
Ref: topup_requests.transaction_id > transactions.id
Ref: topup_requests.provider_id > payment_providers.id
Ref: topup_requests.method_id > payment_methods.id
Ref: withdrawals.user_id > users.id
Ref: withdrawals.transaction_id > transactions.id
