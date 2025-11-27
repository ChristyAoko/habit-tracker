<?php
/**
 * Helper Functions for Habit Tracker
 * All database operations use prepared statements (OWASP compliant)
 */

defined('APP_ACCESS') or die('Direct access not permitted');

/**
 * Get all habits for a user
 * @param PDO $pdo
 * @param int $userId
 * @param bool $activeOnly
 * @return array
 */
function getUserHabits($pdo, $userId, $activeOnly = true) {
    $sql = "SELECT * FROM habits WHERE user_id = ?";
    if ($activeOnly) {
        $sql .= " AND is_active = 1";
    }
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Get single habit by ID
 * SECURITY: Verifies habit belongs to user
 * @param PDO $pdo
 * @param int $habitId
 * @param int $userId
 * @return array|false
 */
function getHabit($pdo, $habitId, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM habits WHERE id = ? AND user_id = ?");
    $stmt->execute([$habitId, $userId]);
    return $stmt->fetch();
}

/**
 * Create new habit
 * @param PDO $pdo
 * @param int $userId
 * @param string $habitName
 * @param string $description
 * @param string $frequency
 * @return int|false Habit ID or false
 */
function createHabit($pdo, $userId, $habitName, $description = '', $frequency = 'daily') {
    $stmt = $pdo->prepare("INSERT INTO habits (user_id, habit_name, description, target_frequency) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$userId, $habitName, $description, $frequency])) {
        return $pdo->lastInsertId();
    }
    return false;
}

/**
 * Update habit
 * SECURITY: Verifies ownership before update
 * @param PDO $pdo
 * @param int $habitId
 * @param int $userId
 * @param string $habitName
 * @param string $description
 * @param string $frequency
 * @return bool
 */
function updateHabit($pdo, $habitId, $userId, $habitName, $description, $frequency) {
    $stmt = $pdo->prepare("UPDATE habits SET habit_name = ?, description = ?, target_frequency = ? WHERE id = ? AND user_id = ?");
    return $stmt->execute([$habitName, $description, $frequency, $habitId, $userId]);
}

/**
 * Delete habit (soft delete)
 * SECURITY: Verifies ownership before deletion
 * @param PDO $pdo
 * @param int $habitId
 * @param int $userId
 * @return bool
 */
function deleteHabit($pdo, $habitId, $userId) {
    $stmt = $pdo->prepare("UPDATE habits SET is_active = 0 WHERE id = ? AND user_id = ?");
    return $stmt->execute([$habitId, $userId]);
}

/**
 * Log progress for a habit
 * @param PDO $pdo
 * @param int $habitId
 * @param int $userId
 * @param string $date
 * @param bool $completed
 * @param string $notes
 * @return bool
 */
function logProgress($pdo, $habitId, $userId, $date, $completed, $notes = '') {
    // Check if log already exists
    $stmt = $pdo->prepare("SELECT id FROM progress_logs WHERE habit_id = ? AND log_date = ?");
    $stmt->execute([$habitId, $date]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update existing log
        $stmt = $pdo->prepare("UPDATE progress_logs SET completed = ?, notes = ? WHERE id = ? AND user_id = ?");
        return $stmt->execute([$completed, $notes, $existing['id'], $userId]);
    } else {
        // Insert new log
        $stmt = $pdo->prepare("INSERT INTO progress_logs (habit_id, user_id, log_date, completed, notes) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$habitId, $userId, $date, $completed, $notes]);
    }
}

/**
 * Get progress for a specific date
 * @param PDO $pdo
 * @param int $userId
 * @param string $date
 * @return array
 */
function getProgressByDate($pdo, $userId, $date) {
    $sql = "SELECT pl.*, h.habit_name 
            FROM progress_logs pl 
            JOIN habits h ON pl.habit_id = h.id 
            WHERE pl.user_id = ? AND pl.log_date = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $date]);
    return $stmt->fetchAll();
}

/**
 * Get habit progress for date range
 * @param PDO $pdo
 * @param int $habitId
 * @param string $startDate
 * @param string $endDate
 * @return array
 */
function getHabitProgress($pdo, $habitId, $startDate, $endDate) {
    $stmt = $pdo->prepare("SELECT * FROM progress_logs WHERE habit_id = ? AND log_date BETWEEN ? AND ? ORDER BY log_date ASC");
    $stmt->execute([$habitId, $startDate, $endDate]);
    return $stmt->fetchAll();
}

/**
 * Get completion statistics
 * @param PDO $pdo
 * @param int $userId
 * @param int $days
 * @return array
 */
function getCompletionStats($pdo, $userId, $days = 7) {
    $startDate = date('Y-m-d', strtotime("-{$days} days"));
    
    $sql = "SELECT 
                COUNT(DISTINCT h.id) as total_habits,
                COUNT(pl.id) as total_logs,
                SUM(pl.completed) as completed_count
            FROM habits h
            LEFT JOIN progress_logs pl ON h.id = pl.habit_id AND pl.log_date >= ?
            WHERE h.user_id = ? AND h.is_active = 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$startDate, $userId]);
    return $stmt->fetch();
}

/**
 * Get weekly summary for all habits
 * @param PDO $pdo
 * @param int $userId
 * @return array
 */
function getWeeklySummary($pdo, $userId) {
    $startDate = date('Y-m-d', strtotime('-7 days'));
    
    $sql = "SELECT 
                h.id,
                h.habit_name,
                COUNT(pl.id) as logs_count,
                SUM(pl.completed) as completed_count,
                ROUND((SUM(pl.completed) / COUNT(pl.id)) * 100, 1) as completion_rate
            FROM habits h
            LEFT JOIN progress_logs pl ON h.id = pl.habit_id AND pl.log_date >= ?
            WHERE h.user_id = ? AND h.is_active = 1
            GROUP BY h.id
            ORDER BY completion_rate DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$startDate, $userId]);
    return $stmt->fetchAll();
}

/**
 * Get habit streak (consecutive days completed)
 * @param PDO $pdo
 * @param int $habitId
 * @return int
 */
function getHabitStreak($pdo, $habitId) {
    $stmt = $pdo->prepare("SELECT log_date, completed FROM progress_logs WHERE habit_id = ? ORDER BY log_date DESC LIMIT 30");
    $stmt->execute([$habitId]);
    $logs = $stmt->fetchAll();
    
    $streak = 0;
    $currentDate = date('Y-m-d');
    
    foreach ($logs as $log) {
        if ($log['log_date'] == $currentDate && $log['completed']) {
            $streak++;
            $currentDate = date('Y-m-d', strtotime($currentDate . ' -1 day'));
        } else {
            break;
        }
    }
    
    return $streak;
}

/**
 * Format date for display
 * @param string $date
 * @param string $format
 * @return string
 */
function formatDate($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}