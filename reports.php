
<?php
session_start();

require_once __DIR__ . '/config/database.php';

// SESSION PROTECTION
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// DEFAULT DATE FILTER
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// VALIDATE DATE FORMAT
$validStart = DateTime::createFromFormat('!Y-m-d', $startDate);
$validEnd = DateTime::createFromFormat('!Y-m-d', $endDate);

if (
    !$validStart ||
    !$validEnd ||
    $validStart->format('Y-m-d') !== $startDate ||
    $validEnd->format('Y-m-d') !== $endDate ||
    $startDate > $endDate
) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

// GET FEEDING RECORDS
$stmt = $pdo->prepare("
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
    WHERE t.date_given >= ?
      AND t.date_given <= ?
    ORDER BY t.date_given DESC
");

$stmt->execute([$startDate, $endDate]);

$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Chicken & Vitamins Management System</title>
</head>

<body>

    <h1>Chicken & Vitamins Management System</h1>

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

    <h2>Feeding Records Report</h2>

    <p>View chicken vitamins feeding records.</p>

    <hr>

    <!-- DATE FILTER -->
    <h3>Filter Records</h3>

    <form method="GET" action="reports.php">

        <p>
            <label for="start_date">Start Date:</label><br>
            <input
                type="date"
                name="start_date"
                id="start_date"
                value="<?= htmlspecialchars($startDate) ?>"
                required
            >
        </p>

        <p>
            <label for="end_date">End Date:</label><br>
            <input
                type="date"
                name="end_date"
                id="end_date"
                value="<?= htmlspecialchars($endDate) ?>"
                required
            >
        </p>

        <button type="submit">Filter Records</button>

        <a href="reports.php">Reset</a>

    </form>

    <hr>

    <!-- REPORT SUMMARY -->
    <h3>Vitamins Feeding Records</h3>

    <p>
        Start Date: <?= htmlspecialchars($startDate) ?>
    </p>

    <p>
        End Date: <?= htmlspecialchars($endDate) ?>
    </p>

    <p>
        Total Records: <?= count($transactions) ?>
    </p>

    <!-- PRINT REPORT -->
    <button type="button" onclick="window.print()">
        Print Report
    </button>

    <hr>

    <!-- FEEDING RECORDS TABLE -->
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
                    <td colspan="5">
                        No feeding records found for this date range.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <hr>

    <p>Chicken & Vitamins Management System</p>

</body>
</html>
