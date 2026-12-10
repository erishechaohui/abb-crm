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

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$customerId || $customerId < 1) {
    http_response_code(400);
    exit('Invalid customer ID.');
}

$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT customer_name, company, email, phone, address
    FROM customers
    WHERE customer_id = ?
      AND (assigned_user_id = ? OR ? = 'admin')
");
$stmt->bind_param('iis', $customerId, $userId, $role);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    http_response_code(404);
    exit('Customer not found or unavailable.');
}

$name = $customer['customer_name'];
$company = $customer['company'] ?? '';
$email = $customer['email'] ?? '';
$phone = $customer['phone'] ?? '';
$address = $customer['address'] ?? '';
$error = '';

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

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a customer name of up to 100 characters.';
    } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254)) {
        $error = 'Enter a valid email address.';
    } elseif (mb_strlen($company) > 150 || mb_strlen($phone) > 30 || mb_strlen($address) > 255) {
        $error = 'One or more fields are too long.';
    } else {
        $stmt = $conn->prepare("
            UPDATE customers
            SET customer_name = ?, company = ?, email = ?, phone = ?, address = ?
            WHERE customer_id = ?
              AND (assigned_user_id = ? OR ? = 'admin')
        ");
        $stmt->bind_param('sssssiis', $name, $company, $email, $phone, $address,
            $customerId, $userId, $role);
        $stmt->execute();

        header('Location: customer_view.php?id=' . $customerId, true, 303);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="customers.php">Back to customers</a></p>
    <h1>Edit Customer</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <form method="post" action="customer_edit.php?id=<?= $customerId ?>">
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


        <button type="submit">Save Customer</button>
    </form>
</body>
</html> 