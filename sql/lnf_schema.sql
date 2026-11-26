-- lnf_schema.sql
-- MSSU Lost & Found database and table setup for MySQL.

-- SUBMISSION SETUP SCRIPT: resets only the database named below, then
-- creates the project's tables. This permanently deletes all existing data
-- in mssu_lost_found. Run only when you intend to initialize the submission
-- database - do NOT run this against a database you need to keep unless you
-- comment out the DROP DTABASE line.

DROP DATABASE IF EXISTS mssu_lost_found;

CREATE DATABASE mssu_lost_found
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mssu_lost_found;

-- Reusable campus places
CREATE TABLE IF NOT EXISTS locations (
  location_id INT AUTO_INCREMENT PRIMARY KEY,
  location_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Reusable item categories
CREATE TABLE IF NOT EXISTS categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Public reporter contacts - not login accounts
CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  school_id VARCHAR(20),
  phone VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- University Police administrators
CREATE TABLE IF NOT EXISTS admins (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(254) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  title VARCHAR(50),
  active TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Shared public/police reports
-- Found form creates/reuses category and location before saving their IDs
-- user_id may be NULL for police reports without a known public reporter
-- category_id and location_id are required for every report
-- identifying_details: private facts used to test ownership
-- verification_info: how ownership was verified
-- location_text: room/specific area; notes: finding circumstances
CREATE TABLE IF NOT EXISTS reports (
  report_id INT AUTO_INCREMENT PRIMARY KEY,
  report_type ENUM('lost','found') NOT NULL,
  category_id INT NOT NULL,
  description TEXT NOT NULL,
  identifying_details TEXT,
  incident_date DATETIME,
  location_id INT NOT NULL,
  location_text VARCHAR(255),
  user_id INT,
  submitted_by ENUM('public','police') NOT NULL DEFAULT 'public',
  property_holder ENUM('police','finder','unknown') DEFAULT 'unknown',
  status ENUM('open','awaiting_verification','claimed','returned','expired','disposed')
         NOT NULL DEFAULT 'open',
  verification_info TEXT,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (location_id) REFERENCES locations(location_id),
  FOREIGN KEY (category_id) REFERENCES categories(category_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Who performed each administrator action, and when
CREATE TABLE IF NOT EXISTS report_actions (
  action_id INT AUTO_INCREMENT PRIMARY KEY,
  report_id INT NOT NULL,
  admin_id INT NOT NULL,
  function_name VARCHAR(50) NOT NULL,
  claimer_name VARCHAR(100),
  claimer_email VARCHAR(254),
  action_notes TEXT,
  action_datetime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(report_id),
  FOREIGN KEY (admin_id) REFERENCES admins(admin_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;




