<?php
require_once 'config.php';
requireLogin('admin');

$conn = getDBConnection();
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $service_number = $_POST['service_number'];
        $customer_name = substr($_POST['customer_name'], 0, 32);
        $house_number = $_POST['house_number'];
        $address = $_POST['address'];
        $phone_number = substr($_POST['phone_number'], 0, 10);
        $pin_number = substr($_POST['pin_number'], 0, 6);
        $meter_id = $_POST['meter_id'];
        $meter_number = $_POST['meter_number'];
        $category_id = $_POST['category_id'];
        
        if (strlen($pin_number) < 6) {
            $message = '<div class="alert alert-error">PIN number must be at least 6 characters</div>';
        } else {
            $stmt = $conn->prepare("INSERT INTO users (service_number, customer_name, house_number, address, phone_number, pin_number, meter_id, meter_number, category_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssi", $service_number, $customer_name, $house_number, $address, $phone_number, $pin_number, $meter_id, $meter_number, $category_id);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">User added successfully!</div>';
            } else {
                $message = '<div class="alert alert-error">Error: ' . $conn->error . '</div>';
            }
        }
    } elseif ($_POST['action'] == 'delete') {
        $id = $_POST['id'];
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = '<div class="alert alert-success">User deleted successfully!</div>';
        }
    }
}

// Get all users
$users = $conn->query("SELECT u.*, c.name as category_name FROM users u JOIN categories c ON u.category_id = c.id ORDER BY u.id DESC");
$categories = $conn->query("SELECT * FROM categories");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Manage Users</h1>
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
        
        <h2>Add New User</h2>
        <form method="POST" action="" style="margin-bottom: 30px;">
            <input type="hidden" name="action" value="add">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>Service Number *</label>
                    <input type="text" name="service_number" required maxlength="50">
                </div>
                <div class="form-group">
                    <label>Customer Name (Max 32 chars) *</label>
                    <input type="text" name="customer_name" required maxlength="32">
                </div>
                <div class="form-group">
                    <label>House Number</label>
                    <input type="text" name="house_number" maxlength="50">
                </div>
                <div class="form-group">
                    <label>Meter ID *</label>
                    <input type="text" name="meter_id" required maxlength="50">
                </div>
                <div class="form-group">
                    <label>Meter Number</label>
                    <input type="text" name="meter_number" maxlength="50">
                </div>
                <div class="form-group">
                    <label>Phone Number (10 digits) *</label>
                    <input type="text" name="phone_number" required maxlength="10" pattern="[0-9]{10}">
                </div>
                <div class="form-group">
                    <label>PIN Number (Min 6 chars) *</label>
                    <input type="text" name="pin_number" required minlength="6" maxlength="6">
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category_id" required>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo ucfirst($cat['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea name="address" rows="3"></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Add User</button>
        </form>
        
        <h2>All Users</h2>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Service Number</th>
                        <th>Customer Name</th>
                        <th>House Number</th>
                        <th>Phone</th>
                        <th>Meter ID</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['service_number']); ?></td>
                            <td><?php echo htmlspecialchars($user['customer_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['house_number']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone_number']); ?></td>
                            <td><?php echo htmlspecialchars($user['meter_id']); ?></td>
                            <td><?php echo ucfirst($user['category_name']); ?></td>
                            <td>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" class="btn btn-danger" style="padding: 5px 10px; font-size: 14px;">Delete</button>
                                </form>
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
