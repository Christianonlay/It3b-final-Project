
<?php
session_start();
<<<<<<< HEAD
=======

require_once __DIR__ . '/../config/database.php';
>>>>>>> 021855cc3a50908befb47d542e561d9aadce6e62

require_once __DIR__ . '/config/database.php';

// IF ALREADY LOGGED IN, GO TO DASHBOARD
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = "Please enter your username and password.";

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT user_id, fullname, username, password, role
                FROM users
                WHERE username = ?
                LIMIT 1
            ");

            $stmt->execute([$username]);

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                // CREATE NEW SESSION ID
                session_regenerate_id(true);

                // SAVE USER INFORMATION
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['user_role'] = $user['role'];

                // REDIRECT TO DASHBOARD
                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Invalid username or password.";

            }

        } catch (PDOException $e) {

            $error = "Unable to process login. Please try again.";

        }
    }
}
?>
<<<<<<< HEAD

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Chicken & Vitamins</title>
</head>

<body>

    <h2>Chicken & Vitamins Management System</h2>

    <hr>

    <h3>Login</h3>

    <p>Please enter your account information.</p>

    <?php if ($error !== ''): ?>

        <p>
            <strong><?= htmlspecialchars($error) ?></strong>
        </p>

    <?php endif; ?>

    <form method="POST" action="">

        <p>
            <label for="username">Username:</label><br>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                required
                autofocus
            >
        </p>

        <p>
            <label for="password">Password:</label><br>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter password"
                required
            >
        </p>

        <button type="submit">Login</button>

    </form>

    <hr>

    <p>Chicken & Vitamins Management System</p>

</body>
</html>
=======
>>>>>>> 021855cc3a50908befb47d542e561d9aadce6e62
