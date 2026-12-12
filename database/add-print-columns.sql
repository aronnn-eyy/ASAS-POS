-- Receipt printing: counts how many times a receipt was printed from Transaction History (RE-PRINT label).
-- The POS applies this by itself. Import in phpMyAdmin only if your MySQL user cannot ALTER tables.
ALTER TABLE orders
  ADD COLUMN print_count INT NOT NULL DEFAULT 0,
  ADD COLUMN last_printed_at DATETIME NULL,
  ADD COLUMN last_printed_by INT NULL;
