CREATE DATABASE IF NOT EXISTS `campusconnect` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `campusconnect`;

-- 1. Students Table (3NF: personal attributes stored once per student_id)
CREATE TABLE `students` (
  `student_id` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `department` VARCHAR(60) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `uq_students_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Admins Table
CREATE TABLE `admins` (
  `admin_id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Events Table
CREATE TABLE `events` (
  `event_id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) NOT NULL,
  `description` TEXT NOT NULL,
  `event_date` DATE NOT NULL,
  `event_time` TIME NOT NULL,
  `venue` VARCHAR(120) NOT NULL,
  `organizer` VARCHAR(100) NOT NULL,
  `total_capacity` INT(11) NOT NULL,
  `available_seats` INT(11) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`),
  KEY `idx_events_date` (`event_date`),
  KEY `idx_events_category` (`category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Registrations Table (Junction table resolving M:N relationship between students & events)
CREATE TABLE `registrations` (
  `registration_id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` VARCHAR(20) NOT NULL,
  `event_id` INT(11) NOT NULL,
  `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`registration_id`),
  UNIQUE KEY `uq_student_event` (`student_id`, `event_id`),
  KEY `idx_reg_event` (`event_id`),
  CONSTRAINT `fk_reg_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reg_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Admin Account (Username: admin | Password: password)
INSERT INTO `admins` (`username`, `password_hash`, `full_name`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Campus Event Coordinator');

-- Sample University Events
INSERT INTO `events` (`title`, `category`, `description`, `event_date`, `event_time`, `venue`, `organizer`, `total_capacity`, `available_seats`) VALUES
('Full-Stack Web Engineering Workshop', 'Workshop', 'Hands-on session covering semantic HTML5, responsive CSS Grid, secure PHP PDO, and relational database normalization.', '2026-12-15', '10:00:00', 'Permanent Campus Auditorium', 'ULAB Computer Programming Club', 80, 78),
('AI & Ethical Computing Symposium', 'Seminar', 'Panel discussion exploring algorithmic fairness, student data privacy, and real-world machine learning deployment.', '2026-12-18', '14:30:00', 'Room PD-402, Research Building', 'Department of CSE', 120, 120),
('Winter Inter-Department Hackathon 2026', 'Competition', '12-hour team coding sprint focused on solving campus sustainability and student productivity challenges.', '2026-12-22', '09:00:00', 'Innovation Lab & Atrium', 'IEEE Student Branch', 60, 0),
('Annual Cultural & Music Fest', 'Cultural', 'Evening showcase of student bands, drama performances, and photography exhibitions open to all departments.', '2026-12-28', '16:00:00', 'Central Courtyard', 'ULAB Shangskritik Sangsad', 250, 249);

-- Sample Students & Initial Registrations
INSERT INTO `students` (`student_id`, `full_name`, `email`, `department`) VALUES
('231014001', 'Arafat Rahman', 'arafat.rahman.cse@ulab.edu.bd', 'CSE'),
('231014015', 'Nusrat Jahan', 'nusrat.jahan.bba@ulab.edu.bd', 'BBA');

INSERT INTO `registrations` (`student_id`, `event_id`) VALUES
('231014001', 1),
('231014015', 1),
('231014001', 4);
