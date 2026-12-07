
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// SESSION PROTECTION
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// GET ALL CHICKEN VITAMINS FEEDING RECORDS
$stmt = $pdo->query("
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
    ORDER BY t.date_given DESC
");

$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory - Chicken & Vitamins Management System</title>
</head>

<body>

    <h1>Chicken & Vitamins Management System</h1>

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

    <h2>Inventory</h2>

    <p>List of chicken vitamins feeding records.</p>

    <p>
        <a href="transactions.php">Add Feeding Record</a>
    </p>

    <h3>Feeding Records</h3>

    <table>

        <thead>
            <tr>
                <th>Chicken</th>
                <th>Vitamins</th>
                <th>Quantity</th>
                <th>Date Given</th>
                <th>Notes</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($transactions)): ?>

                <?php foreach ($transactions as $transaction): ?>

                    <tr>
                        <td>
                            <?= htmlspecialchars($transaction['chicken']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction['product_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction['quantity']) ?>
                            <?= htmlspecialchars($transaction['unit']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(date('F d, Y', strtotime($transaction['date_given']))) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction['notes'] ?? '') ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">No records found.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <hr>

    <p>Chicken & Vitamins Management System</p>

</body>
</html>
