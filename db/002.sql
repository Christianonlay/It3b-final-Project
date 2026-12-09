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

-- Records
-- Get feeding records by date range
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
WHERE t.date_given BETWEEN ? AND ?
ORDER BY t.date_given DESC;

-- Count feeding records by date range
SELECT COUNT(*) AS total_records
FROM transactions
WHERE date_given BETWEEN ? AND ?;

-- Group feeding records by chicken
SELECT
    chicken,
    COUNT(*) AS total_records
FROM transactions
GROUP BY chicken;

-- Group feeding records by vitamins
SELECT
    p.product_name,
    COUNT(t.transaction_id) AS total_given
FROM products p
LEFT JOIN transactions t
    ON p.product_id = t.vitamins_id
GROUP BY p.product_id, p.product_name;

