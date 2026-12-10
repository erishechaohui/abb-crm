<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
if ($role !== 'admin' && $role !== 'sales_rep') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/connection.php';

if (!isset($_SESSION['customer_form_token'])) {
    $_SESSION['customer_form_token'] = bin2hex(random_bytes(32));
}

$name = '';
$company = '';
$email = '';
$phone = '';
$address = '';
$error = '';
$assignedUserId = $role === 'admin' ? 0 : (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['customer_form_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['customer_form_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the form and try again.');
    }

    $name = trim((string) filter_input(INPUT_POST, 'customer_name'));
    $company = trim((string) filter_input(INPUT_POST, 'company'));
    $email = trim((string) filter_input(INPUT_POST, 'email'));
    $phone = trim((string) filter_input(INPUT_POST, 'phone'));
    $address = trim((string) filter_input(INPUT_POST, 'address'));

    if ($role === 'admin') {
        $assignedUserId = (int) filter_input(INPUT_POST, 'assigned_user_id', FILTER_VALIDATE_INT);
    }

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a customer name of up to 100 characters.';
    } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254)) {
        $error = 'Enter a valid email address.';
    } elseif (mb_strlen($company) > 150 || mb_strlen($phone) > 30 || mb_strlen($address) > 255) {
        $error = 'One or more fields are too long.';
    } elseif ($assignedUserId < 1) {
        $error = 'Choose a sales rep.';
    } else {
        $stmt = $conn->prepare("
            INSERT INTO customers
                (customer_name, company, email, phone, address, assigned_user_id)
            SELECT ?, ?, ?, ?, ?, user_id
            FROM users
            WHERE user_id = ? AND role = 'sales_rep'
        ");
        $stmt->bind_param('sssssi', $name, $company, $email, $phone, $address, $assignedUserId);
        $stmt->execute();

        if ($stmt->affected_rows === 1) {
            header('Location: customer_view.php?id=' . $conn->insert_id, true, 303);
            exit;
        }

        $error = 'The selected sales rep is unavailable.';
    }
}

if ($role === 'admin') {
    $salesReps = $conn->query("
        SELECT user_id, full_name
        FROM users
        WHERE role = 'sales_rep'
        ORDER BY full_name
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Customer</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="customers.php">Back to customers</a></p>
    <h1>Add Customer</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <form method="post" action="customer_add.php">
        <input type="hidden" name="customer_form_token"
               value="<?= $_SESSION['customer_form_token'] ?>">

        <p><label>Name <input name="customer_name" maxlength="100" required
                             value="<?= htmlspecialchars($name) ?>"></label></p>
        <p><label>Company <input name="company" maxlength="150"
                                value="<?= htmlspecialchars($company) ?>"></label></p>
        <p><label>Email <input name="email" type="email" maxlength="254"
                              value="<?= htmlspecialchars($email) ?>"></label></p>
        <p><label>Phone <input name="phone" type="tel" maxlength="30"
                              value="<?= htmlspecialchars($phone) ?>"></label></p>
        <p><label>Address <input name="address" maxlength="255"
                                value="<?= htmlspecialchars($address) ?>"></label></p>

        <?php if ($role === 'admin') { ?>
            <p>
                <label for="assigned_user_id">Assigned to</label>
                <select id="assigned_user_id" name="assigned_user_id" required>
                    <option value="">Choose a sales rep</option>
                    <?php while ($rep = $salesReps->fetch_assoc()) { ?>
                        <option value="<?= (int) $rep['user_id'] ?>"
                            <?= (int) $rep['user_id'] === $assignedUserId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($rep['full_name']) ?>
                        </option>
                    <?php } ?>
                </select>
            </p>
        <?php } ?>

        <button type="submit">Save Customer</button>
    </form>
</body>
</html>