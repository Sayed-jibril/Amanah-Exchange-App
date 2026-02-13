<?php
// config/init.php - Global initialization

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load configurations
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/../includes/functions.php';

// Set timezone
date_default_timezone_set('Europe/Istanbul');

// Error reporting
if (defined('APP_DEBUG') && APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Fix for backward compatibility
if (!function_exists('site_url')) {
    function site_url($path = '') {
        return '/exchange-system/' . ltrim($path, '/');
    }
}

if (!function_exists('redirect')) {
    function redirect($path = '') {
        header('Location: ' . site_url($path));
        exit();
    }
}
?>