<?php
/**
 * Edit Habit Page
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
$error = '';
$success = '';

// SECURITY: Validate and sanitize habit ID
$habitId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$habitId) {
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // SECURITY: Verify CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $habitName = sanitizeInput($_POST['habit_name'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $frequency = sanitizeInput($_POST['frequency'] ?? 'daily');
        
        if (empty($habitName)) {
            $error = 'Habit name is required.';
        } elseif (strlen($habitName) < 3 || strlen($habitName) > 100) {
            $error = 'Habit name must be between 3 and 100 characters.';
        } elseif (!in_array($frequency, ['daily', 'weekly', 'custom'])) {
            $error = 'Invalid frequency selected.';
        } else {
            try {
                if (updateHabit($pdo, $habitId, $userId, $habitName, $description, $frequency)) {
                    $success = 'Habit updated successfully!';
                    $habit = getHabit($pdo, $habitId, $userId); // Refresh data
                } else {
                    $error = 'Failed to update habit. Please try again.';
                }
            } catch (PDOException $e) {
                error_log("Edit Habit Error: " . $e->getMessage());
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
    <title>Edit Habit - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Edit Habit</h1>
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
                        value="<?php echo escapeOutput($habit['habit_name']); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea 
                        id="description" 
                        name="description" 
                        rows="4"
                        maxlength="500"
                    ><?php echo escapeOutput($habit['description']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="frequency">Target Frequency *</label>
                    <select id="frequency" name="frequency" required>
                        <option value="daily" <?php echo ($habit['target_frequency'] === 'daily') ? 'selected' : ''; ?>>Daily</option>
                        <option value="weekly" <?php echo ($habit['target_frequency'] === 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                        <option value="custom" <?php echo ($habit['target_frequency'] === 'custom') ? 'selected' : ''; ?>>Custom</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    <a href="delete_habit.php?id=<?php echo $habitId; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this habit? This action cannot be undone.')">Delete Habit</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>