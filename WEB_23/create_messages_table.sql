-- Add Messages Table for Student ↔ Admin Chat
-- Run in phpMyAdmin (XAMPP)

USE dkh_db;

CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    sender ENUM('student', 'admin') NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_student_sender (student_id, sender),
    INDEX idx_student_read (student_id, is_read)
);

-- Sample data for testing
INSERT INTO messages (student_id, sender, message, is_read) VALUES
(1, 'student', 'Hello Admin! My material is pending approval.', FALSE),
(1, 'admin', 'Hi! I will review it shortly. Thank you for contributing!', TRUE),
(1, 'student', 'Great, thank you!', FALSE);

