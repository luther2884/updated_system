<?php
// archive helper
if (!function_exists('archive_record')) {
    function archive_record($conn, $module, $record_id, $data_array) {
        // Ensure table exists (safe to run repeatedly)
        $create = "CREATE TABLE IF NOT EXISTS archive_records (
            archive_id INT AUTO_INCREMENT PRIMARY KEY,
            module_name VARCHAR(100) NOT NULL,
            record_id VARCHAR(100) NULL,
            data LONGTEXT,
            deleted_by VARCHAR(100),
            deleted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            restored_by VARCHAR(100) NULL,
            restored_at DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $conn->query($create);

        $deletedBy = $_SESSION['username'] ?? 'system';
        $json = json_encode($data_array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $stmt = $conn->prepare("INSERT INTO archive_records (module_name, record_id, data, deleted_by) VALUES (?, ?, ?, ?)");
        $rid = (string)$record_id;
        $stmt->bind_param('ssss', $module, $rid, $json, $deletedBy);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}
