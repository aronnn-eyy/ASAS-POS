-- Optional: the register adds these columns by itself the first time a discount type is used.
-- Run this in phpMyAdmin (database asas_pos > SQL) only if the register says it could not update the database.
-- If a column already exists, MySQL will say so and you can ignore it.
ALTER TABLE orders
  ADD COLUMN disc_code VARCHAR(16) NULL,
  ADD COLUMN disc_id VARCHAR(60) NULL,
  ADD COLUMN disc_name VARCHAR(80) NULL,
  ADD COLUMN vat_exempt DECIMAL(12,2) NOT NULL DEFAULT 0;
