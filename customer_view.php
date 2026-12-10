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

$customerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$customerId || $customerId < 1) {
    http_response_code(400);
    exit('Invalid customer ID.');
}


require_once __DIR__ . '/connection.php';

$sql = 'SELECT customer_name, company, email, phone, address
        FROM customers
        WHERE customer_id = ?';

if ($role === 'sales_rep') {
    $sql .= ' AND assigned_user_id = ?';
    $userId = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $customerId, $userId);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $customerId);
}

$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    http_response_code(404);
    exit('Customer not found or unavailable.');
}

if (!isset($_SESSION['interaction_token'])) {
    $_SESSION['interaction_token'] = bin2hex(random_bytes(32));
}

$interactionError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['interaction_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['interaction_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the customer page and try again.');
    }

    $date = $_POST['interaction_date'] ?? '';
    $type = $_POST['interaction_type'] ?? '';
    $description = $_POST['description'] ?? '';

    $validDate = is_string($date)
        && preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $date, $parts)
        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);

    if (
        !$validDate || !in_array($type, ['Call', 'Meeting', 'Email'], true)
        || !is_string($description) || trim($description) === ''
    ) {
        $interactionError = 'Enter a valid date, type, and description.';
    } else {
        $description = trim($description);
        $userId = (int) $_SESSION['user_id'];

        $insert = $conn->prepare(
            "INSERT INTO interactions
                (customer_id, recorded_user_id, interaction_date, interaction_type, description)
             SELECT customer_id, ?, ?, ?, ?
             FROM customers
             WHERE customer_id = ?
               AND (assigned_user_id = ? OR ? = 'admin')"
        );
        $insert->bind_param(
            'isssiis',
            $userId,
            $date,
            $type,
            $description,
            $customerId,
            $userId,
            $role
        );
        $insert->execute();

        if ($insert->affected_rows !== 1) {
            http_response_code(404);
            exit('Customer not found or unavailable.');
        }

        header('Location: customer_view.php?id=' . $customerId, true, 303);
        exit;
    }
}

$searchDate = (string) filter_input(INPUT_GET, 'history_date');
$searchType = (string) filter_input(INPUT_GET, 'history_type');
$searchText = trim((string) filter_input(INPUT_GET, 'history_q'));
$hasHistoryFilters = $searchDate !== '' || $searchType !== '' || $searchText !== '';

$literal = strtr($searchText, ['!' => '!!', '%' => '!%', '_' => '!_']);
$pattern = '%' . $literal . '%';

$stmt = $conn->prepare("
    SELECT interaction_date, interaction_type, description
    FROM interactions
    WHERE customer_id = ?
      AND (? = '' OR CAST(interaction_date AS CHAR) = ?)
      AND (? = '' OR interaction_type = ?)
      AND description LIKE ? ESCAPE '!'
    ORDER BY interaction_date DESC, interaction_id DESC
");
$stmt->bind_param('isssss', $customerId, $searchDate, $searchDate, $searchType, $searchType, $pattern);
$stmt->execute();
$history = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details</title>
    <link rel="stylesheet" href="style.css">
    <script src="validation.js" defer></script>
</head>

<body>
    <p><a href="customers.php">Back to customers</a></p>

    <h1><?= htmlspecialchars($customer['customer_name']) ?></h1>
    <p>Company: <?= htmlspecialchars($customer['company'] ?? '') ?></p>
    <p>Email: <?= htmlspecialchars($customer['email'] ?? '') ?></p>
    <p>Phone: <?= htmlspecialchars($customer['phone'] ?? '') ?></p>
    <p>Address: <?= htmlspecialchars($customer['address'] ?? '') ?></p>
    <p><a href="customer_edit.php?id=<?= $customerId ?>">Edit Customer</a></p>

    <h2>Add Interaction</h2>
    <?php if ($interactionError !== '') { ?>
        <p><?= htmlspecialchars($interactionError) ?></p>
    <?php } ?>

    <form method="post" action="customer_view.php?id=<?= $customerId ?>">
        <input type="hidden" name="interaction_token"
            value="<?= $_SESSION['interaction_token'] ?>">

        <p>
            <label for="interaction_date">Date</label>
            <input type="date" id="interaction_date" name="interaction_date" required>
        </p>
        <p>
            <label for="interaction_type">Type</label>
            <select id="interaction_type" name="interaction_type">
                <option value="Call">Call</option>
                <option value="Meeting">Meeting</option>
                <option value="Email">Email</option>
            </select>
        </p>
        <p>
            <label for="description">Description</label>
            <textarea id="description" name="description" required></textarea>
        </p>
        <button type="submit">Save interaction</button>
    </form>

    <h2>Interaction History</h2>
    <form method="get" action="customer_view.php">
        <input type="hidden" name="id" value="<?= $customerId ?>">

        <label for="history_date">Date</label>
        <input type="date" id="history_date" name="history_date"
            value="<?= htmlspecialchars($searchDate) ?>">

        <label for="history_type">Type</label>
        <select id="history_type" name="history_type">
            <option value="">All types</option>
            <?php foreach (['Call', 'Meeting', 'Email'] as $option) { ?>
                <option value="<?= $option ?>" <?= $option === $searchType ? 'selected' : '' ?>>
                    <?= $option ?>
                </option>
            <?php } ?>
        </select>

        <label for="history_q">Description</label>
        <input type="search" id="history_q" name="history_q"
            value="<?= htmlspecialchars($searchText) ?>">

        <button type="submit">Search History</button>
        <a href="customer_view.php?id=<?= $customerId ?>">Clear</a>
    </form>
    <?php if ($history->num_rows === 0) { ?>
        <p><?= $hasHistoryFilters ? 'No matching interactions.' : 'No interactions recorded yet.' ?></p>
    <?php } else { ?>
        <ul>

            <?php while ($interaction = $history->fetch_assoc()) { ?>
                <li>
                    <?= htmlspecialchars($interaction['interaction_date']) ?>
                    | <?= htmlspecialchars($interaction['interaction_type']) ?>
                    | <?= htmlspecialchars($interaction['description']) ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</body>

</html>