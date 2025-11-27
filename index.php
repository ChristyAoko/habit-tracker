<?php
/**
 * Landing Page / Home
 */

define('APP_ACCESS', true);
require_once 'config/database.php';
require_once 'includes/security.php';

startSecureSession();

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    header('Location: pages/dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habit Tracker - Build Better Habits</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero {
            text-align: center;
            padding: 4rem 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 1rem;
            margin: 2rem auto;
            max-width: 800px;
        }
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: white;
        }
        .hero p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            opacity: 0.95;
        }
        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin: 3rem 0;
        }
        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            text-align: center;
        }
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="hero">
            <h1>🎯 Habit Tracker</h1>
            <p>Track your daily habits, visualize your progress, and build better routines with AI-powered insights</p>
            <div class="hero-buttons">
                <a href="pages/register.php" class="btn btn-primary" style="background: white; color: #667eea; font-weight: 600;">Get Started Free</a>
                <a href="pages/login.php" class="btn btn-secondary" style="border: 2px solid white;">Login</a>
            </div>
        </div>
        
        <div class="feature-grid">
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Track Progress</h3>
                <p>Monitor your daily habits and see your consistency over time</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🤖</div>
                <h3>AI Insights</h3>
                <p>Get personalized recommendations powered by Claude AI</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔥</div>
                <h3>Build Streaks</h3>
                <p>Stay motivated by maintaining daily streaks for your habits</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">📈</div>
                <h3>Visual Analytics</h3>
                <p>View weekly and monthly summaries of your progress</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>Secure & Private</h3>
                <p>Your data is protected with OWASP security standards</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">✨</div>
                <h3>Simple & Clean</h3>
                <p>Intuitive interface that helps you focus on what matters</p>
            </div>
        </div>
    </div>
</body>
</html>