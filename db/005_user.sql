-- Display all users
SELECT
    user_id,
    fullname,
    username,
    role
FROM users
ORDER BY fullname ASC;

-- Search users
SELECT
    user_id,
    fullname,
    username,
    role
FROM users
WHERE fullname LIKE CONCAT('%', ?, '%')
   OR username LIKE CONCAT('%', ?, '%');

-- Login user
SELECT *
FROM users
WHERE username = ?
LIMIT 1;

-- Add user
INSERT INTO users (
    fullname,
    username,
    password,
    role
)
VALUES (?, ?, ?, ?);

-- Update user information
UPDATE users
SET
    fullname = ?,
    username = ?,
    role = ?
WHERE user_id = ?;

-- Update user password
UPDATE users
SET password = ?
WHERE user_id = ?;

-- Delete user
DELETE FROM users
WHERE user_id = ?;