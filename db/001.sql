
//dashboard queries

-- Get all feeding records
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

-- Total feeding records
SELECT COUNT(*) AS total_records
FROM transactions;

-- Total vitamins
SELECT COUNT(*) AS total_vitamins
FROM products;

-- Total chicken types recorded
SELECT COUNT(DISTINCT chicken) AS total_chicken_types
FROM transactions;


