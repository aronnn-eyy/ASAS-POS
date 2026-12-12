-- SAMPLE DATA: Main Dish + Sub Category for the register. Safe to run more than once (nothing is duplicated).
-- Your existing items stay as the MAIN DISH tiles on top. A sub category linked to an item (Caffe Latte, Milk Tea) shows
-- only while that item is selected on the register; the others (Sides, Ice cream, Dips) are shown for the whole category.
-- Open the register or Products once first so the POS adds its new columns, or run add-subcategories.sql first.
SET NAMES utf8mb4;

-- Beverages  >  Different flavor of coffee   (shown when Caffe Latte is selected)
INSERT INTO categories (name,parent_id) SELECT 'Different flavor of coffee', m.id FROM categories m WHERE m.name='Beverages' AND m.parent_id IS NULL AND NOT EXISTS (SELECT 1 FROM categories x WHERE x.name='Different flavor of coffee' AND x.parent_id=m.id) LIMIT 1;
SET @sub := (SELECT s.id FROM categories s JOIN categories m ON m.id=s.parent_id WHERE s.name='Different flavor of coffee' AND m.name='Beverages' LIMIT 1);
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon) VALUES
(@sub,'CFL-001','Vanilla Latte',130,38,0,0,'☕'),
(@sub,'CFL-002','Hazelnut Latte',130,38,0,0,'☕'),
(@sub,'CFL-003','Caramel Macchiato',140,42,0,0,'☕'),
(@sub,'CFL-004','Spanish Latte',135,40,0,0,'☕'),
(@sub,'CFL-005','Mocha',135,40,0,0,'☕'),
(@sub,'CFL-006','White Mocha',140,42,0,0,'☕'),
(@sub,'CFL-007','Cappuccino',115,33,0,0,'☕'),
(@sub,'CFL-008','Flat White',125,36,0,0,'☕'),
(@sub,'CFL-009','Salted Caramel',140,42,0,0,'☕'),
(@sub,'CFL-010','Dirty Matcha',150,46,0,0,'☕');
UPDATE categories s JOIN categories m ON m.id=s.parent_id JOIN products p ON p.category_id=m.id AND p.name='Caffe Latte' SET s.for_product_id=p.id WHERE s.name='Different flavor of coffee' AND m.name='Beverages' AND s.for_product_id IS NULL;

-- Beverages  >  Different flavor of milk tea   (shown when Milk Tea is selected)
INSERT INTO categories (name,parent_id) SELECT 'Different flavor of milk tea', m.id FROM categories m WHERE m.name='Beverages' AND m.parent_id IS NULL AND NOT EXISTS (SELECT 1 FROM categories x WHERE x.name='Different flavor of milk tea' AND x.parent_id=m.id) LIMIT 1;
SET @sub := (SELECT s.id FROM categories s JOIN categories m ON m.id=s.parent_id WHERE s.name='Different flavor of milk tea' AND m.name='Beverages' LIMIT 1);
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon) VALUES
(@sub,'MLK-001','Wintermelon Milk Tea',110,30,0,0,'🧋'),
(@sub,'MLK-002','Okinawa Milk Tea',120,34,0,0,'🧋'),
(@sub,'MLK-003','Taro Milk Tea',120,34,0,0,'🧋'),
(@sub,'MLK-004','Matcha Milk Tea',130,38,0,0,'🧋'),
(@sub,'MLK-005','Hokkaido Milk Tea',125,36,0,0,'🧋'),
(@sub,'MLK-006','Brown Sugar Milk Tea',125,36,0,0,'🧋'),
(@sub,'MLK-007','Thai Milk Tea',115,32,0,0,'🧋'),
(@sub,'MLK-008','Classic Pearl Milk Tea',115,32,0,0,'🧋'),
(@sub,'MLK-009','Strawberry Milk Tea',125,36,0,0,'🧋'),
(@sub,'MLK-010','Chocolate Milk Tea',120,34,0,0,'🧋');
UPDATE categories s JOIN categories m ON m.id=s.parent_id JOIN products p ON p.category_id=m.id AND p.name='Milk Tea' SET s.for_product_id=p.id WHERE s.name='Different flavor of milk tea' AND m.name='Beverages' AND s.for_product_id IS NULL;

