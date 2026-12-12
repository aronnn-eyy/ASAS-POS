SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS settings (k VARCHAR(50) PRIMARY KEY, v TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, username VARCHAR(40) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, pin VARCHAR(255) NULL, role ENUM('admin','manager','cashier') NOT NULL DEFAULT 'cashier', active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(60) NOT NULL, parent_id INT NULL, main_label VARCHAR(40) NULL, for_product_id INT NULL, INDEX idx_cat_parent (parent_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, category_id INT NULL, sku VARCHAR(40) NULL UNIQUE, barcode VARCHAR(60) NULL, name VARCHAR(120) NOT NULL, price DECIMAL(12,2) NOT NULL DEFAULT 0, cost DECIMAL(12,2) NOT NULL DEFAULT 0, stock INT NOT NULL DEFAULT 0, track_stock TINYINT(1) NOT NULL DEFAULT 1, icon VARCHAR(16) NOT NULL DEFAULT '🛒', image VARCHAR(120) NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX(barcode), INDEX(category_id), CONSTRAINT fk_p_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS dining_tables (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(30) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS orders (id INT AUTO_INCREMENT PRIMARY KEY, order_no VARCHAR(30) NOT NULL UNIQUE, user_id INT NULL, order_type VARCHAR(20) NOT NULL DEFAULT 'walkin', table_id INT NULL, subtotal DECIMAL(12,2) NOT NULL DEFAULT 0, disc_type ENUM('pct','amt') NOT NULL DEFAULT 'amt', disc_val DECIMAL(12,2) NOT NULL DEFAULT 0, discount DECIMAL(12,2) NOT NULL DEFAULT 0, tax DECIMAL(12,2) NOT NULL DEFAULT 0, total DECIMAL(12,2) NOT NULL DEFAULT 0, paid DECIMAL(12,2) NOT NULL DEFAULT 0, change_amt DECIMAL(12,2) NOT NULL DEFAULT 0, method VARCHAR(20) NULL, status ENUM('paid','held','void','open') NOT NULL DEFAULT 'paid', note VARCHAR(255) NULL, disc_code VARCHAR(16) NULL, disc_id VARCHAR(60) NULL, disc_name VARCHAR(80) NULL, vat_exempt DECIMAL(12,2) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ordered_at DATETIME NULL, paid_at DATETIME NULL, voided_at DATETIME NULL, voided_by INT NULL, INDEX(status, created_at), INDEX(user_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS order_items (id INT AUTO_INCREMENT PRIMARY KEY, order_id INT NOT NULL, product_id INT NULL, name VARCHAR(120) NOT NULL, price DECIMAL(12,2) NOT NULL, cost DECIMAL(12,2) NOT NULL DEFAULT 0, qty INT NOT NULL, total DECIMAL(12,2) NOT NULL, INDEX(order_id), INDEX(product_id), CONSTRAINT fk_oi_o FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO settings (k,v) VALUES ('store_name','ASAS Coffee Shop'),('address','Quezon City, Philippines'),('phone','+63 900 000 0000'),('currency','₱'),('tax_rate','12'),('tax_label','VAT'),('tax_inclusive','1'),('mode','qsr'),('receipt_footer','Thank you! Please come again.'),('low_stock','5') ON DUPLICATE KEY UPDATE k=k;
INSERT INTO categories (id,name,parent_id) VALUES (1,'Beverages',NULL),(2,'Meals',NULL),(3,'Snacks',NULL),(4,'Desserts',NULL),(5,'Grocery',NULL),(6,'Personal Care',NULL),(7,'Different flavor of coffee',1),(8,'Sides & add-ons',2),(9,'Ice cream flavors',4),(10,'Dips & sauces',3),(11,'Different flavor of milk tea',1) ON DUPLICATE KEY UPDATE name=VALUES(name),parent_id=VALUES(parent_id);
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
(6,'PCA-004','4800000000103','Alcohol 500ml',110,72,4,1,'🧴');
INSERT INTO products (category_id,sku,barcode,name,price,cost,stock,track_stock,icon) VALUES
(7,'CFL-001',NULL,'Vanilla Latte',130,38,0,0,'☕'),
(7,'CFL-002',NULL,'Hazelnut Latte',130,38,0,0,'☕'),
(7,'CFL-003',NULL,'Caramel Macchiato',140,42,0,0,'☕'),
(7,'CFL-004',NULL,'Spanish Latte',135,40,0,0,'☕'),
(7,'CFL-005',NULL,'Mocha',135,40,0,0,'☕'),
(7,'CFL-006',NULL,'White Mocha',140,42,0,0,'☕'),
(7,'CFL-007',NULL,'Cappuccino',115,33,0,0,'☕'),
(7,'CFL-008',NULL,'Flat White',125,36,0,0,'☕'),
(7,'CFL-009',NULL,'Salted Caramel',140,42,0,0,'☕'),
(7,'CFL-010',NULL,'Dirty Matcha',150,46,0,0,'☕'),
(8,'SDA-001',NULL,'Extra Rice',25,8,0,0,'🍚'),
(8,'SDA-002',NULL,'Fried Egg',20,7,0,0,'🍚'),
(8,'SDA-003',NULL,'Gravy',15,4,0,0,'🍚'),
(8,'SDA-004',NULL,'Cheese Sauce',25,9,0,0,'🍚'),
(8,'SDA-005',NULL,'Bacon Strips',45,20,0,0,'🍚'),
(8,'SDA-006',NULL,'Garlic Bread',55,18,0,0,'🍚'),
(8,'SDA-007',NULL,'Side Salad',60,20,0,0,'🍚'),
(8,'SDA-008',NULL,'Iced Tea Upgrade',35,10,0,0,'🍚'),
(9,'ICE-001',NULL,'Vanilla Scoop',45,14,0,0,'🍨'),
(9,'ICE-002',NULL,'Chocolate Scoop',45,14,0,0,'🍨'),
(9,'ICE-003',NULL,'Ube Scoop',50,16,0,0,'🍨'),
(9,'ICE-004',NULL,'Mango Scoop',50,16,0,0,'🍨'),
(9,'ICE-005',NULL,'Strawberry Scoop',45,14,0,0,'🍨'),
(9,'ICE-006',NULL,'Cookies & Cream Scoop',50,16,0,0,'🍨'),
(10,'DIP-001',NULL,'Cheese Dip',20,6,0,0,'🍟'),
(10,'DIP-002',NULL,'Garlic Mayo',15,4,0,0,'🍟'),
(10,'DIP-003',NULL,'BBQ Sauce',15,4,0,0,'🍟'),
(10,'DIP-004',NULL,'Sweet Chili',15,4,0,0,'🍟'),
(10,'DIP-005',NULL,'Ketchup',10,2,0,0,'🍟'),
(10,'DIP-006',NULL,'Spicy Mayo',15,4,0,0,'🍟'),
(11,'MLK-001',NULL,'Wintermelon Milk Tea',110,30,0,0,'🧋'),
(11,'MLK-002',NULL,'Okinawa Milk Tea',120,34,0,0,'🧋'),
(11,'MLK-003',NULL,'Taro Milk Tea',120,34,0,0,'🧋'),
(11,'MLK-004',NULL,'Matcha Milk Tea',130,38,0,0,'🧋'),
(11,'MLK-005',NULL,'Hokkaido Milk Tea',125,36,0,0,'🧋'),
(11,'MLK-006',NULL,'Brown Sugar Milk Tea',125,36,0,0,'🧋'),
(11,'MLK-007',NULL,'Thai Milk Tea',115,32,0,0,'🧋'),
(11,'MLK-008',NULL,'Classic Pearl Milk Tea',115,32,0,0,'🧋'),
(11,'MLK-009',NULL,'Strawberry Milk Tea',125,36,0,0,'🧋'),
(11,'MLK-010',NULL,'Chocolate Milk Tea',120,34,0,0,'🧋');
UPDATE categories SET for_product_id=(SELECT id FROM products WHERE sku='BEV-002') WHERE id=7;
UPDATE categories SET for_product_id=(SELECT id FROM products WHERE sku='BEV-004') WHERE id=11
