CREATE DATABASE IF NOT EXISTS room_booking_system
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE room_booking_system;

DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    location VARCHAR(120) NOT NULL,
    capacity INT NOT NULL,
    description TEXT NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_bookings_room
        FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_bookings_room_date_status
    ON bookings (room_id, booking_date, status, start_time, end_time);

-- Password for all sample accounts is: password
INSERT INTO users (full_name, email, password, role) VALUES
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Student User', 'user@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Aisha Khan', 'aisha.khan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Omar Saleh', 'omar.saleh@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Maya Roberts', 'maya.roberts@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Liam Carter', 'liam.carter@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Nora Ahmed', 'nora.ahmed@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Ethan Brooks', 'ethan.brooks@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Sara Wilson', 'sara.wilson@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Yousef Ali', 'yousef.ali@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

INSERT INTO rooms (name, location, capacity, description, is_available) VALUES
('Meeting Room A', 'Administration Building - Floor 1', 12, 'Small meeting room for project discussions and committee meetings.', 1),
('Computer Lab 2', 'Engineering Building - Floor 2', 30, 'Computer lab suitable for programming sessions and workshops.', 1),
('Main Seminar Hall', 'Central Campus - Ground Floor', 120, 'Large hall for seminars, guest lectures, and student events.', 1),
('Science Lab', 'Science Building - Floor 3', 24, 'Laboratory space for supervised practical sessions.', 0),
('Design Studio', 'Arts Building - Floor 1', 20, 'Flexible studio space for design reviews and group planning.', 1),
('Library Study Room', 'Library - Floor 2', 8, 'Quiet study room for small student groups.', 1),
('Conference Room B', 'Administration Building - Floor 2', 18, 'Conference room with projector access for formal meetings.', 1),
('Lecture Room 101', 'Academic Block - Floor 1', 60, 'Lecture room suitable for class sessions and presentations.', 1),
('Training Room', 'Student Center - Floor 1', 25, 'Training room for clubs, orientation, and short workshops.', 1),
('Media Room', 'Communications Building - Floor 1', 15, 'Media room for recording, editing, and production meetings.', 1);

INSERT INTO bookings (user_id, room_id, booking_date, start_time, end_time, purpose, status) VALUES
(2, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:00:00', '10:30:00', 'Group project meeting', 'approved'),
(3, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '13:00:00', '15:00:00', 'Programming workshop practice', 'pending'),
(4, 3, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '10:00:00', '12:00:00', 'Guest lecture preparation', 'approved'),
(5, 5, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '11:00:00', '12:30:00', 'Design critique session', 'pending'),
(6, 6, DATE_ADD(CURDATE(), INTERVAL 7 DAY), '14:00:00', '15:30:00', 'Study group discussion', 'approved'),
(7, 7, DATE_ADD(CURDATE(), INTERVAL 8 DAY), '09:30:00', '11:00:00', 'Department planning meeting', 'rejected'),
(8, 8, DATE_ADD(CURDATE(), INTERVAL 9 DAY), '12:00:00', '13:30:00', 'Class presentation practice', 'pending'),
(9, 9, DATE_ADD(CURDATE(), INTERVAL 10 DAY), '15:00:00', '16:30:00', 'Club training session', 'approved'),
(10, 10, DATE_ADD(CURDATE(), INTERVAL 11 DAY), '10:30:00', '12:00:00', 'Media project planning', 'pending'),
(2, 4, DATE_ADD(CURDATE(), INTERVAL 12 DAY), '13:00:00', '14:00:00', 'Science club review', 'rejected');
