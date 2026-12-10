-- Customer catalog pricing update. Run once after taking a database backup.
-- Existing sale_items are not changed: their recorded unit_price/subtotal remain intact.

-- The exchange-price column exists in newer BOMS databases. Add it only when
-- upgrading an older database that does not yet have it.
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'exchange_price') = 0,
  'ALTER TABLE products ADD COLUMN exchange_price DECIMAL(10,2) NULL AFTER price',
  'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

-- A public request keeps the server-selected price option and amount. These
-- nullable fields leave all historical/internal delivery rows unchanged.
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'deliveries' AND COLUMN_NAME = 'requested_price_type') = 0,
  'ALTER TABLE deliveries ADD COLUMN requested_price_type VARCHAR(20) NULL AFTER quantity, ADD COLUMN requested_unit_price DECIMAL(10,2) NULL AFTER requested_price_type',
  'SELECT 1'
);
PREPARE statement FROM @sql;
EXECUTE statement;
DEALLOCATE PREPARE statement;

-- `price` is the with-tank/current catalog price; `exchange_price` is used
-- only where the customer selects an exchange. Product IDs are retained so
-- existing delivery and sales foreign keys remain valid.
UPDATE products
SET product_name = '11kg TownGaz', price = 3200.00, exchange_price = 1260.00
WHERE product_name IN ('11kg Cylinder', 'LPG 11kg Cylinder', '11kg TownGaz');

UPDATE products
SET product_name = '50kg TownGaz', price = 5300.00, exchange_price = NULL
WHERE product_name IN ('LPG 22kg Cylinder', '50kg TownGaz');

-- Keep the product record for historical references, but remove hoses from
-- every active catalog instead of deleting them.
UPDATE products
SET status = 'Inactive'
WHERE product_name IN ('LPG Hose (1m)', 'LPG Hose');

-- Add SuperKalan to each existing branch without assigning invented stock.
-- It becomes orderable automatically when branch stock is recorded.
INSERT INTO products (branch_id, product_name, category, price, exchange_price, stock, status)
SELECT b.id, '2.7kg SuperKalan', 'LPG Cylinder', 1000.00, 370.00, 0, 'Active'
FROM branches b
WHERE NOT EXISTS (
  SELECT 1 FROM products p
  WHERE p.branch_id = b.id AND p.product_name = '2.7kg SuperKalan'
);
