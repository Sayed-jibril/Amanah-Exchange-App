<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check authentication
if(!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => ''];

// Get transaction ID from URL
$path = explode('/', $_SERVER['PATH_INFO'] ?? '');
$transaction_id = $path[1] ?? null;

switch($method) {
    case 'GET':
        if($transaction_id) {
            // Get single transaction
            $sql = "SELECT t.*, u.full_name, u.email 
                    FROM transactions t 
                    JOIN users u ON t.user_id = u.id 
                    WHERE t.id = ?";
            
            if(!isAdmin()) {
                $sql .= " AND t.user_id = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$transaction_id, $_SESSION['user_id']]);
            } else {
                $stmt = $db->prepare($sql);
                $stmt->execute([$transaction_id]);
            }
            
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($transaction) {
                // Get bank match if any
                $stmt2 = $db->prepare("SELECT * FROM bank_transactions WHERE matched_transaction_id = ?");
                $stmt2->execute([$transaction_id]);
                $bank_match = $stmt2->fetch(PDO::FETCH_ASSOC);
                
                $response['success'] = true;
                $response['data'] = $transaction;
                $response['bank_match'] = $bank_match;
            } else {
                $response['message'] = 'Transaction not found';
            }
        } else {
            // List transactions
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 20;
            $offset = ($page - 1) * $limit;
            $status = $_GET['status'] ?? '';
            $date_from = $_GET['date_from'] ?? '';
            $date_to = $_GET['date_to'] ?? '';
            
            $params = [];
            $where = [];
            
            if(!isAdmin()) {
                $where[] = "t.user_id = ?";
                $params[] = $_SESSION['user_id'];
            }
            
            if(!empty($status)) {
                $where[] = "t.status = ?";
                $params[] = $status;
            }
            
            if(!empty($date_from)) {
                $where[] = "DATE(t.created_at) >= ?";
                $params[] = $date_from;
            }
            
            if(!empty($date_to)) {
                $where[] = "DATE(t.created_at) <= ?";
                $params[] = $date_to;
            }
            
            $where_clause = !empty($where) ? "WHERE " . implode(' AND ', $where) : "";
            
            // Get total count
            $count_sql = "SELECT COUNT(*) FROM transactions t $where_clause";
            $stmt = $db->prepare($count_sql);
            $stmt->execute($params);
            $total = $stmt->fetchColumn();
            
            // Get transactions
            $sql = "SELECT t.*, u.full_name, u.email 
                    FROM transactions t 
                    JOIN users u ON t.user_id = u.id 
                    $where_clause 
                    ORDER BY t.created_at DESC 
                    LIMIT ? OFFSET ?";
            
            $params[] = $limit;
            $params[] = $offset;
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $transactions;
            $response['meta'] = [
                'page' => (int)$page,
                'limit' => (int)$limit,
                'total' => (int)$total,
                'pages' => ceil($total / $limit)
            ];
        }
        break;
        
    case 'POST':
        // Create new transaction
        $input = json_decode(file_get_contents('php://input'), true);
        
        $sender_name = $input['sender_name'] ?? '';
        $bank_name = $input['bank_name'] ?? '';
        $account_number = $input['account_number'] ?? '';
        $amount_sek = floatval($input['amount_sek'] ?? 0);
        
        // Validation
        $errors = [];
        if(empty($sender_name)) $errors[] = 'Sender name required';
        if(empty($bank_name)) $errors[] = 'Bank name required';
        if(empty($account_number)) $errors[] = 'Account number required';
        if($amount_sek <= 0) $errors[] = 'Invalid amount';
        
        // Check user status
        $stmt = $db->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $status = $stmt->fetchColumn();
        
        if($status != 'active') {
            $errors[] = 'Account not active';
        }
        
        if(empty($errors)) {
            $current_rate = getCurrentExchangeRate();
            $amount_try = $amount_sek * $current_rate;
            $reference_code = generateReferenceCode();
            
            $sql = "INSERT INTO transactions (user_id, sender_name, bank_name, account_number, 
                    amount_sek, exchange_rate_used, amount_try, reference_code) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $db->prepare($sql);
            $success = $stmt->execute([
                $_SESSION['user_id'],
                $sender_name,
                $bank_name,
                $account_number,
                $amount_sek,
                $current_rate,
                $amount_try,
                $reference_code
            ]);
            
            if($success) {
                $transaction_id = $db->lastInsertId();
                
                // Add notification
                addNotification($_SESSION['user_id'], 'Transaction Created', 
                              "Transaction #$reference_code created successfully", 'success');
                
                $response['success'] = true;
                $response['message'] = 'Transaction created successfully';
                $response['data'] = [
                    'transaction_id' => $transaction_id,
                    'reference_code' => $reference_code,
                    'amount_sek' => $amount_sek,
                    'amount_try' => $amount_try,
                    'exchange_rate' => $current_rate
                ];
            }
        } else {
            $response['message'] = implode(', ', $errors);
        }
        break;
        
    case 'PUT':
        // Update transaction (admin only or pending user transaction)
        if(!$transaction_id) {
            $response['message'] = 'Transaction ID required';
            break;
        }
        
        // Check permissions
        if(!isAdmin()) {
            $stmt = $db->prepare("SELECT user_id, status FROM transactions WHERE id = ?");
            $stmt->execute([$transaction_id]);
            $txn = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$txn || $txn['user_id'] != $_SESSION['user_id'] || $txn['status'] != 'pending') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit();
            }
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $updates = [];
        $params = [];
        
        $allowed_fields = ['sender_name', 'bank_name', 'account_number'];
        if(isAdmin()) {
            $allowed_fields = array_merge($allowed_fields, ['status', 'admin_note']);
        }
        
        foreach($allowed_fields as $field) {
            if(isset($input[$field])) {
                $updates[] = "$field = ?";
                $params[] = $input[$field];
            }
        }
        
        if(!empty($updates)) {
            $params[] = $transaction_id;
            $sql = "UPDATE transactions SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            
            if($stmt->execute($params)) {
                // If status changed to paid, update paid_at
                if(isset($input['status']) && $input['status'] == 'paid') {
                    $stmt2 = $db->prepare("UPDATE transactions SET paid_at = NOW() WHERE id = ?");
                    $stmt2->execute([$transaction_id]);
                }
                
                $response['success'] = true;
                $response['message'] = 'Transaction updated successfully';
            }
        }
        break;
        
    case 'DELETE':
        // Cancel transaction (pending only)
        if(!$transaction_id) {
            $response['message'] = 'Transaction ID required';
            break;
        }
        
        // Check permissions
        if(!isAdmin()) {
            $stmt = $db->prepare("SELECT user_id, status FROM transactions WHERE id = ?");
            $stmt->execute([$transaction_id]);
            $txn = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$txn || $txn['user_id'] != $_SESSION['user_id'] || $txn['status'] != 'pending') {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit();
            }
        }
        
        $stmt = $db->prepare("UPDATE transactions SET status = 'rejected' WHERE id = ?");
        if($stmt->execute([$transaction_id])) {
            $response['success'] = true;
            $response['message'] = 'Transaction cancelled successfully';
        }
        break;
}

echo json_encode($response);
?>