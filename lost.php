<?php
/**
 * Lost Item Report Page
 * Populates category and location dropdowns from the database
 * and shows the last 10 found reports.
 */
require_once __DIR__ . '/php/dbConnect.php';

// Load categories and locations for the dropdowns
$categoriesResult = mysqli_query($conn, "SELECT category_id, category_name FROM categories ORDER BY category_name");
$categories = mysqli_fetch_all($categoriesResult, MYSQLI_ASSOC);

$locationsResult = mysqli_query($conn, "SELECT location_id, location_name FROM locations ORDER BY location_name");
$locations = mysqli_fetch_all($locationsResult, MYSQLI_ASSOC);

// Last 10 found reports for the public list
$recentFoundResult = mysqli_query($conn, "
    SELECT r.description, l.location_name, r.incident_date
    FROM reports r
    JOIN locations l ON r.location_id = l.location_id
    WHERE r.report_type = 'found'
      AND r.status NOT IN ('returned', 'expired', 'disposed')
    ORDER BY r.incident_date DESC, r.report_id DESC
    LIMIT 10
");
$recentFound = mysqli_fetch_all($recentFoundResult, MYSQLI_ASSOC);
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
  <title>Lost Item</title>

  <link rel="stylesheet" type="text/css" href="css/styles.css">
  <link href="images/favicon.ico" rel="icon" type="image/x-icon">

  <style>
    textarea {
      vertical-align: top;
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
        <h2 class="whiteText" style="text-align: center;">LOST ITEM</h2>
        <p class="yellowText">This is a FAUX MSSU website!!</p>
      </div>
    </div>
  </header>

  <div class="lostBody">
    <p><a href="index.html">Lost &amp; Found Home</a></p>
    <h2>Report a Lost Item</h2>

    <div id="statusMessage"></div>
    <script>
      (function () {
        var params = new URLSearchParams(window.location.search);
        var status = params.get("status");
        var msg = params.get("msg");
        var box = document.getElementById("statusMessage");
        if (status === "lost_ok") {
          box.innerHTML = '<p class="yellowText">Your lost item report has been submitted. Campus Police will be in touch if needed.</p>';
        } else if (status === "error" && msg) {
          box.innerHTML = '<p class="yellowText">' + decodeURIComponent(msg) + '</p>';
        }
      })();
    </script>

    <div class="form-with-image">
      <div class="form-section">
        <form action="submit_lost.php" method="POST">

          <label for="category">Category:</label>
          <select id="category" name="category_id" required>
            <option value="">Select a category</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= htmlspecialchars($cat['category_id']) ?>">
                <?= htmlspecialchars($cat['category_name']) ?>
              </option>
            <?php endforeach; ?>
            <option value="other">Other</option>
          </select>
          <div id="categoryOtherBox" style="display:none; margin-top:6px;">
            <input type="text" name="category_other" placeholder="Enter category">
          </div>

          <br><br>

          <label for="itemDescription">Item Description:</label>
          <input type="text" id="itemDescription" name="itemDescription" required>

          <br><br>

          <label for="identifyingDetails">Identifying Details (visible only to Campus Police):</label>
          <textarea id="identifyingDetails" name="identifying_details" rows="3"></textarea>

          <br><br>

          <label for="dateLost">Date Lost:</label>
          <input type="date" id="dateLost" name="dateLost" required>

          <br><br>

          <label for="timeLost">Time Lost (optional):</label>
          <input type="time" id="timeLost" name="timeLost">

          <br><br>

          <label for="location">Location Lost:</label>
          <select id="location" name="location_id" required>
            <option value="">Select a location</option>
            <?php foreach ($locations as $loc): ?>
              <option value="<?= htmlspecialchars($loc['location_id']) ?>">
                <?= htmlspecialchars($loc['location_name']) ?>
              </option>
            <?php endforeach; ?>
            <option value="other">Other</option>
          </select>
          <div id="locationOtherBox" style="display:none; margin-top:6px;">
            <input type="text" name="location_other" placeholder="Enter building / location">
          </div>

          <br><br>

          <label for="locationText">Room / Specific Area (optional):</label>
          <input type="text" id="locationText" name="location_text">

          <br><br>

          <label for="notes">Notes:</label>
          <textarea id="notes" name="notes" rows="3"></textarea>

          <br><br>

          <label for="firstName">First Name:</label>
          <input type="text" id="firstName" name="first_name" required>

          <br><br>

          <label for="lastName">Last Name:</label>
          <input type="text" id="lastName" name="last_name" required>

          <br><br>

          <label for="email">Email:</label>
          <input type="email" id="email" name="email" placeholder="name@example.com" required>

          <br><br>

          <button type="submit">Submit</button>
        </form>

        <br><br>
        <button type="button" onclick="showForm('myReportsForm')">View My Reports</button>
        <button type="button" onclick="showForm('searchForm')">Search Reports</button>

        <!-- My Reports form -->
        <div id="myReportsForm" style="display:none; margin-top:15px;">
          <form action="search_results.php" method="GET">
            <input type="hidden" name="search_type" value="my_reports">
            <label for="myEmail">Email:</label>
            <input type="email" id="myEmail" name="email" required>
            <button type="submit">Show My Reports</button>
          </form>
        </div>

        <!-- General search form -->
        <div id="searchForm" style="display:none; margin-top:15px;">
          <form action="search_results.php" method="GET">
            <input type="hidden" name="search_type" value="general">
            <label for="searchCategory">Category:</label>
            <select id="searchCategory" name="category_id">
              <option value="">Any</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat['category_id']) ?>"><?= htmlspecialchars($cat['category_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <br><br>
            <label for="searchDesc">Description contains:</label>
            <input type="text" id="searchDesc" name="description">
            <br><br>
            <label for="searchDate">Date:</label>
            <input type="date" id="searchDate" name="date">
            <br><br>
            <label for="searchLocation">Location:</label>
            <select id="searchLocation" name="location_id">
              <option value="">Any</option>
              <?php foreach ($locations as $loc): ?>
                <option value="<?= htmlspecialchars($loc['location_id']) ?>"><?= htmlspecialchars($loc['location_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <br><br>
            <button type="submit">Search</button>
          </form>
        </div>
      </div>

      <div class="image-section">
        <img src="images/lost-student-reporting.png" alt="Student reporting a lost item" class="report-illustration">
      </div>
    </div>

    <h2 style="margin-top:40px;">Recently Found</h2>
    <p>Last ten items reported as found.</p>
    <ol class="foundList">
      <?php if (count($recentFound) === 0): ?>
        <li>No items currently listed.</li>
      <?php else: ?>
        <?php foreach ($recentFound as $item): ?>
          <li>
            <?= htmlspecialchars($item['description']) ?>
            — <?= htmlspecialchars($item['location_name']) ?>
            — <?= htmlspecialchars(date('m/d/Y', strtotime($item['incident_date']))) ?>
          </li>
        <?php endforeach; ?>
      <?php endif; ?>
    </ol>

  </div>

  <footer>
    <p>&copy; 2026.<br>
      This page was developed for the Fall 2026 CIS 340 Website Administration II class
      by the Command Line Vets, Zach Solomon & Brian Brown. All rights reserved.</p>
  </footer>

  <script>
    document.getElementById('category').addEventListener('change', function () {
      document.getElementById('categoryOtherBox').style.display = this.value === 'other' ? 'block' : 'none';
    });
    document.getElementById('location').addEventListener('change', function () {
      document.getElementById('locationOtherBox').style.display = this.value === 'other' ? 'block' : 'none';
    });

    function showForm(formId) {
      document.getElementById('myReportsForm').style.display = 'none';
      document.getElementById('searchForm').style.display = 'none';
      document.getElementById(formId).style.display = 'block';
    }
  </script>
</body>
</html>