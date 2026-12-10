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

if (!isset($_SESSION['assignment_token'])) {
    $_SESSION['assignment_token'] = bin2hex(random_bytes(32));
}

$recordTables = [
    'customer' => ['customers', 'customer_id'],
    'lead' => ['leads', 'lead_id'],
];
$message = $_SESSION['assignment_message'] ?? '';
unset($_SESSION['assignment_message']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['assignment_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['assignment_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the assignment page.');
    }

    $selection = (string) filter_input(INPUT_POST, 'record');
    [$type, $idText] = array_pad(explode(':', $selection, 2), 2, '');
    $recordId = filter_var($idText, FILTER_VALIDATE_INT);
    $repId = filter_input(INPUT_POST, 'assigned_user_id', FILTER_VALIDATE_INT);

    if (!isset($recordTables[$type]) || $recordId < 1 || $repId < 1) {
        $message = 'Choose a record and a sales rep.';
    } else {
        [$table, $idColumn] = $recordTables[$type];
        $stmt = $conn->prepare("
            UPDATE {$table} AS record
            JOIN users AS rep ON rep.user_id = ? AND rep.role = 'sales_rep'
            SET record.assigned_user_id = rep.user_id
            WHERE record.{$idColumn} = ?
        ");
        $stmt->bind_param('ii', $repId, $recordId);
        $stmt->execute();

        $_SESSION['assignment_message'] = $stmt->affected_rows === 1
            ? 'Assignment updated.'
            : 'No change. Check the record and its current assignee.';

        header('Location: admin_assign.php', true, 303);
        exit;
    }
}

$records = $conn->query("
    SELECT 'customer' AS record_type, customers.customer_id AS record_id,
           customers.customer_name AS record_name, users.full_name AS assigned_to
    FROM customers
    JOIN users ON customers.assigned_user_id = users.user_id
    UNION ALL
    SELECT 'lead', leads.lead_id, leads.lead_name, users.full_name
    FROM leads
    JOIN users ON leads.assigned_user_id = users.user_id
    ORDER BY record_type, record_id
");

$salesReps = $conn->query("
    SELECT user_id, full_name FROM users
    WHERE role = 'sales_rep'
    ORDER BY full_name
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Records</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="admin_users.php">Back to user management</a></p>
    <h1>Assign Records</h1>

    <?php if ($message !== '') { ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php } ?>

    <form method="post" action="admin_assign.php">
        <input type="hidden" name="assignment_token"
               value="<?= $_SESSION['assignment_token'] ?>">

        <p>
            <label for="record">Customer or lead</label>
            <select id="record" name="record" required>
                <option value="">Choose a record</option>
                <?php while ($record = $records->fetch_assoc()) { ?>
                    <option value="<?= htmlspecialchars($record['record_type']) ?>:<?= (int) $record['record_id'] ?>">
                        <?= htmlspecialchars(ucfirst($record['record_type'])) ?>
                        #<?= (int) $record['record_id'] ?>
                        <?= htmlspecialchars($record['record_name']) ?>
                        (<?= htmlspecialchars($record['assigned_to']) ?>)
                    </option>
                <?php } ?>
            </select>
        </p>

        <p>
            <label for="assigned_user_id">New owner</label>
            <select id="assigned_user_id" name="assigned_user_id" required>
                <option value="">Choose a sales rep</option>
                <?php while ($rep = $salesReps->fetch_assoc()) { ?>
                    <option value="<?= (int) $rep['user_id'] ?>">
                        <?= htmlspecialchars($rep['full_name']) ?>
                    </option>
                <?php } ?>
            </select>
        </p>

        <button type="submit">Save Assignment</button>
    </form>
</body>
</html>