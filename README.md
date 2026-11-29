# MSSU Lost & Found

## Project Overview

MSSU Lost & Found is a web-based application designed to improve access to Missouri Southern State University's existing Lost and Found services. MSSU's University Police Department currently serves as the centralized Lost and Found for the university, where lost and found property is reported, received, logged, and returned to its owners.

The application would provide students, faculty, and staff with an online method for reporting and searching for lost or found items on campus. For example, a student who finds a sweater in a campus dayroom could post a found-item report, allowing the owner to identify and recover the item without requiring both individuals to separately visit the University Police Department. Similarly, an instructor who finds a thumb drive could post the item on the site, giving the owner an opportunity to locate and recover it before the instructor has an opportunity to turn it in to University Police.

Items that are turned in to University Police could also be entered into the same system, allowing users to search remotely for potentially matching property rather than needing to visit or call the department simply to determine whether an item has been found.

In addition to making Lost and Found services more convenient for the MSSU community, the application could provide University Police with a searchable database for recording and managing lost and found property. This could reduce the time law-enforcement personnel spend responding to routine Lost and Found inquiries while maintaining University Police as the central point for items requiring official custody or owner verification.

The primary users of the application would be MSSU students, faculty, and staff, with additional administrative functionality available to authorized University Police personnel for managing items in their custody.

## Project Approach

This project is intended as an improvement to the current MSSU Lost and Found system rather than a new or replacement system. The application should be designed to work with the procedures currently used by University Police whenever possible.

## Team Members

- Brian Brown
- Zach Solomon

## Technologies

The project requirements currently specify:

### Planning and Design:

- Create a wireframe or prototype using Figma, Lucidchart, or any UI tool.
- Define the database structure.

### Frontend Design and User Interface:

- HTML
- CSS
- JavaScript

### Backend Development

- PHP

### Database Integration:

- MySQL or approved alternative

### Form Validation:

- JavaScript (client-side)
- PHP (server-side)

## Local setup

In MySQL Workbench, run `sql/lnf_schema.sql` to create the database and tables. This script drops and recreates `mssu_lost_found`, so use it only when initializing or resetting that project database. Then run `sql/sampleData.sql` once. `sql/database_test.sql` contains optional read-only review queries.

The local PHP configuration in `php/dbConfig.php` reads `DB_HOST`, `DB_NAME1`, `DB_USER`, and `MSSU_DB_PASSWORD` from the environment. Set `DB_NAME1` to `mssu_lost_found`; `php/dbConfig.php` uses MySQL port `3306`. Keep actual local values and administrator login credentials out of the README and GitHub.

Make sure the MySQL server is running and the required environment variables are set. Open PowerShell in the project folder containing `index.html` and run:

```powershell
php -S localhost:8000
```

Keep that window open while using the site. In a browser, open http://localhost:8000/index.html. Don’t open index.html directly from File Explorer; the PHP pages need to run through the PHP server.

## Current Status

- GitHub repository created
- Team members added as collaborators
- The Lost and Found application is implemented and connected to the MySQL database. The SQL setup, sample-data, and database-test scripts are in the sql folder.