

CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- INSERT SAMPLE CATEGORIES
INSERT INTO categories (category_name, description) VALUES
('Vitamins', 'Vitamin supplements for chickens'),
('Vitamin B-Complex', 'Supports energy and metabolism'),
('Vitamin C', 'Supports immune system'),
('Vitamin E', 'Supports growth and health'),
('Multivitamins', 'Combination of essential vitamins');

-- DISPLAY ALL CATEGORIES
SELECT * FROM categories;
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