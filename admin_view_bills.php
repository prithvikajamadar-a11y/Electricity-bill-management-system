<?php
require_once 'config.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['mark_paid'])) {
    $bill_id = $_POST['bill_id'];
    $payment_date = date('Y-m-d');
    
    $stmt = $conn->prepare("UPDATE bills SET status = 'paid', payment_date = ? WHERE id = ?");
    $stmt->bind_param("si", $payment_date, $bill_id);
    
    if ($stmt->execute()) {
      
        $payment_stmt = $conn->prepare("INSERT INTO payment_history (bill_id, amount_paid, payment_date, payment_method) SELECT id, total_amount, ?, 'Cash' FROM bills WHERE id = ?");
        $payment_stmt->bind_param("si", $payment_date, $bill_id);
        $payment_stmt->execute();
        
        $message = '<div class="alert alert-success">Bill marked as paid successfully!</div>';
    } else {
        $message = '<div class="alert alert-error">Error: ' . $conn->error . '</div>';
    }
}


$bills = $conn->query("SELECT b.*, u.customer_name, u.house_number, u.address, u.phone_number, u.meter_number FROM bills b JOIN users u ON b.user_id = u.id ORDER BY b.id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View All Bills</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>All Bills</h1>
        </div>
        
        <nav class="navbar">
            <ul>
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="admin_manage_users.php">Manage Users</a></li>
                <li><a href="admin_manage_employees.php">Manage Employees</a></li>
                <li><a href="admin_view_bills.php">View All Bills</a></li>
                <li><a href="admin_generate_bill.php">Generate Bill</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <?php echo $message; ?>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Bill Number</th>
                        <th>Customer Name</th>
                        <th>Service Number</th>
                        <th>Units</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Bill Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($bill = $bills->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($bill['bill_number']); ?></td>
                            <td><?php echo htmlspecialchars($bill['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($bill['service_number']); ?></td>
                            <td><?php echo number_format($bill['units_consumed'], 2); ?></td>
                            <td><?php echo formatCurrency($bill['total_amount']); ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $bill['status']; ?>">
                                    <?php echo ucfirst($bill['status']); ?>
                                </span>
                            </td>
                            <td><?php echo formatDate($bill['bill_date']); ?></td>
                            <td>
                                <a href="view_bill.php?id=<?php echo $bill['id']; ?>" class="btn btn-primary" style="padding: 5px 10px; font-size: 14px;">View</a>
                                <?php if ($bill['status'] == 'unpaid'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Mark this bill as paid?');">
                                        <input type="hidden" name="bill_id" value="<?php echo $bill['id']; ?>">
                                        <button type="submit" name="mark_paid" class="btn btn-success" style="padding: 5px 10px; font-size: 14px;">Mark Paid</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
