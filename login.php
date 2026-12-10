<?php
session_start();

if (!isset($_SESSION['login_token'])) {
    $_SESSION['login_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/connection.php';

    $token = $_POST['login_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['login_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the login page.');
    }

    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $error = 'Invalid email or password.';

    if (is_string($email) && is_string($password)) {
        $email = trim($email);

        $stmt = $conn->prepare(
            'SELECT user_id, full_name, role, password_hash FROM users WHERE email = ?'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['logout_token'] = bin2hex(random_bytes(32));
            unset($_SESSION['login_token']);

            header('Location: customers.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM Login</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body class="auth-page">
    <h1>CRM Login</h1>
    <p><?= htmlspecialchars($error) ?></p>

    <form method="post" action="login.php">
        <input type="hidden" name="login_token" value="<?= $_SESSION['login_token'] ?>">

        <label for="email">Email</label>
        <input id="email" type="email" name="email" required>

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>

        <button type="submit">Log in</button>
    </form>
    <p><a href="register.php">Create an account</a></p>
</body>
</html>