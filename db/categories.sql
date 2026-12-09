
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


//vitamimns
-- Display all vitamins
SELECT *
FROM products
ORDER BY product_name ASC;

-- Search vitamins
SELECT *
FROM products
WHERE product_name LIKE CONCAT('%', ?, '%');

-- Add vitamin
INSERT INTO products (
    category_id,
    product_name,
    description,
    price,
    stock,
    reorder_level,
    expiration_date
)
VALUES (?, ?, ?, 0, ?, 0, NULL);

-- Update vitamin
UPDATE products
SET
    product_name = ?,
    description = ?,
    stock = ?
WHERE product_id = ?;

-- Delete vitamin
DELETE FROM products
WHERE product_id = ?;


//Categories
-- Display categories
SELECT *
FROM categories
ORDER BY category_name ASC;

-- Search categories
SELECT *
FROM categories
WHERE category_name LIKE CONCAT('%', ?, '%');

-- Add category
INSERT INTO categories (category_name)
VALUES (?);

-- Update category
UPDATE categories
SET category_name = ?
WHERE category_id = ?;

-- Delete category
DELETE FROM categories
WHERE category_id = ?;



//Transactions
-- Display all feeding transactions
SELECT
    t.transaction_id,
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

-- Search transactions
SELECT
    t.transaction_id,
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

-- Add feeding transaction
INSERT INTO transactions (
    chicken,
    vitamins_id,
    quantity,
    unit,
    date_given,
    notes,
    user_id
)
VALUES (?, ?, ?, ?, ?, ?, ?);

-- Update feeding transaction
UPDATE transactions
SET
    chicken = ?,
    vitamins_id = ?,
    quantity = ?,
    unit = ?,
    date_given = ?,
    notes = ?
WHERE transaction_id = ?;

-- Delete feeding transaction
DELETE FROM transactions
WHERE transaction_id = ?;