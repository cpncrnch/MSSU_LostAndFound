-- database_test.sql
-- MSSU Lost & Found read-only review and website test queries

USE mssu_lost_found;

-- ================================================================
-- STEP 1: Confirm the selected database and its tables
-- ================================================================
SELECT DATABASE() AS current_database;
SHOW TABLES;

-- ================================================================
-- STEP 2: View every row and column in each table
-- SELECT * is used for the fictional test tables except admins, whose
-- password_hash column is deliberately omitted.
-- ================================================================
SELECT * FROM locations ORDER BY location_id;
SELECT * FROM categories ORDER BY category_id;
SELECT user_id, first_name, last_name, email, school_id, phone, created_at
FROM users ORDER BY user_id;
SELECT admin_id, first_name, last_name, email, title, active, created_at
FROM admins ORDER BY admin_id;
SELECT * FROM reports ORDER BY report_id;
SELECT * FROM report_actions ORDER BY action_id;

-- ================================================================
-- STEP 3: Before a website test, record the current highest report ID
-- Run this before submitting a test report. Run it again after Cancel to
-- confirm that a canceled form did not create a new database record.
-- ================================================================
SELECT MAX(report_id) AS highest_report_id
FROM reports;

-- ================================================================
-- STEP 4: After submitting a Lost report on the website, run this query
-- The newest Lost report should appear once. Check the report ID, user,
-- category, location, date, status, and submitted_by against the form.
-- ================================================================
SELECT r.report_id,
       r.report_type,
       r.description,
       c.category_name,
       r.incident_date,
       l.location_name,
       r.location_text,
       r.notes,
       r.property_holder,
       r.status,
       r.submitted_by,
       u.user_id,
       u.first_name,
       u.last_name,
       u.email,
       r.created_at
FROM reports AS r
LEFT JOIN locations AS l ON r.location_id = l.location_id
LEFT JOIN categories AS c ON r.category_id = c.category_id
LEFT JOIN users AS u ON r.user_id = u.user_id
WHERE r.report_type = 'lost'
ORDER BY r.report_id DESC
LIMIT 1;

-- ================================================================
-- STEP 5: After submitting a Found report on the website and confirming it,
-- run this query. Verify the newest Found report appears once and its saved
-- values match the values shown in the review dialog.
-- ================================================================
SELECT r.report_id,
       r.report_type,
       r.description,
       c.category_name,
       r.incident_date,
       l.location_name,
       r.location_text,
       r.notes,
       r.property_holder,
       r.status,
       r.submitted_by,
       u.user_id,
       u.first_name,
       u.last_name,
       u.email,
       r.created_at
FROM reports AS r
LEFT JOIN locations AS l ON r.location_id = l.location_id
LEFT JOIN categories AS c ON r.category_id = c.category_id
LEFT JOIN users AS u ON r.user_id = u.user_id
WHERE r.report_type = 'found'
ORDER BY r.report_id DESC
LIMIT 1;

-- ================================================================
-- STEP 6: View the newest report of either type
-- This is useful after any public or Police report is added.
-- ================================================================
SELECT r.report_id,
       r.report_type,
       r.description,
       c.category_name,
       r.incident_date,
       l.location_name,
       r.location_text,
       r.notes,
       r.property_holder,
       r.status,
       r.submitted_by,
       u.user_id,
       u.first_name,
       u.last_name,
       u.email,
       r.created_at
FROM reports AS r
LEFT JOIN locations AS l ON r.location_id = l.location_id
LEFT JOIN categories AS c ON r.category_id = c.category_id
LEFT JOIN users AS u ON r.user_id = u.user_id
ORDER BY r.report_id DESC
LIMIT 1;

-- ================================================================
-- STEP 7: Check category and location choices after using Other
-- If the entered value was new, it should appear in the relevant table.
-- If the value already existed, the site should reuse that existing row.
-- ================================================================
SELECT * FROM categories ORDER BY category_name;
SELECT * FROM locations ORDER BY location_name;

-- ================================================================
-- STEP 8: Check reporter reuse by email (optional)
-- After two or more public submissions using the same email, this shows
-- whether those reports point to one user record.
-- ================================================================
SELECT u.user_id,
       u.first_name,
       u.last_name,
       u.email,
       COUNT(r.report_id) AS linked_report_count,
       GROUP_CONCAT(CONCAT(r.report_type, ' #', r.report_id)
                    ORDER BY r.report_id SEPARATOR ', ') AS linked_reports
FROM users AS u
JOIN reports AS r ON r.user_id = u.user_id
GROUP BY u.user_id, u.first_name, u.last_name, u.email
HAVING COUNT(r.report_id) > 1
ORDER BY u.user_id;

-- ================================================================
-- STEP 9: After an administrator creates or edits a report, inspect the
-- action history. A report edit should include its changed fields in notes.
-- ================================================================
SELECT ra.action_id,
       ra.action_datetime,
       ra.function_name,
       a.admin_id,
       a.first_name AS admin_first_name,
       a.last_name AS admin_last_name,
       r.report_id,
       r.report_type,
       r.description,
       ra.claimer_name,
       ra.claimer_email,
       ra.action_notes
FROM report_actions AS ra
JOIN admins AS a ON ra.admin_id = a.admin_id
JOIN reports AS r ON ra.report_id = r.report_id
ORDER BY ra.action_id DESC;

-- ================================================================
-- Website to database checks we used to verify correct operation
--
-- A. Lost submission: run Step 3 before testing, fill out the Lost form, and
--    inspect its review dialog. Before confirming, run Step 4; the new report
--    should not appear yet. Confirm the report, run Step 4 again, and check
--    that one new Lost row appears with the expected values. For Cancel, compare
--    the highest report_id from Step 3 before and after; it should not increase.
-- B. Found submission: follow the same sequence with the Found form and Step 5.
--    It should save once after OK and not save after Cancel.
-- C. Other category/location: submit a new value, then run Step 7 and confirm
--    it is available in the appropriate table for later forms.
-- D. Repeat reporter: submit another public report with the same email, then
--    run Step 8 and check that the reports share one user_id.
-- E. Admin edit: make an edit, then run Step 9 and review the recorded action.

