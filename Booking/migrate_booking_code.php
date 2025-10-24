<?php
// Migration script: add booking_code (human-readable booking identifier)
// Usage: run from CLI: php migrate_booking_code.php
// Or access via browser (not recommended in production).

require_once __DIR__ . '/../Includes/db.php';

// Safety: only allow from CLI by default
if (php_sapi_name() !== 'cli') {
    echo "This script should be run from the command line only.\n";
}

echo "Starting booking_code migration...\n";
try {
    // 1) Add column if not exists
    $check = $conn->query("SHOW COLUMNS FROM bookings LIKE 'booking_code'");
    if ($check && $check->num_rows > 0) {
        echo "Column booking_code already exists.\n";
    } else {
        $alter = "ALTER TABLE bookings ADD COLUMN booking_code VARCHAR(64) DEFAULT NULL";
        if ($conn->query($alter) === TRUE) {
            echo "Added booking_code column.\n";
        } else {
            throw new Exception('Failed to add booking_code column: ' . $conn->error);
        }
    }

    // 2) Populate booking_code for existing rows
    $res = $conn->query("SELECT booking_id, booked_at FROM bookings ORDER BY booking_id ASC");
    if (!$res) {
        throw new Exception('Failed to select bookings: ' . $conn->error);
    }

    $count = 0;
    while ($row = $res->fetch_assoc()) {
        $bid = (int)$row['booking_id'];
        $booked_at = $row['booked_at'] ?? null;
        if ($booked_at && strtotime($booked_at) !== false) {
            $ts = date('Ymd-His', strtotime($booked_at));
        } else {
            $ts = date('Ymd-His');
        }
        $code = 'BK-' . $ts . '-' . str_pad((string)$bid, 7, '0', STR_PAD_LEFT);

        $upd = $conn->prepare("UPDATE bookings SET booking_code = ? WHERE booking_id = ?");
        $upd->bind_param('si', $code, $bid);
        if ($upd->execute()) {
            $count++;
        } else {
            echo "Failed to update booking_id $bid: " . $upd->error . "\n";
        }
        $upd->close();
    }

    echo "Populated booking_code for $count records.\n";

    // 3) Add unique index for booking_code (only for non-null values)
    $idxCheck = $conn->query("SHOW INDEX FROM bookings WHERE Key_name = 'idx_booking_code'");
    if ($idxCheck && $idxCheck->num_rows > 0) {
        echo "Index idx_booking_code already exists.\n";
    } else {
        $addIdx = "ALTER TABLE bookings ADD UNIQUE INDEX idx_booking_code (booking_code(64))";
        if ($conn->query($addIdx) === TRUE) {
            echo "Added unique index idx_booking_code.\n";
        } else {
            echo "Warning: Failed to add unique index idx_booking_code: " . $conn->error . "\n";
        }
    }

    echo "Migration completed.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}

?>