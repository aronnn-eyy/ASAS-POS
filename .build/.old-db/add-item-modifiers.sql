-- Optional: the POS adds this column automatically on first use. Import only if your MySQL user cannot ALTER tables.
ALTER TABLE order_items ADD COLUMN mods TEXT NULL;
