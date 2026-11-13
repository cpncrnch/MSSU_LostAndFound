<?php
/*
Command Line Vets
Zach Solomon
Brian Brown
CIS 0340 Website Administration II

saveFound.php
validates Found form & saves report
reuses or adds reporter, category & location
called by found.php after form submission
*/

// included by found.php after ordinary POST submission

// pass validation message back to found.php
// default 400 = invalid request
function rejectFound($message, $code = 400) {
    throw new RuntimeException($message, $code);
}

// validate & save one submitted report
function saveFoundReport() {
    // expected field names from found.php
    $fields = ['itemDescription', 'categoryFound', 'otherCategory',
               'locationFound', 'otherLocation', 'locationDetails', 'notes',
               'dateFound', 'timeFound', 'itemLocation',
               'contactFirstName', 'contactLastName', 'contactEmail'];

    // collect cleaned values under matching field names
    $data = [];
    foreach ($fields as $field) {

        // use empty string when field wasn't submitted
        $value = $_POST[$field] ?? '';

        // reject arrays & other unexpected value types
        // trim requires string input
        if (!is_string($value)) {
            rejectFound('Invalid form value.');
        }

        // remove whitespace from beginning & end
        $data[$field] = trim($value);

    } // end field collection

    // repeat validation in PHP because browser checks can be bypassed
    // strlen measures bytes, not Unicode character count
    if ($data['itemDescription'] === '' || strlen($data['itemDescription']) > 255) {
        rejectFound('Enter a description of 255 bytes or fewer.');
    }

    // allow only supported public custody choices
    // true requires matching value & type
    if (!in_array($data['itemLocation'], ['police', 'finder'], true)) {
        rejectFound('Select where the item is held.');
    }

    // check both dropdowns using matching Other field names
    // $choice = dropdown field, $other = corresponding text field
    foreach (['categoryFound' => 'otherCategory', 'locationFound' => 'otherLocation'] as $choice => $other) {

        // __other__ is dropdown marker, not database ID
        if ($data[$choice] === '__other__') {

            // Other requires name within current size limit
            if ($data[$other] === '' || strlen($data[$other]) > 100) {
                rejectFound('Enter a category/location name of 100 bytes or fewer.');
            }

        // existing choice must contain digits & represent positive ID
        } elseif (!ctype_digit($data[$choice]) || (int)$data[$choice] < 1) {
            rejectFound('Select a category and location.');
        }

    } // end dropdown validation

    // room/area stored separately from finding circumstances
    if (strlen($data['locationDetails']) > 255) {
        rejectFound('Enter room/area details of 255 bytes or fewer.');
    }

    // limit notes to TEXT field byte capacity
    if (strlen($data['notes']) > 65535) {
        rejectFound('Notes are too long.');
    }

    // public form requires contact even though user_id permits NULL
    // police may submit reports without known public reporter
    if ($data['contactFirstName'] === '' || $data['contactLastName'] === '' ||
        strlen($data['contactFirstName']) > 50 || strlen($data['contactLastName']) > 50) {
        rejectFound('Enter first and last names of 50 bytes or fewer.');
    }

    // check email length & format
    if (strlen($data['contactEmail']) > 254 ||
        !filter_var($data['contactEmail'], FILTER_VALIDATE_EMAIL)) {
        rejectFound('Enter a valid email address.');
    }

    // require YYYY-MM-DD date & optional HH:MM time
    // ^ = start, $ = end, D prevents trailing newline after end
    // format check only, actual date validity checked below
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $data['dateFound']) ||
        ($data['timeFound'] !== '' && !preg_match('/^[0-9]{2}:[0-9]{2}$/D', $data['timeFound']))) {
        rejectFound('Enter a valid date and optional time.');
    }

    // omitted time stored as midnight
    // database can't distinguish omitted time from actual midnight
    $time = $data['timeFound'] === '' ? '00:00' : $data['timeFound'];

    // combine date & time for DATETIME field
    $combined = $data['dateFound'] . ' ' . $time;

    // parse combined value using expected format
    // ! resets unspecified parts, including seconds
    $date = DateTime::createFromFormat('!Y-m-d H:i', $combined);

    // reject failed parse or adjusted values such as February 30
    // require year within MySQL DATETIME range
    if (!$date || $date->format('Y-m-d H:i') !== $combined ||
        (int)$date->format('Y') < 1000) {
        rejectFound('Enter a valid date and optional time.');
    }

    // format for MySQL, including seconds
    $incidentDate = $date->format('Y-m-d H:i:s');

    // track whether database work needs rollback after error
    $transactionStarted = false;

    try {

        // load shared MySQLi connection $conn
        require_once __DIR__ . '/dbConnect.php';

        // group related inserts into single transaction
        // commit saves all changes, rollback cancels partial changes
        mysqli_begin_transaction($conn);
        $transactionStarted = true;

        // look up reporter by email, not login/authentication
        // ? holds value supplied separately through bind_param
        $stmt = mysqli_prepare($conn,
            'SELECT user_id, first_name, last_name FROM users WHERE email = ?');

        // s = string parameter
        mysqli_stmt_bind_param($stmt, 's', $data['contactEmail']);
        mysqli_stmt_execute($stmt);

        // retrieve result & read matching contact
        // associative keys match selected column names
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        // release query results & prepared statement
        // closing statement doesn't commit transaction
        mysqli_free_result($result);
        mysqli_stmt_close($stmt);

        if ($user) {

            // email exists, require exact first & last name match
            // don't silently overwrite existing contact
            if ($user['first_name'] !== $data['contactFirstName'] ||
                $user['last_name'] !== $data['contactLastName']) {

                // cancel transaction & return conflict message
                mysqli_rollback($conn);
                mysqli_close($conn);
                rejectFound('That email has different contact names. Check your entry.', 409);
            }

            // reuse existing contact ID as integer
            $userId = (int)$user['user_id'];

        } else {

            // no matching email, add public reporter
            $stmt = mysqli_prepare($conn,
                'INSERT INTO users (first_name, last_name, email) VALUES (?, ?, ?)');

            // three string values match three placeholders in order
            mysqli_stmt_bind_param($stmt, 'sss',
                $data['contactFirstName'], $data['contactLastName'], $data['contactEmail']);

            mysqli_stmt_execute($stmt);

            // get auto-generated ID for new contact
            $userId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

        } // end reporter lookup/add

        // Other category may already exist under entered name
        if ($data['categoryFound'] === '__other__') {

            // look up name before creating reusable category
            $stmt = mysqli_prepare($conn,
                'SELECT category_id FROM categories WHERE category_name = ?');

            mysqli_stmt_bind_param($stmt, 's', $data['otherCategory']);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $category = mysqli_fetch_assoc($result);

            mysqli_free_result($result);
            mysqli_stmt_close($stmt);

            if ($category) {

                // matching category exists, reuse ID
                $categoryId = (int)$category['category_id'];

            } else {

                // add new category for future dropdown choices
                $stmt = mysqli_prepare($conn,
                    'INSERT INTO categories (category_name) VALUES (?)');

                mysqli_stmt_bind_param($stmt, 's', $data['otherCategory']);
                mysqli_stmt_execute($stmt);

                // capture new category ID for report
                $categoryId = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
            }

        } else {

            // existing dropdown choice already supplies category ID
            $categoryId = (int)$data['categoryFound'];

            // confirm ID still exists before linking report
            $stmt = mysqli_prepare($conn,
                'SELECT category_id FROM categories WHERE category_id = ?');

            // i = integer parameter
            mysqli_stmt_bind_param($stmt, 'i', $categoryId);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $category = mysqli_fetch_assoc($result);

            mysqli_free_result($result);
            mysqli_stmt_close($stmt);

            if (!$category) {

                // undo any contact added during this attempt
                mysqli_rollback($conn);
                mysqli_close($conn);
                rejectFound('Category no longer available. Refresh the page.');
            }

        } // end category lookup/add

        // locations follow same lookup-or-add process
        if ($data['locationFound'] === '__other__') {

            // check entered name before adding location
            $stmt = mysqli_prepare($conn,
                'SELECT location_id FROM locations WHERE location_name = ?');

            mysqli_stmt_bind_param($stmt, 's', $data['otherLocation']);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $location = mysqli_fetch_assoc($result);

            mysqli_free_result($result);
            mysqli_stmt_close($stmt);

            if ($location) {

                // reuse matching location ID
                $locationId = (int)$location['location_id'];

            } else {

                // add location for future dropdown choices
                $stmt = mysqli_prepare($conn,
                    'INSERT INTO locations (location_name) VALUES (?)');

                mysqli_stmt_bind_param($stmt, 's', $data['otherLocation']);
                mysqli_stmt_execute($stmt);

                // capture new location ID for report
                $locationId = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);
            }

        } else {

            // convert selected location ID to integer
            $locationId = (int)$data['locationFound'];

            // confirm selected location still exists
            $stmt = mysqli_prepare($conn,
                'SELECT location_id FROM locations WHERE location_id = ?');

            mysqli_stmt_bind_param($stmt, 'i', $locationId);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $location = mysqli_fetch_assoc($result);

            mysqli_free_result($result);
            mysqli_stmt_close($stmt);

            if (!$location) {

                // undo contact/category changes from this attempt
                mysqli_rollback($conn);
                mysqli_close($conn);
                rejectFound('Location no longer available. Refresh the page.');
            }

        } // end location lookup/add

        // empty optional fields stored as SQL NULL
        $locationText = $data['locationDetails'] === '' ? null : $data['locationDetails'];
        $notes = $data['notes'] === '' ? null : $data['notes'];

        // save report using related category, location & user IDs
        // PHP sets found/public/open instead of trusting submitted values
        // private identifying & verification fields left for police
        $stmt = mysqli_prepare($conn,
            "INSERT INTO reports
                (report_type, category_id, description, incident_date,
                 location_id, location_text, user_id, submitted_by,
                 property_holder, status, notes)
             VALUES ('found', ?, ?, ?, ?, ?, ?, 'public', ?, 'open', ?)");

        // types match eight placeholders in order
        // i category, s description, s date, i location
        // s room/area, i user, s holder, s notes
        // DATETIME value supplied as formatted string
        mysqli_stmt_bind_param($stmt, 'issisiss',
            $categoryId, $data['itemDescription'], $incidentDate,
            $locationId, $locationText, $userId, $data['itemLocation'], $notes);

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // save report & related inserts together
        mysqli_commit($conn);

        // completed transaction no longer needs rollback
        $transactionStarted = false;

        // close connection after successful commit
        mysqli_close($conn);
        return;

    } catch (mysqli_sql_exception $err) {

        // database failure after transaction began
        if ($transactionStarted) {

            // undo partial contact/category/location/report inserts
            mysqli_rollback($conn);
        }

        // detailed error goes to PHP server log
        error_log($err->getMessage());

        // page receives general message, not database details
        rejectFound('Unable to save the report. Check the server log.', 500);

    } // end report save
} // end saveFoundReport
