# MySQL Access Denied Fix - Step by Step Instructions

## 🔍 **Diagnosis**
Your MySQL service is running but doesn't allow root access without a password.
This is common in newer XAMPP installations.

## 🛠️ **Solution 1: Reset Root Password (Recommended)**

### Step 1: Open Command Prompt as Administrator
1. Press `Windows + R`
2. Type `cmd` and press `Ctrl + Shift + Enter` (to run as admin)

### Step 2: Navigate to MySQL
```bash
cd C:\xampp\mysql\bin
```

### Step 3: Stop MySQL Service
```bash
mysqladmin -u root -p shutdown
```
*(Leave password field empty and press Enter)*

### Step 4: Start MySQL in Safe Mode
```bash
mysqld --skip-grant-tables --skip-networking
```
*(Leave this window open - MySQL will be running)*

### Step 5: Open New Command Prompt (Administrator)
```bash
cd C:\xampp\mysql\bin
mysql -u root
```

### Step 6: Reset Password
```sql
USE mysql;
UPDATE user SET authentication_string=PASSWORD('') WHERE User='root';
FLUSH PRIVILEGES;
EXIT;
```

### Step 7: Restart MySQL Normally
1. Close both command prompt windows
2. Start MySQL service in XAMPP Control Panel

---

## 🛠️ **Solution 2: Use XAMPP Control Panel**

### Step 1: Stop MySQL Service
In XAMPP Control Panel, click "Stop" next to MySQL

### Step 2: Reset MySQL Configuration
1. Click "Config" next to MySQL
2. Select "my.ini"
3. Add these lines under `[mysqld]`:
```ini
skip-grant-tables
skip-networking
```

### Step 3: Start MySQL and Access
1. Start MySQL service
2. Click "Admin" next to MySQL to open phpMyAdmin
3. You should be able to access without password

### Step 4: Reset Password in phpMyAdmin
1. Go to "SQL" tab
2. Run this query:
```sql
USE mysql;
UPDATE user SET authentication_string=PASSWORD('') WHERE User='root';
FLUSH PRIVILEGES;
```

### Step 5: Remove Configuration Changes
1. Stop MySQL
2. Edit my.ini again
3. Remove or comment out the skip-grant-tables lines
4. Restart MySQL

---

## 🛠️ **Solution 3: Create New MySQL User (Alternative)**

If root access continues to be problematic:

### Step 1: Access MySQL via phpMyAdmin
1. Open http://localhost/phpmyadmin in browser
2. Try to login (may work even if command line fails)

### Step 2: Create New User
In phpMyAdmin SQL tab, run:
```sql
CREATE USER 'jailuser'@'localhost' IDENTIFIED BY 'jailpass123';
GRANT ALL PRIVILEGES ON *.* TO 'jailuser'@'localhost';
FLUSH PRIVILEGES;
```

### Step 3: Update Database Configuration
Edit `Includes/db.php`:
```php
$host = "localhost:3306";
$user = "jailuser";
$pass = "jailpass123";
$dbname = "jailmanagement_system";
```

---

## ✅ **Test Your Fix**

After applying any solution, test with:
```bash
php fix_mysql_password.php
```

If successful, you'll see:
- ✅ Connected to MySQL successfully!
- ✅ Database 'jailmanagement_system' exists or created

## 🚀 **Next Steps**

1. Import database schema: `database_schema.sql`
2. Test login: http://localhost/Main-Dashboard/Auth/login.php
3. Use credentials: admin/password

## ❓ **Still Having Issues?**

If none of these solutions work:
1. Check Windows Firewall settings
2. Try reinstalling XAMPP
3. Use a different MySQL port (3307)
4. Contact your system administrator



