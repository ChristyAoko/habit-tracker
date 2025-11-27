<?php
/**
 * Log Progress Page
 * OWASP Compliant: Input validation, CSRF protection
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

// Get parameters
$habitId = filter_input(INPUT_GET, 'habit_id', FILTER_VALIDATE_INT);
$date = sanitizeInput($_GET['date'] ?? date('Y-m-d'));

if (!$habitId) {
    header('Location: dashboard.php');
    exit;
}

// SECURITY: Verify habit belongs to user
$habit = getHabit($pdo, $habitId, $userId);
if (!$habit) {
    $_SESSION['error_message'] = 'Habit not found.';
    header('Location: dashboard.php');
    exit;
}

// Check if already logged for this date
$stmt = $pdo->prepare("SELECT * FROM progress_logs WHERE habit_id = ? AND log_date = ?");
$stmt->execute([$habitId, $date]);
$existingLog = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token.';
    } else {
        $completed = isset($_POST['completed']) ? 1 : 0;
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $logDate = sanitizeInput($_POST['log_date'] ?? $date);
        
        // Validate date
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $logDate)) {
            $error = 'Invalid date format.';
        } elseif (strtotime($logDate) > strtotime('today')) {
            $error = 'Cannot log progress for future dates.';
        } else {
            try {
                if (logProgress($pdo, $habitId, $userId, $logDate, $completed, $notes)) {
                    $_SESSION['success_message'] = 'Progress logged successfully!';
                    header('Location: dashboard.php');
                    exit;
                } else {
                    $error = 'Failed to log progress.';
                }
            } catch (PDOException $e) {
                error_log("Log Progress Error: " . $e->getMessage());
                $error = 'An error occurred.';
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
    <title>Log Progress - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>Log Progress</h1>
            <a href="dashboard.php" class="btn btn-secondary">← Back</a>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo escapeOutput($error); ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <div class="habit-summary">
                <h2><?php echo escapeOutput($habit['habit_name']); ?></h2>
                <?php if ($habit['description']): ?>
                    <p><?php echo escapeOutput($habit['description']); ?></p>
                <?php endif; ?>
            </div>
            
            <form method="POST" action="" class="progress-form">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="form-group">
                    <label for="log_date">Date</label>
                    <input 
                        type="date" 
                        id="log_date" 
                        name="log_date" 
                        value="<?php echo $date; ?>"
                        max="<?php echo date('Y-m-d'); ?>"
                        required
                    >
                </div>
                
                <div class="form-group checkbox-group">
                    <label>
                        <input 
                            type="checkbox" 
                            name="completed" 
                            value="1"
                            <?php echo ($existingLog && $existingLog['completed']) ? 'checked' : ''; ?>
                        >
                        <span class="checkbox-label">✓ Mark as completed</span>
                    </label>
                </div>
                
                <div class="form-group">
                    <label for="notes">Notes (Optional)</label>
                    <textarea 
                        id="notes" 
                        name="notes" 
                        rows="4"
                        placeholder="Add any notes about today's progress..."
                    ><?php echo $existingLog ? escapeOutput($existingLog['notes']) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Progress</button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>