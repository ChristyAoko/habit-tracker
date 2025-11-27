<?php
/**
 * Dashboard - Main page after login
 */

define('APP_ACCESS', true);
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

startSecureSession();
requireLogin();

$pdo = getDBConnection();
$userId = getCurrentUserId();
$username = $_SESSION['username'];

// Get user's habits
$habits = getUserHabits($pdo, $userId);

// Get today's date
$today = date('Y-m-d');

// Get today's progress
$todayProgress = getProgressByDate($pdo, $userId, $today);
$todayCompleted = [];
foreach ($todayProgress as $progress) {
    if ($progress['completed']) {
        $todayCompleted[$progress['habit_id']] = true;
    }
}

// Get weekly statistics
$stats = getCompletionStats($pdo, $userId, 7);
$completionRate = $stats['total_logs'] > 0 ? round(($stats['completed_count'] / $stats['total_logs']) * 100, 1) : 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="dashboard-header">
            <h1>Welcome back, <?php echo escapeOutput($username); ?>! 👋</h1>
            <p class="subtitle">Track your habits and build better routines</p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total_habits']; ?></div>
                <div class="stat-label">Active Habits</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['completed_count']; ?></div>
                <div class="stat-label">Completed This Week</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $completionRate; ?>%</div>
                <div class="stat-label">Completion Rate</div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="action-buttons">
            <a href="add_habit.php" class="btn btn-primary">+ Add New Habit</a>
            <a href="view_progress.php" class="btn btn-secondary">📊 View Progress</a>
        </div>
        
        <!-- Today's Habits -->
        <div class="section">
            <h2>Today's Habits - <?php echo formatDate($today); ?></h2>
            
            <?php if (empty($habits)): ?>
                <div class="empty-state">
                    <p>🎯 You haven't created any habits yet.</p>
                    <p><a href="add_habit.php" class="btn btn-primary">Create your first habit</a></p>
                </div>
            <?php else: ?>
                <div class="habits-list">
                    <?php foreach ($habits as $habit): ?>
                        <?php 
                            $isCompleted = isset($todayCompleted[$habit['id']]);
                            $streak = getHabitStreak($pdo, $habit['id']);
                        ?>
                        <div class="habit-card <?php echo $isCompleted ? 'completed' : ''; ?>">
                            <div class="habit-info">
                                <h3><?php echo escapeOutput($habit['habit_name']); ?></h3>
                                <?php if ($habit['description']): ?>
                                    <p class="habit-description"><?php echo escapeOutput($habit['description']); ?></p>
                                <?php endif; ?>
                                <div class="habit-meta">
                                    <span class="badge"><?php echo escapeOutput($habit['target_frequency']); ?></span>
                                    <?php if ($streak > 0): ?>
                                        <span class="streak">🔥 <?php echo $streak; ?> day streak</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="habit-actions">
                                <?php if ($isCompleted): ?>
                                    <span class="status-badge success">✓ Completed</span>
                                <?php else: ?>
                                    <a href="log_progress.php?habit_id=<?php echo $habit['id']; ?>&date=<?php echo $today; ?>" class="btn btn-sm btn-success">Mark Complete</a>
                                <?php endif; ?>
                                <a href="edit_habit.php?id=<?php echo $habit['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>