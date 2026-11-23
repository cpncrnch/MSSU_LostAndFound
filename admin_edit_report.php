<?php
session_start();
require_once __DIR__ . '/php/dbConnect.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: admin.html');
    exit;
}

$adminId   = $_SESSION['admin_id'];
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$message   = '';

$reportId = (int)($_GET['report_id'] ?? $_POST['report_id'] ?? 0);
if ($reportId <= 0) {
    die('Invalid report.');
}

// Load dropdowns
$categoriesResult = mysqli_query($conn, "SELECT category_id, category_name FROM categories ORDER BY category_name");
$categories = mysqli_fetch_all($categoriesResult, MYSQLI_ASSOC);

$locationsResult = mysqli_query($conn, "SELECT location_id, location_name FROM locations ORDER BY location_name");
$locations = mysqli_fetch_all($locationsResult, MYSQLI_ASSOC);

// Load existing report
$stmt = mysqli_prepare($conn, "
    SELECT r.*, c.category_name, l.location_name,
           u.first_name, u.last_name
    FROM reports r
    JOIN categories c ON r.category_id = c.category_id
    JOIN locations l ON r.location_id = l.location_id
    LEFT JOIN users u ON r.user_id = u.user_id
    WHERE r.report_id = ?
");
mysqli_stmt_bind_param($stmt, 'i', $reportId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$report = mysqli_fetch_assoc($result);
if (!$report) {
    die('Report not found.');
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_report'])) {
    try {
        mysqli_begin_transaction($conn);

                // Require claimant info when status is claimed or returned
        $newStatus = $_POST['status'] ?? '';
        if ($newStatus === 'claimed' || $newStatus === 'returned') {
            $claimerNameCheck = trim($_POST['claimer_name'] ?? '');
            $claimerEmailCheck = trim($_POST['claimer_email'] ?? '');
            if ($claimerNameCheck === '' || $claimerEmailCheck === '') {
                throw new Exception('Claimant name and email are required when status is Claimed or Returned.');
            }
        }

        // Build detailed change list for the audit note
        $changes = [];
        $fieldsToCheck = [
            'report_type'         => 'Report Type',
            'category_id'         => 'Category',
            'description'         => 'Description',
            'identifying_details' => 'Identifying Details',
            'incident_date'       => 'Incident Date',
            'location_id'         => 'Location',
            'location_text'       => 'Specific Area',
            'submitted_by'        => 'Submitted By',
            'property_holder'     => 'Property Holder',
            'status'              => 'Status',
            'verification_info'   => 'Verification Info',
            'notes'               => 'Notes'
        ];

        // Pre-load category and location names for readable notes
        $categoryNames = [];
        foreach ($categories as $cat) {
            $categoryNames[$cat['category_id']] = $cat['category_name'];
        }
        $locationNames = [];
        foreach ($locations as $loc) {
            $locationNames[$loc['location_id']] = $loc['location_name'];
        }

        foreach ($fieldsToCheck as $field => $label) {
            $oldVal = $report[$field] ?? '';
            $newVal = $_POST[$field] ?? '';

            $oldVal = trim((string)$oldVal);
            $newVal = trim((string)$newVal);

            // Normalize dates for comparison and display
            if ($field === 'incident_date') {
                $oldDisplay = $oldVal ? date('m/d/Y g:i A', strtotime($oldVal)) : '(empty)';
                $newDisplay = $newVal ? date('m/d/Y g:i A', strtotime($newVal)) : '(empty)';
                $oldCompare = $oldVal ? date('Y-m-d H:i:s', strtotime($oldVal)) : '';
                $newCompare = $newVal ? date('Y-m-d H:i:s', strtotime($newVal)) : '';
            } else {
                $oldCompare = $oldVal;
                $newCompare = $newVal;

                // Make category/location IDs readable
                if ($field === 'category_id') {
                    $oldDisplay = $categoryNames[$oldVal] ?? $oldVal ?: '(empty)';
                    $newDisplay = $categoryNames[$newVal] ?? $newVal ?: '(empty)';
                } elseif ($field === 'location_id') {
                    $oldDisplay = $locationNames[$oldVal] ?? $oldVal ?: '(empty)';
                    $newDisplay = $locationNames[$newVal] ?? $newVal ?: '(empty)';
                } elseif ($field === 'status') {
                    $oldDisplay = $oldVal ? ucwords(str_replace('_', ' ', $oldVal)) : '(empty)';
                    $newDisplay = $newVal ? ucwords(str_replace('_', ' ', $newVal)) : '(empty)';
                } else {
                    $oldDisplay = $oldVal ?: '(empty)';
                    $newDisplay = $newVal ?: '(empty)';
                }
            }

            if ($oldCompare !== $newCompare) {
                // Truncate very long text fields so the note stays usable
                if (in_array($field, ['description', 'identifying_details', 'verification_info', 'notes'])) {
                    $oldDisplay = strlen($oldDisplay) > 80 ? substr($oldDisplay, 0, 77) . '...' : $oldDisplay;
                    $newDisplay = strlen($newDisplay) > 80 ? substr($newDisplay, 0, 77) . '...' : $newDisplay;
                }
                $changes[] = "{$label}: \"{$oldDisplay}\" → \"{$newDisplay}\"";
            }
        }

        $actionNote = empty($changes)
            ? 'No changes detected'
            : 'Updated: ' . implode('; ', $changes);

        // Prepare values for update
        $identifyingDetails = trim($_POST['identifying_details'] ?? '') ?: null;
        $locationText       = trim($_POST['location_text'] ?? '') ?: null;
        $verificationInfo   = trim($_POST['verification_info'] ?? '') ?: null;
        $notes              = trim($_POST['notes'] ?? '') ?: null;
        $description        = trim($_POST['description']);

        // Convert datetime-local format to MySQL DATETIME
        $incidentDate = null;
        $rawDate = $_POST['incident_date'] ?? '';

        if (!empty($rawDate)) {
            // Turn "2026-11-11T10:15" into "2026-11-11 10:15:00"
            $cleanDate = str_replace('T', ' ', $rawDate);
            if (strlen($cleanDate) === 16) {          // missing seconds
                $cleanDate .= ':00';
            }
            $incidentDate = $cleanDate;
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE reports SET
                report_type = ?,
                category_id = ?,
                description = ?,
                identifying_details = ?,
                incident_date = ?,
                location_id = ?,
                location_text = ?,
                submitted_by = ?,
                property_holder = ?,
                status = ?,
                verification_info = ?,
                notes = ?
            WHERE report_id = ?
        ");
        mysqli_stmt_bind_param($stmt, 'sisssissssssi', 
            $_POST['report_type'], $_POST['category_id'], $description, $identifyingDetails,
            $incidentDate, $_POST['location_id'], $locationText, $_POST['submitted_by'],
            $_POST['property_holder'], $_POST['status'], $verificationInfo, $notes, $reportId
        );
        mysqli_stmt_execute($stmt);

        // Log the edit with old → new values + claimer info
        $stmt = mysqli_prepare($conn, "
            INSERT INTO report_actions (
                report_id, admin_id, function_name, action_notes, claimer_name, claimer_email
            ) VALUES (?, ?, 'edit report', ?, ?, ?)
        ");
        $claimerName = trim($_POST['claimer_name'] ?? '') ?: null;
        $claimerEmail = trim($_POST['claimer_email'] ?? '') ?: null;
        mysqli_stmt_bind_param($stmt, 'iisss', $reportId, $adminId, $actionNote, $claimerName, $claimerEmail);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);
        $message = 'Report updated successfully.';

        // Reload fresh data
        $stmt = mysqli_prepare($conn, "
            SELECT r.*, c.category_name, l.location_name, u.first_name, u.last_name
            FROM reports r
            JOIN categories c ON r.category_id = c.category_id
            JOIN locations l ON r.location_id = l.location_id
            LEFT JOIN users u ON r.user_id = u.user_id
            WHERE r.report_id = ?
        ");
        mysqli_stmt_bind_param($stmt, 'i', $reportId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $report = mysqli_fetch_assoc($result);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $message = 'Error updating report: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Report #<?= $reportId ?></title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    .edit-form label { display: block; margin-top: 12px; font-weight: 600; }
    .edit-form input[type="text"],
    .edit-form input[type="email"],
    .edit-form input[type="datetime-local"],
    .edit-form select,
    .edit-form textarea {
      width: 100%;
      max-width: 520px;
      padding: 6px;
      box-sizing: border-box;
    }
    .edit-form button { margin-top: 20px; }
  </style>
</head>
<body>
  <header>
    <div class="wrapper">
      <div class="logo">
        <a href="https://www.mssu.edu/">
          <img alt="Missouri Southern State University" src="images/header-logo.png" height="82" width="240">
        </a>
        <h2 class="whiteText" style="flex: 1; text-align: center; margin: 0;">EDIT REPORT</h2>
        <p class="yellowText" style="text-align: center; margin: 0;">This is a FAUX<br>MSSU website!!</p>
      </div>
    </div>
  </header>

  <div class="adminBody">
    <h2>Edit Report #<?= htmlspecialchars($reportId) ?></h2>
    <p><a href="admin_dashboard.php?do_search=1">← Back to Search</a></p>

    <?php if ($message): ?>
      <?php
        $isSuccess = (stripos($message, 'success') !== false);
        $msgClass = $isSuccess ? 'success-message' : 'error-message';
      ?>
      <p class="<?= $msgClass ?>"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="post" class="edit-form">
      <input type="hidden" name="report_id" value="<?= $reportId ?>">
      <input type="hidden" name="update_report" value="1">

      <label>Report Type</label>
      <select name="report_type" required>
        <option value="lost" <?= $report['report_type'] === 'lost' ? 'selected' : '' ?>>Lost</option>
        <option value="found" <?= $report['report_type'] === 'found' ? 'selected' : '' ?>>Found</option>
      </select>

      <label>Category</label>
      <select name="category_id" required>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['category_id'] ?>" <?= $report['category_id'] == $cat['category_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['category_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label>Description</label>
      <textarea name="description" rows="3" required><?= htmlspecialchars($report['description']) ?></textarea>

      <label>Identifying Details</label>
      <textarea name="identifying_details" rows="3"><?= htmlspecialchars($report['identifying_details'] ?? '') ?></textarea>

      <label>Incident Date</label>
      <input type="datetime-local" name="incident_date" 
             value="<?= $report['incident_date'] ? date('Y-m-d\TH:i', strtotime($report['incident_date'])) : '' ?>">

      <label>Location</label>
      <select name="location_id" required>
        <?php foreach ($locations as $loc): ?>
          <option value="<?= $loc['location_id'] ?>" <?= $report['location_id'] == $loc['location_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($loc['location_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label>Specific Area / Room</label>
      <input type="text" name="location_text" value="<?= htmlspecialchars($report['location_text'] ?? '') ?>">

      <label>Submitted By</label>
      <select name="submitted_by">
        <option value="public" <?= $report['submitted_by'] === 'public' ? 'selected' : '' ?>>Public</option>
        <option value="police" <?= $report['submitted_by'] === 'police' ? 'selected' : '' ?>>Police</option>
      </select>

      <label>Property Holder</label>
      <select name="property_holder">
        <option value="police" <?= $report['property_holder'] === 'police' ? 'selected' : '' ?>>Police</option>
        <option value="finder" <?= $report['property_holder'] === 'finder' ? 'selected' : '' ?>>Finder</option>
        <option value="unknown" <?= $report['property_holder'] === 'unknown' ? 'selected' : '' ?>>Unknown</option>
      </select>

      <label>Status</label>
      <select name="status">
        <?php
        $statuses = ['open','awaiting_verification','claimed','returned','expired','disposed'];
        foreach ($statuses as $s):
        ?>
          <option value="<?= $s ?>" <?= $report['status'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
        <?php endforeach; ?>
      </select>

      <div id="claimerFields" style="display:none;">
        <label>Claimant</label>
        <input type="text" name="claimer_name" value="<?= htmlspecialchars($_POST['claimer_name'] ?? '') ?>" placeholder="Name of person claiming the item">

        <label>Claimant Email</label>
        <input type="email" name="claimer_email" value="<?= htmlspecialchars($_POST['claimer_email'] ?? '') ?>" placeholder="Email of person claiming the item">
      </div>

      <label>Verification Info</label>
      <textarea name="verification_info" rows="3"><?= htmlspecialchars($report['verification_info'] ?? '') ?></textarea>

      <label>Notes</label>
      <textarea name="notes" rows="3"><?= htmlspecialchars($report['notes'] ?? '') ?></textarea>

      <p><strong>Reporter:</strong> 
        <?= htmlspecialchars(trim(($report['first_name'] ?? '') . ' ' . ($report['last_name'] ?? '')) ?: 'None (police-created)') ?>
      </p>
      <p><strong>Created:</strong> <?= htmlspecialchars(date('m/d/Y g:i A', strtotime($report['created_at']))) ?></p>

      <button type="submit">Save Changes</button>
    </form>
  </div>

  <footer>
    <p>&copy; 2026.<br>
      This page was developed for the Fall 2026 CIS 340 Website Administration II class
      by the Command Line Vets, Zach Solomon & Brian Brown. All rights reserved.</p>
  </footer>

  <script>
document.addEventListener('DOMContentLoaded', function () {
  const statusSelect = document.querySelector('select[name="status"]');
  const claimerFields = document.getElementById('claimerFields');

  function toggleClaimerFields() {
    const show = (statusSelect.value === 'claimed' || statusSelect.value === 'returned');
    claimerFields.style.display = show ? 'block' : 'none';
  }

  statusSelect.addEventListener('change', toggleClaimerFields);
  toggleClaimerFields(); // run on page load
});
</script>
</body>
</html>