-- Customer catalog pricing update — phpMyAdmin / MariaDB compatible.
-- Run this file ONCE, after taking a database backup. Do not run it against a
-- database that already uses the newer `with_tank_price` column; use the
-- follow-up migration 20261211_explicit_product_price_columns.sql instead.
-- Existing sale_items are deliberately not changed: they preserve historical prices.

ALTER TABLE products
  ADD COLUMN exchange_price DECIMAL(10,2) NULL AFTER price;

ALTER TABLE deliveries
  ADD COLUMN requested_price_type VARCHAR(20) NULL AFTER quantity;

ALTER TABLE deliveries
  ADD COLUMN requested_unit_price DECIMAL(10,2) NULL AFTER requested_price_type;

UPDATE products
SET product_name = '11kg TownGaz', price = 3200.00, exchange_price = 1260.00
WHERE product_name IN ('11kg Cylinder', 'LPG 11kg Cylinder', '11kg TownGaz');

UPDATE products
SET product_name = '50kg TownGaz', price = 10050.00, exchange_price = 5300.00
WHERE product_name IN ('LPG 22kg Cylinder', '50kg TownGaz');

UPDATE products
SET status = 'Inactive'
WHERE product_name IN ('LPG Hose (1m)', 'LPG Hose');

INSERT INTO products (branch_id, product_name, category, price, exchange_price, stock, status)
SELECT b.id, '2.7kg SuperKalan', 'LPG Cylinder', 1000.00, 370.00, 0, 'Active'
FROM branches b
WHERE NOT EXISTS (
  SELECT 1 FROM products p
  WHERE p.branch_id = b.id AND p.product_name = '2.7kg SuperKalan'
);
