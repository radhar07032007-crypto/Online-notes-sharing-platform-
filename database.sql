CREATE DATABASE IF NOT EXISTS online_notes_sharing
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE online_notes_sharing;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_users_email (email),
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB;

CREATE TABLE subjects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    subject_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_subjects_name (subject_name)
) ENGINE=InnoDB;

CREATE TABLE courses (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    course_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_courses_name (course_name)
) ENGINE=InnoDB;

CREATE TABLE notes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    semester VARCHAR(20) NOT NULL,
    description TEXT NOT NULL,
    original_file_name VARCHAR(255) NOT NULL,
    stored_file_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(10) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    upload_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    rejection_reason VARCHAR(255) NULL,
    download_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notes_title (title),
    KEY idx_notes_status (status),
    KEY idx_notes_upload_date (upload_date),
    KEY idx_notes_subject (subject_id),
    KEY idx_notes_course (course_id),
    KEY idx_notes_user (user_id),
    CONSTRAINT fk_notes_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_notes_subject
        FOREIGN KEY (subject_id) REFERENCES subjects(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_notes_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE downloads (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    note_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NULL,
    downloaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_downloads_note (note_id),
    KEY idx_downloads_user (user_id),
    KEY idx_downloads_date (downloaded_at),
    CONSTRAINT fk_downloads_note
        FOREIGN KEY (note_id) REFERENCES notes(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_downloads_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    subject VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'resolved') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_contact_status (status),
    KEY idx_contact_created (created_at)
) ENGINE=InnoDB;

INSERT INTO subjects (subject_name) VALUES



('Mathematics '),
('Data Structures and Algorithms'),
('PHP and MySQL'),
('Digital Marketing'),
('Fundamental of DataScience'),
('C shrp .net programming',)
('Operating Systems'),
('Database Management Systems'),
('Computer Networks'),
('Software Engineering'),
('Web Technologies'),
('Artificial Intelligence'),
('Cloud Computing'),
('Digital computer organization'),
('Computer Graphics'),
('Design and Analysis of Algorithms'),

('Mathematical and statistical computing'),
('Environmental Studies');
('Java Programming'),
('Python Programming'),

('Object Oriented Programming with C++'),

('Cloud Computing');


INSERT INTO courses (course_name) VALUES
    ('BCA I'),
    ('BCA II'),
    ('BCA III');

INSERT INTO users (full_name, email, password_hash, role, status)
VALUES (
    'Platform Admin',
    'admin@notes.local',
    '$2y$12$pWAglv1NET4AIz6A.Y7znuYSrPOA7vH4rbEY7pok1gdd4t96dljme',
    'admin',
    'active'
);
