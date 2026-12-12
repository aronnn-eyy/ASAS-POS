-- ASAS POS: Beverages > [Coffee | Milk Tea] group tiles, Pastry > [Donuts]; tapping a group shows its types below.
-- For an EXISTING database. Run once in phpMyAdmin (SQL tab) on asas_pos. Safe to re-run.
-- Also repairs a database that already ran the earlier version of this file (Coffee / Milk Tea / Donuts as top buttons).

-- 0) Undo the earlier layout (no effect if it was never applied)
UPDATE categories SET name='Beverages' WHERE name='Coffee' AND parent_id IS NULL;
INSERT INTO categories (name,parent_id) SELECT 'Beverages',NULL FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name='Beverages' AND parent_id IS NULL);
INSERT INTO categories (name,parent_id) SELECT 'Pastry',NULL FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name='Pastry' AND parent_id IS NULL);
UPDATE categories sub JOIN categories m ON m.id=sub.parent_id AND m.name='Milk Tea' AND m.parent_id IS NULL
   SET sub.parent_id=(SELECT id FROM (SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1) b) WHERE sub.name='Types of milk tea';
UPDATE categories sub JOIN categories m ON m.id=sub.parent_id AND m.name='Donuts' AND m.parent_id IS NULL
   SET sub.parent_id=(SELECT id FROM (SELECT id FROM categories WHERE name='Pastry' AND parent_id IS NULL LIMIT 1) b) WHERE sub.name='Types of donuts';
UPDATE products SET category_id=(SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1)
 WHERE name IN ('Milk Tea','Mango Smoothie') AND category_id IN (SELECT id FROM categories WHERE name IN ('Types of milk tea','Cold Drinks'));
DELETE FROM categories WHERE parent_id IS NULL AND name IN ('Milk Tea','Donuts','Cold Drinks') AND id NOT IN (SELECT category_id FROM products WHERE category_id IS NOT NULL) AND id NOT IN (SELECT parent_id FROM categories WHERE parent_id IS NOT NULL);

-- Group tiles (selection only, never sold themselves)
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon,active)
 SELECT (SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1),'BEV-005','Coffee',0,0,0,0,'☕',1;
INSERT INTO categories (name,parent_id) SELECT 'Pastry',NULL FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name='Pastry' AND parent_id IS NULL);
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon,active)
 SELECT (SELECT id FROM categories WHERE name='Pastry' AND parent_id IS NULL LIMIT 1),'PST-001','Donuts',0,0,0,0,'🍩',1;

-- Sub categories, each linked to its group tile
UPDATE categories SET name='Types of coffee', for_product_id=(SELECT id FROM products WHERE sku='BEV-005' LIMIT 1) WHERE name IN ('Different flavor of coffee','Types of coffee');
INSERT INTO categories (name,parent_id,for_product_id) SELECT 'Types of milk tea',(SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1),(SELECT id FROM products WHERE name='Milk Tea' AND category_id=(SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1) LIMIT 1) FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name='Types of milk tea');
INSERT INTO categories (name,parent_id,for_product_id) SELECT 'Types of donuts',(SELECT id FROM categories WHERE name='Pastry' AND parent_id IS NULL LIMIT 1),(SELECT id FROM products WHERE sku='PST-001' LIMIT 1) FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name='Types of donuts');

-- Old loose coffee drinks move into Types of coffee
UPDATE products SET category_id=(SELECT id FROM categories WHERE name='Types of coffee' LIMIT 1) WHERE name IN ('Iced Americano','Caffe Latte') AND category_id=(SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1);

-- Samples (skipped if the SKU exists)
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon,active)
SELECT (SELECT id FROM categories WHERE name='Types of milk tea' LIMIT 1), t.sku,t.name,t.price,t.cost,0,0,'🧋',1 FROM (
 SELECT 'MLK-001' sku,'Chocolate Tea' name,110 price,30 cost UNION ALL SELECT 'MLK-002','Buko Tea',115,32 UNION ALL SELECT 'MLK-003','Orange Tea',105,28
 UNION ALL SELECT 'MLK-004','Wintermelon Milk Tea',110,30 UNION ALL SELECT 'MLK-005','Okinawa Milk Tea',120,34 UNION ALL SELECT 'MLK-006','Taro Milk Tea',120,34
 UNION ALL SELECT 'MLK-007','Matcha Milk Tea',130,38 UNION ALL SELECT 'MLK-008','Brown Sugar Milk Tea',125,35) t;
INSERT IGNORE INTO products (category_id,sku,name,price,cost,stock,track_stock,icon,active)
SELECT (SELECT id FROM categories WHERE name='Types of donuts' LIMIT 1), t.sku,t.name,t.price,t.cost,0,0,'🍩',1 FROM (
 SELECT 'DNT-001' sku,'Bavarian' name,45 price,14 cost UNION ALL SELECT 'DNT-002','Caramel',45,14 UNION ALL SELECT 'DNT-003','Chocolate',45,14
 UNION ALL SELECT 'DNT-004','Glazed',40,12 UNION ALL SELECT 'DNT-005','Strawberry',45,14 UNION ALL SELECT 'DNT-006','Ube',50,16
 UNION ALL SELECT 'DNT-007','Cookies & Cream',50,16 UNION ALL SELECT 'DNT-008','Choco Nut',50,16) t;

-- Link each sub category to its group tile (so tapping the tile shows the types)
UPDATE categories SET for_product_id=(SELECT id FROM products WHERE name='Milk Tea' AND category_id=(SELECT id FROM categories WHERE name='Beverages' AND parent_id IS NULL LIMIT 1) LIMIT 1) WHERE name='Types of milk tea';
UPDATE categories SET for_product_id=(SELECT id FROM products WHERE sku='BEV-005' LIMIT 1) WHERE name='Types of coffee';
UPDATE categories SET for_product_id=(SELECT id FROM products WHERE sku='PST-001' LIMIT 1) WHERE name='Types of donuts';
