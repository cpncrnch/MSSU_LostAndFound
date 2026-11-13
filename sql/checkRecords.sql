USE mssu_lost_found;

-- Current dropdown choices
SELECT * FROM locations ORDER BY location_name;
SELECT * FROM categories ORDER BY category_name;

-- Latest report with linked category, place and contact
SELECT r.report_id, r.description, c.category_name,
       r.incident_date, l.location_name, r.location_text,
       r.notes, r.property_holder, r.status, r.submitted_by,
       u.user_id, u.first_name, u.last_name, u.email
FROM reports AS r
LEFT JOIN locations AS l ON r.location_id = l.location_id
LEFT JOIN categories AS c ON r.category_id = c.category_id
LEFT JOIN users AS u ON r.user_id = u.user_id
ORDER BY r.report_id DESC
LIMIT 1;

-- Private fields for developer inspection only
SELECT report_id, identifying_details, verification_info FROM reports;
SELECT * FROM report_actions ORDER BY action_id;
