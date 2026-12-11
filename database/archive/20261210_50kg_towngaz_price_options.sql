-- Historical one-time data correction. The current price-column migration
-- already applies this value. Do not replay against the current schema.
-- Correct the current 50kg TownGaz catalog prices without altering any
-- historical sale_items rows. `with_tank_price` is the with-tank price; exchange_price
-- is used only when the POS/customer flow selects the exchange option.
UPDATE products
SET with_tank_price = 10050.00,
    exchange_price = 5300.00
WHERE product_name = '50kg TownGaz';
