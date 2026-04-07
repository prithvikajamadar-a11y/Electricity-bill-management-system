<?php
require_once 'config.php';
requireLogin('employee');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $meter_id = $_POST['meter_id'];
    $current_reading = floatval($_POST['current_reading']);
    $reading_date = $_POST['reading_date'];
    
  
    $stmt = $conn->prepare("SELECT id FROM users WHERE meter_id = ?");
    $stmt->bind_param("s", $meter_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
      
        $prev_stmt = $conn->prepare("SELECT current_reading FROM meter_readings WHERE user_id = ? ORDER BY reading_date DESC LIMIT 1");
        $prev_stmt->bind_param("i", $user['id']);
        $prev_stmt->execute();
        $prev_result = $prev_stmt->get_result();
        
        $previous_reading = 0;
        if ($prev_result->num_rows > 0) {
            $prev_reading = $prev_result->fetch_assoc();
            $previous_reading = $prev_reading['current_reading'];
        }
        
     
        $insert_stmt = $conn->prepare("INSERT INTO meter_readings (user_id, meter_id, previous_reading, current_reading, reading_date, employee_id) VALUES (?, ?, ?, ?, ?, ?)");
        $insert_stmt->bind_param("isddsi", $user['id'], $meter_id, $previous_reading, $current_reading, $reading_date, $_SESSION['employee_id']);
        
        if ($insert_stmt->execute()) {
            $message = '<div class="alert alert-success">Meter reading saved successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Error: ' . $conn->error . '</div>';
        }
    } else {
        $message = '<div class="alert alert-error">Meter ID not found!</div>';
    }
}

$recent_readings = $conn->query("SELECT mr.*, u.customer_name, u.service_number FROM meter_readings mr JOIN users u ON mr.user_id = u.id WHERE mr.employee_id = " . $_SESSION['employee_id'] . " ORDER BY mr.id DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Employee Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['employee_name']); ?></p>
        </div>
        
        <nav class="navbar">
            <ul>
                <li><a href="employee_dashboard.php">Dashboard</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
        
        <?php echo $message; ?>
        
        <h2>Enter Meter Reading</h2>
        <form method="POST" action="" style="margin-bottom: 30px;">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>Meter ID *</label>
                    <input type="text" name="meter_id" required maxlength="50">
                </div>
                <div class="form-group">
                    <label>Current Reading *</label>
                    <input type="number" name="current_reading" step="0.01" required>
                </div>
                <div class="form-group">
                    <label>Reading Date *</label>
                    <input type="date" name="reading_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Save Reading</button>
        </form>
        
        <h2>Recent Readings</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Service Number</th>
                        <th>Customer Name</th>
                        <th>Meter ID</th>
                        <th>Previous Reading</th>
                        <th>Current Reading</th>
                        <th>Units</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($reading = $recent_readings->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo formatDate($reading['reading_date']); ?></td>
                            <td><?php echo htmlspecialchars($reading['service_number']); ?></td>
                            <td><?php echo htmlspecialchars($reading['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($reading['meter_id']); ?></td>
                            <td><?php echo number_format($reading['previous_reading'], 2); ?></td>
                            <td><?php echo number_format($reading['current_reading'], 2); ?></td>
                            <td><?php echo number_format($reading['current_reading'] - $reading['previous_reading'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
