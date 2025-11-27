<?php
/**
 * View Progress & Statistics Page
 */

define('APP_ACCESS', true);
require_once '../config/database.php';
require_once '../includes/security.php';
require_once '../includes/functions.php';

startSecureSession();
requireLogin();

$pdo = getDBConnection();
$userId = getCurrentUserId();

// Get time period (default: last 7 days)
$period = sanitizeInput($_GET['period'] ?? 'week');
$days = ($period === 'month') ? 30 : 7;

// Get weekly summary
$weeklySummary = getWeeklySummary($pdo, $userId);

// Get overall stats
$overallStats = getCompletionStats($pdo, $userId, $days);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Progress - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>📊 Progress & Statistics</h1>
            <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
        
        <!-- Time Period Selector -->
        <div class="period-selector">
            <a href="?period=week" class="btn <?php echo $period === 'week' ? 'btn-primary' : 'btn-secondary'; ?>">Last 7 Days</a>
            <a href="?period=month" class="btn <?php echo $period === 'month' ? 'btn-primary' : 'btn-secondary'; ?>">Last 30 Days</a>
        </div>
        
        <!-- Overall Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $overallStats['total_habits']; ?></div>
                <div class="stat-label">Active Habits</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $overallStats['total_logs']; ?></div>
                <div class="stat-label">Total Logs</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $overallStats['completed_count']; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">
                    <?php 
                    $rate = $overallStats['total_logs'] > 0 
                        ? round(($overallStats['completed_count'] / $overallStats['total_logs']) * 100, 1) 
                        : 0;
                    echo $rate;
                    ?>%
                </div>
                <div class="stat-label">Success Rate</div>
            </div>
        </div>
        
        <!-- Habit-by-Habit Breakdown -->
        <div class="section">
            <h2>Habit Performance (Last <?php echo $days; ?> Days)</h2>
            
            <?php if (empty($weeklySummary)): ?>
                <div class="empty-state">
                    <p>No habit data available yet.</p>
                    <a href="add_habit.php" class="btn btn-primary">Create your first habit</a>
                </div>
            <?php else: ?>
                <div class="progress-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Habit Name</th>
                                <th>Logs</th>
                                <th>Completed</th>
                                <th>Success Rate</th>
                                <th>Performance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($weeklySummary as $habit): ?>
                                <tr>
                                    <td><strong><?php echo escapeOutput($habit['habit_name']); ?></strong></td>
                                    <td><?php echo $habit['logs_count']; ?></td>
                                    <td><?php echo $habit['completed_count']; ?></td>
                                    <td><?php echo $habit['completion_rate'] ?? 0; ?>%</td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $habit['completion_rate'] ?? 0; ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- AI Insights Section -->
        <div class="section">
            <h2>🤖 AI Insights</h2>
            <div class="ai-insights-box">
                <?php if (AI_ENABLED): ?>
                    <a href="../api/ai_insights.php" class="btn btn-primary">Generate AI Insights</a>
                    <p>Get personalized recommendations based on your progress</p>
                <?php else: ?>
                    <p class="info-text">AI insights are currently unavailable. Add your Claude API key in the configuration to enable this feature.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>