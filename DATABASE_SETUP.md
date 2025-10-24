# Database Setup Guide for Jail Management System

## Prerequisites
- XAMPP installed and running
- MySQL service started in XAMPP Control Panel

## Step 1: Start MySQL Service
1. Open XAMPP Control Panel
2. Start MySQL service
3. Ensure MySQL is running on port 3306

## Step 2: Create Database
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Create a new database named `jailmanagement_system`
3. Import the `database_schema.sql` file

## Step 3: Configure Database Connection
The system uses the following default settings in `Includes/db.php`:
- Host: localhost:3306
- Username: root
- Password: (empty)
- Database: jailmanagement_system

## Step 4: Common Issues and Solutions

### Issue 1: Access Denied for 'root'@'localhost'
**Solution:** Set a password for root user or create a new user

#### Option A: Set password for root user
```sql
ALTER USER 'root'@'localhost' IDENTIFIED BY 'your_password';
FLUSH PRIVILEGES;
```

#### Option B: Create new user (Recommended)
```sql
CREATE USER 'jailuser'@'localhost' IDENTIFIED BY 'jailpass123';
GRANT ALL PRIVILEGES ON jailmanagement_system.* TO 'jailuser'@'localhost';
FLUSH PRIVILEGES;
```

Then update `Includes/db.php`:
```php
$host = "localhost:3306";
$user = "jailuser";
$pass = "jailpass123";
$dbname = "jailmanagement_system";
```

### Issue 2: Database doesn't exist
**Solution:** Create the database manually
```sql
CREATE DATABASE jailmanagement_system;
USE jailmanagement_system;
-- Then import the schema file
```

### Issue 3: Tables missing
**Solution:** Run the database_schema.sql file in phpMyAdmin

## Step 5: Test Connection
Run `test_db_connection.php` to verify the connection works.

## Default Login Credentials
After importing the schema, you can login with:
- Username: admin
- Password: password
- Role: admin

## Security Notes
- Change default passwords in production
- Use environment variables for database credentials
- Enable SSL for database connections in production
- Regular database backups recommended



