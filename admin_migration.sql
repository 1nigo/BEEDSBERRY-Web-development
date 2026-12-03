-- Run once on an existing beedsberry_db (after beedsberry_db.sql).
-- Adds what the admin control panel needs.
USE beedsberry_db;

-- Customers can be deactivated from /admin/customers.php
ALTER TABLE users
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER password_hash;

-- Product management: series and bead types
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

-- Seed with the values currently hard-coded in order.php / process_order.php
INSERT IGNORE INTO series (name) VALUES ('Pink'), ('Purple'), ('Blue'), ('Custom');
INSERT IGNORE INTO bead_types (name, extra_price) VALUES
    ('Glass', 0), ('Metal', 20), ('Acrylic', 0), ('Gemstone', 50);

-- Helpful indexes for the orders / messages lists
CREATE INDEX idx_orders_status  ON orders (status);
CREATE INDEX idx_orders_created ON orders (created_at);
CREATE INDEX idx_messages_read  ON messages (is_read);
