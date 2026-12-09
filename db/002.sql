-- Inventory
-- Display feeding records
SELECT
    t.chicken,
    p.product_name,
    t.quantity,
    t.unit,
    t.date_given,
    t.notes
FROM transactions t
INNER JOIN products p
    ON t.vitamins_id = p.product_id
ORDER BY t.date_given DESC;

-- Search inventory records
SELECT
    t.chicken,
    p.product_name,
    t.quantity,
    t.unit,
    t.date_given,
    t.notes
FROM transactions t
INNER JOIN products p
    ON t.vitamins_id = p.product_id
WHERE t.chicken LIKE CONCAT('%', ?, '%')
   OR p.product_name LIKE CONCAT('%', ?, '%')
ORDER BY t.date_given DESC;

-- Get current vitamin stock
SELECT
    product_id,
    product_name,
    stock
FROM products
ORDER BY product_name ASC;

