-- QUICK CELL FIX - Run this in phpMyAdmin
-- This will ensure the cells table has valid data

-- Step 1: Check if cells table exists and has data
SELECT COUNT(*) as cell_count FROM cells;

-- Step 2: If no cells exist, create some sample cells
INSERT IGNORE INTO cells (cell_number, cell_type, capacity, status) VALUES
(1, 'Single', 1, 'Available'),
(2, 'Single', 1, 'Available'),
(3, 'Double', 2, 'Available'),
(4, 'Double', 2, 'Available'),
(5, 'Single', 1, 'Available'),
(6, 'Single', 1, 'Available'),
(7, 'Double', 2, 'Available'),
(8, 'Double', 2, 'Available'),
(9, 'Single', 1, 'Available'),
(10, 'Single', 1, 'Available');

-- Step 3: Show the created cells
SELECT cell_id, cell_number, cell_type, capacity, status FROM cells ORDER BY cell_id;
