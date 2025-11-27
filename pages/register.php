<?php
/**
 * User Registration Page
 * OWASP Compliant: Password hashing, input validation, CSRF protection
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
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // SECURITY: Sanitize inputs
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Username must be between 3 and 50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores.';
        } elseif (!validateEmail($email)) {
            $error = 'Invalid email address.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            // SECURITY: Validate password strength
            $passwordCheck = validatePassword($password);
            if (!$passwordCheck['valid']) {
                $error = $passwordCheck['message'];
            } else {
                try {
                    $pdo = getDBConnection();
                    
                    // SECURITY: Check if username or email already exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                    $stmt->execute([$username, $email]);
                    
                    if ($stmt->fetch()) {
                        $error = 'Username or email already exists.';
                    } else {
                        // SECURITY: Hash password using bcrypt
                        $passwordHash = hashPassword($password);
                        
                        // SECURITY: Insert using prepared statement
                        $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
                        $stmt->execute([$username, $email, $passwordHash]);
                        
                        $success = 'Registration successful! You can now login.';
                        
                        // Optional: Auto-login after registration
                        // $_SESSION['user_id'] = $pdo->lastInsertId();
                        // $_SESSION['username'] = $username;
                        // header('Location: dashboard.php');
                        // exit;
                    }
                } catch (PDOException $e) {
                    error_log("Registration Error: " . $e->getMessage());
                    $error = 'Registration failed. Please try again.';
                }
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
    <title>Register - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="auth-box">
            <h1>Create Account</h1>
            <p class="subtitle">Start tracking your habits today</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo escapeOutput($success); ?>
                    <a href="login.php">Click here to login</a>
                </div>
            <?php else: ?>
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
                            minlength="3" 
                            maxlength="50"
                            pattern="[a-zA-Z0-9_]+"
                            value="<?php echo escapeOutput($_POST['username'] ?? ''); ?>"
                            placeholder="Choose a username"
                        >
                        <small>Letters, numbers, and underscores only</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            required 
                            value="<?php echo escapeOutput($_POST['email'] ?? ''); ?>"
                            placeholder="your@email.com"
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            required 
                            minlength="8"
                            placeholder="Create a strong password"
                        >
                        <small>Min 8 characters, include uppercase, lowercase, number, and special character</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            required 
                            minlength="8"
                            placeholder="Re-enter your password"
                        >
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-block">Create Account</button>
                </form>
                
                <p class="auth-link">
                    Already have an account? <a href="login.php">Login here</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>