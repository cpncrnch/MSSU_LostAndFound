<?php
/**
 * Temporary script – create one admin account, then delete this file.
 */
require 'db.php';

$firstName = 'Officer';
$lastName  = 'Demo';
$email     = 'officer.demo@mssu.edu';
$password  = 'demo123';
$title     = 'Officer';

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO admins (first_name, last_name, email, password_hash, title)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$firstName, $lastName, $email, $hash, $title]);

    echo "Admin created successfully.<br>";
    echo "Email: " . htmlspecialchars($email) . "<br>";
    echo "Password: " . htmlspecialchars($password) . "<br>";
    echo "Hash: <code>" . htmlspecialchars($hash) . "</code>";
} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}