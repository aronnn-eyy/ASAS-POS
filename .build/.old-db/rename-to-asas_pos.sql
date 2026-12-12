-- Run once in phpMyAdmin (SQL tab) to move existing data from pos_system to asas_pos.
-- Back up pos_system first (Export tab). Not needed for a fresh install.
CREATE DATABASE IF NOT EXISTS asas_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
RENAME TABLE
  pos_system.settings      TO asas_pos.settings,
  pos_system.users         TO asas_pos.users,
  pos_system.categories    TO asas_pos.categories,
  pos_system.products      TO asas_pos.products,
  pos_system.dining_tables TO asas_pos.dining_tables,
  pos_system.orders        TO asas_pos.orders,
  pos_system.order_items   TO asas_pos.order_items;
