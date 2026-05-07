-- ============================================================
-- College Complaint Hub - Database Schema
-- Run this file in phpMyAdmin or MySQL CLI
-- mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS college_complaint_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE college_complaint_hub;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(100) NOT NULL PRIMARY KEY,          -- e.g., student1, hod.cse
    name VARCHAR(200) NOT NULL,
    role ENUM('student','admin','warden','superadmin') NOT NULL DEFAULT 'student',
    email VARCHAR(200) NOT NULL UNIQUE,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,           -- bcrypt hashed
    -- Student-specific
    branch VARCHAR(100),
    year VARCHAR(50),
    dept VARCHAR(100),
    -- Admin/Warden-specific
    department VARCHAR(200),
    -- OTP
    otp_code VARCHAR(10),
    otp_expires_at DATETIME,
    is_verified TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- COMPLAINTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS complaints (
    id VARCHAR(20) NOT NULL PRIMARY KEY,           -- e.g., CMP-001
    student_id VARCHAR(100) NOT NULL,
    student_name VARCHAR(200) NOT NULL,
    category ENUM('Academics','Hostel','Infrastructure','Ragging','Cleanliness','IT Infrastructure') NOT NULL,
    title VARCHAR(500) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('Pending','In-Progress','Resolved','Rejected') NOT NULL DEFAULT 'Pending',
    file_url VARCHAR(500),
    assigned_dept VARCHAR(200),
    remarks TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SESSIONS TABLE (server-side session tracking)
-- ============================================================
CREATE TABLE IF NOT EXISTS sessions (
    token VARCHAR(128) NOT NULL PRIMARY KEY,
    user_id VARCHAR(100) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SEED DEFAULT DEMO USERS (passwords are bcrypt of shown values)
-- student1   → demo123
-- student2   → demo123
-- hod.cse    → admin123
-- warden.hostel → admin123
-- warden.mens   → demo123
-- warden.womens → demo123
-- dean.super → super123
-- ============================================================
INSERT IGNORE INTO users (id, name, role, email, phone, password_hash, branch, year, dept, department, is_verified) VALUES
('student1',      'Manvi Keshari',    'student',    'manvi@college.edu',         '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CSE', '2nd Year', 'CSE',  NULL,           1),
('student2',      'Khushi Verma',     'student',    'khushi@college.edu',        '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CSE', '2nd Year', 'CSE',  NULL,           1),
('hod.cse',       'Dr. Rajesh Sharma','admin',      'hod.cse@college.edu',       '9876543212', '$2y$10$TKh8H1.PmunNbxmzTKBQc.xWm3kJGJTVHe0bqGH9Zj7i4yzxmU7K', NULL,  NULL,       NULL,   'Academics',    1),
('warden.hostel', 'Prof. Anjali Mehta','admin',     'warden@college.edu',        '9876543213', '$2y$10$TKh8H1.PmunNbxmzTKBQc.xWm3kJGJTVHe0bqGH9Zj7i4yzxmU7K', NULL,  NULL,       NULL,   'Hostel',       1),
('warden.mens',   'Mr. Vikram Singh', 'warden',     'warden.mens@college.edu',   '9876543215', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL,  NULL,       NULL,   'Men''s Hostel',1),
('warden.womens', 'Ms. Priya Sharma', 'warden',     'warden.womens@college.edu', '9876543216', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL,  NULL,       NULL,   'Women''s Hostel',1),
('dean.super',    'Dean Suresh Kumar','superadmin', 'dean@college.edu',          '9876543214', '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p4H6IfrrXqEzLiLt93XVbm', NULL,  NULL,       NULL,   'Dean Office',  1);

-- ============================================================
-- SEED DEMO COMPLAINTS
-- ============================================================
INSERT IGNORE INTO complaints (id, student_id, student_name, category, title, description, status, assigned_dept, remarks, created_at, updated_at) VALUES
('CMP-001', 'student1', 'Manvi Keshari', 'Academics',       'Exam schedule delay',            'No proper timetable released for upcoming exams. Students are facing difficulties in preparation.', 'Pending',     'Academics',       '',                                           DATE_SUB(NOW(), INTERVAL 5 DAY),  DATE_SUB(NOW(), INTERVAL 5 DAY)),
('CMP-002', 'student2', 'Khushi Verma',  'Hostel',          'Water supply issue',             'No hot water in hostel block B since 3 days. Multiple students facing same issue.',                'In-Progress', 'Men''s Hostel',   'Plumber assigned - work in progress',         DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
('CMP-003', 'student1', 'Manvi Keshari', 'Infrastructure',  'Broken projector in Room 201',   'Projector in Room 201 not working for last 2 weeks. Unable to present properly.',                  'Resolved',    'IT Infrastructure','Projector bulb replaced and tested',          DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY)),
('CMP-004', 'student2', 'Khushi Verma',  'Cleanliness',     'Canteen hygiene issue',          'Canteen area not clean, food quality deteriorating.',                                              'Pending',     'Maintenance',     '',                                           DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
('CMP-005', 'student1', 'Manvi Keshari', 'Ragging',         'Complaint about senior behavior','Seniors forcing juniors to stay late in common room.',                                             'In-Progress', 'Discipline',      'Investigation committee formed',              DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
('CMP-006', 'student2', 'Khushi Verma',  'Academics',       'Library book shortage',          'Core subject books not available in library for CSE students.',                                    'Resolved',    'Academics',       'New books ordered and added to library',      DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY));

-- ============================================================
-- Auto-delete event (runs daily, removes resolved > 30 days)
-- ============================================================
SET GLOBAL event_scheduler = ON;

DROP EVENT IF EXISTS auto_delete_old_resolved;
CREATE EVENT auto_delete_old_resolved
ON SCHEDULE EVERY 1 DAY
DO
  DELETE FROM complaints
  WHERE status = 'Resolved'
    AND updated_at < DATE_SUB(NOW(), INTERVAL 30 DAY);