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
    $action = $_POST['action'] ?? '';
    
    // Manual match transaction
    if($action == 'manual_match') {
        $bank_txn_id = $_POST['bank_txn_id'] ?? 0;
        $transaction_id = $_POST['transaction_id'] ?? 0;
        
        // Verify bank transaction exists and is unmatched
        $check = "SELECT * FROM bank_transactions WHERE id = :id AND matched_transaction_id IS NULL";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':id', $bank_txn_id);
        $stmt->execute();
        $bank_txn = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$bank_txn) {
            $response['message'] = 'Bank transaction not found or already matched';
            echo json_encode($response);
            exit();
        }
        
        // Verify transaction exists and is pending
        $check = "SELECT * FROM transactions WHERE id = :id AND status = 'pending'";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':id', $transaction_id);
        $stmt->execute();
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$transaction) {
            $response['message'] = 'Transaction not found or not pending';
            echo json_encode($response);
            exit();
        }
        
        // Verify amount matches
        if(abs($bank_txn['amount'] - $transaction['amount_sek']) > 0.01) {
            $response['message'] = 'Amount mismatch: Bank has ' . $bank_txn['amount'] . ' SEK, Transaction has ' . $transaction['amount_sek'] . ' SEK';
            echo json_encode($response);
            exit();
        }
        
        // Perform match
        $db->beginTransaction();
        
        try {
            // Update bank transaction
            $update1 = "UPDATE bank_transactions SET matched_transaction_id = :txn_id, match_confidence = 'manual' WHERE id = :id";
            $stmt1 = $db->prepare($update1);
            $stmt1->bindParam(':txn_id', $transaction_id);
            $stmt1->bindParam(':id', $bank_txn_id);
            $stmt1->execute();
            
            // Update transaction
            $update2 = "UPDATE transactions SET status = 'paid', paid_at = NOW() WHERE id = :id";
            $stmt2 = $db->prepare($update2);
            $stmt2->bindParam(':id', $transaction_id);
            $stmt2->execute();
            
            // Add notification
            addNotification($transaction['user_id'], 'Transaction Matched', 
                          "Your transaction {$transaction['reference_code']} has been matched and approved.", 'success');
            
            // Log activity
            logActivity($_SESSION['user_id'], 'MANUAL_MATCH', 'transaction', $transaction_id,
                       null, json_encode(['bank_txn_id' => $bank_txn_id]));
            
            $db->commit();
            
            $response['success'] = true;
            $response['message'] = 'Transaction matched successfully';
            $response['reference'] = $transaction['reference_code'];
            
        } catch(Exception $e) {
            $db->rollBack();
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
    }
    
    // Auto-match suggestions
    elseif($action == 'get_suggestions') {
        $bank_txn_id = $_POST['bank_txn_id'] ?? 0;
        
        // Get bank transaction
        $query = "SELECT * FROM bank_transactions WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $bank_txn_id);
        $stmt->execute();
        $bank_txn = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($bank_txn) {
            // Find potential matches
            $ref = $bank_txn['extracted_reference'];
            $amount = $bank_txn['amount'];
            
            $suggestions = [];
            
            // Try exact reference match
            if(!empty($ref)) {
                $query = "SELECT t.*, u.full_name, u.email 
                         FROM transactions t 
                         JOIN users u ON t.user_id = u.id 
                         WHERE t.reference_code = :ref 
                         AND t.status = 'pending'
                         AND t.amount_sek BETWEEN :amount - 1 AND :amount + 1";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':ref', $ref);
                $stmt->bindParam(':amount', $amount);
                $stmt->execute();
                $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            // If no exact match, try amount and date
            if(empty($suggestions)) {
                $date_from = date('Y-m-d', strtotime($bank_txn['transaction_date'] . ' -2 days'));
                $date_to = date('Y-m-d', strtotime($bank_txn['transaction_date'] . ' +2 days'));
                
                $query = "SELECT t.*, u.full_name, u.email 
                         FROM transactions t 
                         JOIN users u ON t.user_id = u.id 
                         WHERE t.status = 'pending'
                         AND t.amount_sek BETWEEN :amount - 1 AND :amount + 1
                         AND DATE(t.created_at) BETWEEN :date_from AND :date_to
                         LIMIT 5";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':amount', $amount);
                $stmt->bindParam(':date_from', $date_from);
                $stmt->bindParam(':date_to', $date_to);
                $stmt->execute();
                $suggestions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
            
            $response['success'] = true;
            $response['suggestions'] = $suggestions;
        } else {
            $response['message'] = 'Bank transaction not found';
        }
    }
    
    // Search transactions for manual match
    elseif($action == 'search_transactions') {
        $search = $_POST['search'] ?? '';
        $amount = $_POST['amount'] ?? 0;
        
        $query = "SELECT t.*, u.full_name, u.email 
                 FROM transactions t 
                 JOIN users u ON t.user_id = u.id 
                 WHERE t.status = 'pending'
                 AND (t.reference_code LIKE :search OR u.full_name LIKE :search OR u.email LIKE :search)";
        
        if($amount > 0) {
            $query .= " AND t.amount_sek BETWEEN :amount - 1 AND :amount + 1";
        }
        
        $query .= " LIMIT 10";
        
        $stmt = $db->prepare($query);
        $search_param = "%$search%";
        $stmt->bindParam(':search', $search_param);
        
        if($amount > 0) {
            $stmt->bindParam(':amount', $amount);
        }
        
        $stmt->execute();
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $response['success'] = true;
        $response['transactions'] = $transactions;
    }
}

echo json_encode($response);
?>