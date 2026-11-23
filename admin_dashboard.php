<?php
session_start();
require_once __DIR__ . '/php/dbConnect.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: admin.html');
    exit;
}

$adminId   = $_SESSION['admin_id'];
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$statusMessage = '';
$searchResults = [];

// Load dropdown data
$categoriesResult = mysqli_query($conn, "SELECT category_id, category_name FROM categories ORDER BY category_name");
$categories = mysqli_fetch_all($categoriesResult, MYSQLI_ASSOC);

$locationsResult = mysqli_query($conn, "SELECT location_id, location_name FROM locations ORDER BY location_name");
$locations = mysqli_fetch_all($locationsResult, MYSQLI_ASSOC);

// Handle generate report submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $required = ['category_id', 'description', 'date_found', 'location_id'];
    $valid = true;
    foreach ($required as $f) {
        if (empty(trim($_POST[$f] ?? ''))) {
            $valid = false;
            break;
        }
    }

    if ($valid) {
        try {
            mysqli_begin_transaction($conn);

            // Resolve category
            $categoryId = $_POST['category_id'];
            if ($categoryId === 'other') {
                $otherCat = trim($_POST['category_other'] ?? '');
                if ($otherCat === '') throw new Exception('Category name required.');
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

            // Resolve location
            $locationId = $_POST['location_id'];
            if ($locationId === 'other') {
                $otherLoc = trim($_POST['location_other'] ?? '');
                if ($otherLoc === '') throw new Exception('Location name required.');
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

            // Build incident datetime
            $dateFound = $_POST['date_found'];
            $timeFound = trim($_POST['time_found'] ?? '');
            $incidentDate = $timeFound ? ($dateFound . ' ' . $timeFound . ':00') : ($dateFound . ' 00:00:00');

            // Insert report
            $stmt = mysqli_prepare($conn, "
                INSERT INTO reports (
                    report_type, category_id, description, identifying_details,
                    incident_date, location_id, location_text, user_id,
                    submitted_by, property_holder, status, notes
                ) VALUES (
                    'found', ?, ?, ?,
                    ?, ?, ?, NULL,
                    'police', 'police', 'open', ?
                )
            ");
            $identifyingDetails = trim($_POST['identifying_details'] ?? '') ?: null;
            $locationText = trim($_POST['location_text'] ?? '') ?: null;
            $notes = trim($_POST['notes'] ?? '') ?: null;
            $description = trim($_POST['description']);
            mysqli_stmt_bind_param($stmt, 'isssiss', 
                $categoryId, $description, $identifyingDetails,
                $incidentDate, $locationId, $locationText, $notes
            );
            mysqli_stmt_execute($stmt);
            $reportId = mysqli_insert_id($conn);

            // Insert report action
            $stmt = mysqli_prepare($conn, "
                INSERT INTO report_actions (report_id, admin_id, function_name)
                VALUES (?, ?, 'create report')
            ");
            mysqli_stmt_bind_param($stmt, 'ii', $reportId, $adminId);
            mysqli_stmt_execute($stmt);

            mysqli_commit($conn);
            $statusMessage = 'Report created successfully.';
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $statusMessage = 'Error creating report. Please try again.';
        }
    } else {
        $statusMessage = 'Please fill in all required fields.';
    }
}

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['do_search'])) {
    $sql = "
        SELECT 
            r.report_id,
            r.report_type,
            c.category_name,
            r.description,
            r.identifying_details,
            r.incident_date,
            l.location_name,
            r.location_text,
            u.first_name,
            u.last_name,
            r.submitted_by,
            r.property_holder,
            ra.claimer_name,
            ra.claimer_email,
            r.verification_info,
            r.notes,
            r.created_at,
            r.status
        FROM reports r
        JOIN locations l ON r.location_id = l.location_id
        JOIN categories c ON r.category_id = c.category_id
        LEFT JOIN users u ON r.user_id = u.user_id
        LEFT JOIN (
            SELECT ra1.report_id, ra1.claimer_name, ra1.claimer_email
            FROM report_actions ra1
            INNER JOIN (
                SELECT report_id, MAX(action_datetime) AS max_dt
                FROM report_actions
                WHERE claimer_name IS NOT NULL OR claimer_email IS NOT NULL
                GROUP BY report_id
            ) ra2 ON ra1.report_id = ra2.report_id AND ra1.action_datetime = ra2.max_dt
        ) ra ON ra.report_id = r.report_id
        WHERE 1=1
    ";
    $params = [];
    $types = '';

    if (!empty($_GET['category_id'])) {
        $sql .= " AND r.category_id = ?";
        $params[] = $_GET['category_id'];
        $types .= 'i';
    }
    if (!empty($_GET['description'])) {
        $sql .= " AND r.description LIKE ?";
        $params[] = '%' . trim($_GET['description']) . '%';
        $types .= 's';
    }
    if (!empty($_GET['date'])) {
        $sql .= " AND DATE(r.incident_date) = ?";
        $params[] = $_GET['date'];
        $types .= 's';
    }
    if (!empty($_GET['location_id'])) {
        $sql .= " AND r.location_id = ?";
        $params[] = $_GET['location_id'];
        $types .= 'i';
    }
    if (!empty($_GET['report_type'])) {
        $sql .= " AND r.report_type = ?";
        $params[] = $_GET['report_type'];
        $types .= 's';
    }
    if (!empty($_GET['status'])) {
        $sql .= " AND r.status = ?";
        $params[] = $_GET['status'];
        $types .= 's';
    }

    $sql .= " ORDER BY r.incident_date DESC LIMIT 100";
    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $searchResults = mysqli_fetch_all($result, MYSQLI_ASSOC);
}
?>
<!--
Command Line Vets
Brian Brown, S00709110
Zach Solomon, 
Dr. Bhavana Bhardwaj
CIS 0340 Website Administration II
M, W 10:00 - 10:50 a.m.
-->
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>

  <link rel="stylesheet" type="text/css" href="css/styles.css">
  <link href="images/favicon.ico" rel="icon" type="image/x-icon">

  <style>
    textarea { vertical-align: top; }
    .dashboard-buttons {
      display: flex;
      gap: 20px;
      margin: 20px 0 30px 0;
    }
    .dashboard-buttons button {
      width: 220px;
      padding: 12px;
      background-color: #fff;
      color: #212121;
      border: 2px solid #F6CF3C;
      border-radius: 40px;
      font-weight: 700;
      text-transform: uppercase;
      cursor: pointer;
    }

    .results-table-wrapper {
      overflow-x: auto;
      margin-top: 15px;
      max-width: 100%;
    }

    .reports-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.9rem;
      background: #fff;
    }

    .reports-table th,
    .reports-table td {
      border: 1px solid #ddd;
      padding: 8px 10px;
      text-align: left;
      vertical-align: top;
      max-width: 220px;
      word-wrap: break-word;
    }

    .reports-table th {
      background-color: var(--dkGreen);
      color: var(--white);
      font-weight: 600;
      position: sticky;
      top: 0;
    }

    .reports-table tbody tr:hover {
      background-color: #fff8dc;
      cursor: pointer;
    }

    .edit-btn {
      display: inline-block;
      padding: 6px 12px;
      background: var(--yellow);
      color: var(--dkGray);
      text-decoration: none;
      border-radius: 20px;
      font-weight: 700;
      font-size: 0.85rem;
      border: 1px solid var(--dkGreen);
    }

    .edit-btn:hover {
      background: #e6c034;
    }

    /* Match found/lost spacing for Other boxes */
    #categoryOtherBox,
    #locationOtherBox {
      padding-top: 10px;
    }
  </style>
