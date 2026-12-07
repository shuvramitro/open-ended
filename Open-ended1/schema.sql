-- Campus Events: database schema + sample data (MySQL / MariaDB)
CREATE DATABASE IF NOT EXISTS campus_events CHARACTER SET utf8mb4;
USE campus_events;

CREATE TABLE students (
  student_id  INT AUTO_INCREMENT PRIMARY KEY,
  university_id VARCHAR(20)  NOT NULL UNIQUE,
  full_name   VARCHAR(100) NOT NULL,
  email       VARCHAR(120) NOT NULL UNIQUE,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE events (
  event_id    INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  description TEXT,
  venue       VARCHAR(120) NOT NULL,
  event_date  DATETIME NOT NULL,
  capacity    INT NOT NULL CHECK (capacity > 0),
  organizer   VARCHAR(100)
);

CREATE TABLE registrations (
  registration_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  event_id   INT NOT NULL,
  registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, event_id),               -- no double registration
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
  FOREIGN KEY (event_id)   REFERENCES events(event_id)     ON DELETE CASCADE
);

INSERT INTO events (title, description, venue, event_date, capacity, organizer) VALUES
('Career Fair 2026', 'Meet 40+ employers and hand over your CV.', 'Main Auditorium', '2026-12-05 10:00:00', 200, 'Career Office'),
('Intro to Machine Learning Workshop', 'Hands-on session with Python notebooks.', 'Lab 3, CSE Building', '2026-12-08 14:00:00', 40, 'CS Club'),
('Winter Cultural Night', 'Music, dance and food stalls.', 'Central Field', '2026-12-12 18:00:00', 500, 'Cultural Society');
