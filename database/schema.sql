SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS settings (k VARCHAR(50) PRIMARY KEY, v TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, username VARCHAR(40) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, pin VARCHAR(255) NULL, role ENUM('admin','manager','cashier') NOT NULL DEFAULT 'cashier', active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NULL, sku VARCHAR(40) NULL UNIQUE, barcode VARCHAR(60) NULL, name VARCHAR(120) NOT NULL, price DECIMAL(12,2) NOT NULL DEFAULT 0, cost DECIMAL(12,2) NOT NULL DEFAULT 0, stock INT NOT NULL DEFAULT 0, track_stock TINYINT(1) NOT NULL DEFAULT 1, icon VARCHAR(16) NOT NULL DEFAULT '🛒', image VARCHAR(120) NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(barcode), INDEX(category_id), CONSTRAINT fk_p_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS dining_tables (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(30) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS orders (id INT AUTO_INCREMENT PRIMARY KEY, order_no VARCHAR(30) NOT NULL UNIQUE, user_id INT NULL, order_type ENUM('dine_in','takeaway','walkin') NOT NULL DEFAULT 'walkin', table_id INT NULL, subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, disc_type ENUM('pct','amt') NOT NULL DEFAULT 'amt', disc_val DECIMAL(12,2) NOT NULL DEFAULT 0, discount DECIMAL(12,2) NOT NULL DEFAULT 0, tax DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0, paid DECIMAL(12,2) NOT NULL DEFAULT 0, change_amt DECIMAL(12,2) NOT NULL DEFAULT 0, method VARCHAR(20) NULL, status ENUM('paid','held','void','open') NOT NULL DEFAULT 'paid', note VARCHAR(255) NULL, disc_code VARCHAR(16) NULL, disc_id VARCHAR(60) NULL, disc_name VARCHAR(80) NULL, vat_exempt DECIMAL(12,2) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ordered_at DATETIME NULL, paid_at DATETIME NULL, voided_at DATETIME NULL, voided_by INT NULL, INDEX(status, created_at), INDEX(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS order_items (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, product_id INT NULL, name VARCHAR(120) NOT NULL, price DECIMAL(12,2) NOT NULL, cost DECIMAL(12,2) NOT NULL DEFAULT 0, qty INT NOT NULL, total DECIMAL(12,2) NOT NULL, INDEX(order_id), INDEX(product_id), CONSTRAINT fk_oi_o FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO settings (k,v) VALUES ('store_name','ASAS Coffee Shop'),('address','Quezon City, Philippines'),('phone','+63 900 000 0000'),('currency','₱'),('tax_rate','12'),('tax_label','VAT'),('tax_inclusive','1'),('mode','both'),('receipt_footer','Thank you! Please come again.'),('low_stock','5') ON DUPLICATE KEY UPDATE k=k;
INSERT INTO categories (id,name) VALUES (1,'Beverages'),(2,'Meals'),(3,'Snacks'),(4,'Desserts'),(5,'Grocery'),(6,'Personal Care') ON DUPLICATE KEY UPDATE name=VALUES(name);
INSERT INTO dining_tables (name) VALUES ('T1'),('T2'),('T3'),('T4'),('T5'),('T6'),('Bar 1'),('Bar 2');
INSERT INTO products (category_id,sku,barcode,name,price,cost,stock,track_stock,icon) VALUES
(1,'BEV-001',NULL,'Iced Americano',95,28,0,0,'🧊'),
(1,'BEV-002',NULL,'Caffe Latte',120,35,0,0,'☕'),
(1,'BEV-003',NULL,'Mango Smoothie',130,42,0,0,'🥭'),
(1,'BEV-004',NULL,'Milk Tea',110,30,0,0,'🧋'),
(2,'MEA-001',NULL,'Chicken Adobo Rice',165,70,0,0,'🍛'),
(2,'MEA-002',NULL,'Beef Burger',189,85,0,0,'🍔'),
(2,'MEA-003',NULL,'Carbonara',199,80,0,0,'🍝'),
(2,'MEA-004',NULL,'Club Sandwich',175,72,0,0,'🥪'),
(3,'SNK-001',NULL,'French Fries',85,25,0,0,'🍟'),
(3,'SNK-002',NULL,'Chicken Wings (6pc)',210,95,0,0,'🍗'),
(3,'SNK-003',NULL,'Nachos',150,50,0,0,'🌮'),
(4,'DES-001',NULL,'Choco Lava Cake',125,40,0,0,'🍰'),
(4,'DES-002',NULL,'Halo-Halo',99,32,0,0,'🍧'),
(4,'DES-003',NULL,'Ice Cream Cup',60,18,0,0,'🍨'),
(5,'GRO-001','4800000000011','Bottled Water 500ml',20,11,120,1,'💧'),
(5,'GRO-002','4800000000028','Instant Noodles',18,11,200,1,'🍜'),
(5,'GRO-003','4800000000035','Canned Tuna 155g',45,31,80,1,'🐟'),
(5,'GRO-004','4800000000042','Rice 1kg',62,50,60,1,'🍚'),
(5,'GRO-005','4800000000059','Cooking Oil 1L',98,80,40,1,'🛢️'),
(5,'GRO-006','4800000000066','Chocolate Bar',35,22,90,1,'🍫'),
(6,'PCA-001','4800000000073','Bath Soap',38,26,70,1,'🧼'),
(6,'PCA-002','4800000000080','Toothpaste 100ml',85,58,50,1,'🪥'),
(6,'PCA-003','4800000000097','Face Mask (50pc)',120,80,30,1,'😷'),
(6,'PCA-004','4800000000103','Alcohol 500ml',110,72,4,1,'🧴')
