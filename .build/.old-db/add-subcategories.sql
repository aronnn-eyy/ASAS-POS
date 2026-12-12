-- Optional: the POS adds these columns automatically the first time the register or Products page opens.
-- Import only if your MySQL user cannot ALTER tables.
ALTER TABLE categories ADD COLUMN parent_id INT NULL, ADD INDEX idx_cat_parent (parent_id);
ALTER TABLE categories ADD COLUMN main_label VARCHAR(40) NULL;
ALTER TABLE categories ADD COLUMN for_product_id INT NULL;
