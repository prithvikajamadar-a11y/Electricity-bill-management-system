<?php
require_once 'config.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $meter_id = $_POST['meter_id'];
    $previous_reading = floatval($_POST['previous_reading']);
    $current_reading = floatval($_POST['current_reading']);
    $customer_name = $_POST['customer_name'];
  
    $stmt = $conn->prepare("SELECT u.*, c.rate_per_unit, c.tax_rate, c.fine_rate FROM users u JOIN categories c ON u.category_id = c.id WHERE u.meter_id = ?");
    $stmt->bind_param("s", $meter_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user) {
        $units_consumed = $current_reading - $previous_reading;
        
        if ($units_consumed < 0) {
            $message = '<div class="alert alert-error">Current reading must be greater than previous reading!</div>';
        } else {
          
            $pending_stmt = $conn->prepare("SELECT SUM(total_amount) as pending FROM bills WHERE user_id = ? AND status = 'unpaid'");
            $pending_stmt->bind_param("i", $user['id']);
            $pending_stmt->execute();
            $pending_result = $pending_stmt->get_result()->fetch_assoc();
            $pending_amount = $pending_result['pending'] ?? 0;
            
        
            $bill_calc = calculateBill($units_consumed, $user['rate_per_unit'], $user['tax_rate'], $pending_amount);
            
    
            if ($units_consumed == 0) {
                $bill_calc['tax_amount'] = ($bill_calc['base_amount'] + $pending_amount) * ($user['tax_rate'] / 100);
                $bill_calc['total_amount'] = $bill_calc['base_amount'] + $bill_calc['tax_amount'] + $pending_amount;
            }
            
            $bill_number = generateBillNumber();
            $bill_date = date('Y-m-d');
            $due_date_without_fine = date('Y-m-d', strtotime('+15 days'));
            $due_date_with_fine = date('Y-m-d', strtotime('+30 days'));

            $insert_stmt = $conn->prepare("INSERT INTO bills (bill_number, user_id, service_number, meter_id, previous_reading, current_reading, units_consumed, rate_per_unit, base_amount, tax_amount, pending_amount, total_amount, bill_date, due_date_without_fine, due_date_with_fine, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid')");
            $insert_stmt->bind_param("sisssddddddddsss", $bill_number, $user['id'], $user['service_number'], $meter_id, $previous_reading, $current_reading, $units_consumed, $user['rate_per_unit'], $bill_calc['base_amount'], $bill_calc['tax_amount'], $pending_amount, $bill_calc['total_amount'], $bill_date, $due_date_without_fine, $due_date_with_fine);
            
            if ($insert_stmt->execute()) {
             
                $reading_stmt = $conn->prepare("INSERT INTO meter_readings (user_id, meter_id, previous_reading, current_reading, reading_date) VALUES (?, ?, ?, ?, ?)");
                $reading_stmt->bind_param("isddss", $user['id'], $meter_id, $previous_reading, $current_reading, $bill_date);
                $reading_stmt->execute();
                
                $message = '<div class="alert alert-success">Bill generated successfully! Bill Number: ' . $bill_number . '</div>';
            } else {
                $message = '<div class="alert alert-error">Error generating bill: ' . $conn->error . '</div>';
            }
        }
    } else {
        $message = '<div class="alert alert-error">Meter ID not found!</div>';
    }
}


$users = $conn->query("SELECT meter_id, customer_name, service_number FROM users ORDER BY customer_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Bill</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Generate Electricity Bill</h1>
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
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="meter_id">Meter ID *</label>
                <select name="meter_id" id="meter_id" required onchange="loadUserDetails()">
                    <option value="">Select Meter ID</option>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($u['meter_id']); ?>" data-name="<?php echo htmlspecialchars($u['customer_name']); ?>">
                            <?php echo htmlspecialchars($u['meter_id'] . ' - ' . $u['customer_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="customer_name">Customer Name *</label>
                <input type="text" name="customer_name" id="customer_name" required readonly>
            </div>
            
            <div class="form-group">
                <label for="previous_reading">Previous Meter Reading *</label>
                <input type="number" name="previous_reading" id="previous_reading" step="0.01" required>
            </div>
            
            <div class="form-group">
                <label for="current_reading">Current Meter Reading *</label>
                <input type="number" name="current_reading" id="current_reading" step="0.01" required>
            </div>
            
            <button type="submit" class="btn btn-primary">Generate Bill</button>
        </form>
    </div>
    
    <script>
        function loadUserDetails() {
            const select = document.getElementById('meter_id');
            const customerName = document.getElementById('customer_name');
            const selectedOption = select.options[select.selectedIndex];
            
            if (selectedOption.value) {
                customerName.value = selectedOption.getAttribute('data-name');
            } else {
                customerName.value = '';
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
