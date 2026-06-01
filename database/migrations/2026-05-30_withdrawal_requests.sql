-- Run once in phpMyAdmin on your existing Hostinger database.
-- Adds the withdrawal_requests table. Safe to re-run (uses IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS withdrawal_requests (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference               VARCHAR(32) NOT NULL,
    user_id                 BIGINT UNSIGNED NOT NULL,
    wallet_id               BIGINT UNSIGNED NOT NULL,
    amount                  DECIMAL(19,4) NOT NULL,
    method                  ENUM('upi','bank') NOT NULL,
    account_holder          VARCHAR(120) NOT NULL,
    account_info            VARCHAR(255) NOT NULL,
    user_note               VARCHAR(500) DEFAULT NULL,
    status                  ENUM('pending','approved','declined') NOT NULL DEFAULT 'pending',
    decided_by_admin_id     BIGINT UNSIGNED DEFAULT NULL,
    admin_note              VARCHAR(500) DEFAULT NULL,
    hold_tx_id              BIGINT UNSIGNED DEFAULT NULL,
    reverse_tx_id           BIGINT UNSIGNED DEFAULT NULL,
    requested_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at              DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_wr_reference (reference),
    KEY idx_wr_user (user_id, status),
    KEY idx_wr_status (status, requested_at),
    KEY idx_wr_wallet (wallet_id),
    CONSTRAINT fk_wr_user   FOREIGN KEY (user_id)             REFERENCES users (id)   ON DELETE CASCADE,
    CONSTRAINT fk_wr_wallet FOREIGN KEY (wallet_id)           REFERENCES wallets (id) ON DELETE CASCADE,
    CONSTRAINT fk_wr_admin  FOREIGN KEY (decided_by_admin_id) REFERENCES users (id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
