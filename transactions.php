
<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";

// SAVE FEEDING TRANSACTION
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_transaction'])) {

    $chicken = trim($_POST['chicken'] ?? '');
    $vitamins_id = filter_input(INPUT_POST, 'vitamins_id', FILTER_VALIDATE_INT);
    $quantity = trim($_POST['quantity'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $date_given = $_POST['date_given'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    // AVAILABLE CHICKEN TYPES
    $chickenOptions = [
        "Broiler",
        "Layer",
        "Native Chicken",
        "Free-range Chicken"
    ];

    // AVAILABLE UNITS
    $unitOptions = [
        "ml",
        "L",
        "g",
        "kg",
        "tablet",
        "piece"
    ];

    // VALIDATE INPUTS
    $validDate = DateTime::createFromFormat('!Y-m-d', $date_given);

    if (
        !in_array($chicken, $chickenOptions, true) ||
        !$vitamins_id ||
        !is_numeric($quantity) ||
        $quantity <= 0 ||
        !in_array($unit, $unitOptions, true) ||
        !$validDate ||
        $validDate->format('Y-m-d') !== $date_given
    ) {
        $error = "Please complete all required fields correctly.";
    } else {

        try {
            $pdo->beginTransaction();

            // CHECK VITAMINS STOCK
            $stmt = $pdo->prepare("
                SELECT
                    p.product_id,
                    p.product_name,
                    p.stock
                FROM products p
                INNER JOIN categories c
                    ON p.category_id = c.category_id
                WHERE p.product_id = ?
                AND LOWER(c.category_name) LIKE '%vitamin%'
                FOR UPDATE
            ");

            $stmt->execute([$vitamins_id]);
            $vitamin = $stmt->fetch();

            if (!$vitamin) {
                throw new Exception("Selected vitamins were not found.");
            }

            if ($quantity > $vitamin['stock']) {
                throw new Exception(
                    "Insufficient stock. Available stock: " . $vitamin['stock']
                );
            }

            // SAVE FEEDING RECORD
            $stmt = $pdo->prepare("
                INSERT INTO transactions
                (
                    chicken,
                    vitamins_id,
                    quantity,
                    unit,
                    date_given,
                    notes,
                    user_id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $chicken,
                $vitamins_id,
                $quantity,
                $unit,
                $date_given,
                $notes,
                $_SESSION['user_id']
            ]);

            // DEDUCT VITAMINS STOCK
            $stmt = $pdo->prepare("
                UPDATE products
                SET stock = stock - ?
                WHERE product_id = ?
            ");

            $stmt->execute([
                $quantity,
                $vitamins_id
            ]);

            $pdo->commit();

            header("Location: transactions.php?success=saved");
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

// SUCCESS MESSAGE
if (isset($_GET['success']) && $_GET['success'] === 'saved') {
    $message = "Vitamins feeding record saved successfully!";
}

// GET AVAILABLE VITAMINS
$stmt = $pdo->query("
    SELECT
        p.product_id,
        p.product_name,
        p.stock
    FROM products p
    INNER JOIN categories c
        ON p.category_id = c.category_id
    WHERE LOWER(c.category_name) LIKE '%vitamin%'
    ORDER BY p.product_name ASC
");

$vitamins = $stmt->fetchAll();

// GET TRANSACTION HISTORY
$stmt = $pdo->query("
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
    ORDER BY t.date_given DESC, t.transaction_id DESC
");

$records = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions | Chicken & Vitamins</title>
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

    <h2>Vitamins Feeding Transactions</h2>

    <p>Record the vitamins given to your chickens.</p>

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

    <!-- ADD FEEDING RECORD -->
    <h3>Add Feeding Record</h3>

    <form method="POST">

        <p>
            <label for="chicken">Chicken:</label><br>

            <select name="chicken" id="chicken" required>
                <option value="">-- Select Chicken --</option>
                <option value="Broiler">Broiler</option>
                <option value="Layer">Layer</option>
                <option value="Native Chicken">Native Chicken</option>
                <option value="Free-range Chicken">Free-range Chicken</option>
            </select>
        </p>

        <p>
            <label for="vitamins_id">Vitamins:</label><br>

            <select name="vitamins_id" id="vitamins_id" required>

                <option value="">-- Select Vitamins --</option>

                <?php foreach ($vitamins as $vitamin): ?>

                    <option
                        value="<?= htmlspecialchars($vitamin['product_id']) ?>"
                        <?= $vitamin['stock'] <= 0 ? 'disabled' : '' ?>
                    >
                        <?= htmlspecialchars($vitamin['product_name']) ?>
                        (Stock: <?= htmlspecialchars($vitamin['stock']) ?>)
                    </option>

                <?php endforeach; ?>

            </select>
        </p>

        <p>
            <label for="quantity">Quantity:</label><br>

            <input
                type="number"
                name="quantity"
                id="quantity"
                min="0.01"
                step="0.01"
                placeholder="Enter quantity"
                required
            >
        </p>

        <p>
            <label for="unit">Unit:</label><br>

            <select name="unit" id="unit" required>
                <option value="">-- Select Unit --</option>
                <option value="ml">Milliliter (ml)</option>
                <option value="L">Liter (L)</option>
                <option value="g">Grams (g)</option>
                <option value="kg">Kilograms (kg)</option>
                <option value="tablet">Tablet</option>
                <option value="piece">Piece</option>
            </select>
        </p>

        <p>
            <label for="date_given">Date Given:</label><br>

            <input
                type="date"
                name="date_given"
                id="date_given"
                value="<?= date('Y-m-d') ?>"
                required
            >
        </p>

        <p>
            <label for="notes">Notes:</label><br>

            <textarea
                name="notes"
                id="notes"
                rows="3"
                cols="40"
                placeholder="Example: Mixed with drinking water"
            ></textarea>
        </p>

        <button
            type="submit"
            name="save_transaction"
            <?= empty($vitamins) ? 'disabled' : '' ?>
        >
            Save Feeding Record
        </button>

    </form>

    <?php if (empty($vitamins)): ?>
        <p>
            No vitamins available. Please add vitamins first in the Vitamins page.
        </p>
    <?php endif; ?>

    <hr>

    <!-- TRANSACTION HISTORY -->
    <h3>Feeding Records History</h3>

    <p>
        Total Records: <?= count($records) ?>
    </p>

    <table border="1" cellpadding="8" cellspacing="0">

        <thead>
            <tr>
                <th>ID</th>
                <th>Chicken</th>
                <th>Vitamins</th>
                <th>Quantity</th>
                <th>Date Given</th>
                <th>Notes</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($records)): ?>

                <?php foreach ($records as $record): ?>

                    <tr>
                        <td>
                            <?= (int)$record['transaction_id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['chicken']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['product_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['quantity']) ?>
                            <?= htmlspecialchars($record['unit']) ?>
                        </td>

                        <td>
                            <?= date(
                                'F d, Y',
                                strtotime($record['date_given'])
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['notes'] ?? '') ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">
                        No feeding records yet.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <hr>

    <p>

</body>
</html>
