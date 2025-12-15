-- Unified Migration Script for Academia de San Martin
-- This combines schema.sql + all migration files into one complete setup

-- Create database
CREATE DATABASE IF NOT EXISTS academia_san_martin;
USE academia_san_martin;

-- Drop existing tables to ensure clean setup
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS advisory_suggestions, attendance, audit_logs, class_enrollments, grades, notifications, password_reset_log, quarter_packages, schedules, school_profile, sections, student_feedback, student_feedback_responses, subjects, teacher_loads, teacher_notifications, teacher_profiles, users, user_preferences;
SET FOREIGN_KEY_CHECKS = 1;

-- Users table (from schema.sql + enhancements)
CREATE TABLE users (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    membership_code VARCHAR(255) UNIQUE,
    role ENUM('ADMIN', 'TEACHER', 'STUDENT') NOT NULL,
    status ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    middle_name VARCHAR(255),
    gender ENUM('MALE', 'FEMALE'),
    birth_date DATE,
    contact_number VARCHAR(255),
    address TEXT,
    parent_name VARCHAR(255),
    parent_contact VARCHAR(255),
    last_login TIMESTAMP NULL,
    login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    password_changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sections table
CREATE TABLE sections (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    name VARCHAR(255) UNIQUE NOT NULL,
    grade_level VARCHAR(255) NOT NULL,
    adviser_id VARCHAR(36),
    capacity INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (adviser_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Subjects table
CREATE TABLE subjects (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    subject_code VARCHAR(255) UNIQUE NOT NULL,
    name VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Class enrollments table
CREATE TABLE class_enrollments (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    student_id VARCHAR(36) NOT NULL,
    section_id VARCHAR(36) NOT NULL,
    school_year VARCHAR(255),
    quarter ENUM('Q1', 'Q2', 'Q3', 'Q4'),
    is_active BOOLEAN DEFAULT TRUE,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (student_id, section_id)
);

-- Teacher loads table
CREATE TABLE teacher_loads (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    teacher_id VARCHAR(36) NOT NULL,
    subject_id VARCHAR(36) NOT NULL,
    section_id VARCHAR(36) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    UNIQUE KEY unique_assignment (teacher_id, subject_id, section_id)
);

-- Quarter packages table (for workflow)
CREATE TABLE quarter_packages (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    teacher_id VARCHAR(36) NOT NULL,
    subject_id VARCHAR(36) NOT NULL,
    section_id VARCHAR(36) NOT NULL,
    quarter ENUM('Q1', 'Q2', 'Q3', 'Q4') NOT NULL,
    status ENUM('Draft', 'Submitted', 'Adviser Approved', 'Returned', 'Approved', 'Released') DEFAULT 'Draft',
    submitted_at TIMESTAMP NULL,
    approved_at TIMESTAMP NULL,
    released_at TIMESTAMP NULL,
    adviser_remarks TEXT,
    admin_remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE
);

-- Attendance table (with remarks)
CREATE TABLE attendance (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    student_id VARCHAR(36) NOT NULL,
    section_id VARCHAR(36) NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('PRESENT', 'ABSENT', 'LATE', 'EXCUSED') NOT NULL,
    quarter ENUM('Q1', 'Q2', 'Q3', 'Q4') NOT NULL,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (student_id, section_id, attendance_date)
);

-- Grades table (with quarter_package_id)
CREATE TABLE grades (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    student_id VARCHAR(36) NOT NULL,
    subject_id VARCHAR(36) NOT NULL,
    teacher_id VARCHAR(36) NOT NULL,
    section_id VARCHAR(36) NOT NULL,
    quarter_package_id VARCHAR(36),
    grade_type ENUM('QUIZ', 'ASSIGNMENT', 'PROJECT', 'EXAM', 'FINAL') NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    total_score DECIMAL(5,2),
    grade DECIMAL(5,2) NOT NULL,
    quarter ENUM('Q1', 'Q2', 'Q3', 'Q4') NOT NULL,
    remarks TEXT,
    graded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (quarter_package_id) REFERENCES quarter_packages(id) ON DELETE SET NULL
);

-- Student feedback table
CREATE TABLE student_feedback (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    student_id VARCHAR(36) NOT NULL,
    concern_type ENUM('attendance', 'grade', 'behavior', 'general') NOT NULL,
    subject_id VARCHAR(36),
    description TEXT NOT NULL,
    attachment_path VARCHAR(255),
    status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
    adviser_response TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);

-- Student feedback responses table
CREATE TABLE student_feedback_responses (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    student_id VARCHAR(36) NOT NULL,
    grade_id VARCHAR(36) NOT NULL,
    response TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Teacher notifications table
CREATE TABLE teacher_notifications (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    teacher_id VARCHAR(36) NOT NULL,
    student_id VARCHAR(36) NOT NULL,
    subject_id VARCHAR(36),
    feedback_id VARCHAR(36),
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    is_addressed BOOLEAN DEFAULT FALSE,
    teacher_response TEXT,
    addressed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Advisory suggestions table
CREATE TABLE advisory_suggestions (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    student_id VARCHAR(36) NOT NULL,
    adviser_id VARCHAR(36) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('active', 'completed', 'dismissed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (adviser_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Teacher profiles table
CREATE TABLE teacher_profiles (
    user_id VARCHAR(36) PRIMARY KEY,
    phone VARCHAR(20),
    address TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- User preferences table
CREATE TABLE user_preferences (
    user_id VARCHAR(36) PRIMARY KEY,
    email_notifications BOOLEAN DEFAULT TRUE,
    sms_reminders BOOLEAN DEFAULT FALSE,
    weekly_reports BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Notifications table
CREATE TABLE notifications (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    user_id VARCHAR(36) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Audit logs table
CREATE TABLE audit_logs (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    admin_id VARCHAR(36) NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50),
    target_id VARCHAR(36),
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Password reset log table
CREATE TABLE password_reset_log (
    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
    user_id VARCHAR(36) NOT NULL,
    reset_by VARCHAR(36) NOT NULL,
    reset_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reset_by) REFERENCES users(id) ON DELETE CASCADE
);

-- School profile table
CREATE TABLE school_profile (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL DEFAULT 'Academia de San Martin',
    address VARCHAR(255) DEFAULT 'Daanbantayan, Cebu',
    contact_info VARCHAR(255) DEFAULT 'info@adsm.com',
    email VARCHAR(255),
    office_hours VARCHAR(255),
    logo_url VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Performance indexes
CREATE INDEX idx_attendance_student_date ON attendance(student_id, attendance_date);
CREATE INDEX idx_grades_student_subject ON grades(student_id, subject_id);
CREATE INDEX idx_student_feedback_student ON student_feedback(student_id, status);
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);

-- Insert default data (passwords: admin123, teacher123, student123)
INSERT INTO users (id, email, password, membership_code, role, first_name, last_name, status) VALUES
('f7509fed-37ac-498c-a9c1-81844fe2b7ce', 'admin@admin.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'ASM-0000', 'ADMIN', 'Daphne', 'Mondejar', 'ACTIVE'),
('6a7f8a5c-f371-4d23-86d4-5a7d10289331', 'teacher@adsm.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'ASM-0007', 'TEACHER', 'Dember', 'Pepito', 'ACTIVE'),
('299177a3-e675-44d2-8bfd-6ca55dea0b17', 'student@adsm.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm', 'ASM-0009', 'STUDENT', 'John', 'Dela Rama', 'ACTIVE');

INSERT INTO subjects (id, subject_code, name) VALUES
('8c20c8ba-416f-4957-96d0-1bffd0a2fbcb', 'MATH07', 'Mathematics'),
('4f56b011-a900-4151-b745-319c457f9b48', 'FIL07', 'Filipino'),
('2064e5ee-fed6-4aaf-b27d-e035d02046cc', 'SCI09', 'Science'),
('42af04d9-ec20-45e8-9864-f979201584e6', 'ENG08', 'English');

INSERT INTO sections (id, name, grade_level, adviser_id) VALUES
('c096edd9-cf0f-41dc-b09c-09de1b7566e4', 'Aries', '7', '6a7f8a5c-f371-4d23-86d4-5a7d10289331'),
('ee6e8be9-2e5c-42dd-920c-b9fefec68c53', 'Virgo', '9', NULL),
('780d704d-5b7c-4ffa-9a03-17f235f15b3d', 'Pisces', '8', NULL);

INSERT INTO school_profile (name, address, contact_info) VALUES
('Academia de San Martin', 'Daanbantayan, Cebu', 'info@adsm.com');