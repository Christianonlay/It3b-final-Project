
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// SESSION PROTECTION
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// ADD CATEGORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {

    $categoryName = trim($_POST['category_name'] ?? '');

    if ($categoryName === '') {
        $error = "Category name is required.";
    } else {

        $check = $pdo->prepare("
            SELECT COUNT(*)
            FROM categories
            WHERE category_name = ?
        ");

        $check->execute([$categoryName]);

        if ($check->fetchColumn() > 0) {
            $error = "Category already exists.";
        } else {

            $stmt = $pdo->prepare("
                INSERT INTO categories (category_name)
                VALUES (?)
            ");

            $stmt->execute([$categoryName]);

            header("Location: categories.php?success=added");
            exit;
        }
    }
}

// UPDATE CATEGORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {

    $id = (int)($_POST['category_id'] ?? 0);
    $categoryName = trim($_POST['category_name'] ?? '');

    if ($id <= 0 || $categoryName === '') {
        $error = "Please enter a valid category name.";
    } else {

        $check = $pdo->prepare("
            SELECT COUNT(*)
            FROM categories
            WHERE category_name = ?
            AND category_id != ?
        ");

        $check->execute([$categoryName, $id]);

        if ($check->fetchColumn() > 0) {
            $error = "Category name already exists.";
        } else {

            $stmt = $pdo->prepare("
                UPDATE categories
                SET category_name = ?
                WHERE category_id = ?
            ");

            $stmt->execute([$categoryName, $id]);

            header("Location: categories.php?success=updated");
            exit;
        }
    }
}

// DELETE CATEGORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {

    $id = (int)($_POST['category_id'] ?? 0);

    try {

        $stmt = $pdo->prepare("
            DELETE FROM categories
            WHERE category_id = ?
        ");

        $stmt->execute([$id]);

        header("Location: categories.php?success=deleted");
        exit;

    } catch (PDOException $e) {
        $error = "Cannot delete this category because it is being used by existing vitamins.";
    }
}

// EDIT CATEGORY
$editCategory = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT *
        FROM categories
        WHERE category_id = ?
    ");

    $stmt->execute([$editId]);

    $editCategory = $stmt->fetch();

    if (!$editCategory) {
        $error = "Category not found.";
    }
}

// SEARCH CATEGORY
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT
        c.category_id,
        c.category_name,
        COUNT(p.product_id) AS total_products
    FROM categories c
    LEFT JOIN products p
        ON c.category_id = p.category_id
    WHERE c.category_name LIKE ?
    GROUP BY c.category_id, c.category_name
    ORDER BY c.category_id DESC
");

$stmt->execute(["%$search%"]);

$categories = $stmt->fetchAll();

// TOTAL CATEGORIES
$totalCategories = $pdo->query("
    SELECT COUNT(*)
    FROM categories
")->fetchColumn();

// SUCCESS MESSAGES
if (isset($_GET['success'])) {

    $messages = [
        'added' => 'Category successfully added!',
        'updated' => 'Category successfully updated!',
        'deleted' => 'Category successfully deleted!'
    ];

    $message = $messages[$_GET['success']] ?? '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories | Chicken & Vitamins</title>
</head>

<body>

    <h2>Chicken & Vitamins Management System</h2>

    <hr>

    <!-- NAVIGATION -->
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

    <h2>Categories Management</h2>

    <p>Manage chicken vitamins categories.</p>

    <!-- MESSAGES -->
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

    <!-- TOTAL CATEGORIES -->
    <h3>Total Categories: <?= number_format($totalCategories) ?></h3>

    <hr>

    <!-- ADD OR EDIT CATEGORY -->
    <h3>
        <?= $editCategory ? 'Edit Category' : 'Add New Category' ?>
    </h3>

    <form method="POST">

        <?php if ($editCategory): ?>

            <input
                type="hidden"
                name="category_id"
                value="<?= (int)$editCategory['category_id'] ?>"
            >

        <?php endif; ?>

        <p>
            <label for="category_name">Category Name:</label><br>

            <input
                type="text"
                name="category_name"
                id="category_name"
                placeholder="Enter category name"
                value="<?= htmlspecialchars($editCategory['category_name'] ?? '') ?>"
                required
            >
        </p>

        <button
            type="submit"
            name="<?= $editCategory ? 'update_category' : 'add_category' ?>"
        >
            <?= $editCategory ? 'Update Category' : 'Add Category' ?>
        </button>

        <?php if ($editCategory): ?>
            <a href="categories.php">Cancel</a>
        <?php endif; ?>

    </form>

    <hr>

    <!-- SEARCH -->
    <h3>Search Categories</h3>

    <form method="GET">

        <input
            type="text"
            name="search"
            placeholder="Search category..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit">Search</button>

        <a href="categories.php">Reset</a>

    </form>

    <hr>

    <!-- CATEGORY LIST -->
    <h3>Category List</h3>

    <table border="1" cellpadding="8" cellspacing="0">

        <thead>
            <tr>
                <th>Category ID</th>
                <th>Category Name</th>
                <th>Total Vitamins</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($categories)): ?>

                <?php foreach ($categories as $category): ?>

                    <tr>

                        <td>
                            <?= (int)$category['category_id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($category['category_name']) ?>
                        </td>

                        <td>
                            <?= number_format($category['total_products']) ?>
                        </td>

                        <td>

                            <a href="categories.php?edit=<?= (int)$category['category_id'] ?>">
                                Edit
                            </a>

                            |

                            <form
                                method="POST"
                                onsubmit="return confirm('Are you sure you want to delete this category?');"
                            >

                                <input
                                    type="hidden"
                                    name="category_id"
                                    value="<?= (int)$category['category_id'] ?>"
                                >

                                <button type="submit" name="delete_category">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4">No categories found.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <p>Showing <?= count($categories) ?> categories.</p>

    <hr>

    <p>Chicken & Vitamins Management System</p>

</body>
</html>
