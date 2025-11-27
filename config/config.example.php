<?php
/**
 * Configuration Example File
 * Copy this to database.php and update with your credentials
 * NEVER commit database.php to GitHub
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'habit_tracker');
define('DB_USER', 'root');
define('DB_PASS', ''); // Add your MySQL password

// Claude API (Optional - for AI features)
define('CLAUDE_API_KEY', ''); // Add your API key from https://console.anthropic.com/

// Application Settings
define('APP_URL', 'http://localhost/habit-tracker');
define('SESSION_LIFETIME', 3600);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_TIME', 900);