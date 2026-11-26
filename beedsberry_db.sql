create database beedsberry_db;

use beedsberry_db;

CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
desc users;

CREATE TABLE IF NOT EXISTS orders (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    total      DECIMAL(10,2) NOT NULL,
    status     VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

desc users;

CREATE TABLE IF NOT EXISTS order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT NOT NULL,
    series      VARCHAR(50)  NOT NULL,
    layers      INT NOT NULL,
    bead_type   VARCHAR(50)  NOT NULL,
    theme_notes TEXT,
    letters_text VARCHAR(20),
    unit_price  DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id)
);

CREATE TABLE IF NOT EXISTS admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(100) NOT NULL UNIQUE,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name  VARCHAR(100) NOT NULL,
    email      VARCHAR(255) NOT NULL,
    concern    VARCHAR(50)  NOT NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO admins (username, email, password_hash) VALUES
('admin123', 'admin@gmail.com', '$2y$10$q0N1O.UZGHpZYjlJO9n1CucimWIauSAc12IZ9eNiPQyylv.x7/clK');

UPDATE admins
SET password_hash = '$2y$10$q0N1O.UZGHpZYjlJO9n1CucimWIauSAc12IZ9eNiPQyylv.x7/clK'
WHERE id = 1;

select * from order_items;

##---- example 1 : /W INPUT PARAMETER

DELIMITER //
CREATE PROCEDURE product_procedures (IN customer_name VARCHAR (100))
BEGIN
	SELECT *
    FROM 
    WHERE 
END//



