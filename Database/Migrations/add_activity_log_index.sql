-- Add timestamp index to activity_logs table if it doesn't exist
CREATE INDEX IF NOT EXISTS idx_timestamp ON activity_logs(timestamp DESC);

-- Add composite index for filtered queries
CREATE INDEX IF NOT EXISTS idx_activity_filters ON activity_logs(admin_id, action_type, timestamp DESC);

-- Analyze table to update statistics
ANALYZE TABLE activity_logs;