-- Meals  >  Sides & add-ons   (always shown)
INSERT INTO categories (name,parent_id) SELECT 'Sides & add-ons', m.id FROM categories m WHERE m.name='Meals' AND m.parent_id IS NULL AND NOT EXISTS (SELECT 1 FROM categories x WHERE x.name='Sides & add-ons' AND x.parent_id=m.id) LIMIT 1;
SET @sub := (SELECT s.id FROM categories s JOIN categories m ON m.id=s.parent_id WHERE s.name='Sides & add-ons' AND m.name='Meals' LIMIT 1);
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon) VALUES
(@sub,'SDA-001','Extra Rice',25,8,0,0,'🍚'),
(@sub,'SDA-002','Fried Egg',20,7,0,0,'🍚'),
(@sub,'SDA-003','Gravy',15,4,0,0,'🍚'),
(@sub,'SDA-004','Cheese Sauce',25,9,0,0,'🍚'),
(@sub,'SDA-005','Bacon Strips',45,20,0,0,'🍚'),
(@sub,'SDA-006','Garlic Bread',55,18,0,0,'🍚'),
(@sub,'SDA-007','Side Salad',60,20,0,0,'🍚'),
(@sub,'SDA-008','Iced Tea Upgrade',35,10,0,0,'🍚');

-- Desserts  >  Ice cream flavors   (always shown)
INSERT INTO categories (name,parent_id) SELECT 'Ice cream flavors', m.id FROM categories m WHERE m.name='Desserts' AND m.parent_id IS NULL AND NOT EXISTS (SELECT 1 FROM categories x WHERE x.name='Ice cream flavors' AND x.parent_id=m.id) LIMIT 1;
SET @sub := (SELECT s.id FROM categories s JOIN categories m ON m.id=s.parent_id WHERE s.name='Ice cream flavors' AND m.name='Desserts' LIMIT 1);
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon) VALUES
(@sub,'ICE-001','Vanilla Scoop',45,14,0,0,'🍨'),
(@sub,'ICE-002','Chocolate Scoop',45,14,0,0,'🍨'),
(@sub,'ICE-003','Ube Scoop',50,16,0,0,'🍨'),
(@sub,'ICE-004','Mango Scoop',50,16,0,0,'🍨'),
(@sub,'ICE-005','Strawberry Scoop',45,14,0,0,'🍨'),
(@sub,'ICE-006','Cookies & Cream Scoop',50,16,0,0,'🍨');

-- Snacks  >  Dips & sauces   (always shown)
INSERT INTO categories (name,parent_id) SELECT 'Dips & sauces', m.id FROM categories m WHERE m.name='Snacks' AND m.parent_id IS NULL AND NOT EXISTS (SELECT 1 FROM categories x WHERE x.name='Dips & sauces' AND x.parent_id=m.id) LIMIT 1;
SET @sub := (SELECT s.id FROM categories s JOIN categories m ON m.id=s.parent_id WHERE s.name='Dips & sauces' AND m.name='Snacks' LIMIT 1);
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon) VALUES
(@sub,'DIP-001','Cheese Dip',20,6,0,0,'🍟'),
(@sub,'DIP-002','Garlic Mayo',15,4,0,0,'🍟'),
(@sub,'DIP-003','BBQ Sauce',15,4,0,0,'🍟'),
(@sub,'DIP-004','Sweet Chili',15,4,0,0,'🍟'),
(@sub,'DIP-005','Ketchup',10,2,0,0,'🍟'),
(@sub,'DIP-006','Spicy Mayo',15,4,0,0,'🍟');
