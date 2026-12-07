-- BarangayConnect | Clean database schema for a fresh installation
-- No resident records, passwords, or destructive testing commands.
-- Create a local administrator separately using a PHP password_hash() hash.
-- Existing tables are not migrated by this script.

CREATE DATABASE IF NOT EXISTS agbanganew CHARACTER SET utf8mb4;
USE agbanganew;

CREATE TABLE IF NOT EXISTS residents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  first_name VARCHAR(50) NOT NULL,
  middle_name VARCHAR(50) DEFAULT NULL,
  last_name VARCHAR(50) NOT NULL,
  suffix VARCHAR(10) DEFAULT NULL,
  birthdate DATE NOT NULL,
  age INT NOT NULL,
  gender VARCHAR(20) NOT NULL,
  civil_status VARCHAR(30) NOT NULL,
  purok VARCHAR(30) NOT NULL,
  contact VARCHAR(11) NOT NULL,
  email VARCHAR(120) DEFAULT NULL,
  occupation VARCHAR(100) NOT NULL,
  religion VARCHAR(100) NOT NULL,
  nationality VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_residents_name (last_name, first_name),
  INDEX idx_residents_purok (purok)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('administrator', 'citizen') NOT NULL DEFAULT 'citizen',
    full_name VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resident_id INT UNSIGNED NULL,
  INDEX idx_users_resident_id (resident_id),
  CONSTRAINT fk_users_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blotter_records (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    record_type VARCHAR(30) NOT NULL DEFAULT 'Complaint',
    incident_location VARCHAR(120) DEFAULT NULL,
    complainant VARCHAR(150) NOT NULL,
    complainant_contact VARCHAR(20) DEFAULT NULL,
    complainant_purok VARCHAR(30) DEFAULT NULL,
    complainant_address VARCHAR(255) DEFAULT NULL,
    respondent VARCHAR(255) NOT NULL,
    respondent_contact VARCHAR(100) DEFAULT NULL,
    respondent_purok VARCHAR(100) DEFAULT NULL,
    respondent_address VARCHAR(255) DEFAULT NULL,
    incident_type VARCHAR(100) NOT NULL,
    incident_date DATE NOT NULL,
    incident_time TIME DEFAULT NULL,
    incident_place VARCHAR(255) DEFAULT NULL,
    incident_description TEXT NOT NULL,
    action_taken TEXT DEFAULT NULL,
    officer_assigned VARCHAR(120) DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Ongoing',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  manual_hearing_date DATETIME NULL,
    INDEX idx_blotter_status(status),
    INDEX idx_blotter_date(incident_date),
    INDEX idx_blotter_complainant(complainant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS clearance_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    resident_id INT UNSIGNED DEFAULT NULL,
    fullname VARCHAR(150) NOT NULL,
    purok VARCHAR(30) NOT NULL,
    contact VARCHAR(20) NOT NULL,
    clearance_type VARCHAR(100) NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    request_date DATE NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    remarks TEXT DEFAULT NULL,
    processed_by VARCHAR(100) DEFAULT NULL,
    release_date DATE DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clearance_status(status),
    INDEX idx_clearance_date(request_date),
    INDEX idx_clearance_resident(resident_id),
    CONSTRAINT fk_clearance_resident
        FOREIGN KEY (resident_id) REFERENCES residents(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS request_activity (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT UNSIGNED NULL,
  event_type VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL,
  request_type VARCHAR(30) NULL,
  request_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_activity_created (created_at),
  INDEX idx_activity_request (request_type, request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user_read (user_id, is_read, created_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS citizen_blotter_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resident_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  incident_type VARCHAR(100) NOT NULL,
  incident_date DATE NOT NULL,
  incident_time TIME NULL,
  incident_location VARCHAR(255) NOT NULL,
  persons_involved TEXT NULL,
  description TEXT NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'Submitted',
  remarks TEXT NULL,
  processed_by VARCHAR(120) NULL,
  processed_at DATETIME NULL,
  official_blotter_id INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  persons_involved_email VARCHAR(190) NULL,
  involved_residency VARCHAR(10) NULL,
  involved_identity_status VARCHAR(20) NULL,
  involved_resident_id INT UNSIGNED NULL,
  involved_name VARCHAR(255) NULL,
  involved_contact VARCHAR(30) NULL,
  involved_address VARCHAR(255) NULL,
  involved_email VARCHAR(120) NULL,
  involved_identity_notes TEXT NULL,
  notice_status VARCHAR(40) NOT NULL DEFAULT 'Pending Notice',
  notice_updated_at DATETIME NULL,
  submission_token CHAR(64) NULL,
  hearing_date DATETIME NULL,
  hearing_round INT UNSIGNED NOT NULL DEFAULT 0,
  hearing_status VARCHAR(40) NULL,
  hearing_notes TEXT NULL,
  complainant_attended TINYINT(1) NULL,
  people_attendance VARCHAR(20) NULL,
  email_delivery_status VARCHAR(40) NOT NULL DEFAULT 'Not sent',
  email_delivery_at DATETIME NULL,
  INDEX idx_cbr_user (user_id),
  INDEX idx_cbr_resident (resident_id),
  INDEX idx_cbr_status (status),
  CONSTRAINT fk_cbr_resident FOREIGN KEY (resident_id) REFERENCES residents(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_cbr_user FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_cbr_involved_resident (involved_resident_id),
  UNIQUE INDEX uq_cbr_submission_token (submission_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS citizen_blotter_people (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  resident_id INT UNSIGNED NULL,
  residency VARCHAR(10) NOT NULL,
  identity_status VARCHAR(20) NOT NULL,
  person_name VARCHAR(255) NULL,
  contact VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  email VARCHAR(120) NULL,
  identity_notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cbp_request (request_id),
  INDEX idx_cbp_resident (resident_id),
  CONSTRAINT fk_cbp_request FOREIGN KEY (request_id)
    REFERENCES citizen_blotter_requests(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_cbp_resident FOREIGN KEY (resident_id)
    REFERENCES residents(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blotter_hearing_history (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  hearing_round INT UNSIGNED NOT NULL,
  hearing_date DATETIME NOT NULL,
  hearing_status VARCHAR(40) NOT NULL DEFAULT 'Scheduled',
  complainant_attended TINYINT(1) NULL,
  people_attendance VARCHAR(20) NULL,
  notes TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_bhh_request_round (request_id, hearing_round),
  CONSTRAINT fk_bhh_request FOREIGN KEY (request_id)
    REFERENCES citizen_blotter_requests(id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blotter_email_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_id INT UNSIGNED NOT NULL,
 hearing_round INT UNSIGNED NOT NULL,
 recipient VARCHAR(190) NOT NULL,
 recipient_role VARCHAR(40) NOT NULL,
 result VARCHAR(30) NOT NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_email_round(request_id,hearing_round,recipient),
 FOREIGN KEY(request_id) REFERENCES citizen_blotter_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS blotter_revision_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_id INT UNSIGNED NOT NULL,
 snapshot LONGTEXT NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_revision_request(request_id),
 FOREIGN KEY(request_id) REFERENCES citizen_blotter_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS manual_blotter_case (
  record_id INT UNSIGNED NOT NULL PRIMARY KEY,
 state_json LONGTEXT NOT NULL,
 CONSTRAINT fk_manual_case_record FOREIGN KEY(record_id) REFERENCES blotter_records(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
