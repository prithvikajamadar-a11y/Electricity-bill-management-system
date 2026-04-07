<?php
require_once 'config.php';
requireLogin('admin');

$conn = getDBConnection();

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_employees = $conn->query("SELECT COUNT(*) as count FROM employees")->fetch_assoc()['count'];
$total_bills = $conn->query("SELECT COUNT(*) as count FROM bills")->fetch_assoc()['count'];
$unpaid_bills = $conn->query("SELECT COUNT(*) as count FROM bills WHERE status = 'unpaid'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Admin Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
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
        
        <div class="dashboard-stats">
            <div class="stat-card">
                <h3><?php echo $total_users; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_employees; ?></h3>
                <p>Total Employees</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_bills; ?></h3>
                <p>Total Bills</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $unpaid_bills; ?></h3>
                <p>Unpaid Bills</p>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
