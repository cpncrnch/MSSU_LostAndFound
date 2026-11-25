<?php
require_once __DIR__ . '/php/dbConnect.php';

$searchType = $_GET['search_type'] ?? '';
$results = [];
$title = 'Search Results';

if ($searchType === 'my_reports') {
    $email = trim($_GET['email'] ?? '');
    if ($email) {
        $stmt = mysqli_prepare($conn, "
            SELECT r.report_id, r.report_type, r.description, r.incident_date,
                   r.status, r.property_holder, l.location_name, c.category_name
            FROM reports r
            JOIN users u ON r.user_id = u.user_id
            JOIN locations l ON r.location_id = l.location_id
            JOIN categories c ON r.category_id = c.category_id
            WHERE u.email = ?
            ORDER BY r.incident_date DESC
        ");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $results = mysqli_fetch_all($result, MYSQLI_ASSOC);
        $title = 'My Reports';
    }
} elseif ($searchType === 'general') {
       $sql = "
        SELECT r.report_id, r.report_type, r.description, r.incident_date,
               r.status, r.property_holder, l.location_name, c.category_name
        FROM reports r
        JOIN locations l ON r.location_id = l.location_id
        JOIN categories c ON r.category_id = c.category_id
        WHERE r.status IN ('open', 'awaiting_verification')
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
    $sql .= " ORDER BY r.incident_date DESC LIMIT 50";

    $stmt = mysqli_prepare($conn, $sql);
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $results = mysqli_fetch_all($result, MYSQLI_ASSOC);
    $title = 'Search Results';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($title) ?></title>
  <link rel="stylesheet" href="css/styles.css">
  <style>
    .finder-link {
      color: var(--dkGreen);
      font-weight: bold;
      cursor: pointer;
      text-decoration: underline;
    }
    .finder-link:hover {
      color: var(--medGreen);
    }
    #finderDialog {
      max-width: 420px;
      border: none;
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.2);
    }
    #finderDialog::backdrop {
      background: rgba(0,0,0,0.4);
    }
    #finderDialog button {
      margin-top: 15px;
      float: right;
      background: var(--dkGreen);
      color: white;
      border: none;
      border-radius: 20px;
      padding: 8px 20px;
      font-weight: bold;
      cursor: pointer;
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
        <h2 class="whiteText" style="flex: 1; text-align: center; margin: 0;"><?= htmlspecialchars($title) ?></h2>
        <p class="yellowText" style="text-align: center; margin: 0;">This is a FAUX<br>MSSU website!!</p>
      </div>
    </div>
  </header>

  <div class="lostBody">
    <p>
      <?php if (($_GET['from'] ?? '') === 'found'): ?>
        <a class="homeLink" href="found.php">Back to Found Item</a>
      <?php else: ?>
        <a class="homeLink" href="lost.php">Back to Lost Item</a>
      <?php endif; ?>
      | <a class="homeLink" href="index.html">Lost &amp; Found Home</a>
    </p>

    <h2><?= htmlspecialchars($title) ?></h2>

    <?php if (count($results) === 0): ?>
      <p>No matching reports found.</p>
    <?php else: ?>
      <ol class="foundList">
        <?php foreach ($results as $row): ?>
          <li>
            <strong><?= htmlspecialchars(ucfirst($row['report_type'])) ?></strong> —
            <?= htmlspecialchars($row['description']) ?> —
            <?= htmlspecialchars($row['category_name']) ?> —
            <?= htmlspecialchars($row['location_name']) ?> —
            <?= htmlspecialchars(date('m/d/Y', strtotime($row['incident_date']))) ?>
            (Status: <?= htmlspecialchars($row['status']) ?>,
             Holder: 
             <?php if (strtolower($row['property_holder']) === 'finder'): ?>
               <a href="#" class="finder-link" 
                  data-item="<?= htmlspecialchars($row['description']) ?>"
                  data-report="<?= (int)$row['report_id'] ?>">
                 finder
               </a>
             <?php else: ?>
               <?= htmlspecialchars($row['property_holder']) ?>
             <?php endif; ?>)
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </div>

  <!-- Demonstration contact-finder dialog -->
  <dialog id="finderDialog">
    <h3 style="margin-top:0;">Contact Finder</h3>
    <p>Item: <span id="dialogItem"></span></p>
    <p>Report number: <span id="dialogReport"></span></p>
    <p>This will let you contact the finder without displaying their private contact information.</p>
    <p><em>Demonstration only. No message has been sent.</em></p>
    <button type="button" id="closeFinderDialog">OK</button>
  </dialog>

  <footer>
    <p>&copy; 2026.<br>
      This page was developed for the Fall 2026 CIS 340 Website Administration II class
      by the Command Line Vets, Zach Solomon & Brian Brown. All rights reserved.</p>
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const dialog = document.getElementById('finderDialog');
      const itemSpan = document.getElementById('dialogItem');
      const reportSpan = document.getElementById('dialogReport');
      const closeBtn = document.getElementById('closeFinderDialog');

      document.querySelectorAll('.finder-link').forEach(function (link) {
        link.addEventListener('click', function (e) {
          e.preventDefault();
          itemSpan.textContent = this.dataset.item;
          reportSpan.textContent = this.dataset.report;
          dialog.showModal();
        });
      });

      closeBtn.addEventListener('click', function () {
        dialog.close();
      });

      // Close on backdrop click
      dialog.addEventListener('click', function (e) {
        if (e.target === dialog) dialog.close();
      });
    });
  </script>
</body>
</html>