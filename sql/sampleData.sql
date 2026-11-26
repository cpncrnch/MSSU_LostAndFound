-- sample_data.sql
-- MSSU Lost & Found sample data for testing purposes

-- Fictional class-project records only!
-- Will insert explicit IDs and does not clear existing rows;
-- rerunning it will cause duplicate-key errors.
-- This script does not drop or clear tables.

-- Sample admin identities support the report_actions history. Their
-- password_hash values are placeholders, not usable login credentials.
-- The separate sample email for Dick Tracy avoids conflicting with the
-- optional PHP create-admin.php setup script in the project files.

USE mssu_lost_found;

-- 10 reusable campus locations
INSERT INTO locations (
  location_id, location_name
) VALUES
  (1, 'Spiva Library'),
  (2, 'Billingsly Student Center'),
  (3, 'The Oval'),
  (4, 'Plaster Hall'),
  (5, 'Fred G. Hughes Stadium'),
  (6, 'Nixon Hall'),
  (7, 'Lion Cub Academy'),
  (8, 'Phinney Hall'),
  (9, 'Robert Ellis Young Gymnasium'),
  (10, 'Beimdiek Recreation Center');

-- 12 usable item categories
INSERT INTO categories (
  category_id, category_name
) VALUES
  (1, 'Phone'),
  (2, 'Laptop'),
  (3, 'Wallet'),
  (4, 'Keys'),
  (5, 'Clothing'),
  (6, 'Bag'),
  (7, 'Jewelry'),
  (8, 'Earbuds'),
  (9, 'Watch'),
  (10, 'Purse'),
  (11, 'Switch'),
  (12, 'Electronics');

-- 11 reporter records linked to retained reports
INSERT INTO users (
  user_id, first_name, last_name, email, school_id,
  phone, created_at
) VALUES
  (1, 'Alex', 'Morgan', 'alex@example.com', NULL,
    NULL, '2026-11-10 10:01:53'),
  (2, 'Taylor', 'Reed', 'taylor@example.com', NULL,
    NULL, '2026-11-10 10:01:53'),
  (3, 'Jordan', 'Lee', 'jordan@example.com', NULL,
    NULL, '2026-11-10 10:01:53'),
  (4, 'Casey', 'Brooks', 'casey@example.com', NULL,
    NULL, '2026-11-10 10:01:53'),
  (5, 'Sam', 'Parker', 'sam@example.com', NULL,
    NULL, '2026-11-10 10:01:53'),
  (6, 'Gloria', 'Estefan', 'g.estefan@test.com', NULL,
    NULL, '2026-11-10 12:53:54'),
  (7, 'Susan', 'Smith', 'S.Smith@test.com', NULL,
    NULL, '2026-11-13 09:32:58'),
  (8, 'Tony', 'Stark', 'tony.stark@test.com', NULL,
    NULL, '2026-11-14 08:10:31'),
  (9, 'Nancy', 'Drew', 'N.Drew@test.com', NULL,
    NULL, '2026-11-15 16:37:10'),
  (10, 'Jinx', 'Powder', 'OopsIDidItAgain_Zaun@boom.com', NULL,
    NULL, '2026-11-20 15:14:42'),
  (13, 'Holli', 'Would', 'holli.would@coolworld.com', NULL,
    NULL, '2026-11-20 17:29:19');

-- 4 non login sample admin records, retained for action-history relationships
INSERT INTO admins (
  admin_id, first_name, last_name, email, password_hash,
  title, active, created_at
) VALUES
  (1, 'Jamie', 'Wilson', 'jamie@example.com', 'TEST_ONLY_NO_LOGIN',
    'Officer', 1, '2026-11-10 10:01:53'),
  (2, 'Robin', 'Davis', 'robin@example.com', 'TEST_ONLY_NO_LOGIN',
    'Officer', 1, '2026-11-10 10:01:53'),
  (3, 'Dick', 'Tracy', 'dick.tracy.sample@mssu.edu', 'TEST_ONLY_NO_LOGIN',
    'Detective', 1, '2026-11-13 09:59:51'),
  (4, 'Officer', 'Demo', 'officer.demo@mssu.edu', 'TEST_ONLY_NO_LOGIN',
    'Officer', 1, '2026-11-21 08:40:11');

