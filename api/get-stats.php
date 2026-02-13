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
$period = $_GET['period'] ?? 'today';

$response = ['success' => true];

// Get transaction stats
if(isAdmin()) {
    // Admin stats
    if($period == 'today') {
        $date = date('Y-m-d');
        $query = "SELECT 
                    COUNT(*) as transactions,
                    COALESCE(SUM(amount_sek), 0) as volume,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending
                  FROM transactions 
                  WHERE DATE(created_at) = :date";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':date', $date);
        $stmt->execute();
        $response['stats'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get pending users
        $query = "SELECT COUNT(*) as pending_users FROM users WHERE status = 'pending'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $response['pending_users'] = $stmt->fetchColumn();
        
    } elseif($period == 'week') {
        $query = "SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as count,
                    SUM(amount_sek) as volume
                  FROM transactions 
                  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  GROUP BY DATE(created_at)";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $response['chart_data'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    // User stats
    if($period == 'overview') {
        $query = "SELECT 
                    COUNT(*) as total_transactions,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_sek END), 0) as total_sent,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_try END), 0) as total_received,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count
                  FROM transactions 
                  WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $response['stats'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get recent transactions
        $query = "SELECT * FROM transactions 
                  WHERE user_id = :user_id 
                  ORDER BY created_at DESC 
                  LIMIT 5";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $response['recent'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Get current rate
$response['current_rate'] = getCurrentExchangeRate();

echo json_encode($response);
?>