-- Adds the 'open' status: an order is created (with its unique order number) as soon as the first item is punched.
-- The app also runs this automatically the first time it is needed; importing it by hand is optional.
ALTER TABLE orders MODIFY COLUMN status ENUM('paid','held','void','open') NOT NULL DEFAULT 'paid';
