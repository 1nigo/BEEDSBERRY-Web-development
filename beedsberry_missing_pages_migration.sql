USE beedsberry_db;
-- Run this migration once after importing beedsberry_db.sql.
ALTER TABLE orders
  ADD COLUMN contact_number VARCHAR(30) NULL,
  ADD COLUMN delivery_address TEXT NULL,
  ADD COLUMN payment_method VARCHAR(40) NULL;
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  series VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  description TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO products (name,series,price,image,description) VALUES
('Blossom Charm Bracelet','Pink',199,'penk2.jpg','A soft pink handmade beaded charm.'),
('Dreamy Butterfly Bracelet','Purple',219,'purple1.jpg','A dreamy pastel purple design.'),
('Ocean Blue Charm','Blue',209,'blue1.jpg','A cool blue handmade accessory.'),
('Custom Letter Charm','Custom',249,'custom1.jpg','Personalized with your favorite letters.');
