
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// SESSION PROTECTION
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// GET ALL VITAMINS FEEDING RECORDS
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
    <title>Dashboard -manok </title>
</head>

<body>

    <h1>
        manok pang pa bayot
    </h1>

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

    <h2>Dashboard</h2>

    <p>
       
        <?= htmlspecialchars($_SESSION['fullname'] ?? 'User') ?>!
    </p>

    <hr>

    <h3>Vitamins Feeding Records</h3>

    <p>
        <a href="transactions.php">Add Feeding Record</a>
    </p>

    <table border="1" cellpadding="8" cellspacing="0">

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
                            <?= htmlspecialchars(
                                date('F d, Y', strtotime($transaction['date_given']))
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($transaction['notes'] ?? '') ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5">No feeding records found.</td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <hr>


</body>
</html>
