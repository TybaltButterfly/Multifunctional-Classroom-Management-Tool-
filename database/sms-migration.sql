-- SMS Log Table
CREATE TABLE IF NOT EXISTS sms_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    to_number VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    sender_id VARCHAR(36),
    context VARCHAR(50) DEFAULT 'general',
    twilio_sid VARCHAR(50),
    error_message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sender (sender_id),
    INDEX idx_status (status),
    INDEX idx_context (context),
    INDEX idx_created (created_at)
);

-- Add phone columns to users table if not exists
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS phone VARCHAR(20),
ADD COLUMN IF NOT EXISTS parent_phone VARCHAR(20);

-- Sample data for testing (optional)
-- UPDATE users SET phone = '09171234567' WHERE role = 'teacher' LIMIT 1;
-- UPDATE users SET phone = '09181234567', parent_phone = '09191234567' WHERE role = 'student' LIMIT 1;