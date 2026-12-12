-- Transaction History: Date Ordered, Date Transacted (paid) and void audit.
-- The POS applies this by itself. Import in phpMyAdmin only if your MySQL user cannot ALTER tables.
ALTER TABLE orders
  ADD COLUMN ordered_at DATETIME NULL,
  ADD COLUMN paid_at DATETIME NULL,
  ADD COLUMN voided_at DATETIME NULL,
  ADD COLUMN voided_by INT NULL;
UPDATE orders SET ordered_at=created_at, paid_at=IF(status='held', NULL, created_at);
