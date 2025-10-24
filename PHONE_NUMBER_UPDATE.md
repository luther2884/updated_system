# Staff Management & Admin Account Updates

## Summary of Changes

### 1. Removed Department Column

**Files Modified:**
- `StaffManagement/staff_content.php`
  - Removed "Department" column header from table
  - Removed department filter dropdown
  - Removed department cell from table rows

**Database:**
- Department column remains in database (for backward compatibility)
- No longer displayed or used in the UI

### 2. Added Phone Number Field to Admin Account Creation

**Files Modified:**
- `Admin/create_admin_account.php`
  - Added Phone Number input field below Email Address
  - Field is required with placeholder "09123456789"

- `Admin/admin_api.php`
  - Added phone parameter to `createAdmin()` function
  - Updated validation to require phone number
  - Updated INSERT query to include phone column
  - Updated `syncWithStaffManagement()` to accept and use phone parameter
  - Updated `syncAllAdminsToStaff()` to include phone in query

**Database Migration:**
- Created `add_phone_to_admins.sql` to add phone column to admins table

### 3. Updated Staff Sync Logic

**Changes:**
- Removed department assignment logic
- Removed role assignment (no longer inserting 'Admin' role)
- Simplified INSERT query to only include necessary fields
- Phone number now included when syncing admin to staff table

## Database Changes Required

### Step 1: Add phone column to admins table
```sql
ALTER TABLE admins ADD COLUMN IF NOT EXISTS phone VARCHAR(20) DEFAULT NULL AFTER email;
```

Run: `add_phone_to_admins.sql`

### Step 2: Remove department column from staff table (optional)
```sql
ALTER TABLE staff DROP COLUMN IF EXISTS department;
ALTER TABLE staff DROP COLUMN IF EXISTS role;
```

## Form Fields

### Create Admin Account Form Now Includes:
1. Full Name (required)
2. Badge Number (required)
3. Rank/Position (required, dropdown)
4. Email Address (required)
5. **Phone Number (required)** ← NEW
6. Password (required)
7. Confirm Password (required)
8. Admin Key (required)
9. Profile Photo (optional)

### Staff Management Form Includes:
1. Full Name (required)
2. Badge Number (required)
3. Position (required, dropdown)
4. Email Address (optional)
5. Phone Number (optional)

## Testing

### Test Admin Creation:
1. Go to Admin/create_admin_account.php
2. Fill in all fields including Phone Number
3. Submit the form
4. Verify admin account is created
5. Verify staff record is created with phone number

### Test Staff Management:
1. Go to Staff Management
2. Verify Department column is not visible
3. Click "+ Add Staff"
4. Fill in the form
5. Save and verify staff is added

## Notes

- Phone number is now a required field for admin accounts
- Phone number is automatically synced to Staff Management table
- Department column has been removed from UI but remains in database
- Role column references have been removed from staff sync logic
