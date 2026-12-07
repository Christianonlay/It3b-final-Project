
<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// ADMIN ONLY
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

$message = "";
$error = "";

// ADD OR UPDATE USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {

    $user_id = (int)($_POST['user_id'] ?? 0);
    $fullname = trim($_POST['fullname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'staff';

    if ($fullname === '' || $username === '') {
        $error = "Full name and username are required.";

    } elseif (!in_array($role, ['admin', 'staff'], true)) {
        $error = "Invalid user role.";

    } elseif ($user_id === 0 && $password === '') {
        $error = "Password is required for a new user.";

    } else {

        try {

            if ($user_id > 0) {

                if ($password !== '') {

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET fullname = ?,
                            username = ?,
                            password = ?,
                            role = ?
                        WHERE user_id = ?
                    ");

                    $stmt->execute([
                        $fullname,
                        $username,
                        $hashedPassword,
                        $role,
                        $user_id
                    ]);

                } else {

                    $stmt = $pdo->prepare("
                        UPDATE users
                        SET fullname = ?,
                            username = ?,
                            role = ?
                        WHERE user_id = ?
                    ");

                    $stmt->execute([
                        $fullname,
                        $username,
                        $role,
                        $user_id
                    ]);
                }

                // UPDATE CURRENT SESSION IF USER EDITS OWN ACCOUNT
                if ($user_id === (int)$_SESSION['user_id']) {
                    $_SESSION['fullname'] = $fullname;
                    $_SESSION['user_role'] = $role;
                }

                $message = "User updated successfully!";

            } else {

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (fullname, username, password, role)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $fullname,
                    $username,
                    $hashedPassword,
                    $role
                ]);

                $message = "User added successfully!";
            }

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                $error = "Username already exists or this user cannot be updated.";
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// DELETE USER
if (isset($_GET['delete'])) {

    $delete_id = (int)$_GET['delete'];

    if ($delete_id === (int)$_SESSION['user_id']) {

        $error = "You cannot delete your own account.";

    } else {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM users
                WHERE user_id = ?
            ");

            $stmt->execute([$delete_id]);

            $message = $stmt->rowCount() > 0
                ? "User deleted successfully!"
                : "User not found.";

        } catch (PDOException $e) {

            $error = "This user has existing records and cannot be deleted.";
        }
    }
}

// SEARCH USERS
$search = trim($_GET['search'] ?? '');

$stmt = $pdo->prepare("
    SELECT user_id, fullname, username, role, created_at
    FROM users
    WHERE fullname LIKE ? OR username LIKE ?
    ORDER BY user_id DESC
");

$stmt->execute([
    "%$search%",
    "%$search%"
]);

$users = $stmt->fetchAll();

// EDIT USER
$editUser = null;

if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT user_id, fullname, username, role
        FROM users
        WHERE user_id = ?
    ");

    $stmt->execute([$edit_id]);

    $editUser = $stmt->fetch();

    if (!$editUser) {
        $error = "User not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Chicken & Vitamins</title>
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
        <a href="users.php">Users</a> |
        <a href="logout.php">Logout</a>
    </nav>

    <hr>

    <h2>User Management</h2>

    <p>Manage administrator and staff accounts.</p>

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

    <!-- USER FORM -->
    <h3>
        <?= $editUser ? 'Edit User' : 'Add New User' ?>
    </h3>

    <form method="POST">

        <input
            type="hidden"
            name="user_id"
            value="<?= htmlspecialchars((string)($editUser['user_id'] ?? 0)) ?>"
        >

        <p>
            <label for="fullname">Full Name:</label><br>

            <input
                type="text"
                name="fullname"
                id="fullname"
                value="<?= htmlspecialchars($editUser['fullname'] ?? '') ?>"
                required
            >
        </p>

        <p>
            <label for="username">Username:</label><br>

            <input
                type="text"
                name="username"
                id="username"
                value="<?= htmlspecialchars($editUser['username'] ?? '') ?>"
                required
            >
        </p>

        <p>
            <label for="password">Password:</label><br>

            <input
                type="password"
                name="password"
                id="password"
                <?= $editUser ? '' : 'required' ?>
            >

            <?php if ($editUser): ?>
                <br>
                <small>
                    Leave blank to keep the current password.
                </small>
            <?php endif; ?>
        </p>

        <p>
            <label for="role">User Role:</label><br>

            <select name="role" id="role" required>

                <option
                    value="staff"
                    <?= ($editUser['role'] ?? 'staff') === 'staff' ? 'selected' : '' ?>
                >
                    Staff
                </option>

                <option
                    value="admin"
                    <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>
                >
                    Admin
                </option>

            </select>
        </p>

        <button type="submit" name="save_user">
            <?= $editUser ? 'Update User' : 'Save User' ?>
        </button>

        <?php if ($editUser): ?>
            <a href="users.php">Cancel</a>
        <?php endif; ?>

    </form>

    <hr>

    <!-- REGISTERED USERS -->
    <h3>Registered Users</h3>

    <p>Total Users: <?= count($users) ?></p>

    <!-- SEARCH -->
    <form method="GET">

        <label for="search">Search Name or Username:</label>

        <input
            type="text"
            name="search"
            id="search"
            value="<?= htmlspecialchars($search) ?>"
            placeholder="Enter name or username"
        >

        <button type="submit">Search</button>

        <a href="users.php">Reset</a>

    </form>

    <br>

    <!-- USERS TABLE -->
    <table border="1" cellpadding="8" cellspacing="0">

        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Date Created</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

            <?php if (!empty($users)): ?>

                <?php foreach ($users as $user): ?>

                    <tr>

                        <td>
                            <?= (int)$user['user_id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($user['fullname']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($user['username']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(ucfirst($user['role'])) ?>
                        </td>

                        <td>
                            <?= !empty($user['created_at'])
                                ? date('M d, Y', strtotime($user['created_at']))
                                : 'N/A' ?>
                        </td>

                        <td>

                            <a href="users.php?edit=<?= (int)$user['user_id'] ?>">
                                Edit
                            </a>

                            <?php if ((int)$user['user_id'] !== (int)$_SESSION['user_id']): ?>

                                |

                                <a
                                    href="users.php?delete=<?= (int)$user['user_id'] ?>"
                                    onclick="return confirm('Are you sure you want to delete this user?')"
                                >
                                    Delete
                                </a>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">
                        No users found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <hr>

    <p>Chicken & Vitamins Management System</p>

</body>
</html>
