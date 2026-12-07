
<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// AVAILABLE VITAMINS
$vitaminOptions = [
    "Multivitamins",
    "Vitamin B-Complex",
    "Vitamin C",
    "Vitamin E + Selenium",
    "Vitamin A, D3, E",
    "Vitamin D3",
    "Vitamin K",
    "Electrolytes + Vitamins",
    "Amino Acids + Vitamins",
    "Probiotics",
    "Poultry Vitamin Supplement",
    "Calcium Supplement",
    "Mineral Supplement"
];

// AUTOMATICALLY CREATE VITAMINS CATEGORY IF NONE EXISTS
$categoryStmt = $pdo->query("
    SELECT category_id, category_name
    FROM categories
    WHERE LOWER(category_name) LIKE '%vitamin%'
    ORDER BY category_id ASC
");

$categories = $categoryStmt->fetchAll();

if (empty($categories)) {

    $stmt = $pdo->prepare("
        INSERT INTO categories (category_name)
        VALUES (?)
    ");

    $stmt->execute(["Vitamins"]);

    $categoryStmt = $pdo->query("
        SELECT category_id, category_name
        FROM categories
        WHERE LOWER(category_name) LIKE '%vitamin%'
        ORDER BY category_id ASC
    ");

    $categories = $categoryStmt->fetchAll();
}

// ADD VITAMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {

    $name = trim($_POST['product_name'] ?? '');
    $category = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $stock = $_POST['stock'] ?? '';

    if (
        !in_array($name, $vitaminOptions, true) ||
        !$category ||
        filter_var($stock, FILTER_VALIDATE_INT) === false ||
        (int)$stock < 0
    ) {
        $error = "Please enter valid vitamin information.";

    } else {

        $checkCategory = $pdo->prepare("
            SELECT category_id
            FROM categories
            WHERE category_id = ?
            AND LOWER(category_name) LIKE '%vitamin%'
        ");

        $checkCategory->execute([$category]);

        if (!$checkCategory->fetch()) {

            $error = "Invalid vitamins category.";

        } else {

            $checkDuplicate = $pdo->prepare("
                SELECT product_id
                FROM products
                WHERE product_name = ?
            ");

            $checkDuplicate->execute([$name]);

            if ($checkDuplicate->fetch()) {

                $error = "This vitamin already exists.";

            } else {

                try {

                    $stmt = $pdo->prepare("
                        INSERT INTO products (
                            category_id,
                            product_name,
                            description,
                            price,
                            stock,
                            reorder_level,
                            expiration_date
                        )
                        VALUES (?, ?, ?, 0, ?, 0, NULL)
                    ");

                    $stmt->execute([
                        $category,
                        $name,
                        $description,
                        $stock
                    ]);

                    header("Location: products.php?success=added");
                    exit;

                } catch (PDOException $e) {

                    $error = "Unable to add vitamin: " . $e->getMessage();
                }
            }
        }
    }
}

// UPDATE VITAMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {

    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $name = trim($_POST['product_name'] ?? '');
    $category = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');
    $stock = $_POST['stock'] ?? '';

    if (
        !$id ||
        !in_array($name, $vitaminOptions, true) ||
        !$category ||
        filter_var($stock, FILTER_VALIDATE_INT) === false ||
        (int)$stock < 0
    ) {

        $error = "Please enter valid vitamin information.";

    } else {

        $checkCategory = $pdo->prepare("
            SELECT category_id
            FROM categories
            WHERE category_id = ?
            AND LOWER(category_name) LIKE '%vitamin%'
        ");

        $checkCategory->execute([$category]);

        if (!$checkCategory->fetch()) {

            $error = "Invalid vitamins category.";

        } else {

            $checkDuplicate = $pdo->prepare("
                SELECT product_id
                FROM products
                WHERE product_name = ?
                AND product_id != ?
            ");

            $checkDuplicate->execute([$name, $id]);

            if ($checkDuplicate->fetch()) {

                $error = "This vitamin already exists.";

            } else {

                $stmt = $pdo->prepare("
                    UPDATE products
                    SET
                        category_id = ?,
                        product_name = ?,
                        description = ?,
                        stock = ?
                    WHERE product_id = ?
                ");

                $stmt->execute([
                    $category,
                    $name,
                    $description,
                    $stock,
                    $id
                ]);

                header("Location: products.php?success=updated");
                exit;
            }
        }
    }
}

// DELETE VITAMIN
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {

    $id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if (!$id) {

        $error = "Invalid vitamin selected.";

    } else {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM products
                WHERE product_id = ?
            ");

            $stmt->execute([$id]);

            header("Location: products.php?success=deleted");
            exit;

        } catch (PDOException $e) {

            $error = "This vitamin cannot be deleted because it is already used in feeding records.";
        }
    }
}

// GET VITAMIN FOR EDITING
$editProduct = null;

if (isset($_GET['edit'])) {

    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($editId) {

        $stmt = $pdo->prepare("
            SELECT p.*
            FROM products p
            INNER JOIN categories c
                ON p.category_id = c.category_id
            WHERE p.product_id = ?
            AND LOWER(c.category_name) LIKE '%vitamin%'
        ");

        $stmt->execute([$editId]);

        $editProduct = $stmt->fetch();

        if (!$editProduct) {
            $error = "Vitamin not found.";
        }
    }
}

// SEARCH VITAMINS
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT
        p.product_id,
        p.product_name,
        p.description,
        p.stock,
        c.category_name
    FROM products p
    INNER JOIN categories c
        ON p.category_id = c.category_id
    WHERE LOWER(c.category_name) LIKE '%vitamin%'
    AND p.product_name LIKE ?
    ORDER BY p.product_id DESC
");

$stmt->execute(["%$search%"]);

$products = $stmt->fetchAll();

// SUCCESS MESSAGE
if (isset($_GET['success'])) {

    $messages = [
        'added' => 'Vitamin successfully added!',
        'updated' => 'Vitamin successfully updated!',
        'deleted' => 'Vitamin successfully deleted!'
    ];

    $message = $messages[$_GET['success']] ?? '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vitamins | Chicken & Vitamins</title>
</head>

<body>

    <h2>Chicken & Vitamins Management System</h2>

    <hr>

    <nav>
        <a href="dashboard.php">Dashboard</a> |
        <a href="products.php">Vitamins</a> |
        <a href="categories.php">Categories</a> |
        <a href="transactions.php">Transactions</a> |
        <a href="inventory.php">Inventory</a> |
        <a href="reports.php">Reports</a> |

        <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
            <a href="users.php">Users</a> |
        <?php endif; ?>

        <a href="logout.php">Logout</a>
    </nav>

    <hr>

    <h2>Manage Vitamins</h2>

    <p>Add and manage vitamins given to chickens.</p>

    <?php if ($message !== ''): ?>
        <p>
            <strong><?= htmlspecialchars($message) ?></strong>
        </p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p>
            <strong>Error: <?= htmlspecialchars($error) ?></strong>
        </p>
    <?php endif; ?>

    <hr>

    <h3><?= $editProduct ? 'Edit Vitamin' : 'Add New Vitamin' ?></h3>

    <form method="POST">

        <?php if ($editProduct): ?>
            <input
                type="hidden"
                name="product_id"
                value="<?= (int)$editProduct['product_id'] ?>"
            >
        <?php endif; ?>

        <p>
            <label for="product_name">Select Vitamins:</label><br>

            <select name="product_name" id="product_name" required>

                <option value="">-- Choose Vitamins --</option>

                <?php foreach ($vitaminOptions as $vitamin): ?>

                    <option
                        value="<?= htmlspecialchars($vitamin) ?>"
                        <?= ($editProduct['product_name'] ?? '') === $vitamin
                            ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($vitamin) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </p>

        <p>
            <label for="category_id">Category:</label><br>

            <select name="category_id" id="category_id" required>

                <option value="">-- Select Category --</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category['category_id'] ?>"
                        <?= isset($editProduct['category_id']) &&
                            $editProduct['category_id'] == $category['category_id']
                            ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['category_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </p>

        <p>
            <label for="description">Description:</label><br>

            <textarea
                name="description"
                id="description"
                rows="3"
                cols="40"
                placeholder="Enter vitamin description"
            ><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
        </p>

        <p>
            <label for="stock">Stock Quantity:</label><br>

            <input
                type="number"
                name="stock"
                id="stock"
                min="0"
                step="1"
                placeholder="Enter available stock"
                value="<?= htmlspecialchars((string)($editProduct['stock'] ?? '0')) ?>"
                required
            >
        </p>

        <button
            type="submit"
            name="<?= $editProduct ? 'update_product' : 'add_product' ?>"
        >
            <?= $editProduct ? 'Update Vitamin' : 'Add Vitamin' ?>
        </button>

        <?php if ($editProduct): ?>
            <a href="products.php">Cancel</a>
        <?php endif; ?>

    </form>

    <hr>

    <h3>Search Vitamins</h3>

    <form method="GET">

        <input
            type="text"
            name="search"
            placeholder="Search vitamins..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit">Search</button>

        <a href="products.php">Reset</a>

    </form>

    <hr>

    <h3>Vitamins List</h3>

    <table border="1" cellpadding="8" cellspacing="0">

        <thead>
            <tr>
                <th>ID</th>
                <th>Vitamins Name</th>
                <th>Category</th>
                <th>Description</th>
                <th>Stock Quantity</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($products)): ?>

                <?php foreach ($products as $product): ?>

                    <tr>

                        <td>
                            <?= (int)$product['product_id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($product['product_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($product['category_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($product['description'] ?? '') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($product['stock']) ?>
                        </td>

                        <td>

                            <a href="products.php?edit=<?= (int)$product['product_id'] ?>">
                                Edit
                            </a>

                            |

                            <form
                                method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this vitamin?');"
                            >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int)$product['product_id'] ?>"
                                >

                                <button type="submit" name="delete_product">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">No vitamins found. Add your first vitamin above.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <p>Total Vitamins: <?= count($products) ?></p>

</body>
</html>
