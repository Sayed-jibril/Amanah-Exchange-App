<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();

// Mark all as read
if(isset($_GET['all'])) {
    $query = "UPDATE notifications SET is_read = TRUE WHERE user_id = :user_id AND is_read = FALSE";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    
    logActivity($user['id'], 'MARK_ALL_READ', 'notification', 0);
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
    exit();
}

// Mark single as read
if(isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Verify notification belongs to user
    $query = "UPDATE notifications SET is_read = TRUE WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
}

// Redirect back
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
exit();
?>