-- ASAS POS: allow the new payment methods (GCash, Maya, Foodpanda, GrabFood).
-- The register applies this automatically on the first such sale if the database user may ALTER;
-- otherwise import this file once in phpMyAdmin.
ALTER TABLE orders MODIFY method VARCHAR(20) NULL;

-- Lines of a "Multiple payment" sale (one bill settled with several payment types).
CREATE TABLE IF NOT EXISTS order_payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  method VARCHAR(20) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  KEY (order_id)
);
