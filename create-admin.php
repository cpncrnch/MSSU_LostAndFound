<?php
/**
 * Temporary script – create one admin account, then delete this file.
 */
require_once __DIR__ . '/php/dbConnect.php';

$firstName = 'Officer';
$lastName  = 'Demo';
$email     = 'officer.demo@mssu.edu';
$password  = 'demo123';
$title     = 'Officer';

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = mysqli_prepare($conn, "
        INSERT INTO admins (first_name, last_name, email, password_hash, title)
        VALUES (?, ?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param($stmt, 'sssss', $firstName, $lastName, $email, $hash, $title);
    mysqli_stmt_execute($stmt);

    echo "Admin created successfully.<br>";
    echo "Email: " . htmlspecialchars($email) . "<br>";
    echo "Password: " . htmlspecialchars($password) . "<br>";
    echo "Hash: <code>" . htmlspecialchars($hash) . "</code>";
} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}