</head>

<body>
  <header>
    <div class="wrapper">
      <div class="logo">
        <a href="https://www.mssu.edu/">
          <img alt="Missouri Southern State University" src="images/header-logo.png" height="82" width="240">
        </a>
        <h2 class="whiteText" style="text-align: center;">ADMIN DASHBOARD</h2>
        <p class="yellowText">This is a FAUX MSSU website!!</p>
      </div>
    </div>
  </header>

  <div class="adminBody">
    <h2>Welcome, <?= htmlspecialchars($adminName) ?></h2>

    <div class="dashboard-buttons">
      <button type="button" onclick="showSection('generateForm')">Generate Report</button>
      <button type="button" onclick="showSection('searchSection')">Search Reports</button>
    </div>

    <p><a href="php/admin_logout.php">Log out</a></p>

    <?php if ($statusMessage): ?>
      <?php
        $isSuccess = (stripos($statusMessage, 'success') !== false);
        $msgClass = $isSuccess ? 'success-message' : 'error-message';
      ?>
      <p class="<?= $msgClass ?>"><?= htmlspecialchars($statusMessage) ?></p>
    <?php endif; ?>

    <!-- Generate Report form -->
    <div id="generateForm" style="display:none;">
      <h2>Generate Found Report</h2>
      <form method="post" action="admin_dashboard.php">
        <input type="hidden" name="generate_report" value="1">

        <label for="category">Category:</label>
        <select id="category" name="category_id" required>
          <option value="">Select a category</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat['category_id']) ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
          <?php endforeach; ?>
          <option value="other">Other — add a category</option>
        </select>
        <div id="categoryOtherBox" style="display:none;">
          <label for="category_other">Other Category:</label>
          <input type="text" id="category_other" name="category_other" maxlength="100" disabled>
        </div>

        <br><br>

        <label for="description">Item Description:</label>
        <input type="text" id="description" name="description" required>

        <br><br>

        <label for="identifying_details">Identifying Details (optional):</label>
        <textarea id="identifying_details" name="identifying_details" rows="3"></textarea>

        <br><br>

        <label for="date_found">Date Found:</label>
        <input type="date" id="date_found" name="date_found" required>

        <br><br>

        <label for="time_found">Time Found (optional):</label>
        <input type="time" id="time_found" name="time_found">

        <br><br>

        <label for="location">Location Found:</label>
        <select id="location" name="location_id" required>
          <option value="">Select a location</option>
          <?php foreach ($locations as $loc): ?>
            <option value="<?= htmlspecialchars($loc['location_id']) ?>"><?= htmlspecialchars($loc['location_name']) ?></option>
          <?php endforeach; ?>
          <option value="other">Other — add a location</option>
        </select>
        <div id="locationOtherBox" style="display:none;">
          <label for="location_other">Other Location:</label>
          <input type="text" id="location_other" name="location_other" maxlength="100" disabled>
        </div>

        <br><br>

        <label for="location_text">Room / Specific Area (optional):</label>
        <input type="text" id="location_text" name="location_text">

        <br><br>

        <label for="notes">Notes:</label>
        <textarea id="notes" name="notes" rows="3"></textarea>

        <br><br>

        <button type="submit">Create Report</button>
      </form>
    </div>

    <!-- Search Reports -->
    <div id="searchSection" style="display:<?= isset($_GET['do_search']) ? 'block' : 'none' ?>;">
      <h2>Search Reports</h2>
      <form method="get" action="admin_dashboard.php">
        <input type="hidden" name="do_search" value="1">

        <label for="search_category">Category:</label>
        <select id="search_category" name="category_id">
          <option value="">Any</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat['category_id']) ?>" <?= (($_GET['category_id'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <br><br>

        <label for="search_description">Description contains:</label>
        <input type="text" id="search_description" name="description" value="<?= htmlspecialchars($_GET['description'] ?? '') ?>">

        <br><br>

        <label for="search_date">Date:</label>
        <input type="date" id="search_date" name="date" value="<?= htmlspecialchars($_GET['date'] ?? '') ?>">

        <br><br>

        <label for="search_location">Location:</label>
        <select id="search_location" name="location_id">
          <option value="">Any</option>
          <?php foreach ($locations as $loc): ?>
            <option value="<?= htmlspecialchars($loc['location_id']) ?>" <?= (($_GET['location_id'] ?? '') == $loc['location_id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($loc['location_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <br><br>

        <label for="search_type">Report Type:</label>
        <select id="search_type" name="report_type">
          <option value="">Any</option>
          <option value="lost" <?= (($_GET['report_type'] ?? '') === 'lost') ? 'selected' : '' ?>>Lost</option>
          <option value="found" <?= (($_GET['report_type'] ?? '') === 'found') ? 'selected' : '' ?>>Found</option>
        </select>

        <br><br>

        <label for="search_status">Status:</label>
        <select id="search_status" name="status">
          <option value="">Any</option>
          <option value="open" <?= (($_GET['status'] ?? '') === 'open') ? 'selected' : '' ?>>Open</option>
          <option value="awaiting_verification" <?= (($_GET['status'] ?? '') === 'awaiting_verification') ? 'selected' : '' ?>>Awaiting Verification</option>
          <option value="claimed" <?= (($_GET['status'] ?? '') === 'claimed') ? 'selected' : '' ?>>Claimed</option>
          <option value="returned" <?= (($_GET['status'] ?? '') === 'returned') ? 'selected' : '' ?>>Returned</option>
          <option value="expired" <?= (($_GET['status'] ?? '') === 'expired') ? 'selected' : '' ?>>Expired</option>
          <option value="disposed" <?= (($_GET['status'] ?? '') === 'disposed') ? 'selected' : '' ?>>Disposed</option>
        </select>

        <br><br>

        <button type="submit">Search</button>
      </form>

      <?php if (isset($_GET['do_search'])): ?>
        <h3>Results</h3>
        <?php if (count($searchResults) === 0): ?>
          <p>No matching reports found.</p>
        <?php else: ?>
          <div class="results-table-wrapper">
            <table class="reports-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Type</th>
                  <th>Category</th>
                  <th>Description</th>
                  <th>Identifying Details</th>
                  <th>Incident Date</th>
                  <th>Location</th>
                  <th>Specific Area</th>
                  <th>Reporter</th>
                  <th>Submitted By</th>
                  <th>Property Holder</th>
                  <th>Claimant</th>
                  <th>Claimant Email</th>
                  <th>Verification</th>
                  <th>Notes</th>
                  <th>Created</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($searchResults as $row): ?>
                  <tr>
                    <td><?= htmlspecialchars($row['report_id']) ?></td>
                    <td><?= htmlspecialchars(ucfirst($row['report_type'])) ?></td>
                    <td><?= htmlspecialchars($row['category_name']) ?></td>
                    <td><?= htmlspecialchars($row['description']) ?></td>
                    <td><?= htmlspecialchars($row['identifying_details'] ?? '') ?></td>
                    <td><?= $row['incident_date'] ? htmlspecialchars(date('m/d/Y g:i A', strtotime($row['incident_date']))) : '' ?></td>
                    <td><?= htmlspecialchars($row['location_name']) ?></td>
                    <td><?= htmlspecialchars($row['location_text'] ?? '') ?></td>
                    <td><?= htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: '—') ?></td>
                    <td><?= htmlspecialchars($row['submitted_by']) ?></td>
                    <td><?= htmlspecialchars($row['property_holder']) ?></td>
                    <td><?= htmlspecialchars($row['claimer_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['claimer_email'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['verification_info'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['notes'] ?? '') ?></td>
                    <td><?= htmlspecialchars(date('m/d/Y g:i A', strtotime($row['created_at']))) ?></td>
                    <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['status']))) ?></td>
                    <td>
                      <a href="admin_edit_report.php?report_id=<?= (int)$row['report_id'] ?>" class="edit-btn">Edit</a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <footer>
    <p>&copy; 2026.<br>
      This page was developed for the Fall 2026 CIS 340 Website Administration II class
      by the Command Line Vets, Zach Solomon & Brian Brown. All rights reserved.</p>
  </footer>

  <script>
    function showSection(sectionId) {
      document.getElementById('generateForm').style.display = 'none';
      document.getElementById('searchSection').style.display = 'none';
      document.getElementById(sectionId).style.display = 'block';
    }

    function setupOther(selectId, boxId, inputId) {
      var select = document.getElementById(selectId);
      var box = document.getElementById(boxId);
      var input = document.getElementById(inputId);

      function toggle() {
        var isOther = select.value === 'other';
        box.style.display = isOther ? 'block' : 'none';
        input.disabled = !isOther;
        input.required = isOther;
        if (!isOther) input.value = '';
      }

      select.addEventListener('change', toggle);
      toggle(); // run once on load
    }

    setupOther('category', 'categoryOtherBox', 'category_other');
    setupOther('location', 'locationOtherBox', 'location_other');
  </script>
</body>
</html>