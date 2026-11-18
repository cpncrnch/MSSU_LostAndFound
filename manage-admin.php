<?php
/**
 * Temporary script – set an admin’s active status (activate or deactivate),
 * then delete this file.
 * Only the database administrator should run this.
 * Useful when an employee leaves or later returns.
 */
require_once __DIR__ . '/php/dbConnect.php';

// ---- Change these two values before running ----
$email  = 'officer.demo@mssu.edu';   // the admin you want to change
$active = 1;                         // 0 = deactivate, 1 = activate / reactivate
// -----------------------------------------------

try {
    $stmt = mysqli_prepare($conn, "UPDATE admins SET active = ? WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 'is', $active, $email);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $status = $active ? 'activated' : 'deactivated';
        echo "Success: " . htmlspecialchars($email) . " has been " . $status . ".<br>";
        echo "Delete this file now.";
    } else {
        echo "No matching admin found for that email (or the status was already set to that value).";
    }
} catch (Exception $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}