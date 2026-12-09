
-- 1. CREATE INVENTORY TABLE
CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    vitamin_id INT NOT NULL,
    quantity_added INT NOT NULL DEFAULT 0,
    quantity_used INT NOT NULL DEFAULT 0,
    stock_remaining INT NOT NULL DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (vitamin_id)
        REFERENCES vitamins(vitamin_id)
);

-- 2. DISPLAY INVENTORY
SELECT
    i.inventory_id,
    v.vitamin_name,
    i.quantity_added,
    i.quantity_used,
    i.stock_remaining,
    i.last_updated
FROM inventory i
INNER JOIN vitamins v
    ON i.vitamin_id = v.vitamin_id;

-- 3. DISPLAY LOW STOCK
SELECT
    v.vitamin_name,
    i.stock_remaining
FROM inventory i
INNER JOIN vitamins v
    ON i.vitamin_id = v.vitamin_id
WHERE i.stock_remaining <= 10;

-- 4. DISPLAY TOTAL INVENTORY
SELECT
    COUNT(*) AS total_vitamins,
    SUM(stock_remaining) AS total_stock
FROM inventory;
