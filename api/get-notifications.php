<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if(!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$last_check = $_GET['last_check'] ?? date('Y-m-d H:i:s', strtotime('-1 hour'));

// Get unread notifications
$query = "SELECT * FROM notifications 
          WHERE user_id = :user_id 
          AND is_read = FALSE 
          AND created_at > :last_check
          ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->bindParam(':last_check', $last_check);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread count
$query = "SELECT COUNT(*) FROM notifications 
          WHERE user_id = :user_id AND is_read = FALSE";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$unread_count = $stmt->fetchColumn();

$response = [
    'success' => true,
    'notifications' => $notifications,
    'unread_count' => $unread_count,
    'timestamp' => date('Y-m-d H:i:s')
];

echo json_encode($response);
?>