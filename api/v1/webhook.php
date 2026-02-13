<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/functions.php';

// Webhook endpoint for external services
$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => ''];

// Verify webhook secret
$headers = getallheaders();
$signature = $headers['X-Webhook-Signature'] ?? '';
$expected_signature = hash_hmac('sha256', file_get_contents('php://input'), getenv('WEBHOOK_SECRET') ?: 'secret');

if($signature !== $expected_signature) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Invalid signature']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$event = $input['event'] ?? '';

switch($event) {
    case 'exchange_rate.update':
        // Update exchange rate from external provider
        $rate = $input['data']['rate'] ?? 0;
        $from_currency = $input['data']['from'] ?? 'SEK';
        $to_currency = $input['data']['to'] ?? 'TRY';
        
        if($rate > 0) {
            $stmt = $db->prepare("INSERT INTO exchange_rates (from_currency, to_currency, rate) 
                                 VALUES (?, ?, ?)");
            $stmt->execute([$from_currency, $to_currency, $rate]);
            
            logActivity(0, 'WEBHOOK_RATE_UPDATE', 'exchange_rate', $db->lastInsertId(),
                       null, json_encode(['rate' => $rate, 'from' => $from_currency, 'to' => $to_currency]));
            
            $response['success'] = true;
            $response['message'] = 'Exchange rate updated via webhook';
        }
        break;
        
    case 'bank_statement.received':
        // Process bank statement from external system
        $transactions = $input['data']['transactions'] ?? [];
        $file_name = $input['data']['file_name'] ?? 'webhook_import_' . date('YmdHis') . '.csv';
        
        $db->beginTransaction();
        
        try {
            // Create statement record
            $stmt = $db->prepare("INSERT INTO bank_statements (file_name, file_path, file_type, uploaded_by) 
                                 VALUES (?, ?, 'CSV', ?)");
            $stmt->execute([$file_name, 'webhook/' . $file_name, 0]);
            $statement_id = $db->lastInsertId();
            
            $matched = 0;
            $unmatched = 0;
            
            foreach($transactions as $txn) {
                $date = $txn['date'] ?? date('Y-m-d');
                $amount = $txn['amount'] ?? 0;
                $description = $txn['description'] ?? '';
                $reference = extractReference($description);
                
                $stmt = $db->prepare("INSERT INTO bank_transactions 
                                      (statement_id, transaction_date, amount, description, extracted_reference) 
                                      VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$statement_id, $date, $amount, $description, $reference]);
                
                // Try to match
                if(!empty($reference)) {
                    $match = matchTransaction($reference, $amount);
                    if($match) {
                        $update = $db->prepare("UPDATE bank_transactions SET matched_transaction_id = ? WHERE id = ?");
                        $update->execute([$match, $db->lastInsertId()]);
                        
                        $upd = $db->prepare("UPDATE transactions SET status = 'paid', paid_at = NOW() WHERE id = ?");
                        $upd->execute([$match]);
                        
                        $matched++;
                    } else {
                        $unmatched++;
                    }
                }
            }
            
            // Update statement stats
            $stmt = $db->prepare("UPDATE bank_statements SET processed = TRUE, matched_count = ?, unmatched_count = ? WHERE id = ?");
            $stmt->execute([$matched, $unmatched, $statement_id]);
            
            $db->commit();
            
            $response['success'] = true;
            $response['message'] = 'Bank statement processed via webhook';
            $response['data'] = [
                'statement_id' => $statement_id,
                'matched' => $matched,
                'unmatched' => $unmatched
            ];
            
        } catch(Exception $e) {
            $db->rollBack();
            $response['message'] = 'Error processing webhook: ' . $e->getMessage();
        }
        break;
        
    case 'test':
        // Test webhook
        $response['success'] = true;
        $response['message'] = 'Webhook test successful';
        $response['data'] = [
            'timestamp' => date('Y-m-d H:i:s'),
            'received_data' => $input
        ];
        break;
        
    default:
        $response['message'] = 'Unknown event type';
        break;
}

echo json_encode($response);

// Helper functions
function extractReference($text) {
    preg_match('/S2T-\d{8}-\d{6}/', $text, $matches);
    return $matches[0] ?? '';
}

function matchTransaction($reference, $amount) {
    global $db;
    
    $stmt = $db->prepare("SELECT id FROM transactions 
                         WHERE reference_code = ? AND amount_sek = ? AND status = 'pending' LIMIT 1");
    $stmt->execute([$reference, $amount]);
    return $stmt->fetchColumn();
}
?>