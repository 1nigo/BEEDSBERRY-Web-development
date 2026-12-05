USE beedsberry_db;

CREATE TABLE IF NOT EXISTS login_attempts (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    portal         ENUM('customer', 'admin') NOT NULL,
    identifier     VARCHAR(255) NOT NULL,
    ip_address     VARCHAR(45)  NOT NULL DEFAULT '',
    failed_count   INT NOT NULL DEFAULT 0,
    last_failed_at DATETIME NULL,
    locked_until   DATETIME NULL,
    UNIQUE KEY uq_login_portal_identifier (portal, identifier)
);
