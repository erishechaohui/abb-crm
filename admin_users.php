<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/connection.php';

if (!isset($_SESSION['admin_users_token'])) {
    $_SESSION['admin_users_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['admin_users_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['admin_users_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the user management page.');
    }

    $targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $name = trim((string) filter_input(INPUT_POST, 'full_name'));
    $email = trim((string) filter_input(INPUT_POST, 'email'));

    if (!$targetUserId || $targetUserId < 1) {
        $error = 'Invalid user ID.';
    } elseif ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a name of up to 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $error = 'Enter a valid email address.';
    } else {
        $stmt = $conn->prepare("
            UPDATE users
            SET full_name = ?, email = ?
            WHERE user_id = ?
        ");
        $stmt->bind_param('ssi', $name, $email, $targetUserId);

        try {
            $stmt->execute();

            if ($targetUserId === (int) $_SESSION['user_id']) {
                $_SESSION['full_name'] = $name;
            }

            header('Location: admin_users.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() !== 1062) {
                throw $exception;
            }
            $error = 'This email address is already registered.';
        }
    }
}

$users = $conn->query("
    SELECT user_id, full_name, email, role
    FROM users
    ORDER BY user_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="customers.php">Back to customers</a></p>
    <h1>Manage Users</h1>
    <p><a href="admin_assign.php">Assign Records</a></p>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <table>
        <thead>
            <tr>
                <th>User ID</th>
                <th>Role</th>
                <th>Account details</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($user = $users->fetch_assoc()) { ?>
                <tr>
                    <td><?= (int) $user['user_id'] ?></td>
                    <td><?= htmlspecialchars($user['role']) ?></td>
                    <td>
                        <form method="post" action="admin_users.php">
                            <input type="hidden" name="admin_users_token"
                                   value="<?= $_SESSION['admin_users_token'] ?>">
                            <input type="hidden" name="user_id"
                                   value="<?= (int) $user['user_id'] ?>">

                            <label>Full name
                                <input name="full_name" maxlength="100" required
                                       value="<?= htmlspecialchars($user['full_name']) ?>">
                            </label>
                            <label>Email
                                <input type="email" name="email" maxlength="254" required
                                       value="<?= htmlspecialchars($user['email']) ?>">
                            </label>
                            <button type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</body>
</html>