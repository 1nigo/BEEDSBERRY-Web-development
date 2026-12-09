-- Run once on an existing beedsberry_db (after beedsberry_db.sql).
-- Adds what the admin control panel needs.
USE beedsberry_db;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER password_hash;

CREATE TABLE IF NOT EXISTS series (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    description VARCHAR(500) NOT NULL DEFAULT '',
    image       VARCHAR(60)  NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bead_types (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    extra_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    image       VARCHAR(60)  NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE series
    ADD COLUMN IF NOT EXISTS description VARCHAR(500) NOT NULL DEFAULT '' AFTER name,
    ADD COLUMN IF NOT EXISTS image       VARCHAR(60)  NULL AFTER description,
    ADD COLUMN IF NOT EXISTS is_active   TINYINT(1)   NOT NULL DEFAULT 1 AFTER image;

ALTER TABLE bead_types
    ADD COLUMN IF NOT EXISTS extra_price DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER name,
    ADD COLUMN IF NOT EXISTS image       VARCHAR(60)  NULL AFTER extra_price,
    ADD COLUMN IF NOT EXISTS is_active   TINYINT(1)   NOT NULL DEFAULT 1 AFTER image;

INSERT IGNORE INTO series (name) VALUES ('Pink'), ('Purple'), ('Blue'), ('Custom');
INSERT IGNORE INTO bead_types (name, extra_price) VALUES
    ('Glass', 0), ('Metal', 20), ('Acrylic', 0), ('Gemstone', 50);

CREATE INDEX IF NOT EXISTS idx_orders_status  ON orders (status);
CREATE INDEX IF NOT EXISTS idx_orders_created ON orders (created_at);
CREATE INDEX IF NOT EXISTS idx_messages_read  ON messages (is_read);
