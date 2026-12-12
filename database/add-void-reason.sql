-- Void reason: why a transaction / receipt was voided (typed or chosen from the list).
-- The POS applies this by itself. Import in phpMyAdmin only if your MySQL user cannot ALTER tables.
ALTER TABLE orders ADD COLUMN void_reason VARCHAR(255) NULL;
