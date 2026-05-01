-- Add notifications table to Digital Knowledge Hub database
-- Run this SQL script in phpMyAdmin (XAMPP)

USE dkh_db;

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for better performance
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(is_read, created_at);

-- Sample notifications for testing (remove after testing)
INSERT IGNORE INTO notifications (user_id, title, message, type) VALUES
(1, 'Welcome!', 'Welcome to StudyShare! Your uploads will earn you credits.', 'success'),
(1, 'Material Approved', 'Your material "Database Notes" has been approved! +5 Credits awarded.', 'success');

SELECT 'Notifications table created successfully!' as status;

