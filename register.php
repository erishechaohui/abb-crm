<?php
session_start();

if (!isset($_SESSION['register_token'])) {
    $_SESSION['register_token'] = bin2hex(random_bytes(32));
}

$name = '';
$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['register_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['register_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the registration form.');
    }

    $name = trim((string) filter_input(INPUT_POST, 'full_name'));
    $email = trim((string) filter_input(INPUT_POST, 'email'));
    $password = (string) filter_input(INPUT_POST, 'password');

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a name of up to 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $error = 'Enter a valid email address.';
    } elseif (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Use a password of at least 8 characters and no more than 72 bytes.';
    } else {
        require_once __DIR__ . '/connection.php';

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("
            INSERT INTO users (full_name, email, password_hash, role)
            VALUES (?, ?, ?, 'sales_rep')
        ");
        $stmt->bind_param('sss', $name, $email, $hash);

        try {
            $stmt->execute();
            unset($_SESSION['register_token']);
            header('Location: login.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() !== 1062) {
                throw $exception;
            }
            $error = 'This email address is already registered.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body class ="auth-page">
    <h1>Create Account</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <form method="post" action="register.php">
        <input type="hidden" name="register_token"
               value="<?= $_SESSION['register_token'] ?>">

        <p><label>Full name <input name="full_name" maxlength="100" required
                                 value="<?= htmlspecialchars($name) ?>"></label></p>
        <p><label>Email <input type="email" name="email" maxlength="254" required
                             value="<?= htmlspecialchars($email) ?>"></label></p>
        <p><label>Password <input type="password" name="password" minlength="8"
                                autocomplete="new-password" required></label></p>

        <button type="submit">Create Account</button>
    </form>

    <p><a href="login.php">Back to login</a></p>
</body>
</html>