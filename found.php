<?php
/* found.php - render choices & handle ordinary form submission */
$error = '';
$categories = [];
$locations = [];
$choicesReady = false;

// escape entered text before displaying it as HTML
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// read previous entry when redisplaying validation errors
function entry($name) {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/php/saveFound.php';
    try {
        saveFoundReport();
        // redirect after save so refresh doesn't repeat POST
        header('Location: found.php?saved=1', true, 303);
        exit;
    } catch (RuntimeException $err) {
        $error = $err->getMessage();
    }
}

try {
    require __DIR__ . '/php/dbConnect.php';
    $result = mysqli_query($conn,
        'SELECT category_id, category_name FROM categories ORDER BY category_name');
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }
    mysqli_free_result($result);
    $result = mysqli_query($conn,
        'SELECT location_id, location_name FROM locations ORDER BY location_name');
    while ($row = mysqli_fetch_assoc($result)) {
        $locations[] = $row;
    }
    mysqli_free_result($result);
    mysqli_close($conn);
    $choicesReady = true;
} catch (mysqli_sql_exception $err) {
    error_log($err->getMessage());
    $error = 'Unable to load choices. Check PHP server log & refresh.';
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
  <title>Found Item</title>

  <!-- css style page link -->
  <link rel="stylesheet" type="text/css" href="css/styles.css">

  <!-- Found page layout only -->
  <link rel="stylesheet" href="css/found.css">

  <!-- tab favicon adapted from MSSU's webpage: https://www.mssu.edu/ -->
  <link href="images/favicon.ico" rel="icon" type="image/x-icon">
  <!-- load handler after HTML is parsed -->
  <script src="js/found.js" defer></script>
</head>

<body>
  <!-- MSSU's "matching" logo strip -->
  <!-- To help make this page mimic an MSSU webpage, the following MSSU
   logo and link were adapted from the Missouri Southern State University
   main website: https://www.mssu.edu/ -->
  <header>
    <div class="wrapper">
      <div class = "logo">
        <!-- NOTE: link to main home page. -->
        <a href="https://www.mssu.edu/">
          <img alt="Missouri Southern State University" src="images/header-logo.png" height="82" width="240">
        </a>
        <!-- end of MSSU's part of the web page header -->

        <!-- this is our content for the header -->
        <h2 class="whiteText" style="text-align: center;">FOUND ITEM</h2>
        <p class="yellowText">This is a FAUX MSSU website!!</p>

      </div>
    </div>
  </header>

  <!-- main body -->
  <main class="foundBody foundLayout">
    <div class="foundFormColumn"> 
    
    <p><a class="homeLink" href="index.html">Lost &amp; Found Home</a></p>
    
    <h2>Report a Found Item</h2>
    
    <!-- js display for submission status -->
    <p id="foundStatus" role="status"><?php
      if ($error !== '') {
          echo '<span class="error-message">' . e($error) . '</span>';
      } elseif (isset($_GET['saved'])) {
          echo '<span class="success-message">Found report saved to database.</span>';
      }
    ?></p>
    
      <!-- item found input form -->
      <form id="foundForm" method="post" action="found.php">

        <!-- reusable database categories -->
        <label for="categoryFound">Category:</label>
        <select id="categoryFound" name="categoryFound" required>
          <option value="">Select a category</option>
          <?php foreach ($categories as $row): ?>
            <option value="<?php echo (int)$row['category_id']; ?>"
              <?php if (entry('categoryFound') === (string)$row['category_id']) echo 'selected'; ?>>
              <?php echo e($row['category_name']); ?>
            </option>
          <?php endforeach; ?>
          <option value="__other__" <?php if (entry('categoryFound') === '__other__') echo 'selected'; ?>>Other — add a category</option>
        </select>

        <!-- new category shown for Other -->
        <div id="otherCategoryBox" hidden>
          <label for="otherCategory">Other Category:</label>
          <input type="text" id="otherCategory" name="otherCategory"
           maxlength="100" disabled value="<?php echo e(entry('otherCategory')); ?>">
        </div>
        <br>

      <br>

        <!-- description of the item that was found -->
        <!-- 'for' ties label to the control's id,
             name identifies the control's return data -->
        <label for="itemDescription">Item Description:</label>
        <input type="text"
         id="itemDescription"
         name="itemDescription"
         maxlength="255"
         required value="<?php echo e(entry('itemDescription')); ?>"> <!--  text input element -->

      <br><br>

      <!-- date found -->
      <label for="dateFound">Date Found:</label>
      <input type="date"
       id="dateFound"
       name="dateFound"
       required value="<?php echo e(entry('dateFound')); ?>">

      <br><br>

      <!-- optional time -->
      <label for="timeFound">Time Found (optional):</label>
      <input type="time"
       id="timeFound"
       name="timeFound" value="<?php echo e(entry('timeFound')); ?>">

      <br><br>

      <!-- database location choices -->
      <label for="locationFound">Location Found:</label>
      <select id="locationFound" name="locationFound" required>
          <option value="">Select a location</option>
          <?php foreach ($locations as $row): ?>
            <option value="<?php echo (int)$row['location_id']; ?>"
              <?php if (entry('locationFound') === (string)$row['location_id']) echo 'selected'; ?>>
              <?php echo e($row['location_name']); ?>
            </option>
          <?php endforeach; ?>
          <option value="__other__" <?php if (entry('locationFound') === '__other__') echo 'selected'; ?>>Other — add a location</option>
        </select>

      <!-- new reusable location -->
      <div id="otherLocationBox" hidden>
        <label for="otherLocation">Other Location:</label>
        <input type="text" id="otherLocation" name="otherLocation"
         maxlength="100" autocomplete="off" disabled value="<?php echo e(entry('otherLocation')); ?>">
      </div>

      <br><br>

      <!-- room or specific area within selected location -->
      <label for="locationDetails">Room / Specific Area (optional):</label>
      <input type="text" id="locationDetails" name="locationDetails" maxlength="255" value="<?php echo e(entry('locationDetails')); ?>">

      <br><br>

      <!-- circumstances of finding the item -->
      <label for="notes">Notes:</label>
      <textarea id="notes" name="notes"><?php echo e(entry('notes')); ?></textarea> <!--  text area input element -->

      <br>

      <!-- current location of the item -->
      <p>Where is the item?</p>

      <!--  radio buttons element -->
      <input type="radio"
        id="policeItem"
        name="itemLocation"
        value="police" <?php if (entry('itemLocation') === 'police') echo 'checked'; ?>
        required>
      <label for="policeItem">Turned in to Campus Police</label>

      <br>

      <input type="radio"
        id="haveItem"
        name="itemLocation"
        value="finder" <?php if (entry('itemLocation') === 'finder') echo 'checked'; ?>>
      <label for="haveItem">I still have it</label>

      <div id="contactInfo">

      <br>

      <!-- first name -->
      <label for="contactFirstName">First Name:</label>
      <input type="text"
       id="contactFirstName"
       name="contactFirstName"
       maxlength="50"
       required value="<?php echo e(entry('contactFirstName')); ?>">

      <br><br>

      <!-- last name -->
      <label for="contactLastName">Last Name:</label>
      <input type="text"
       id="contactLastName"
       name="contactLastName"
       maxlength="50"
       required value="<?php echo e(entry('contactLastName')); ?>">

      <br><br>

      <!-- email required (or phone??) for loser to contact finder -->
      <!-- behind the scenes contact only -->
      <label for="contactEmail">Email:</label>
      <!--  email input element -->
      <input type="email"
       id="contactEmail"
       name="contactEmail"
       maxlength="254"
       required value="<?php echo e(entry('contactEmail')); ?>">

      <!-- do we need phone number? will we have a way to text finder? -->
      </div>

      <br>
     
      <!-- browser validation, then JavaScript review popup -->

      <button type="submit" <?php if (!$choicesReady) echo 'disabled'; ?>>Submit</button> <!--  button element -->

    </form>

        <br><br>

<!-- Match the lookup buttons and forms on the Lost page. -->
<button type="button" onclick="showForm('myReportsForm')">View My Reports</button>
<button type="button" onclick="showForm('searchForm')">Search Reports</button>

<!-- Look up reports using the email entered here. -->
<div id="myReportsForm" style="display:none; margin-top:15px;">
  <form action="search_results.php" method="GET">
    <input type="hidden" name="search_type" value="my_reports">
    <input type="hidden" name="from" value="found">

    <label for="myEmail">Email:</label>
    <input type="email" id="myEmail" name="email" required>
    <button type="submit">Show My Reports</button>
  </form>
</div>

<!-- Use the same search filters and dropdown choices as the Lost page. -->
<div id="searchForm" style="display:none; margin-top:15px;">
  <form action="search_results.php" method="GET">
    <input type="hidden" name="search_type" value="general">
    <input type="hidden" name="from" value="found">

    <label for="searchCategory">Category:</label>
    <select id="searchCategory" name="category_id">
      <option value="">Any</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= htmlspecialchars($cat['category_id']) ?>">
          <?= htmlspecialchars($cat['category_name']) ?>
        </option>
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
        <option value="<?= htmlspecialchars($loc['location_id']) ?>">
          <?= htmlspecialchars($loc['location_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <br><br>
    <button type="submit">Search</button>
  </form>
</div>

<script>
  // Hide both lookup forms, then show the one the user selected.
  function showForm(formId) {
    document.getElementById('myReportsForm').style.display = 'none';
    document.getElementById('searchForm').style.display = 'none';
    document.getElementById(formId).style.display = 'block';
  }
</script>
    </div>

    <!-- decorative illustration; no link or form controls -->
    <div class="foundIllustration" aria-hidden="true">
      <img src="images/found-student-reporting.png" alt="" width="1536" height="1024">
    </div>
  </main>


  <!-- review popup, populated by basic DOM code -->
  <dialog id="foundReview" class="foundReview">
    <h2>Verify Found Report</h2>
    <div id="reportPreview"></div>
    <button type="button" id="confirmReport">OK</button>
    <button type="button" id="cancelReport">Cancel</button>
    <button type="button" id="editReport">Edit</button>
  </dialog>

  <!-- bottom of page copyright and acknowledgement footer -->
  <footer>
    <p>&copy; 2026.<br>
      This page was developed for the Fall 2026 CIS 340 Website Administration II class
      by the Command Line Vets: Zach Solomon & Brian Brown. All rights reserved.</p>
  </footer>

</body>

</html>

