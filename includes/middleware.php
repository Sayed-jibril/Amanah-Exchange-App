<?php
// Middleware for access control
require_once 'auth.php';

// Check if user is active
function checkUserStatus() {
    if(!isLoggedIn()) return;
    
    $db = (new Database())->getConnection();
    $query = "SELECT status FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_SESSION['user_id']);
    $stmt->execute();
    
    $status = $stmt->fetchColumn();
    
    if($status != 'active') {
        session_destroy();
        header('Location: /index.php?error=account_' . $status);
        exit();
    }
}

// CSRF Protection
function generateCSRFToken() {
    if(!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if(!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die('CSRF token validation failed');
    }
}

// Rate limiting
function checkRateLimit($action, $max_attempts = 5, $time_window = 300) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $key = "rate_limit_{$action}_{$ip}";
    
    $attempts = $_SESSION[$key]['attempts'] ?? 0;
    $first_attempt = $_SESSION[$key]['first_attempt'] ?? time();
    
    if($attempts >= $max_attempts && (time() - $first_attempt) < $time_window) {
        die('Too many attempts. Please try again later.');
    }
    
    $_SESSION[$key]['attempts'] = $attempts + 1;
    $_SESSION[$key]['first_attempt'] = $first_attempt;
}
?>