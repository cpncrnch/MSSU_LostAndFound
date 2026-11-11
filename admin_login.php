<?php
/**
 * Admin login handler
 * Checks the admins table and starts a session.
 */
session_start();
require 'db.php';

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
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND active = 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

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