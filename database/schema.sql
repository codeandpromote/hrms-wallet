-- Wallet v1 schema. Run once in phpMyAdmin (or any MySQL client).
-- Target: MySQL 8 / MariaDB 10.6+. All money columns are DECIMAL(19,4).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

-- -----------------------------------------------------
-- users
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role            ENUM('admin','user') NOT NULL DEFAULT 'user',
    name            VARCHAR(120) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    phone           VARCHAR(40)  DEFAULT NULL,
    address         VARCHAR(500) DEFAULT NULL,
    avatar_path     VARCHAR(255) DEFAULT NULL,
    status          ENUM('active','disabled') NOT NULL DEFAULT 'active',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- wallets
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS wallets (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         BIGINT UNSIGNED NOT NULL,
    wallet_number   CHAR(16) NOT NULL,
    label           VARCHAR(50) DEFAULT NULL,
    balance         DECIMAL(19,4) NOT NULL DEFAULT 0,
    currency        CHAR(3) NOT NULL DEFAULT 'INR',
    status          ENUM('active','closed') NOT NULL DEFAULT 'active',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_wallets_number (wallet_number),
    KEY idx_wallets_user (user_id),
    CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- transactions
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS transactions (
    id                      BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wallet_id               BIGINT UNSIGNED NOT NULL,
    type                    ENUM('credit','debit') NOT NULL,
    amount                  DECIMAL(19,4) NOT NULL,
    balance_after           DECIMAL(19,4) NOT NULL,
    performed_by_admin_id   BIGINT UNSIGNED DEFAULT NULL,
    note                    VARCHAR(255) DEFAULT NULL,
    reference               VARCHAR(64)  DEFAULT NULL,
    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tx_wallet (wallet_id, created_at),
    KEY idx_tx_admin (performed_by_admin_id),
    CONSTRAINT fk_tx_wallet FOREIGN KEY (wallet_id) REFERENCES wallets (id) ON DELETE CASCADE,
    CONSTRAINT fk_tx_admin  FOREIGN KEY (performed_by_admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- audit_logs
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id        BIGINT UNSIGNED DEFAULT NULL,
    action          VARCHAR(64) NOT NULL,
    target_type     VARCHAR(40) DEFAULT NULL,
    target_id       BIGINT UNSIGNED DEFAULT NULL,
    ip              VARCHAR(45) DEFAULT NULL,
    user_agent      VARCHAR(255) DEFAULT NULL,
    payload_json    JSON DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_actor (actor_id, created_at),
    KEY idx_audit_action (action),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- login_attempts (brute-force throttle)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip              VARCHAR(45) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    success         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_la_window (email, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- email_change_tokens
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS email_change_tokens (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         BIGINT UNSIGNED NOT NULL,
    new_email       VARCHAR(190) NOT NULL,
    token_hash      CHAR(64) NOT NULL,
    expires_at      DATETIME NOT NULL,
    used_at         DATETIME DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_ect_token (token_hash),
    KEY idx_ect_user (user_id),
    CONSTRAINT fk_ect_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- withdrawal_requests
-- -----------------------------------------------------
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

-- -----------------------------------------------------
-- app_meta (key/value, used for install lock)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS app_meta (
    meta_key        VARCHAR(64) NOT NULL,
    meta_value      VARCHAR(500) DEFAULT NULL,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (meta_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
