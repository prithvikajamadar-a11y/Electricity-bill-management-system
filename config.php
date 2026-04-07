<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'electricity_bill_system');


function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    return $conn;
}


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) || isset($_SESSION['employee_id']) || isset($_SESSION['admin_id']);
}


function getUserRole() {
    if (isset($_SESSION['admin_id'])) {
        return 'admin';
    } elseif (isset($_SESSION['employee_id'])) {
        return 'employee';
    } elseif (isset($_SESSION['user_id'])) {
        return 'user';
    }
    return null;
}


function requireLogin($requiredRole = null) {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
    
    if ($requiredRole && getUserRole() !== $requiredRole) {
        header('Location: dashboard.php');
        exit();
    }
}


function generateBillNumber() {
    return 'EB' . date('Ymd') . rand(1000, 9999);
}


function calculateBill($units, $ratePerUnit, $taxRate, $pendingAmount = 0) {
    $baseAmount = $units * $ratePerUnit;
    $taxAmount = ($baseAmount * $taxRate) / 100;
    $totalAmount = $baseAmount + $taxAmount + $pendingAmount;
    
    return [
        'base_amount' => $baseAmount,
        'tax_amount' => $taxAmount,
        'pending_amount' => $pendingAmount,
        'total_amount' => $totalAmount
    ];
}

function calculateFine($totalAmount, $fineRate, $dueDate) {
    $today = date('Y-m-d');
    if (strtotime($today) > strtotime($dueDate)) {
        return ($totalAmount * $fineRate) / 100;
    }
    return 0;
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}
?>
