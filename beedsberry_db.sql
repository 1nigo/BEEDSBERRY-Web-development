-- ============================================================================
--  BEEDSBERRY DATABASE
--
--  Sections
--    1. Database
--    2. Tables  (primary keys, indexes and foreign keys are inside each table)
--    3. Starting data  (admin, series, bead types, products, statuses, concerns)
--    4. Functions
--    5. Stored procedures
--    6. Triggers
--    7. Views
--
--  Table order matters: a table must exist before another table points to it.
--
--      admins   bead_types   concerns   statuses   series   users
--      login_attempts   error_logs
--      products      (-> series)
--      orders        (-> users, statuses)
--      order_items   (-> orders, series, bead_types)
--      order_status_history (-> orders)
--      payments      (-> orders)
--      messages      (-> concerns)
-- ============================================================================


-- ============================================================================
-- 1. DATABASE
-- ============================================================================
-- CREATE DATABASE IF NOT EXISTS beedsberry_db
--     CHARACTER SET utf8mb4
--     COLLATE utf8mb4_unicode_ci;

-- USE beedsberry_db;

-- SET NAMES utf8mb4;


-- ============================================================================
-- 2. TABLES
-- ============================================================================

-- ----------------------------------------------------------------------------
-- Tables that do not depend on any other table
-- ----------------------------------------------------------------------------

