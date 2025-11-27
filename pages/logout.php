<?php
/**
 * User Logout
 * SECURITY: Properly destroys session and prevents session fixation
 */

define('APP_ACCESS', true);
require_once '../includes/security.php';

startSecureSession();

// SECURITY: Destroy session completely
logoutUser();

// Redirect to login
header('Location: login.php?message=logged_out');
exit;