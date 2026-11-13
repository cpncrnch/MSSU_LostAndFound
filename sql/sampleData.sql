-- Run after schema.sql; test records only
USE mssu_lost_found;

-- Starter choices; no invented campus building numbers
INSERT INTO locations (location_id, location_name) VALUES
(1, 'Spiva Library'), (2, 'Billingsly Student Center'),
(3, 'The Oval'), (4, 'Plaster Hall'), (5, 'Fred G. Hughes Stadium');

-- Starter categories; Other can add additional reusable names
INSERT INTO categories (category_id, category_name) VALUES
(1, 'Phone'), (2, 'Laptop'), (3, 'Wallet'), (4, 'Keys'),
(5, 'Clothing'), (6, 'Bag'), (7, 'Jewelry'), (8, 'Earbuds');

-- Fictional reporter contacts
INSERT INTO users (user_id, first_name, last_name, email) VALUES
(1, 'Alex', 'Morgan', 'alex@example.com'),
(2, 'Taylor', 'Reed', 'taylor@example.com'),
(3, 'Jordan', 'Lee', 'jordan@example.com'),
(4, 'Casey', 'Brooks', 'casey@example.com'),
(5, 'Sam', 'Parker', 'sam@example.com');

-- Not usable login credentials; Zach supplies real admin setup
INSERT INTO admins (admin_id, first_name, last_name, email, password_hash, title, active) VALUES
(1, 'Jamie', 'Wilson', 'jamie@example.com', 'TEST_ONLY_NO_LOGIN', 'Officer', 1),
(2, 'Robin', 'Davis', 'robin@example.com', 'TEST_ONLY_NO_LOGIN', 'Officer', 1);

-- Public descriptions separated from private identifiers and outcomes
INSERT INTO reports
(report_id, report_type, category_id, description, identifying_details,
 incident_date, location_id, location_text, user_id, submitted_by,
 property_holder, status, verification_info, notes)
VALUES
(1, 'found', 6, 'Black backpack', 'Green zipper pull inside front pocket',
 '2026-11-07 09:00:00', 1, 'Entrance', 1, 'public', 'police', 'open', NULL, 'Found beside a bench.'),
(2, 'lost', 4, 'Set of keys', 'Blue rabbit keychain',
 '2026-11-07 12:45:00', 2, 'Dining area', 2, 'public', 'unknown', 'open', NULL, 'Last seen during lunch.'),
(3, 'found', 8, 'Wireless earbuds', NULL,
 '2026-11-08 00:00:00', 3, NULL, 3, 'public', 'finder', 'open', NULL, 'Found beside the walkway.'),
(4, 'found', 1, 'Phone in blue case', 'Small star sticker beneath case',
 '2026-11-08 10:15:00', 4, 'Room 204', 4, 'public', 'police', 'returned',
 'Claimant unlocked phone.', 'Found under a desk.'),
(5, 'found', 5, 'Gray hoodie', 'Red patch inside collar',
 '2026-11-08 14:30:00', 5, 'Home bleachers', 5, 'public', 'police', 'claimed',
 'Claimant described hidden red patch.', 'Found after event.'),
(6, 'found', 3, 'Brown wallet', 'Blue lining and silver snap',
 '2026-11-08 15:00:00', 1, 'Service desk', NULL, 'police', 'police', 'open', NULL,
 'Turned in without reporter contact details.');

-- Actions record administrator activity; verification_info is report result
INSERT INTO report_actions
(report_id, admin_id, function_name, claimer_name, claimer_email, action_notes, action_datetime)
VALUES
(1, 1, 'Received', NULL, NULL, 'Backpack accepted into custody.', '2026-11-07 09:30:00'),
(4, 2, 'Received', NULL, NULL, 'Phone accepted into custody.', '2026-11-08 10:45:00'),
(4, 2, 'Returned', 'Avery Baker', 'avery@example.com', 'Ownership verified; phone handed back.', '2026-11-08 12:00:00'),
(5, 1, 'Verified claim', 'Riley Stone', 'riley@example.com', 'Verification recorded; pickup pending.', '2026-11-08 16:00:00'),
(6, 1, 'Created report', NULL, NULL, 'Police report created without public contact.', '2026-11-08 15:15:00');
