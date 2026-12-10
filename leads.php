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

$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT leads.lead_id, leads.lead_name, leads.company,
           leads.status, leads.follow_up_date, users.full_name AS assigned_to
    FROM leads
    JOIN users ON leads.assigned_user_id = users.user_id
    WHERE (leads.assigned_user_id = ? OR ? = 'admin')
    ORDER BY leads.lead_id
");
$stmt->bind_param('is', $userId, $role);
$stmt->execute();
$leads = $stmt->get_result();
$leadMessage = $_SESSION['lead_flash'] ?? '';
unset($_SESSION['lead_flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads</title>
    <link rel="stylesheet" href="style.css">
<script src="validation.js" defer></script>
</head>
<body>
    <p><a href="customers.php">Back to customers</a></p>
    <h1>Leads</h1>
    <?php if ($leadMessage !== '') { ?>
    <p role="status"><?= htmlspecialchars($leadMessage) ?></p>
<?php } ?>
    <p><a href="lead_add.php">Add Lead</a></p>

    <?php if ($leads->num_rows === 0) { ?>
        <p>No leads found.</p>
    <?php } else { ?>
        <table>
            <thead>
                <tr>
                    <th>Lead ID</th>
                    <th>Name</th>
                    <th>Company</th>
                    <th>Status</th>
                    <th>Follow-up Date</th>
                    <th>Assigned To</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($lead = $leads->fetch_assoc()) { ?>
                    <tr>
                        <td><?= (int) $lead['lead_id'] ?></td>
                        <td><?= htmlspecialchars($lead['lead_name']) ?></td>
                        <td><?= htmlspecialchars($lead['company'] ?? '') ?></td>
                        <td><?= htmlspecialchars($lead['status']) ?></td>
                        <td><?= htmlspecialchars($lead['follow_up_date'] ?? '') ?></td>
                        <td><?= htmlspecialchars($lead['assigned_to']) ?></td>
                        <td><a href="lead_edit.php?id=<?= (int) $lead['lead_id'] ?>">Edit</a></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    <?php } ?>
</body>
</html>