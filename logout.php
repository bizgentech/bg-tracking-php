<?php
/**
 * Logout Page
 * BG Technologies Equipment Tracking System
 */

require_once __DIR__ . '/includes/auth.php';

// Logout user and destroy session
logoutUser();

// Redirect to login page
header('Location: /index.php');
exit;
