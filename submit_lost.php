<?php
/**
 * Handle lost-item report submission
 * Inserts into users (if needed) and reports.
 */
require_once __DIR__ . '/php/dbConnect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lost.php');
    exit;
}

// Basic required fields
$required = ['category_id', 'itemDescription', 'dateLost', 'location_id', 'first_name', 'last_name', 'email'];
foreach ($required as $field) {
    if (empty(trim($_POST[$field] ?? ''))) {
        header('Location: lost.php?status=error&msg=' . urlencode('Please fill in all required fields.'));
        exit;
    }
}

$email = trim($_POST['email']);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: lost.php?status=error&msg=' . urlencode('Please enter a valid email address.'));
    exit;
}

$firstName = trim($_POST['first_name']);
$lastName  = trim($_POST['last_name']);
$description = trim($_POST['itemDescription']);
$identifyingDetails = trim($_POST['identifying_details'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$locationText = trim($_POST['location_text'] ?? '');

// Build incident_date (DATETIME)
$dateLost = $_POST['dateLost'];
$timeLost = trim($_POST['timeLost'] ?? '');
$incidentDate = $timeLost ? ($dateLost . ' ' . $timeLost . ':00') : ($dateLost . ' 00:00:00');

try {
    mysqli_begin_transaction($conn);

    // ---- Category (resolve "Other") ----
    $categoryId = $_POST['category_id'];
    if ($categoryId === 'other') {
        $otherCat = trim($_POST['category_other'] ?? '');
        if ($otherCat === '') {
            throw new Exception('Please enter a category name.');
        }
        $stmt = mysqli_prepare($conn, "SELECT category_id FROM categories WHERE category_name = ?");
        mysqli_stmt_bind_param($stmt, 's', $otherCat);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        if ($row) {
            $categoryId = $row['category_id'];
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 's', $otherCat);
            mysqli_stmt_execute($stmt);
            $categoryId = mysqli_insert_id($conn);
        }
    }

    // ---- Location (resolve "Other") ----
    $locationId = $_POST['location_id'];
    if ($locationId === 'other') {
        $otherLoc = trim($_POST['location_other'] ?? '');
        if ($otherLoc === '') {
            throw new Exception('Please enter a location name.');
        }
        $stmt = mysqli_prepare($conn, "SELECT location_id FROM locations WHERE location_name = ?");
        mysqli_stmt_bind_param($stmt, 's', $otherLoc);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        if ($row) {
            $locationId = $row['location_id'];
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO locations (location_name) VALUES (?)");
            mysqli_stmt_bind_param($stmt, 's', $otherLoc);
            mysqli_stmt_execute($stmt);
            $locationId = mysqli_insert_id($conn);
        }
    }

    // ---- User (lookup or create) ----
    $stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    if ($user) {
        $userId = $user['user_id'];
        $stmt = mysqli_prepare($conn, "UPDATE users SET first_name = ?, last_name = ? WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, 'ssi', $firstName, $lastName, $userId);
        mysqli_stmt_execute($stmt);
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO users (first_name, last_name, email) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sss', $firstName, $lastName, $email);
        mysqli_stmt_execute($stmt);
        $userId = mysqli_insert_id($conn);
    }

    // ---- Insert report ----
    $stmt = mysqli_prepare($conn, "
        INSERT INTO reports (
            report_type, category_id, description, identifying_details,
            incident_date, location_id, location_text, user_id,
            submitted_by, property_holder, status, notes
        ) VALUES (
            'lost', ?, ?, ?,
            ?, ?, ?, ?,
            'public', 'unknown', 'open', ?
        )
    ");
    $identifyingDetails = $identifyingDetails ?: null;
    $locationText = $locationText ?: null;
    $notes = $notes ?: null;
    mysqli_stmt_bind_param($stmt, 'isssisss', 
        $categoryId, $description, $identifyingDetails,
        $incidentDate, $locationId, $locationText, $userId, $notes
    );
    mysqli_stmt_execute($stmt);

    mysqli_commit($conn);
    header('Location: lost.php?status=lost_ok');
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    header('Location: lost.php?status=error&msg=' . urlencode('Could not save report. Please try again.'));
    exit;
}