-- Admin accounts (admin panel login)
CREATE TABLE IF NOT EXISTS admins (
    id            INT          NOT NULL AUTO_INCREMENT,
    username      VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_username (username),
    UNIQUE KEY uq_admins_email    (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Bead materials a customer can choose (Glass, Metal, ...)
CREATE TABLE IF NOT EXISTS bead_types (
    id          INT           NOT NULL AUTO_INCREMENT,
    name        VARCHAR(50)   NOT NULL,
    extra_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image       VARCHAR(60)   NULL,
    is_active   TINYINT(1)    NOT NULL DEFAULT 1,      -- 1 = shown, 0 = hidden
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_bead_types_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Choices for the "Concern" dropdown on the contact form
CREATE TABLE IF NOT EXISTS concerns (
    id   INT         NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_concerns_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Order statuses (pending -> confirmed -> in_production -> ready -> completed)
CREATE TABLE IF NOT EXISTS statuses (
    status_id   INT         NOT NULL AUTO_INCREMENT,
    status_name VARCHAR(20) NOT NULL,

    PRIMARY KEY (status_id),
    UNIQUE KEY uq_statuses_name (status_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Bracelet series (Pink, Purple, Blue, Custom, ...)
CREATE TABLE IF NOT EXISTS series (
    id          INT          NOT NULL AUTO_INCREMENT,
    name        VARCHAR(50)  NOT NULL,
    description VARCHAR(500) NOT NULL DEFAULT '',
    image       VARCHAR(60)  NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,       -- 1 = shown, 0 = hidden
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_series_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Customer accounts
CREATE TABLE IF NOT EXISTS users (
    id            INT          NOT NULL AUTO_INCREMENT,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,     -- 1 = active, 0 = disabled
    profile_photo VARCHAR(255) NULL,
    cover_photo   VARCHAR(255) NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Failed-login tracking (locks an account after too many wrong passwords)
CREATE TABLE IF NOT EXISTS login_attempts (
    id             INT                      NOT NULL AUTO_INCREMENT,
    portal         ENUM('customer','admin') NOT NULL,
    identifier     VARCHAR(255)             NOT NULL,  -- email or username
    ip_address     VARCHAR(45)              NOT NULL DEFAULT '',
    failed_count   INT                      NOT NULL DEFAULT 0,
    last_failed_at DATETIME                 NULL,
    locked_until   DATETIME                 NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_login_portal_identifier (portal, identifier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Errors caught by the stored procedures (see sp_log_error)
CREATE TABLE IF NOT EXISTS error_logs (
    id            INT         NOT NULL AUTO_INCREMENT,
    source        VARCHAR(60) NOT NULL,                -- which procedure failed
    error_code    INT         NULL,
    error_message TEXT        NULL,
    logged_at     TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ----------------------------------------------------------------------------
-- Tables that depend on the tables above
-- ----------------------------------------------------------------------------

-- Products shown in the shop
CREATE TABLE IF NOT EXISTS products (
    id          INT           NOT NULL AUTO_INCREMENT,
    name        VARCHAR(150)  NOT NULL,
    series      VARCHAR(50)   NOT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image       VARCHAR(255)  NULL,
    description TEXT          NULL,
    is_active   TINYINT(1)    NOT NULL DEFAULT 1,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_products_name (name),

    CONSTRAINT fk_products_series
        FOREIGN KEY (series) REFERENCES series (name)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- One row per customer order
CREATE TABLE IF NOT EXISTS orders (
    id               INT           NOT NULL AUTO_INCREMENT,
    user_id          INT           NOT NULL,
    total            DECIMAL(10,2) NOT NULL,
    status           VARCHAR(20)   NOT NULL DEFAULT 'pending',
    contact_number   VARCHAR(30)   NULL,
    delivery_address TEXT          NULL,
    payment_method   VARCHAR(40)   NULL,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_orders_status  (status),
    KEY idx_orders_created (created_at),

    CONSTRAINT fk_orders_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE,
    CONSTRAINT fk_orders_status
        FOREIGN KEY (status) REFERENCES statuses (status_name)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- The bracelet(s) inside an order
CREATE TABLE IF NOT EXISTS order_items (
    id           INT           NOT NULL AUTO_INCREMENT,
    order_id     INT           NOT NULL,
    series       VARCHAR(50)   NOT NULL,
    layers       INT           NOT NULL,
    bead_type    VARCHAR(50)   NOT NULL,
    theme_notes  TEXT          NULL,
    letters_text VARCHAR(20)   NULL,
    unit_price   DECIMAL(10,2) NOT NULL,

    PRIMARY KEY (id),

    CONSTRAINT fk_items_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_items_series
        FOREIGN KEY (series) REFERENCES series (name)
        ON UPDATE CASCADE,
    CONSTRAINT fk_items_bead
        FOREIGN KEY (bead_type) REFERENCES bead_types (name)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Log of every status change of an order (filled automatically by a trigger)
CREATE TABLE IF NOT EXISTS order_status_history (
    id         INT         NOT NULL AUTO_INCREMENT,
    order_id   INT         NOT NULL,
    old_status VARCHAR(20) NULL,
    new_status VARCHAR(20) NOT NULL,
    changed_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_history_order (order_id),

    CONSTRAINT fk_history_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Payment for an order, one per order (created automatically by a trigger)
CREATE TABLE IF NOT EXISTS payments (
    id             INT                                      NOT NULL AUTO_INCREMENT,
    order_id       INT                                      NOT NULL,
    payment_method VARCHAR(40)                              NULL,
    amount         DECIMAL(10,2)                            NOT NULL,
    payment_status ENUM('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
    paid_at        DATETIME                                 NULL,
    created_at     TIMESTAMP                                NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_order (order_id),

    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Messages sent from the contact form
CREATE TABLE IF NOT EXISTS messages (
    id         INT          NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name  VARCHAR(100) NOT NULL,
    email      VARCHAR(255) NOT NULL,
    concern    VARCHAR(50)  NOT NULL,
    message    TEXT         NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,        -- 0 = unread, 1 = read
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_messages_read (is_read),

    CONSTRAINT fk_messages_concern
        FOREIGN KEY (concern) REFERENCES concerns (name)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- 3. STARTING DATA
--    INSERT IGNORE = skip rows that already exist, so re-running is safe.
-- ============================================================================

-- Default admin login  (username: admin123)  -> change this password before going live
INSERT IGNORE INTO admins (id, username, email, password_hash) VALUES
(1, 'admin123', 'admin@gmail.com', '$2y$10$q0N1O.UZGHpZYjlJO9n1CucimWIauSAc12IZ9eNiPQyylv.x7/clK');

INSERT IGNORE INTO statuses (status_id, status_name) VALUES
(1, 'pending'),
(2, 'confirmed'),
(3, 'in_production'),
(4, 'ready'),
(5, 'completed'),
(6, 'cancelled');

INSERT IGNORE INTO concerns (id, name) VALUES
(1, 'Product Inquiry'),
(2, 'Custom Order'),
(3, 'Bulk Order'),
(4, 'Complaint'),
(5, 'Other');

INSERT IGNORE INTO series (id, name, description, image) VALUES
(1, 'Pink',   '', NULL),
(2, 'Purple', '', NULL),
(3, 'Blue',   '', NULL),
(4, 'Custom', '', 'ce9cd4e99d84ce21b9f06752bda3a5db.jpg');

INSERT IGNORE INTO bead_types (id, name, extra_price) VALUES
(1, 'Glass',    0.00),
(2, 'Metal',   20.00),
(3, 'Acrylic',  0.00),
(4, 'Gemstone', 50.00);

INSERT IGNORE INTO products (id, name, series, price, image, description) VALUES
(1, 'Blossom Charm Bracelet',    'Pink',   199.00, 'penk2.jpg',    'A soft pink handmade beaded charm.'),
(2, 'Dreamy Butterfly Bracelet', 'Purple', 219.00, 'purple1.jpg',  'A dreamy pastel purple design.'),
(3, 'Ocean Blue Charm',          'Blue',   209.00, 'blue1.jpg',    'A cool blue handmade accessory.'),
(4, 'Custom Letter Charm',       'Custom', 249.00, 'custom1.jpg',  'Personalized with your favorite letters.');


-- ============================================================================
-- 4. FUNCTIONS
-- ============================================================================
DELIMITER $$
DROP FUNCTION IF EXISTS fn_customer_code$$
CREATE FUNCTION fn_customer_code (p_id INT)
RETURNS VARCHAR(20)
CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci
DETERMINISTIC NO SQL
BEGIN
    RETURN CONCAT('CUS-', LPAD(p_id, 4, '0'));       -- 1 -> CUS-0001
END$$
DROP FUNCTION IF EXISTS fn_order_code$$
CREATE FUNCTION fn_order_code (p_id INT)
RETURNS VARCHAR(20)
CHARSET utf8mb4 COLLATE utf8mb4_unicode_ci
DETERMINISTIC NO SQL
BEGIN
    RETURN CONCAT('#ORD-', LPAD(p_id, 3, '0'));      -- 1 -> #ORD-001
END$$
DELIMITER ;


-- ============================================================================
-- 5. STORED PROCEDURES
-- ============================================================================
DELIMITER $$
-- ---------------------------------------------------------------------------
-- Customers / accounts
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_register_user$$
CREATE PROCEDURE sp_register_user (
    IN p_first_name VARCHAR(100),
    IN p_last_name VARCHAR(100),
    IN p_email VARCHAR(255),
    IN p_password_hash VARCHAR(255),
    OUT p_user_id INT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1062            -- duplicate email
    BEGIN
        SET p_user_id = NULL;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This email is already registered.';
    END;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_register_user', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF TRIM(p_first_name) = '' OR TRIM(p_last_name) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'First name and last name are required.';
    END IF;
    IF p_email NOT LIKE '%_@_%._%' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid email address.';
    END IF;

    INSERT INTO users (first_name, last_name, email, password_hash)
    VALUES (p_first_name, p_last_name, p_email, p_password_hash);

    SET p_user_id = LAST_INSERT_ID();
END$$
DROP PROCEDURE IF EXISTS sp_update_personal_info$$
CREATE PROCEDURE sp_update_personal_info (
    IN p_user_id INT,
    IN p_first_name VARCHAR(100),
    IN p_last_name VARCHAR(100),
    IN p_email VARCHAR(255)
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1062
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This email is already used by another account.';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_update_personal_info', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF NOT EXISTS (SELECT 1 FROM users WHERE id = p_user_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Customer not found.';
    END IF;
    IF p_email NOT LIKE '%_@_%._%' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid email address.';
    END IF;

    UPDATE users
       SET first_name = p_first_name,
           last_name  = p_last_name,
           email      = p_email
     WHERE id = p_user_id;
END$$
DROP PROCEDURE IF EXISTS sp_update_user_photos$$
CREATE PROCEDURE sp_update_user_photos (
    IN p_user_id INT,
    IN p_profile_photo VARCHAR(255),
    IN p_cover_photo VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM users WHERE id = p_user_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Customer not found.';
    END IF;

    UPDATE users
       SET profile_photo = COALESCE(p_profile_photo, profile_photo),
           cover_photo   = COALESCE(p_cover_photo,   cover_photo)
     WHERE id = p_user_id;
END$$
DROP PROCEDURE IF EXISTS sp_set_customer_active$$
CREATE PROCEDURE sp_set_customer_active (
    IN p_user_id INT,
    IN p_is_active TINYINT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM users WHERE id = p_user_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Customer not found.';
    END IF;

    UPDATE users SET is_active = p_is_active WHERE id = p_user_id;
END$$
DROP PROCEDURE IF EXISTS sp_search_customers$$
CREATE PROCEDURE sp_search_customers (
    IN p_keyword VARCHAR(100),
    IN p_filter VARCHAR(10)
)
BEGIN
    SELECT *
      FROM vw_customer_list
     WHERE (p_keyword IS NULL OR p_keyword = ''
            OR customer_name LIKE CONCAT('%', p_keyword, '%')
            OR email         LIKE CONCAT('%', p_keyword, '%'))
       AND (p_filter IS NULL OR p_filter IN ('', 'all')
            OR (p_filter = 'active'   AND is_active = 1)
            OR (p_filter = 'inactive' AND is_active = 0))
     ORDER BY created_at DESC;
END$$
-- ---------------------------------------------------------------------------
-- Orders
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_place_order$$
CREATE PROCEDURE sp_place_order (
    IN p_user_id INT,
    IN p_series VARCHAR(50),
    IN p_layers INT,
    IN p_bead_type VARCHAR(50),
    IN p_theme_notes TEXT,
    IN p_letters_text VARCHAR(20),
    IN p_unit_price DECIMAL(10,2),
    IN p_contact_number VARCHAR(30),
    IN p_delivery_address TEXT,
    IN p_payment_method VARCHAR(40),
    OUT p_order_id INT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1452            -- unknown series / bead type
    BEGIN
        ROLLBACK;
        SET p_order_id = NULL;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selected series or bead type does not exist.';
    END;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        ROLLBACK;
        SET p_order_id = NULL;
        CALL sp_log_error('sp_place_order', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF NOT EXISTS (SELECT 1 FROM users WHERE id = p_user_id AND is_active = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Customer not found or account is inactive.';
    END IF;

    START TRANSACTION;

    INSERT INTO orders (user_id, total, contact_number, delivery_address, payment_method)
    VALUES (p_user_id, p_unit_price, p_contact_number, p_delivery_address, p_payment_method);

    SET p_order_id = LAST_INSERT_ID();

    INSERT INTO order_items (order_id, series, layers, bead_type, theme_notes, letters_text, unit_price)
    VALUES (p_order_id, p_series, p_layers, p_bead_type, p_theme_notes, p_letters_text, p_unit_price);

    COMMIT;
END$$
DROP PROCEDURE IF EXISTS sp_cancel_order$$
CREATE PROCEDURE sp_cancel_order (
    IN p_order_id INT,
    IN p_user_id INT
)
BEGIN
    DECLARE v_status VARCHAR(20) DEFAULT NULL;
    DECLARE v_code   INT;
    DECLARE v_msg    TEXT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        ROLLBACK;
        CALL sp_log_error('sp_cancel_order', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    START TRANSACTION;

    SELECT status INTO v_status
      FROM orders
     WHERE id = p_order_id AND user_id = p_user_id
       FOR UPDATE;

    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found.';
    END IF;
    IF v_status <> 'pending' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Only pending orders can be cancelled.';
    END IF;

    UPDATE orders SET status = 'cancelled' WHERE id = p_order_id;

    COMMIT;
END$$
DROP PROCEDURE IF EXISTS sp_update_order_status$$
CREATE PROCEDURE sp_update_order_status (
    IN p_order_id INT,
    IN p_new_status VARCHAR(20)
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1452
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unknown order status.';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_update_order_status', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF NOT EXISTS (SELECT 1 FROM orders WHERE id = p_order_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found.';
    END IF;

    UPDATE orders SET status = p_new_status WHERE id = p_order_id;
END$$
DROP PROCEDURE IF EXISTS sp_record_payment$$
CREATE PROCEDURE sp_record_payment (
    IN p_order_id INT,
    IN p_amount DECIMAL(10,2)
)
BEGIN
    DECLARE v_total DECIMAL(10,2) DEFAULT NULL;
    DECLARE v_code  INT;
    DECLARE v_msg   TEXT;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        ROLLBACK;
        CALL sp_log_error('sp_record_payment', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    START TRANSACTION;

    SELECT total INTO v_total FROM orders WHERE id = p_order_id FOR UPDATE;

    IF v_total IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order not found.';
    END IF;
    IF p_amount <> v_total THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment amount does not match the order total.';
    END IF;

    UPDATE payments
    SET payment_status = 'paid'
    WHERE order_id = p_order_id;
    COMMIT;
END$$
DROP PROCEDURE IF EXISTS sp_search_orders$$
CREATE PROCEDURE sp_search_orders (
    IN p_keyword VARCHAR(100),
    IN p_status VARCHAR(20)
)
BEGIN
    SELECT *
      FROM vw_order_details
     WHERE (p_status IS NULL OR p_status = '' OR status = p_status)
       AND (p_keyword IS NULL OR p_keyword = ''
            OR order_code    LIKE CONCAT('%', REPLACE(p_keyword, '#', ''), '%')
            OR customer_name LIKE CONCAT('%', p_keyword, '%')
            OR email         LIKE CONCAT('%', p_keyword, '%'))
     ORDER BY order_date DESC, order_id DESC;
END$$
-- ---------------------------------------------------------------------------
-- Products
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_create_product$$
CREATE PROCEDURE sp_create_product (
    IN p_name VARCHAR(150),
    IN p_series VARCHAR(50),
    IN p_price DECIMAL(10,2),
    IN p_image VARCHAR(255),
    IN p_description TEXT,
    OUT p_product_id INT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1062
    BEGIN
        SET p_product_id = NULL;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A product with this name already exists.';
    END;

    DECLARE EXIT HANDLER FOR 1452
    BEGIN
        SET p_product_id = NULL;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selected series does not exist.';
    END;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        SET p_product_id = NULL;
        CALL sp_log_error('sp_create_product', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF p_name IS NULL OR TRIM(p_name) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product name is required.';
    END IF;

    INSERT INTO products (name, series, price, image, description)
    VALUES (TRIM(p_name), p_series, p_price, p_image, p_description);

    SET p_product_id = LAST_INSERT_ID();
END$$
DROP PROCEDURE IF EXISTS sp_update_product$$
CREATE PROCEDURE sp_update_product (
    IN p_product_id INT,
    IN p_name VARCHAR(150),
    IN p_series VARCHAR(50),
    IN p_price DECIMAL(10,2),
    IN p_image VARCHAR(255),
    IN p_description TEXT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1062
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A product with this name already exists.';

    DECLARE EXIT HANDLER FOR 1452
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Selected series does not exist.';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_update_product', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF NOT EXISTS (SELECT 1 FROM products WHERE id = p_product_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product not found.';
    END IF;

    UPDATE products
       SET name        = TRIM(p_name),
           series      = p_series,
           price       = p_price,
           image       = COALESCE(p_image, image),
           description = p_description
     WHERE id = p_product_id;
END$$
DROP PROCEDURE IF EXISTS sp_delete_product$$
CREATE PROCEDURE sp_delete_product (
    IN p_product_id INT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM products WHERE id = p_product_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product not found.';
    END IF;

    DELETE FROM products WHERE id = p_product_id;
END$$
DROP PROCEDURE IF EXISTS sp_set_product_active$$
CREATE PROCEDURE sp_set_product_active (
    IN p_product_id INT,
    IN p_is_active TINYINT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM products WHERE id = p_product_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product not found.';
    END IF;

    UPDATE products SET is_active = p_is_active WHERE id = p_product_id;
END$$
DROP PROCEDURE IF EXISTS sp_get_products$$
CREATE PROCEDURE sp_get_products (
    IN p_keyword VARCHAR(100),
    IN p_series VARCHAR(50)
)
BEGIN
    SELECT *
      FROM vw_product_catalog
     WHERE (p_series IS NULL OR p_series IN ('', 'All') OR series = p_series)
       AND (p_keyword IS NULL OR p_keyword = ''
            OR name        LIKE CONCAT('%', p_keyword, '%')
            OR description LIKE CONCAT('%', p_keyword, '%'))
     ORDER BY product_id;
END$$
-- ---------------------------------------------------------------------------
-- Series
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_create_series$$
CREATE PROCEDURE sp_create_series (
    IN p_name VARCHAR(50),
    IN p_description VARCHAR(500),
    IN p_image VARCHAR(60),
    OUT p_series_id INT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1062
    BEGIN
        SET p_series_id = NULL;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A series with this name already exists.';
    END;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_create_series', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF p_name IS NULL OR TRIM(p_name) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series name is required.';
    END IF;

    INSERT INTO series (name, description, image)
    VALUES (TRIM(p_name), COALESCE(p_description, ''), p_image);

    SET p_series_id = LAST_INSERT_ID();
END$$
DROP PROCEDURE IF EXISTS sp_update_series$$
CREATE PROCEDURE sp_update_series (
    IN p_series_id INT,
    IN p_name VARCHAR(50),
    IN p_description VARCHAR(500),
    IN p_image VARCHAR(60)
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1062
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'A series with this name already exists.';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_update_series', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF NOT EXISTS (SELECT 1 FROM series WHERE id = p_series_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series not found.';
    END IF;
    IF p_name IS NULL OR TRIM(p_name) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series name is required.';
    END IF;

    UPDATE series
       SET name        = TRIM(p_name),
           description = COALESCE(p_description, description),
           image       = COALESCE(p_image, image)
     WHERE id = p_series_id;
END$$
DROP PROCEDURE IF EXISTS sp_delete_series$$
CREATE PROCEDURE sp_delete_series (
    IN p_series_id INT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1451            -- still referenced by order_items
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This series is used by existing orders. Hide it instead of deleting it.';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_delete_series', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF NOT EXISTS (SELECT 1 FROM series WHERE id = p_series_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series not found.';
    END IF;

    DELETE FROM series WHERE id = p_series_id;   -- trg_series_before_delete checks products
END$$
DROP PROCEDURE IF EXISTS sp_set_series_active$$
CREATE PROCEDURE sp_set_series_active (
    IN p_series_id INT,
    IN p_is_active TINYINT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM series WHERE id = p_series_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series not found.';
    END IF;

    UPDATE series SET is_active = p_is_active WHERE id = p_series_id;
END$$
-- ---------------------------------------------------------------------------
-- Messages & error log
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_submit_message$$
CREATE PROCEDURE sp_submit_message (
    IN p_first_name VARCHAR(100),
    IN p_last_name VARCHAR(100),
    IN p_email VARCHAR(255),
    IN p_concern VARCHAR(50),
    IN p_message TEXT
)
BEGIN
    DECLARE v_code INT;
    DECLARE v_msg  TEXT;

    DECLARE EXIT HANDLER FOR 1452
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Please choose a valid concern.';

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_code = MYSQL_ERRNO, v_msg = MESSAGE_TEXT;
        CALL sp_log_error('sp_submit_message', v_code, v_msg);
        SET v_msg = LEFT(v_msg, 128);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END;

    IF p_message IS NULL OR TRIM(p_message) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Message cannot be empty.';
    END IF;

    INSERT INTO messages (first_name, last_name, email, concern, message)
    VALUES (p_first_name, p_last_name, p_email, p_concern, p_message);
END$$
DROP PROCEDURE IF EXISTS sp_mark_message_read$$
CREATE PROCEDURE sp_mark_message_read (
    IN p_message_id INT,
    IN p_is_read TINYINT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM messages WHERE id = p_message_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Message not found.';
    END IF;

    UPDATE messages SET is_read = p_is_read WHERE id = p_message_id;
END$$
DROP PROCEDURE IF EXISTS sp_log_error$$
CREATE PROCEDURE sp_log_error (
    IN p_source VARCHAR(60),
    IN p_code INT,
    IN p_message TEXT
)
BEGIN
    INSERT INTO error_logs (source, error_code, error_message)
    VALUES (p_source, p_code, p_message);
END$$
DELIMITER ;

-- ============================================================================
-- 6. TRIGGERS
--    Run automatically when a row is inserted / updated / deleted.
-- ============================================================================
DELIMITER $$
-- ---------------------------------------------------------------------------
-- orders
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_orders_after_insert$$
CREATE TRIGGER trg_orders_after_insert
    AFTER INSERT ON orders FOR EACH ROW
BEGIN
    INSERT INTO payments (order_id, payment_method, amount)
    VALUES (NEW.id, NEW.payment_method, NEW.total);

    INSERT INTO order_status_history (order_id, old_status, new_status)
    VALUES (NEW.id, NULL, NEW.status);
END$$
DROP TRIGGER IF EXISTS trg_orders_after_update$$
CREATE TRIGGER trg_orders_after_update
    AFTER UPDATE ON orders FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO order_status_history (order_id, old_status, new_status)
        VALUES (NEW.id, OLD.status, NEW.status);
    END IF;

    IF NEW.total <> OLD.total OR NOT (NEW.payment_method <=> OLD.payment_method) THEN
        UPDATE payments
           SET amount         = NEW.total,
               payment_method = NEW.payment_method
         WHERE order_id = NEW.id
           AND payment_status = 'unpaid';
    END IF;
END$$
DROP TRIGGER IF EXISTS trg_orders_before_insert$$
CREATE TRIGGER trg_orders_before_insert
    BEFORE INSERT ON orders FOR EACH ROW
BEGIN
    IF NEW.total < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order total cannot be negative.';
    END IF;
END$$
DROP TRIGGER IF EXISTS trg_orders_before_update$$
CREATE TRIGGER trg_orders_before_update
    BEFORE UPDATE ON orders FOR EACH ROW
BEGIN
    IF NEW.total < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Order total cannot be negative.';
    END IF;
    IF OLD.status IN ('completed', 'cancelled') AND NEW.status <> OLD.status THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A completed or cancelled order can no longer change status.';
    END IF;
END$$
-- ---------------------------------------------------------------------------
-- order_items
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_order_items_before_insert$$
CREATE TRIGGER trg_order_items_before_insert
    BEFORE INSERT ON order_items FOR EACH ROW
BEGIN
    IF NEW.layers < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'An item needs at least 1 layer.';
    END IF;
    IF NEW.unit_price < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Unit price cannot be negative.';
    END IF;
END$$
-- ---------------------------------------------------------------------------
-- payments
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_payments_before_update$$
CREATE TRIGGER trg_payments_before_update
    BEFORE UPDATE ON payments FOR EACH ROW
BEGIN
    IF NEW.payment_status = 'paid' AND OLD.payment_status <> 'paid' THEN
        SET NEW.paid_at = NOW();
    END IF;
END$$
-- ---------------------------------------------------------------------------
-- products
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_products_before_insert$$
CREATE TRIGGER trg_products_before_insert
    BEFORE INSERT ON products FOR EACH ROW
BEGIN
    SET NEW.name = TRIM(NEW.name);
    IF NEW.price < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product price cannot be negative.';
    END IF;
END$$
DROP TRIGGER IF EXISTS trg_products_before_update$$
CREATE TRIGGER trg_products_before_update
    BEFORE UPDATE ON products FOR EACH ROW
BEGIN
    SET NEW.name = TRIM(NEW.name);
    IF NEW.price < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Product price cannot be negative.';
    END IF;
END$$
-- ---------------------------------------------------------------------------
-- series
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_series_before_delete$$
CREATE TRIGGER trg_series_before_delete
    BEFORE DELETE ON series FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM products WHERE series = OLD.name) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This series still has products. Move or delete them first.';
    END IF;
END$$
DROP TRIGGER IF EXISTS trg_series_before_insert$$
CREATE TRIGGER trg_series_before_insert
    BEFORE INSERT ON series FOR EACH ROW
BEGIN
    SET NEW.name = TRIM(NEW.name);
    IF NEW.name = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series name is required.';
    END IF;
END$$
DROP TRIGGER IF EXISTS trg_series_before_update$$
CREATE TRIGGER trg_series_before_update
    BEFORE UPDATE ON series FOR EACH ROW
BEGIN
    SET NEW.name = TRIM(NEW.name);
    IF NEW.name = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Series name is required.';
    END IF;
END$$
-- ---------------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_users_before_insert$$
CREATE TRIGGER trg_users_before_insert
    BEFORE INSERT ON users FOR EACH ROW
BEGIN
    SET NEW.first_name = TRIM(NEW.first_name);
    SET NEW.last_name  = TRIM(NEW.last_name);
    SET NEW.email      = TRIM(NEW.email);
END$$
DROP TRIGGER IF EXISTS trg_users_before_update$$
CREATE TRIGGER trg_users_before_update
    BEFORE UPDATE ON users FOR EACH ROW
BEGIN
    SET NEW.first_name = TRIM(NEW.first_name);
    SET NEW.last_name  = TRIM(NEW.last_name);
    SET NEW.email      = TRIM(NEW.email);
END$$
DELIMITER ;

-- ============================================================================
-- 7. VIEWS  (ready-made queries used by the website and admin panel)
-- ============================================================================

-- Numbers shown on the admin dashboard
CREATE OR REPLACE VIEW vw_admin_dashboard AS
SELECT
    (SELECT COUNT(*) FROM orders)                                        AS total_orders,
    (SELECT COUNT(*) FROM orders WHERE status = 'pending')               AS pending_orders,
    (SELECT COALESCE(SUM(total), 0) FROM orders
      WHERE status = 'completed')                                        AS revenue,
    (SELECT COALESCE(SUM(total), 0) FROM orders
      WHERE status NOT IN ('completed', 'cancelled'))                    AS pipeline_amount,
    (SELECT COUNT(*) FROM users)                                         AS customers,
    (SELECT COUNT(*) FROM messages WHERE is_read = 0)                    AS unread_messages;


-- Admin: product list
CREATE OR REPLACE VIEW vw_admin_products AS
SELECT
    p.id          AS product_id,
    p.name,
    p.series,
    p.price,
    p.image,
    p.description,
    p.is_active,
    IF(p.is_active = 1, 'Available', 'Hidden') AS product_status,
    p.created_at
FROM products AS p;


-- Admin: series list with product and order counts
CREATE OR REPLACE VIEW vw_admin_series AS
SELECT
    s.id          AS series_id,
    s.name,
    s.description,
    s.image,
    s.is_active,
    IF(s.is_active = 1, 'Available', 'Hidden') AS series_status,
    (SELECT COUNT(*) FROM products    AS p  WHERE p.series  = s.name) AS product_count,
    (SELECT COUNT(*) FROM order_items AS oi WHERE oi.series = s.name) AS order_count,
    s.created_at
FROM series AS s;


-- Admin: customer list
CREATE OR REPLACE VIEW vw_customer_list AS
SELECT
    u.id                                   AS user_id,
    fn_customer_code(u.id)                 AS customer_code,
    CONCAT(u.first_name, ' ', u.last_name) AS customer_name,
    u.email,
    (SELECT COUNT(*) FROM orders AS o WHERE o.user_id = u.id) AS total_orders,
    u.is_active,
    IF(u.is_active = 1, 'Active', 'Inactive') AS account_status,
    u.created_at
FROM users AS u;


-- Customer: own profile page
CREATE OR REPLACE VIEW vw_customer_profile AS
SELECT
    u.id                   AS user_id,
    fn_customer_code(u.id) AS customer_code,
    u.first_name,
    u.last_name,
    u.email,
    u.profile_photo,
    u.cover_photo,
    u.is_active,
    u.created_at,
    (SELECT COUNT(*) FROM orders AS o WHERE o.user_id = u.id) AS total_orders
FROM users AS u;


-- Admin: every order with customer and payment info
CREATE OR REPLACE VIEW vw_order_details AS
SELECT
    o.id                                   AS order_id,
    fn_order_code(o.id)                    AS order_code,
    o.created_at                           AS order_date,
    o.status,
    o.total,
    u.id                                   AS user_id,
    CONCAT(u.first_name, ' ', u.last_name) AS customer_name,
    u.email,
    o.contact_number,
    o.delivery_address,
    o.payment_method,
    p.payment_status,
    p.paid_at
FROM orders AS o
JOIN      users    AS u ON u.id        = o.user_id
LEFT JOIN payments AS p ON p.order_id  = o.id;


-- Admin dashboard: 5 most recent orders  (needs vw_order_details above)
CREATE OR REPLACE VIEW vw_latest_orders AS
SELECT
    order_id,
    order_code,
    customer_name,
    email,
    total,
    status,
    order_date
FROM vw_order_details
ORDER BY order_date DESC, order_id DESC
LIMIT 5;


-- Items of each order, with base price and customization price
CREATE OR REPLACE VIEW vw_order_items_detail AS
SELECT
    oi.id                      AS item_id,
    oi.order_id,
    fn_order_code(oi.order_id) AS order_code,
    oi.series,
    s.image                    AS series_image,
    oi.layers,
    oi.bead_type,
    oi.letters_text,
    oi.theme_notes,
    oi.unit_price,
    (SELECT MIN(pr.price) FROM products AS pr
      WHERE pr.series = oi.series AND pr.is_active = 1) AS base_price,
    oi.unit_price - COALESCE(
        (SELECT MIN(pr.price) FROM products AS pr
          WHERE pr.series = oi.series AND pr.is_active = 1), 0) AS customization_price
FROM order_items AS oi
JOIN series AS s ON s.name = oi.series;


-- Admin: contact-form inbox
CREATE OR REPLACE VIEW vw_message_inbox AS
SELECT
    id                                AS message_id,
    CONCAT(first_name, ' ', last_name) AS sender_name,
    email,
    concern,
    message,
    is_read,
    created_at
FROM messages;


-- Shop page: only products and series that are visible
CREATE OR REPLACE VIEW vw_product_catalog AS
SELECT
    p.id        AS product_id,
    p.name,
    p.series,
    s.image     AS series_image,
    p.price,
    p.image,
    p.description
FROM products AS p
JOIN series   AS s ON s.name = p.series
WHERE p.is_active = 1
  AND s.is_active = 1;


-- Series cards: visible series with product count and "starting at" price
CREATE OR REPLACE VIEW vw_series_catalog AS
SELECT
    s.id          AS series_id,
    s.name,
    s.description,
    s.image,
    (SELECT COUNT(*) FROM products AS p
      WHERE p.series = s.name AND p.is_active = 1) AS product_count,
    (SELECT MIN(p.price) FROM products AS p
      WHERE p.series = s.name AND p.is_active = 1) AS starting_price
FROM series AS s
WHERE s.is_active = 1;