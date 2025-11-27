<?php
/**
 * Security Functions - OWASP Compliant
 * Handles CSRF, XSS prevention, input validation, session management
 */

defined('APP_ACCESS') or die('Direct access not permitted');

/**
 * Start Secure Session
 * SECURITY: Prevents session fixation and hijacking
 */
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        // Secure session configuration
        ini_set('session.cookie_httponly', 1); // Prevents JavaScript access to session cookie
        ini_set('session.use_only_cookies', 1); // Only use cookies, not URL parameters
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS'])); // HTTPS only in production
        ini_set('session.cookie_samesite', 'Strict'); // CSRF protection
        
        session_name('HABIT_TRACKER_SESSION');
        session_start();
        
        // Regenerate session ID periodically
        if (!isset($_SESSION['created'])) {
            $_SESSION['created'] = time();
        } else if (time() - $_SESSION['created'] > 1800) { // 30 minutes
            session_regenerate_id(true);
            $_SESSION['created'] = time();
        }
    }
}

/**
 * Generate CSRF Token
 * SECURITY: Prevents Cross-Site Request Forgery attacks
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 * SECURITY: Validates CSRF token on form submission
 * @param string $token
 * @return bool
 */
function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize Input
 * SECURITY: Removes malicious characters and prevents XSS
 * @param string $data
 * @return string
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate Email
 * SECURITY: Ensures email format is valid
 * @param string $email
 * @return bool
 */
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate Password Strength
 * SECURITY: Enforces strong password policy
 * @param string $password
 * @return array ['valid' => bool, 'message' => string]
 */
function validatePassword($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    }
    if (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    if (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    if (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Password must contain at least one number";
    }
    if (!preg_match("/[^A-Za-z0-9]/", $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    
    return [
        'valid' => empty($errors),
        'message' => implode('. ', $errors)
    ];
}

/**
 * Hash Password
 * SECURITY: Uses bcrypt algorithm (OWASP recommended)
 * @param string $password
 * @return string
 */
function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

/**
 * Verify Password
 * SECURITY: Safe password verification
 * @param string $password
 * @param string $hash
 * @return bool
 */
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

/**
 * Check if User is Logged In
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Require Login
 * SECURITY: Redirects to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit;
    }
}

/**
 * Get Current User ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Logout User
 * SECURITY: Properly destroys session
 */
function logoutUser() {
    $_SESSION = [];
    
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    session_destroy();
}

/**
 * Check Account Lockout
 * SECURITY: Prevents brute force attacks
 * @param PDO $pdo
 * @param string $username
 * @return array ['locked' => bool, 'message' => string]
 */
function checkAccountLockout($pdo, $username) {
    $stmt = $pdo->prepare("SELECT failed_login_attempts, locked_until FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $remainingTime = ceil((strtotime($user['locked_until']) - time()) / 60);
            return [
                'locked' => true,
                'message' => "Account locked. Try again in {$remainingTime} minutes."
            ];
        }
    }
    
    return ['locked' => false, 'message' => ''];
}

/**
 * Record Failed Login
 * SECURITY: Tracks failed attempts and locks account
 * @param PDO $pdo
 * @param string $username
 */
function recordFailedLogin($pdo, $username) {
    $stmt = $pdo->prepare("SELECT failed_login_attempts FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        $attempts = $user['failed_login_attempts'] + 1;
        $lockedUntil = null;
        
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $lockedUntil = date('Y-m-d H:i:s', time() + LOCKOUT_TIME);
        }
        
        $stmt = $pdo->prepare("UPDATE users SET failed_login_attempts = ?, locked_until = ? WHERE username = ?");
        $stmt->execute([$attempts, $lockedUntil, $username]);
    }
}

/**
 * Reset Failed Login Attempts
 * SECURITY: Called on successful login
 * @param PDO $pdo
 * @param int $userId
 */
function resetFailedLoginAttempts($pdo, $userId) {
    $stmt = $pdo->prepare("UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?");
    $stmt->execute([$userId]);
}

/**
 * Escape Output
 * SECURITY: Prevents XSS when displaying user data
 * @param string $data
 * @return string
 */
function escapeOutput($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Get Client IP Address
 * @return string
 */
function getClientIP() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}