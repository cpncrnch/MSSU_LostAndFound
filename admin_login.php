<?php
/**
 * Admin login handler
 * Checks the admins table and starts a session.
 */
session_start();
require_once __DIR__ . '/php/dbConnect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin.html');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header('Location: admin.html?error=1');
    exit;
}

try {
    $stmt = mysqli_prepare($conn, "SELECT * FROM admins WHERE email = ? AND active = 1");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $admin = mysqli_fetch_assoc($result);

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['first_name'] . ' ' . $admin['last_name'];
        $_SESSION['admin_email'] = $admin['email'];
        header('Location: admin_dashboard.php');
        exit;
    }
} catch (Exception $e) {
    // fall through to error
}

header('Location: admin.html?error=1');
exit;