<?php
// config/app.php - Base URL Configuration

// Detect if running locally or on server
$is_localhost = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1']);
$script_name = $_SERVER['SCRIPT_NAME'] ?? '';
$script_dir = str_replace('\\', '/', dirname($script_name));

// Remove 'config' from path if we're in config folder
$script_dir = str_replace('/config', '', $script_dir);

// Define base path (your installation folder)
define('BASE_PATH', $script_dir);

// Define base URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . $host . BASE_PATH);

// Define asset URL
define('ASSETS_URL', BASE_URL . '/assets');

// For debugging
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', true);
}

// Auto-detect and fix common issues
if (BASE_PATH == '' || BASE_PATH == '/') {
    // Running at root
    define('SITE_ROOT', '');
} else {
    // Running in subfolder
    define('SITE_ROOT', BASE_PATH);
}
?>