-- 16 reports, omitting timing/edit tests and reports using test only categories
INSERT INTO reports (
  report_id, report_type, category_id, description, identifying_details,
  incident_date, location_id, location_text, user_id, submitted_by,
  property_holder, status, verification_info, notes, created_at
) VALUES
  (1, 'found', 6, 'Black backpack', 'Green zipper pull inside front pocket',
    '2026-11-07 09:00:00', 1, 'Entrance', 1, 'public',
    'police', 'open', NULL, 'Found beside a bench.', '2026-11-10 10:01:53'),
  (2, 'lost', 4, 'Set of keys', 'Blue rabbit keychain',
    '2026-11-07 12:45:00', 2, 'Dining area', 2, 'public',
    'unknown', 'open', NULL, 'Last seen during lunch.', '2026-11-10 10:01:53'),
  (3, 'found', 8, 'Wireless earbuds', NULL,
    '2026-11-08 00:00:00', 3, NULL, 3, 'public',
    'finder', 'open', NULL, 'Found beside the walkway.', '2026-11-10 10:01:53'),
  (4, 'found', 1, 'Phone in blue case', 'Small star sticker beneath case',
    '2026-11-08 10:15:00', 4, 'Room 204', 4, 'public',
    'police', 'returned', 'Claimant unlocked phone.', 'Found under a desk.', '2026-11-10 10:01:53'),
  (5, 'found', 5, 'Gray hoodie', 'Red patch inside collar',
    '2026-11-08 14:30:00', 5, 'Home bleachers', 5, 'public',
    'police', 'claimed', 'Claimant described hidden red patch.', 'Found after event.', '2026-11-10 10:01:53'),
  (6, 'found', 3, 'Brown wallet', 'Blue lining and silver snap',
    '2026-11-08 15:00:00', 1, 'Service desk', NULL, 'police',
    'police', 'open', NULL, 'Turned in without reporter contact details.', '2026-11-10 10:01:53'),
  (7, 'found', 9, 'Silver wrist watch', NULL,
    '2026-11-09 11:00:00', 4, 'Room 220', 6, 'public',
    'finder', 'open', NULL, 'Under desk in back row', '2026-11-10 12:53:54'),
  (8, 'found', 10, 'Black purse', NULL,
    '2026-11-11 09:30:00', 6, 'Bottom Floor Study Area', 7, 'public',
    'finder', 'open', NULL, NULL, '2026-11-13 09:32:58'),
  (9, 'lost', 8, 'Beats Solo Buds', 'Black, SS initial on bottom of case',
    '2026-11-08 00:00:00', 2, 'Study area outside of Bookstore', 7, 'public',
    'unknown', 'open', NULL, NULL, '2026-11-13 09:37:48'),
  (10, 'found', 11, 'Nintendo Switch', NULL,
    '2026-11-13 00:00:00', 7, NULL, NULL, 'police',
    'police', 'open', NULL, NULL, '2026-11-13 10:03:55'),
  (11, 'found', 1, 'iPhone', NULL,
    '2026-11-13 09:00:00', 3, NULL, 8, 'public',
    'finder', 'open', NULL, NULL, '2026-11-14 08:10:31'),
  (12, 'found', 3, 'Brown wallet', NULL,
    '2026-11-15 16:30:00', 2, 'Across from Bookstore', 9, 'public',
    'finder', 'open', NULL, NULL, '2026-11-15 16:37:10'),
  (13, 'lost', 4, 'Key ring with 5 keys', 'Car keys have BMW logo',
    '2026-11-20 00:00:00', 2, 'Study area outside of Bookstore', 10, 'public',
    'unknown', 'open', NULL, 'Additional Notes', '2026-11-20 15:14:42'),
  (16, 'found', 12, 'Guitar', NULL,
    '2026-11-20 00:00:00', 8, NULL, 13, 'public',
    'police', 'open', NULL, NULL, '2026-11-20 17:29:19'),
  (19, 'found', 12, 'Nintendo Switch', NULL,
    '2026-11-20 00:00:00', 3, NULL, NULL, 'police',
    'police', 'open', NULL, NULL, '2026-11-21 09:45:29'),
  (20, 'found', 3, 'Wallet', NULL,
    '2026-11-01 00:00:00', 6, NULL, NULL, 'police',
    'police', 'open', NULL, NULL, '2026-11-21 09:55:01');

-- 8 administrator action-history records linked to retained reports/admins
INSERT INTO report_actions (
  action_id, report_id, admin_id, function_name, claimer_name,
  claimer_email, action_notes, action_datetime
) VALUES
  (1, 1, 1, 'Received', NULL,
    NULL, 'Backpack accepted into custody.', '2026-11-07 09:30:00'),
  (2, 4, 2, 'Received', NULL,
    NULL, 'Phone accepted into custody.', '2026-11-08 10:45:00'),
  (3, 4, 2, 'Returned', 'Avery Baker',
    'avery@example.com', 'Ownership verified; phone handed back.', '2026-11-08 12:00:00'),
  (4, 5, 1, 'Verified claim', 'Riley Stone',
    'riley@example.com', 'Verification recorded; pickup pending.', '2026-11-08 16:00:00'),
  (5, 6, 1, 'Created report', NULL,
    NULL, 'Police report created without public contact.', '2026-11-08 15:15:00'),
  (6, 10, 3, 'create report', NULL,
    NULL, NULL, '2026-11-13 10:03:55'),
  (7, 19, 3, 'create report', NULL,
    NULL, NULL, '2026-11-21 09:45:29'),
  (8, 20, 3, 'create report', NULL,
    NULL, NULL, '2026-11-21 09:55:01');

