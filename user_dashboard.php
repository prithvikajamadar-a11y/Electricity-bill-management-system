<?php
require_once 'config.php';
requireLogin('user');

$conn = getDBConnection();


$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->bind_param("i", $_SESSION['user_id']);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

$bills = $conn->query("SELECT * FROM bills WHERE user_id = " . $_SESSION['user_id'] . " ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>User Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['customer_name']); ?></p>
            <p>Service Number: <?php echo htmlspecialchars($_SESSION['service_number']); ?></p>
        </div>
        
        <nav class="navbar">
            <ul>
                <li><a href="user_dashboard.php">My Bills</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <h2>My Electricity Bills</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Bill Number</th>
                        <th>Bill Date</th>
                        <th>Previous Reading</th>
                        <th>Current Reading</th>
                        <th>Units Consumed</th>
                        <th>Total Amount</th>
                        <th>Due Date (No Fine)</th>
                        <th>Due Date (With Fine)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($bills->num_rows > 0): ?>
                        <?php while ($bill = $bills->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($bill['bill_number']); ?></td>
                                <td><?php echo formatDate($bill['bill_date']); ?></td>
                                <td><?php echo number_format($bill['previous_reading'], 2); ?></td>
                                <td><?php echo number_format($bill['current_reading'], 2); ?></td>
                                <td><?php echo number_format($bill['units_consumed'], 2); ?></td>
                                <td><?php echo formatCurrency($bill['total_amount']); ?></td>
                                <td><?php echo formatDate($bill['due_date_without_fine']); ?></td>
                                <td><?php echo formatDate($bill['due_date_with_fine']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $bill['status']; ?>">
                                        <?php echo ucfirst($bill['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_bill.php?id=<?php echo $bill['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 14px;">View Bill</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 20px;">No bills found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
