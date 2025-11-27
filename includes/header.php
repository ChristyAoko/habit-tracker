<?php
/**
 * Header Component
 * Common header for all authenticated pages
 */

// Ensure user is logged in
if (!isLoggedIn()) {
    return;
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<header class="main-header">
    <div class="header-content">
        <a href="dashboard.php" class="logo">🎯 Habit Tracker</a>
        <nav>
            <ul class="nav-menu">
                <li><a href="dashboard.php" <?php echo $currentPage === 'dashboard.php' ? 'style="color: var(--primary-color); font-weight: 600;"' : ''; ?>>Dashboard</a></li>
                <li><a href="add_habit.php">+ Add Habit</a></li>
                <li><a href="view_progress.php" <?php echo $currentPage === 'view_progress.php' ? 'style="color: var(--primary-color); font-weight: 600;"' : ''; ?>>Progress</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </div>
</header>

<?php
// Display session messages
if (isset($_SESSION['success_message'])) {
    echo '<div class="container"><div class="alert alert-success">' . escapeOutput($_SESSION['success_message']) . '</div></div>';
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    echo '<div class="container"><div class="alert alert-error">' . escapeOutput($_SESSION['error_message']) . '</div></div>';
    unset($_SESSION['error_message']);
}
?>