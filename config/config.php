<?php
/**
 * Application Configuration
 * BG Technologies Equipment Tracking System
 */

// Prevent direct access
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'u822771143_bgtech_trackin');
define('DB_USER', 'u822771143_bgtech_track');
define('DB_PASS', 'Tr@cking.2026');
define('DB_CHARSET', 'utf8mb4');

// Application settings
define('APP_NAME', 'BG Technologies Equipment Tracker');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'https://your-domain.com'); // Update for production

// Session settings
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'bg_tracking_session');

// Timezone
date_default_timezone_set('America/New_York');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Equipment status options with colors
define('EQUIPMENT_STATUSES', [
    'IN_TRANSIT' => ['label' => 'In Transit', 'color' => '#3B82F6', 'bg' => '#DBEAFE'],
    'RECEIVED' => ['label' => 'Received', 'color' => '#10B981', 'bg' => '#D1FAE5'],
    'INSTALLING' => ['label' => 'Installing', 'color' => '#F59E0B', 'bg' => '#FEF3C7'],
    'READY_FOR_DELIVERY' => ['label' => 'Ready for Delivery', 'color' => '#8B5CF6', 'bg' => '#EDE9FE'],
    'OUT_FOR_DELIVERY' => ['label' => 'Out for Delivery', 'color' => '#EC4899', 'bg' => '#FCE7F3'],
    'DELIVERED' => ['label' => 'Delivered', 'color' => '#059669', 'bg' => '#A7F3D0']
]);

// Deliver To options
define('DELIVER_TO_OPTIONS', [
    'Claudia Exposito',
    'Yarell Ramos',
    'Omar Rodriguez',
    'Other'
]);

// Default installer
define('DEFAULT_INSTALLER', 'Joe Vega');
