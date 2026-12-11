-- Explicit product-pricing model. Run ONCE after 20261209_customer_product_pricing.sql.
-- `exchange_price` is the ordinary LPG refill/exchange price.
-- `with_tank_price` is used only when the customer needs a new cylinder.
-- Accessories use `with_tank_price` as their standard price and have no exchange price.
-- Historical sale_items.unit_price and delivery snapshots are not changed.

ALTER TABLE products
  CHANGE COLUMN price with_tank_price DECIMAL(10,2) NOT NULL DEFAULT 0.00;

UPDATE products
SET with_tank_price = 3200.00, exchange_price = 1260.00
WHERE product_name = '11kg TownGaz';

UPDATE products
SET with_tank_price = 1000.00, exchange_price = 370.00
WHERE product_name = '2.7kg SuperKalan';

UPDATE products
SET with_tank_price = 10050.00, exchange_price = 5300.00
WHERE product_name = '50kg TownGaz';

UPDATE products
SET exchange_price = NULL
WHERE LOWER(category) = 'accessories';
