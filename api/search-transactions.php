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
$query = $_GET['q'] ?? '';
$type = $_GET['type'] ?? 'all';

if(strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit();
}

$response = ['success' => true];

if(isAdmin()) {
    // Admin search - search all
    if($type == 'users' || $type == 'all') {
        $user_query = "SELECT id, full_name, email, phone, status, role, created_at 
                       FROM users 
                       WHERE full_name LIKE :search 
                       OR email LIKE :search 
                       OR phone LIKE :search
                       LIMIT 10";
        $stmt = $db->prepare($user_query);
        $search = "%$query%";
        $stmt->bindParam(':search', $search);
        $stmt->execute();
        $response['users'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if($type == 'transactions' || $type == 'all') {
        $txn_query = "SELECT t.*, u.full_name 
                      FROM transactions t 
                      JOIN users u ON t.user_id = u.id 
                      WHERE t.reference_code LIKE :search 
                      OR u.full_name LIKE :search 
                      OR u.email LIKE :search
                      LIMIT 10";
        $stmt = $db->prepare($txn_query);
        $search = "%$query%";
        $stmt->bindParam(':search', $search);
        $stmt->execute();
        $response['transactions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // User search - only their transactions
    $query = "SELECT * FROM transactions 
              WHERE user_id = :user_id 
              AND (reference_code LIKE :search OR sender_name LIKE :search)
              ORDER BY created_at DESC 
              LIMIT 10";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $search = "%$query%";
    $stmt->bindParam(':search', $search);
    $stmt->execute();
    $response['transactions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode($response);
?>