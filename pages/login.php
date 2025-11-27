<?php
/**
 * User Login Page
 * OWASP Compliant: Account lockout, password verification, session management
 */

define('APP_ACCESS', true);
require_once '../config/database.php';
require_once '../includes/security.php';

startSecureSession();

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // SECURITY: Sanitize inputs
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $pdo = getDBConnection();
                
                // SECURITY: Check account lockout
                $lockoutCheck = checkAccountLockout($pdo, $username);
                if ($lockoutCheck['locked']) {
                    $error = $lockoutCheck['message'];
                } else {
                    // SECURITY: Use prepared statement
                    $stmt = $pdo->prepare("SELECT id, username, email, password_hash, is_active FROM users WHERE username = ?");
                    $stmt->execute([$username]);
                    $user = $stmt->fetch();
                    
                    if ($user && verifyPassword($password, $user['password_hash'])) {
                        if ($user['is_active'] == 0) {
                            $error = 'Your account has been deactivated. Please contact support.';
                        } else {
                            // SECURITY: Reset failed login attempts
                            resetFailedLoginAttempts($pdo, $user['id']);
                            
                            // SECURITY: Regenerate session ID to prevent fixation
                            session_regenerate_id(true);
                            
                            // Set session variables
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['email'] = $user['email'];
                            $_SESSION['login_time'] = time();
                            
                            // Redirect to intended page or dashboard
                            $redirect = $_SESSION['redirect_after_login'] ?? 'dashboard.php';
                            unset($_SESSION['redirect_after_login']);
                            header('Location: ' . $redirect);
                            exit;
                        }
                    } else {
                        // SECURITY: Record failed login attempt
                        if ($user) {
                            recordFailedLogin($pdo, $username);
                        }
                        $error = 'Invalid username or password.';
                    }
                }
            } catch (PDOException $e) {
                error_log("Login Error: " . $e->getMessage());
                $error = 'Login failed. Please try again.';
            }
        }
    }
}

$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Welcome Back</h1>
            <p class="subtitle">Login to continue tracking your habits</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="auth-form">
                <!-- SECURITY: CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required 
                        value="<?php echo escapeOutput($_POST['username'] ?? ''); ?>"
                        placeholder="Enter your username"
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required 
                        placeholder="Enter your password"
                    >
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </form>
            
            <p class="auth-link">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>
</body>
</html>