-- Login security migration: locks a known account for 15 minutes after three failed sign-in attempts.
-- This is safe to import more than once.
CREATE TABLE IF NOT EXISTS login_security (
    account_type ENUM('admin', 'ngo', 'user') NOT NULL,
    email VARCHAR(150) NOT NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    last_failed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (account_type, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
