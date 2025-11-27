<?php
/**
 * Add New Habit Page
 * OWASP Compliant: CSRF protection, input validation
 */

define('APP_ACCESS', true);
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

startSecureSession();
requireLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        // SECURITY: Sanitize inputs
        $habitName = sanitizeInput($_POST['habit_name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $frequency = sanitizeInput($_POST['frequency'] ?? 'daily');
        
        // Validation
        if (empty($habitName)) {
            $error = 'Habit name is required.';
        } elseif (strlen($habitName) < 3 || strlen($habitName) > 100) {
            $error = 'Habit name must be between 3 and 100 characters.';
        } elseif (!in_array($frequency, ['daily', 'weekly', 'custom'])) {
            $error = 'Invalid frequency selected.';
        } else {
            try {
                $pdo = getDBConnection();
                $userId = getCurrentUserId();
                
                // SECURITY: Use prepared statement
                $habitId = createHabit($pdo, $userId, $habitName, $description, $frequency);
                
                if ($habitId) {
                    $success = 'Habit created successfully!';
                    $_SESSION['success_message'] = $success;
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = 'Failed to create habit. Please try again.';
                }
            } catch (PDOException $e) {
                error_log("Add Habit Error: " . $e->getMessage());
                $error = 'An error occurred. Please try again.';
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
    <title>Add Habit - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Create New Habit</h1>
            <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo escapeOutput($success); ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="" class="habit-form">
                <!-- SECURITY: CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label for="habit_name">Habit Name *</label>
                    <input 
                        type="text" 
                        id="habit_name" 
                        name="habit_name" 
                        required 
                        minlength="3"
                        maxlength="100"
                        value="<?php echo escapeOutput($_POST['habit_name'] ?? ''); ?>"
                        placeholder="e.g., Drink 2L water, Exercise 30 min, Read 10 pages"
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="description">Description (Optional)</label>
                    <textarea 
                        id="description" 
                        name="description" 
                        rows="4"
                        maxlength="500"
                        placeholder="Add details about your habit, why it matters, or any specific goals..."
                    ><?php echo escapeOutput($_POST['description'] ?? ''); ?></textarea>
                    <small>Maximum 500 characters</small>
                </div>
                
                <div class="form-group">
                    <label for="frequency">Target Frequency *</label>
                    <select id="frequency" name="frequency" required>
                        <option value="daily" <?php echo (($_POST['frequency'] ?? 'daily') === 'daily') ? 'selected' : ''; ?>>Daily</option>
                        <option value="weekly" <?php echo (($_POST['frequency'] ?? '') === 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                        <option value="custom" <?php echo (($_POST['frequency'] ?? '') === 'custom') ? 'selected' : ''; ?>>Custom</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Create Habit</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
        
        <div class="tips-section">
            <h3>💡 Tips for Creating Effective Habits</h3>
            <ul>
                <li>Be specific: "Exercise 30 minutes" is better than "Exercise more"</li>
                <li>Start small: Begin with achievable goals and build up</li>
                <li>Be consistent: Track daily for best results</li>
                <li>Make it measurable: Include quantities or durations</li>
            </ul>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>