<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Admin only
if(!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit();
}

$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => ''];

switch($method) {
    case 'GET':
        // Get unmatched transactions
        if(isset($_GET['unmatched'])) {
            $stmt = $db->query("SELECT bt.*, bs.file_name 
                               FROM bank_transactions bt 
                               JOIN bank_statements bs ON bt.statement_id = bs.id 
                               WHERE bt.matched_transaction_id IS NULL 
                               ORDER BY bt.transaction_date DESC 
                               LIMIT 100");
            $unmatched = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $unmatched;
            $response['count'] = count($unmatched);
        }
        
        // Get statements
        elseif(isset($_GET['statements'])) {
            $stmt = $db->query("SELECT bs.*, u.full_name as uploaded_by_name 
                               FROM bank_statements bs 
                               LEFT JOIN users u ON bs.uploaded_by = u.id 
                               ORDER BY bs.uploaded_at DESC 
                               LIMIT 50");
            $statements = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $statements;
        }
        
        // Get statement details
        elseif(isset($_GET['statement_id'])) {
            $stmt = $db->prepare("SELECT * FROM bank_statements WHERE id = ?");
            $stmt->execute([$_GET['statement_id']]);
            $statement = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($statement) {
                $stmt2 = $db->prepare("SELECT bt.*, t.reference_code, t.user_id 
                                      FROM bank_transactions bt 
                                      LEFT JOIN transactions t ON bt.matched_transaction_id = t.id 
                                      WHERE bt.statement_id = ? 
                                      ORDER BY bt.transaction_date DESC");
                $stmt2->execute([$_GET['statement_id']]);
                $transactions = $stmt2->fetchAll(PDO::FETCH_ASSOC);
                
                $response['success'] = true;
                $response['data'] = $statement;
                $response['transactions'] = $transactions;
            }
        }
        break;
        
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $input['action'] ?? '';
        
        // Manual match
        if($action == 'match') {
            $bank_txn_id = $input['bank_txn_id'] ?? 0;
            $transaction_id = $input['transaction_id'] ?? 0;
            
            // Verify bank transaction
            $stmt = $db->prepare("SELECT * FROM bank_transactions WHERE id = ? AND matched_transaction_id IS NULL");
            $stmt->execute([$bank_txn_id]);
            $bank_txn = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$bank_txn) {
                $response['message'] = 'Bank transaction not found or already matched';
                break;
            }
            
            // Verify transaction
            $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND status = 'pending'");
            $stmt->execute([$transaction_id]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if(!$transaction) {
                $response['message'] = 'Transaction not found or not pending';
                break;
            }
            
            // Amount validation
            if(abs($bank_txn['amount'] - $transaction['amount_sek']) > 0.01) {
                $response['message'] = 'Amount mismatch';
                break;
            }
            
            $db->beginTransaction();
            
            try {
                // Update bank transaction
                $stmt = $db->prepare("UPDATE bank_transactions SET matched_transaction_id = ?, match_confidence = 'manual' WHERE id = ?");
                $stmt->execute([$transaction_id, $bank_txn_id]);
                
                // Update transaction
                $stmt = $db->prepare("UPDATE transactions SET status = 'paid', paid_at = NOW() WHERE id = ?");
                $stmt->execute([$transaction_id]);
                
                // Add notification
                addNotification($transaction['user_id'], 'Transaction Matched', 
                              "Transaction #{$transaction['reference_code']} has been matched and approved", 'success');
                
                $db->commit();
                
                $response['success'] = true;
                $response['message'] = 'Transaction matched successfully';
            } catch(Exception $e) {
                $db->rollBack();
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        
        // Upload statement
        elseif($action == 'upload') {
            // Handle file upload
            if(isset($_FILES['statement'])) {
                $upload = uploadFile($_FILES['statement'], 'statements');
                
                if($upload['success']) {
                    $file_name = $_FILES['statement']['name'];
                    $file_path = 'assets/uploads/statements/' . $upload['filename'];
                    $file_type = strtoupper(pathinfo($file_name, PATHINFO_EXTENSION));
                    $file_size = $_FILES['statement']['size'];
                    
                    $stmt = $db->prepare("INSERT INTO bank_statements (file_name, file_path, file_type, file_size, uploaded_by) 
                                         VALUES (?, ?, ?, ?, ?)");
                    
                    if($stmt->execute([$file_name, $file_path, $file_type, $file_size, $_SESSION['user_id']])) {
                        $statement_id = $db->lastInsertId();
                        
                        $response['success'] = true;
                        $response['message'] = 'File uploaded successfully';
                        $response['statement_id'] = $statement_id;
                        
                        // Process CSV automatically
                        if($file_type == 'CSV') {
                            // Trigger CSV processing
                            $response['process'] = true;
                        }
                    }
                } else {
                    $response['message'] = $upload['message'];
                }
            }
        }
        break;
}

echo json_encode($response);
?>