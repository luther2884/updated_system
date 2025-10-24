-- Add admin_rank column to activity_logs table
ALTER TABLE activity_logs ADD COLUMN admin_rank VARCHAR(100) DEFAULT NULL AFTER admin_badge_number;

-- Add index for admin_rank
ALTER TABLE activity_logs ADD INDEX idx_admin_rank (admin_rank);

















