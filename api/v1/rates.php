<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => ''];

switch($method) {
    case 'GET':
        // Get current rate
        if(isset($_GET['current'])) {
            $stmt = $db->query("SELECT * FROM exchange_rates ORDER BY id DESC LIMIT 1");
            $rate = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $rate;
        }
        
        // Get rate history
        elseif(isset($_GET['history'])) {
            $days = $_GET['days'] ?? 30;
            
            $stmt = $db->prepare("SELECT DATE(updated_at) as date, 
                                  AVG(rate) as avg_rate,
                                  MIN(rate) as min_rate,
                                  MAX(rate) as max_rate
                                  FROM exchange_rates 
                                  WHERE updated_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
                                  GROUP BY DATE(updated_at)
                                  ORDER BY date ASC");
            $stmt->execute([$days]);
            $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $history;
        }
        
        // Get rate statistics
        elseif(isset($_GET['stats'])) {
            $stmt = $db->query("SELECT 
                                COUNT(*) as total_updates,
                                MIN(rate) as min_rate,
                                MAX(rate) as max_rate,
                                AVG(rate) as avg_rate,
                                MAX(updated_at) as last_update
                                FROM exchange_rates");
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $stats;
        }
        break;
        
    case 'POST':
        // Update rate (admin only)
        if(!isAdmin()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit();
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $rate = floatval($input['rate'] ?? 0);
        $from_currency = $input['from_currency'] ?? 'SEK';
        $to_currency = $input['to_currency'] ?? 'TRY';
        
        if($rate <= 0) {
            $response['message'] = 'Invalid rate value';
        } else {
            // Get current rate for audit
            $stmt = $db->query("SELECT rate FROM exchange_rates ORDER BY id DESC LIMIT 1");
            $old_rate = $stmt->fetchColumn();
            
            // Insert new rate
            $stmt = $db->prepare("INSERT INTO exchange_rates (from_currency, to_currency, rate, updated_by) 
                                 VALUES (?, ?, ?, ?)");
            
            if($stmt->execute([$from_currency, $to_currency, $rate, $_SESSION['user_id']])) {
                logActivity($_SESSION['user_id'], 'UPDATE_RATE', 'exchange_rate', 
                           $db->lastInsertId(), 
                           json_encode(['rate' => $old_rate]), 
                           json_encode(['rate' => $rate, 'from' => $from_currency, 'to' => $to_currency]));
                
                $response['success'] = true;
                $response['message'] = 'Exchange rate updated successfully';
                $response['data'] = ['rate' => $rate];
            }
        }
        break;
}

echo json_encode($response);
?>