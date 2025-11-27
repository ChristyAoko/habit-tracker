<?php
/**
 * AI Insights API
 * Integrates with Claude API to generate personalized habit insights
 * Falls back to simulated insights if API is unavailable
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

// Get user's habits and progress
$habits = getUserHabits($pdo, $userId);
$weeklySummary = getWeeklySummary($pdo, $userId);
$stats = getCompletionStats($pdo, $userId, 7);

/**
 * Generate AI insights using Claude API
 */
function generateAIInsights($habits, $weeklySummary, $stats, $username) {
    if (!AI_ENABLED || empty(CLAUDE_API_KEY)) {
        return generateSimulatedInsights($habits, $weeklySummary, $stats);
    }
    
    // Prepare data summary for Claude
    $habitSummary = [];
    foreach ($weeklySummary as $habit) {
        $habitSummary[] = [
            'name' => $habit['habit_name'],
            'completion_rate' => $habit['completion_rate'] ?? 0,
            'completed' => $habit['completed_count'],
            'total_logs' => $habit['logs_count']
        ];
    }
    
    $prompt = "Analyze these habit tracking statistics for {$username}:\n\n";
    $prompt .= "Overall Performance (Last 7 Days):\n";
    $prompt .= "- Total Active Habits: {$stats['total_habits']}\n";
    $prompt .= "- Total Logs: {$stats['total_logs']}\n";
    $prompt .= "- Completed: {$stats['completed_count']}\n\n";
    $prompt .= "Individual Habit Performance:\n";
    
    foreach ($habitSummary as $habit) {
        $prompt .= "- {$habit['name']}: {$habit['completion_rate']}% completion ({$habit['completed']}/{$habit['total_logs']})\n";
    }
    
    $prompt .= "\nProvide:\n";
    $prompt .= "1. A brief overall assessment (2-3 sentences)\n";
    $prompt .= "2. Identify strongest habits\n";
    $prompt .= "3. Suggest improvements for habits with low completion rates\n";
    $prompt .= "4. One motivational message\n";
    $prompt .= "\nKeep the response concise and actionable.";
    
    try {
        $data = [
            'model' => 'claude-sonnet-4-20250514',
            'max_tokens' => 1000,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ]
        ];
        
        $ch = curl_init(CLAUDE_API_URL);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'x-api-key: ' . CLAUDE_API_KEY,
            'anthropic-version: 2023-06-01'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            if (isset($result['content'][0]['text'])) {
                return [
                    'success' => true,
                    'insights' => $result['content'][0]['text'],
                    'source' => 'Claude AI'
                ];
            }
        }
        
        // Log error and fallback
        error_log("Claude API Error: HTTP {$httpCode} - {$response}");
        return generateSimulatedInsights($habits, $weeklySummary, $stats);
        
    } catch (Exception $e) {
        error_log("Claude API Exception: " . $e->getMessage());
        return generateSimulatedInsights($habits, $weeklySummary, $stats);
    }
}

/**
 * Generate simulated insights (fallback when API is unavailable)
 */
function generateSimulatedInsights($habits, $weeklySummary, $stats) {
    $insights = "📊 **Your Habit Tracking Summary**\n\n";
    
    // Overall Assessment
    $totalRate = $stats['total_logs'] > 0 
        ? round(($stats['completed_count'] / $stats['total_logs']) * 100, 1) 
        : 0;
    
    if ($totalRate >= 80) {
        $insights .= "**Excellent work!** You're maintaining a {$totalRate}% completion rate across your habits. Your consistency is impressive.\n\n";
    } elseif ($totalRate >= 60) {
        $insights .= "**Good progress!** With a {$totalRate}% completion rate, you're building solid habits. There's room to push even higher.\n\n";
    } elseif ($totalRate >= 40) {
        $insights .= "**You're on your way!** At {$totalRate}% completion, you're establishing routines. Focus on consistency to see better results.\n\n";
    } else {
        $insights .= "**Keep going!** Starting new habits is tough. Your {$totalRate}% completion rate shows you're trying. Small wins add up!\n\n";
    }
    
    // Strongest Habits
    if (!empty($weeklySummary)) {
        $topHabits = array_filter($weeklySummary, function($h) {
            return ($h['completion_rate'] ?? 0) >= 70;
        });
        
        if (!empty($topHabits)) {
            $insights .= "**💪 Your Strongest Habits:**\n";
            foreach (array_slice($topHabits, 0, 3) as $habit) {
                $insights .= "- {$habit['habit_name']} ({$habit['completion_rate']}%)\n";
            }
            $insights .= "\n";
        }
        
        // Needs Improvement
        $weakHabits = array_filter($weeklySummary, function($h) {
            return ($h['completion_rate'] ?? 0) < 50;
        });
        
        if (!empty($weakHabits)) {
            $insights .= "**🎯 Focus Areas:**\n";
            foreach (array_slice($weakHabits, 0, 2) as $habit) {
                $insights .= "- {$habit['habit_name']} needs attention ({$habit['completion_rate']}%)\n";
            }
            $insights .= "\nTip: Try linking these habits to your stronger ones, or adjust your goals to make them more achievable.\n\n";
        }
    }
    
    // Motivational Message
    $motivations = [
        "Remember: Progress, not perfection. Every logged habit is a step forward! 🚀",
        "Consistency beats intensity. Keep showing up, one day at a time! 💪",
        "Your future self will thank you for the habits you're building today! 🌟",
        "Small daily improvements lead to stunning long-term results. Keep going! ✨",
        "The best time to start was yesterday. The second best time is now! 🎯"
    ];
    
    $insights .= "**💡 Motivation:**\n";
    $insights .= $motivations[array_rand($motivations)];
    
    return [
        'success' => true,
        'insights' => $insights,
        'source' => 'Simulated Analysis'
    ];
}

// Generate insights
$insightData = generateAIInsights($habits, $weeklySummary, $stats, $username);

// Store in database for caching
if ($insightData['success']) {
    try {
        $stmt = $pdo->prepare("INSERT INTO ai_insights (user_id, insight_type, insight_data) VALUES (?, 'weekly', ?)");
        $stmt->execute([$userId, $insightData['insights']]);
    } catch (PDOException $e) {
        error_log("Failed to cache AI insights: " . $e->getMessage());
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Insights - Habit Tracker</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>🤖 AI-Powered Insights</h1>
            <a href="view_progress.php" class="btn btn-secondary">← Back to Progress</a>
        </div>
        
        <div class="insights-container">
            <?php if ($insightData['success']): ?>
                <div class="insight-box">
                    <div class="insight-header">
                        <span class="insight-badge"><?php echo escapeOutput($insightData['source']); ?></span>
                        <span class="insight-date">Generated: <?php echo date('M d, Y g:i A'); ?></span>
                    </div>
                    <div class="insight-content">
                        <?php 
                        // Convert markdown-style formatting to HTML
                        $content = nl2br(escapeOutput($insightData['insights']));
                        $content = preg_replace('/\*\*(.*?)\*\*/','<strong>$1</strong>', $content);
                        echo $content;
                        ?>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <a href="dashboard.php" class="btn btn-primary">Back to Dashboard</a>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-secondary">Generate New Insights</a>
                </div>
            <?php else: ?>
                <div class="alert alert-error">
                    Failed to generate insights. Please try again later.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>