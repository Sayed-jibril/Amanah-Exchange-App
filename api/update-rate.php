<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Only admin can access
if(!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();
$response = ['success' => false, 'message' => ''];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $rate = floatval($_POST['rate'] ?? 0);
    $from_currency = $_POST['from_currency'] ?? 'SEK';
    $to_currency = $_POST['to_currency'] ?? 'TRY';
    
    // Validate rate
    if($rate <= 0) {
        $response['message'] = 'Rate must be greater than 0';
        echo json_encode($response);
        exit();
    }
    
    // Get current rate for audit log
    $query = "SELECT rate FROM exchange_rates ORDER BY id DESC LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $old_rate = $stmt->fetchColumn();
    
    // Insert new rate
    $query = "INSERT INTO exchange_rates (from_currency, to_currency, rate, updated_by) 
              VALUES (:from, :to, :rate, :user)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':from', $from_currency);
    $stmt->bindParam(':to', $to_currency);
    $stmt->bindParam(':rate', $rate);
    $stmt->bindParam(':user', $_SESSION['user_id']);
    
    if($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'API_UPDATE_RATE', 'exchange_rate', $db->lastInsertId(),
                   json_encode(['rate' => $old_rate]), json_encode(['rate' => $rate]));
        
        $response['success'] = true;
        $response['message'] = 'Exchange rate updated successfully';
        $response['rate'] = $rate;
        $response['formatted'] = "1 $from_currency = $rate $to_currency";
    } else {
        $response['message'] = 'Failed to update rate';
    }
}

// GET request - fetch current rate
elseif($_SERVER['REQUEST_METHOD'] == 'GET') {
    $current_rate = getCurrentExchangeRate();
    
    $query = "SELECT * FROM exchange_rates ORDER BY id DESC LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $rate_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $response['success'] = true;
    $response['rate'] = $current_rate;
    $response['from_currency'] = $rate_data['from_currency'] ?? 'SEK';
    $response['to_currency'] = $rate_data['to_currency'] ?? 'TRY';
    $response['updated_at'] = $rate_data['updated_at'] ?? date('Y-m-d H:i:s');
}

echo json_encode($response);
?>