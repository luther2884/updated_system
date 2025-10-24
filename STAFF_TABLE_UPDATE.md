# Staff Management Database Update

## Problem
When clicking "Save Staff", users were getting the error:
```
Error: Unknown column 'role' in 'field list'
```

This happened because the backend was trying to insert into a `role` column that doesn't exist in the database.

## Solution

### 1. Updated Backend API (`StaffManagement/api.php`)

**Changes to `saveStaff()` function:**
- Removed references to `department` column
- Removed references to `role` column
- Removed references to `hire_date` parameter (now uses `NOW()` in SQL)
- Simplified INSERT query to only include necessary fields

**New INSERT Query:**
```php
INSERT INTO staff (
    first_name, last_name, badge_number, position, 
    email, phone, status, hire_date
) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
```

**Fields being saved:**
- `first_name` - from Full Name (split)
- `last_name` - from Full Name (split)
- `badge_number` - from Badge Number
- `position` - from Position dropdown
- `email` - from Email Address
- `phone` - from Phone Number
- `status` - defaults to 'Active'
- `hire_date` - uses MySQL NOW() function

### 2. Database Migration Scripts

**Created two migration scripts:**

1. `update_staff_table.sql` - SQL script for manual execution
2. `update_staff_table.php` - PHP script for automated execution

**What the migration does:**
1. Removes unnecessary columns: `department`, `role`, `shift_type`, `salary`
2. Adds `fullname` column (generated from first_name + last_name)
3. Adds `profile_photo` column (optional, nullable)
4. Adds `created_at` column (timestamp)
5. Updates `hire_date` default to CURRENT_DATE
6. Updates `status` ENUM options

### 3. Final Table Structure

After migration, the staff table will have:
- `staff_id` (primary key, auto increment)
- `first_name`
- `last_name`
- `fullname` (generated column)
- `badge_number`
- `position`
- `email`
- `phone`
- `profile_photo` (nullable)
- `status` (default: 'Active')
- `hire_date` (default: CURRENT_DATE)
- `created_at` (timestamp)

## How to Apply

### Option 1: Run PHP Script (Recommended)
```
Run: update_staff_table.php in your browser
```

### Option 2: Run SQL Script
```
Import: update_staff_table.sql into your database
```

## Testing

After running the migration:

1. Go to Staff Management
2. Click "+ Add Staff"
3. Fill in the form:
   - Full Name: "John Doe"
   - Badge Number: "PNP-2025-0001"
   - Position: "Police General"
   - Email: "john.doe@example.com"
   - Phone: "09123456789"
4. Click "Save Staff"
5. Should see success message without errors

## Notes

- The `fullname` column is a generated column that automatically combines first_name and last_name
- The `role` column has been removed as it's not needed for the simplified staff management
- The `department` column has been removed as it's determined automatically based on position
- All new staff records will have status = 'Active' and hire_date = current date by default
