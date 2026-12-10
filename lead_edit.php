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

$leadId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$leadId || $leadId < 1) {
    http_response_code(400);
    exit('Invalid lead ID.');
}

require_once __DIR__ . '/connection.php';
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT lead_name, company, email, phone, status, follow_up_date, notes
    FROM leads
    WHERE lead_id = ? AND (assigned_user_id = ? OR ? = 'admin')
");
$stmt->bind_param('iis', $leadId, $userId, $role);
$stmt->execute();
$lead = $stmt->get_result()->fetch_assoc();

if (!$lead) {
    http_response_code(404);
    exit('Lead not found or unavailable.');
}

if (!isset($_SESSION['lead_form_token'])) {
    $_SESSION['lead_form_token'] = bin2hex(random_bytes(32));
}

$statuses = ['New', 'Contacted', 'In Progress', 'Closed'];
$name = $lead['lead_name'];
$company = $lead['company'] ?? '';
$email = $lead['email'] ?? '';
$phone = $lead['phone'] ?? '';
$status = $lead['status'];
$followUpDate = $lead['follow_up_date'] ?? '';
$notes = $lead['notes'] ?? '';
$error = '';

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
    } else {
        $stmt = $conn->prepare("
            UPDATE leads
            SET lead_name = ?, company = ?, email = ?, phone = ?, status = ?,
                follow_up_date = NULLIF(?, ''), notes = ?
            WHERE lead_id = ? AND (assigned_user_id = ? OR ? = 'admin')
        ");
        $stmt->bind_param('sssssssiis', $name, $company, $email, $phone, $status,
            $followUpDate, $notes, $leadId, $userId, $role);
        $stmt->execute();

        header('Location: leads.php', true, 303);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lead</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="leads.php">Back to leads</a></p>
    <h1>Edit Lead</h1>

    <?php if ($error !== '') { ?>
        <p><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <form method="post" action="lead_edit.php?id=<?= $leadId ?>">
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

        <button type="submit">Save Lead</button>
    </form>
</body>
</html>