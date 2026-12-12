-- Optional: the register widens this column by itself the first time Delivery, Foodpanda or GrabFood is used.
-- Run this in phpMyAdmin (database asas_pos > SQL) only if the register says it could not update the database.
ALTER TABLE orders MODIFY order_type VARCHAR(20) NOT NULL DEFAULT 'walkin';

-- Optional: turn on the Quick Service start screen (Dine In / Take Out / Delivery / Foodpanda / GrabFood).
-- You can also pick it in Settings > Business type.
UPDATE settings SET v='qsr' WHERE k='mode';
