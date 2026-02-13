<?php
// includes/auth.php - FIXED VERSION

// Only start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'user';
}

function requireLogin() {
    if(!isLoggedIn()) {
        redirect('index.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if(!isAdmin()) {
        redirect('user/dashboard.php');
        exit();
    }
}

function requireUser() {
    requireLogin();
    if(!isUser()) {
        redirect('admin/dashboard.php');
        exit();
    }
}

function login($email, $password) {
    $db = (new Database())->getConnection();
    
    $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if(password_verify($password, $user['password_hash'])) {
            if($user['status'] == 'active') {
                // Start session if not already started
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                
                // Update last login
                $update = "UPDATE users SET last_login = NOW() WHERE id = :id";
                $stmt2 = $db->prepare($update);
                $stmt2->bindParam(':id', $user['id']);
                $stmt2->execute();
                
                return ['success' => true, 'role' => $user['role']];
            } else {
                return ['success' => false, 'message' => 'Account is ' . $user['status']];
            }
        }
    }
    return ['success' => false, 'message' => 'Invalid credentials'];
}

function logout() {
    // Clear all session data
    $_SESSION = array();
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time()-3600, '/');
    }
    
    // Destroy the session
    session_destroy();
    
    redirect('index.php');
    exit();
}

function getCurrentUser() {
    if(!isLoggedIn()) return null;
    
    $db = (new Database())->getConnection();
    $query = "SELECT id, full_name, email, phone, role, status, created_at, profile_pic, last_login 
              FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $_SESSION['user_id']);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>