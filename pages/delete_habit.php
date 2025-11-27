<?php
/**
 * Delete Habit
 * OWASP Compliant: Ownership verification, CSRF protection
 */

define('APP_ACCESS', true);
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

startSecureSession();
requireLogin();

$pdo = getDBConnection();
$userId = getCurrentUserId();

// SECURITY: Validate habit ID
$habitId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$habitId) {
    $_SESSION['error_message'] = 'Invalid habit ID.';
    header('Location: dashboard.php');
    exit;
}

// SECURITY: Verify habit belongs to user
$habit = getHabit($pdo, $habitId, $userId);
if (!$habit) {
    $_SESSION['error_message'] = 'Habit not found or access denied.';
    header('Location: dashboard.php');
    exit;
}

// Handle confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['error_message'] = 'Invalid security token.';
    } else {
        try {
            if (deleteHabit($pdo, $habitId, $userId)) {
                $_SESSION['success_message'] = 'Habit deleted successfully.';
            } else {
                $_SESSION['error_message'] = 'Failed to delete habit.';
            }
        } catch (PDOException $e) {
            error_log("Delete Habit Error: " . $e->getMessage());
            $_SESSION['error_message'] = 'An error occurred.';
        }
    }
    header('Location: dashboard.php');
    exit;
}

$csrf_token = generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Habit - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="confirm-box">
            <h1>⚠️ Delete Habit</h1>
            <p>Are you sure you want to delete this habit?</p>
            
            <div class="habit-info-box">
                <h3><?php echo escapeOutput($habit['habit_name']); ?></h3>
                <?php if ($habit['description']): ?>
                    <p><?php echo escapeOutput($habit['description']); ?></p>
                <?php endif; ?>
            </div>
            
            <p class="warning-text">This will delete all progress logs associated with this habit. This action cannot be undone.</p>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-actions">
                    <button type="submit" class="btn btn-danger">Yes, Delete Habit</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>