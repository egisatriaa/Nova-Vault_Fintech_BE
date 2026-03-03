CREATE TABLE `users` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) UNIQUE NOT NULL,
  `email` varchar(150) UNIQUE NOT NULL,
  `phone` varchar(20) UNIQUE,
  `password` varchar(255) NOT NULL,
  `status` varchar(20) DEFAULT 'active',
  `created_at` timestamp,
  `updated_at` timestamp
);

CREATE TABLE `wallets` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `user_id` bigint UNIQUE NOT NULL,
  `currency` varchar(10) DEFAULT 'IDR',
  `balance` decimal(20,2) NOT NULL DEFAULT 0,
  `locked_balance` decimal(20,2) NOT NULL DEFAULT 0,
  `created_at` timestamp,
  `updated_at` timestamp
);

CREATE TABLE `transactions` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `user_id` bigint NOT NULL,
  `type` varchar(30) NOT NULL,
  `amount` decimal(20,2) NOT NULL,
  `fee` decimal(20,2) DEFAULT 0,
  `status` varchar(20) NOT NULL,
  `reference_code` varchar(150) UNIQUE,
  `idempotency_key` varchar(150) UNIQUE,
  `description` varchar(255),
  `created_at` timestamp
);

CREATE TABLE `ledger_entries` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `transaction_id` bigint NOT NULL,
  `wallet_id` bigint NOT NULL,
  `entry_type` varchar(10) NOT NULL,
  `amount` decimal(20,2) NOT NULL,
  `created_at` timestamp
);

CREATE TABLE `payment_providers` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp
);

CREATE TABLE `payment_methods` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `provider_id` bigint NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp
);

CREATE TABLE `topup_requests` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `user_id` bigint NOT NULL,
  `transaction_id` bigint,
  `provider_id` bigint NOT NULL,
  `method_id` bigint NOT NULL,
  `external_id` varchar(150),
  `amount` decimal(20,2) NOT NULL,
  `status` varchar(20) NOT NULL,
  `expired_at` timestamp,
  `created_at` timestamp
);

CREATE TABLE `withdrawals` (
  `id` bigint PRIMARY KEY AUTO_INCREMENT,
  `user_id` bigint NOT NULL,
  `transaction_id` bigint,
  `bank_name` varchar(100),
  `account_number` varchar(50),
  `amount` decimal(20,2) NOT NULL,
  `status` varchar(20) NOT NULL,
  `created_at` timestamp
);

ALTER TABLE `wallets` ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

ALTER TABLE `transactions` ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

ALTER TABLE `ledger_entries` ADD FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`);

ALTER TABLE `ledger_entries` ADD FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`);

ALTER TABLE `payment_methods` ADD FOREIGN KEY (`provider_id`) REFERENCES `payment_providers` (`id`);

ALTER TABLE `topup_requests` ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

ALTER TABLE `topup_requests` ADD FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`);

ALTER TABLE `topup_requests` ADD FOREIGN KEY (`provider_id`) REFERENCES `payment_providers` (`id`);

ALTER TABLE `topup_requests` ADD FOREIGN KEY (`method_id`) REFERENCES `payment_methods` (`id`);

ALTER TABLE `withdrawals` ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

ALTER TABLE `withdrawals` ADD FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`);
