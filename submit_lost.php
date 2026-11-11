<?php
/**
 * Handle lost-item report submission
 * Inserts into users (if needed) and reports.
 */
require 'db.php';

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
    $pdo->beginTransaction();

    // ---- Category (resolve "Other") ----
    $categoryId = $_POST['category_id'];
    if ($categoryId === 'other') {
        $otherCat = trim($_POST['category_other'] ?? '');
        if ($otherCat === '') {
            throw new Exception('Please enter a category name.');
        }
        $stmt = $pdo->prepare("SELECT category_id FROM categories WHERE category_name = ?");
        $stmt->execute([$otherCat]);
        $row = $stmt->fetch();
        if ($row) {
            $categoryId = $row['category_id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
            $stmt->execute([$otherCat]);
            $categoryId = $pdo->lastInsertId();
        }
    }

    // ---- Location (resolve "Other") ----
    $locationId = $_POST['location_id'];
    if ($locationId === 'other') {
        $otherLoc = trim($_POST['location_other'] ?? '');
        if ($otherLoc === '') {
            throw new Exception('Please enter a location name.');
        }
        $stmt = $pdo->prepare("SELECT location_id FROM locations WHERE location_name = ?");
        $stmt->execute([$otherLoc]);
        $row = $stmt->fetch();
        if ($row) {
            $locationId = $row['location_id'];
        } else {
            $stmt = $pdo->prepare("INSERT INTO locations (location_name) VALUES (?)");
            $stmt->execute([$otherLoc]);
            $locationId = $pdo->lastInsertId();
        }
    }

    // ---- User (lookup or create) ----
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user) {
        $userId = $user['user_id'];
        // Optional: update name if it changed
        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ? WHERE user_id = ?");
        $stmt->execute([$firstName, $lastName, $userId]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email) VALUES (?, ?, ?)");
        $stmt->execute([$firstName, $lastName, $email]);
        $userId = $pdo->lastInsertId();
    }

    // ---- Insert report ----
    $stmt = $pdo->prepare("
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
    $stmt->execute([
        $categoryId,
        $description,
        $identifyingDetails ?: null,
        $incidentDate,
        $locationId,
        $locationText ?: null,
        $userId,
        $notes ?: null
    ]);

    $pdo->commit();
    header('Location: lost.php?status=lost_ok');
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    header('Location: lost.php?status=error&msg=' . urlencode('Could not save report. Please try again.'));
    exit;
}