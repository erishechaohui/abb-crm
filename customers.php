<?php
session_start();

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/connection.php';

$keyword = $_GET['q'] ?? '';
$keyword = is_string($keyword) ? trim($keyword) : '';
$literal = strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']);
$pattern = '%' . $literal . '%';

$sql = "
    SELECT customers.customer_id, customers.customer_name,
           users.full_name AS assigned_to
    FROM customers
    JOIN users ON customers.assigned_user_id = users.user_id
    WHERE (customers.customer_name LIKE ? ESCAPE '!'
        OR customers.company LIKE ? ESCAPE '!'
        OR customers.email LIKE ? ESCAPE '!')
";

$orderBy = ' ORDER BY customers.customer_id';

if ($_SESSION['role'] === 'admin') {
    $stmt = $conn->prepare($sql . $orderBy);
    $stmt->bind_param('sss', $pattern, $pattern, $pattern);
} elseif ($_SESSION['role'] === 'sales_rep') {
    $userId = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare($sql . ' AND customers.assigned_user_id = ?' . $orderBy);
    $stmt->bind_param('sssi', $pattern, $pattern, $pattern, $userId);
} else {
    http_response_code(403);
    exit('Access denied.');
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers</title>
    <link rel="stylesheet" href="style.css">
    <script src="validation.js" defer></script>
</head>

<body>
    <h1>Customers</h1>
    <nav class="page-nav">
        <a href="customer_add.php">Add Customer</a>
        <a href="leads.php">View Leads</a>
        <?php if ($_SESSION['role'] === 'admin') { ?>
            <a href="admin_users.php">Manage Users</a>
        <?php } ?>
    </nav>

    <p>Signed in as <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?></p>

    <form method="post" action="logout.php">
        <input type="hidden" name="logout_token"
            value="<?= htmlspecialchars($_SESSION['logout_token'] ?? '') ?>">
        <button type="submit">Log out</button>
    </form>

    <form method="get" action="customers.php">
        <label for="q">Search customers</label>
        <input type="search" id="q" name="q"
            value="<?= htmlspecialchars($keyword) ?>"
            placeholder="Name, company, or email">
        <button type="submit">Search</button>
        <a href="customers.php">Clear</a>
    </form>

    <?php if ($result->num_rows === 0) { ?>
        <p>No matching customers.</p>
    <?php } ?>

    <table>
        <thead>
            <tr>
                <th>Customer ID</th>
                <th>Customer</th>
                <th>Assigned To</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?= (int)$row['customer_id'] ?></td>
                    <td><?= htmlspecialchars($row['customer_name']) ?></td>
                    <td><?= htmlspecialchars($row['assigned_to']) ?></td>
                    <td>
                        <a href="customer_view.php?id=<?= (int)$row['customer_id'] ?>">View</a>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</body>

</html>