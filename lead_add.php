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

if (!isset($_SESSION['lead_form_token'])) {
    $_SESSION['lead_form_token'] = bin2hex(random_bytes(32));
}

$statuses = ['New', 'Contacted', 'In Progress', 'Closed'];
$name = '';
$company = '';
$email = '';
$phone = '';
$status = 'New';
$followUpDate = '';
$notes = '';
$error = '';
$assignedUserId = $role === 'admin' ? 0 : (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['lead_form_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['lead_form_token'], $token)) {
        http_response_code(403);
        exit('Please reopen the form and try again.');
    }

    $name = trim((string) filter_input(INPUT_POST, 'lead_name'));
    $company = trim((string) filter_input(INPUT_POST, 'company'));
    $email = trim((string) filter_input(INPUT_POST, 'email'));
    $phone = trim((string) filter_input(INPUT_POST, 'phone'));
    $status = (string) filter_input(INPUT_POST, 'status');
    $followUpDate = (string) filter_input(INPUT_POST, 'follow_up_date');
    $notes = trim((string) filter_input(INPUT_POST, 'notes'));

    if ($role === 'admin') {
        $assignedUserId = (int) filter_input(INPUT_POST, 'assigned_user_id', FILTER_VALIDATE_INT);
    }

    $validDate = $followUpDate === ''
        || (preg_match('/^([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})$/D', $followUpDate, $parts)
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]));

    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a lead name of up to 100 characters.';
    } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254)) {
        $error = 'Enter a valid email address.';
    } elseif (mb_strlen($company) > 150 || mb_strlen($phone) > 30 || strlen($notes) > 65535) {
        $error = 'One or more fields are too long.';
    } elseif (!in_array($status, $statuses, true) || !$validDate) {
        $error = 'Choose a valid status and follow-up date.';
    } elseif ($assignedUserId < 1) {
        $error = 'Choose a sales rep.';
    } else {
        $stmt = $conn->prepare("
            INSERT INTO leads
                (lead_name, company, email, phone, status, follow_up_date, notes, assigned_user_id)
            SELECT ?, ?, ?, ?, ?, NULLIF(?, ''), ?, user_id
            FROM users
            WHERE user_id = ? AND role = 'sales_rep'
        ");
        $stmt->bind_param('sssssssi', $name, $company, $email, $phone, $status,
            $followUpDate, $notes, $assignedUserId);
        $stmt->execute();

        if ($stmt->affected_rows === 1) {
            $_SESSION['lead_flash'] = 'Lead #' . $conn->insert_id . ' (' . $name . ') added successfully.';
            header('Location: leads.php', true, 303);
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
    <title>Add Lead</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="leads.php">Back to leads</a></p>
    <h1>Add Lead</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <form method="post" action="lead_add.php">
        <input type="hidden" name="lead_form_token"
               value="<?= $_SESSION['lead_form_token'] ?>">

        <p><label>Name <input name="lead_name" maxlength="100" required
                            value="<?= htmlspecialchars($name) ?>"></label></p>
        <p><label>Company <input name="company" maxlength="150"
                               value="<?= htmlspecialchars($company) ?>"></label></p>
        <p><label>Email <input name="email" type="email" maxlength="254"
                             value="<?= htmlspecialchars($email) ?>"></label></p>
        <p><label>Phone <input name="phone" type="tel" maxlength="30"
                             value="<?= htmlspecialchars($phone) ?>"></label></p>

        <p>
            <label for="status">Status</label>
            <select id="status" name="status" required>
                <?php foreach ($statuses as $option) { ?>
                    <option value="<?= htmlspecialchars($option) ?>"
                        <?= $option === $status ? 'selected' : '' ?>>
                        <?= htmlspecialchars($option) ?>
                    </option>
                <?php } ?>
            </select>
        </p>

        <p>
            <label for="follow_up_date">Follow-up Date</label>
            <input type="date" id="follow_up_date" name="follow_up_date"
                   value="<?= htmlspecialchars($followUpDate) ?>">
        </p>

        <p>
            <label for="notes">Notes</label>
            <textarea id="notes" name="notes"><?= htmlspecialchars($notes) ?></textarea>
        </p>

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

        <button type="submit">Save Lead</button>
    </form>
</body>
</html>