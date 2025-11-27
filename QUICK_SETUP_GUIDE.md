# Quick Setup Guide - Without phpMyAdmin

## 🚀 5-Minute Setup Process

### Step 1: Prepare WAMP Server

1. **Install WAMP** from [wampserver.com](http://wampserver.com)
2. **Start WAMP** - Wait for the icon to turn GREEN
3. If icon is orange/red, see troubleshooting below

### Step 2: Place Project Files

1. Navigate to: `C:\wamp64\www\`
2. Create folder: `habit-tracker`
3. Copy ALL project files into this folder
4. Final structure should look like:
   ```
   C:\wamp64\www\habit-tracker\
   ├── config/
   ├── includes/
   ├── pages/
   ├── assets/
   ├── api/
   ├── sql/
   │   └── schema.sql
   ├── setup.php
   ├── index.php
   └── README.md
   ```

### Step 3: Run the Installer

1. **Open your browser**
2. **Visit**: `http://localhost/habit-tracker/setup.php`
3. **Fill in the form**:
   - MySQL Host: `localhost`
   - MySQL Username: `root`
   - MySQL Password: (leave empty for default WAMP)
   - Database Name: `habit_tracker`
4. **Click "Install Database"**
5. **Wait** for the green success message

### Step 4: Verify Installation

You should see output like:
```
🔧 Starting installation...
📡 Connecting to MySQL server...
✅ Connected to MySQL server successfully!
🗄️ Creating database 'habit_tracker'...
✅ Database created successfully!
⚙️ Creating tables...
  ✓ Table 'users' created
  ✓ Table 'habits' created
  ✓ Table 'progress_logs' created
  ✓ Table 'user_sessions' created
  ✓ Table 'ai_insights' created
✅ Created 5 tables successfully!
🎉 INSTALLATION COMPLETED SUCCESSFULLY!
```

### Step 5: Security - Delete setup.php

**IMPORTANT:** After successful installation:

1. Delete `setup.php` from your project folder
2. Or rename it to `setup.php.bak`
3. This prevents unauthorized database recreation

### Step 6: Start Using the App

1. Click "Continue to Registration" or visit:
   `http://localhost/habit-tracker/pages/register.php`
2. Create your account
3. Start tracking habits!

---

## 🔧 Troubleshooting

### Problem: WAMP Icon is Orange/Red

**Cause**: Port conflict (usually Skype or IIS using port 80)

**Solution 1 - Change Apache Port**:
1. Left-click WAMP icon → Apache → httpd.conf
2. Find line: `Listen 80`
3. Change to: `Listen 8080`
4. Save and restart WAMP
5. Access via: `http://localhost:8080/habit-tracker/setup.php`

**Solution 2 - Disable Conflicting Service**:
1. Press `Win + R`, type `services.msc`
2. Find "World Wide Web Publishing Service" or "IIS"
3. Right-click → Stop
4. Restart WAMP

### Problem: "Access denied for user 'root'@'localhost'"

**Solution**:
1. Your MySQL has a password set
2. In setup.php form, enter your MySQL password
3. Common passwords: `root`, `admin`, or blank

**Or reset MySQL password**:
1. Left-click WAMP icon → MySQL → MySQL Console
2. When prompted, press Enter (no password)
3. Type: `ALTER USER 'root'@'localhost' IDENTIFIED BY '';`
4. Try setup again with empty password

### Problem: "Connection refused" or "Can't connect to MySQL"

**Solution**:
1. Check if MySQL service is running
2. Left-click WAMP icon → MySQL → Service → Start/Restart Service
3. Wait 10 seconds, try setup again

### Problem: "Schema file not found"

**Solution**:
1. Ensure `sql/schema.sql` exists in your project
2. Check folder structure is correct
3. File path should be: `C:\wamp64\www\habit-tracker\sql\schema.sql`

### Problem: Setup page shows blank white screen

**Solution**:
1. Check PHP errors: Left-click WAMP icon → PHP → PHP Error Log
2. Common issue: Short open tags
3. Ensure all PHP files start with `<?php` (not `<?`)

### Problem: "Class 'PDO' not found"

**Solution**:
1. Enable PDO extension
2. Left-click WAMP icon → PHP → PHP Extensions
3. Check: `php_pdo_mysql`
4. Restart WAMP

---

## 📋 Post-Installation Checklist

After successful installation:

- [ ] `setup.php` deleted or renamed
- [ ] Can access: `http://localhost/habit-tracker`
- [ ] Registration page loads
- [ ] Can create an account
- [ ] Can login successfully
- [ ] Dashboard displays correctly

---

## 🎯 Next Steps

1. **Register your account**: Create username and strong password
2. **Create habits**: Add 3-5 habits you want to track
3. **Log progress**: Mark habits as complete daily
4. **View statistics**: Check your progress over time
5. **Get AI insights**: Generate personalized recommendations

---

## 🔄 Re-running Setup (if needed)

If you need to start fresh:

1. Rename `setup.php.bak` back to `setup.php`
2. Run: `http://localhost/habit-tracker/setup.php`
3. It will drop existing tables and recreate them
4. **WARNING**: This deletes all your data!

Or manually via WAMP:
1. Left-click WAMP icon → MySQL → MySQL Console
2. Type: `DROP DATABASE habit_tracker;`
3. Run setup.php again

---

## 📞 Still Having Issues?

### Check System Requirements:
- PHP 7.4 or higher
- MySQL 5.7 or higher
- WAMP Server running (green icon)

### Enable Error Display:
Add to top of `setup.php` temporarily:
```php
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Check Error Logs:
- PHP errors: `C:\wamp64\logs\php_error.log`
- Apache errors: `C:\wamp64\logs\apache_error.log`
- MySQL errors: `C:\wamp64\logs\mysql.log`

---

## ✅ Verification Steps

### 1. Check Database Created:
```
Visit: http://localhost/phpmyadmin
Username: root
Password: (empty)
Look for: habit_tracker database
```

### 2. Check Tables Created:
```
Click habit_tracker → Should see 5 tables:
- users
- habits
- progress_logs
- user_sessions
- ai_insights
```

### 3. Check Config File:
```
File exists: config/database.php
Contains: DB credentials
File size: > 1 KB
```

---

## 🎉 Success!

Once you see the green success message, you're ready to go!

**Your habit tracker is now installed and ready to use.**

Visit: `http://localhost/habit-tracker` and start building better habits! 🚀