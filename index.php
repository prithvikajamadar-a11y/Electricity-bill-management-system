<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $service_number = $_POST['service_number'] ?? '';
    $pin_number = $_POST['pin_number'] ?? '';
    
    $conn = getDBConnection();
    
    if ($role == 'admin') {
        $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header('Location: admin_dashboard.php');
                exit();
            } else {
                $error = 'Invalid password';
            }
        } else {
            $error = 'Invalid username';
        }
    } elseif ($role == 'employee') {
        $stmt = $conn->prepare("SELECT id, employee_id, name, password FROM employees WHERE employee_id = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $employee = $result->fetch_assoc();
            if (password_verify($password, $employee['password'])) {
                $_SESSION['employee_id'] = $employee['id'];
                $_SESSION['employee_name'] = $employee['name'];
                header('Location: employee_dashboard.php');
                exit();
            } else {
                $error = 'Invalid password';
            }
        } else {
            $error = 'Invalid employee ID';
        }
    } elseif ($role == 'user') {
        $stmt = $conn->prepare("SELECT id, service_number, customer_name FROM users WHERE service_number = ? AND pin_number = ?");
        $stmt->bind_param("ss", $service_number, $pin_number);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['service_number'] = $user['service_number'];
            $_SESSION['customer_name'] = $user['customer_name'];
            header('Location: user_dashboard.php');
            exit();
        } else {
            $error = 'Invalid service number or PIN';
        }
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Electricity Bill Management System - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚡ Electricity Bill Management System</h1>
            <p>Login to your account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="">
                <div class="form-group">
                    <label for="role">Login As:</label>
                    <select name="role" id="role" required onchange="toggleFields()">
                        <option value="">Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="employee">Employee</option>
                        <option value="user">User</option>
                    </select>
                </div>
                
                <div class="form-group" id="username-group">
                    <label for="username">Username/Employee ID:</label>
                    <input type="text" name="username" id="username" placeholder="Enter username or employee ID">
                </div>
                
                <div class="form-group" id="password-group">
                    <label for="password">Password:</label>
                    <input type="password" name="password" id="password" placeholder="Enter password">
                </div>
                
                <div class="form-group" id="service-group" style="display: none;">
                    <label for="service_number">Service Number:</label>
                    <input type="text" name="service_number" id="service_number" placeholder="Enter service number" maxlength="50">
                </div>
                
                <div class="form-group" id="pin-group" style="display: none;">
                    <label for="pin_number">PIN Number:</label>
                    <input type="text" name="pin_number" id="pin_number" placeholder="Enter 6-digit PIN" maxlength="6" minlength="6">
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
            </form>
        </div>
        
        <div style="text-align: center; margin-top: 20px; color: #666;">
            <p><strong>Default Admin Login:</strong> Username: admin, Password: admin123</p>
        </div>
    </div>
    
    <script>
        function toggleFields() {
            const role = document.getElementById('role').value;
            const usernameGroup = document.getElementById('username-group');
            const passwordGroup = document.getElementById('password-group');
            const serviceGroup = document.getElementById('service-group');
            const pinGroup = document.getElementById('pin-group');
            
            if (role === 'user') {
                usernameGroup.style.display = 'none';
                passwordGroup.style.display = 'none';
                serviceGroup.style.display = 'block';
                pinGroup.style.display = 'block';
                document.getElementById('username').required = false;
                document.getElementById('password').required = false;
                document.getElementById('service_number').required = true;
                document.getElementById('pin_number').required = true;
            } else {
                usernameGroup.style.display = 'block';
                passwordGroup.style.display = 'block';
                serviceGroup.style.display = 'none';
                pinGroup.style.display = 'none';
                document.getElementById('username').required = true;
                document.getElementById('password').required = true;
                document.getElementById('service_number').required = false;
                document.getElementById('pin_number').required = false;
            }
        }
    </script>
</body>
</html>
