<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if(!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();
$response = ['success' => false, 'message' => ''];

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    $file = $_FILES['csv_file'];
    
    // Validate file type
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if($extension != 'csv') {
        $response['message'] = 'Please upload a CSV file';
        echo json_encode($response);
        exit();
    }
    
    // Validate file size (max 10MB)
    if($file['size'] > 10 * 1024 * 1024) {
        $response['message'] = 'File size exceeds 10MB limit';
        echo json_encode($response);
        exit();
    }
    
    // Save file
    $upload = uploadFile($file, 'statements');
    
    if(!$upload['success']) {
        $response['message'] = $upload['message'];
        echo json_encode($response);
        exit();
    }
    
    $file_path = __DIR__ . '/../assets/uploads/statements/' . $upload['filename'];
    
    // Parse CSV
    $transactions = [];
    $row = 0;
    
    if(($handle = fopen($file_path, "r")) !== FALSE) {
        while(($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row++;
            
            // Skip header row
            if($row == 1) {
                // Try to detect column positions
                $headers = array_map('strtolower', $data);
                $date_col = array_search('date', $headers);
                $amount_col = array_search('amount', $headers);
                $desc_col = array_search('description', $headers);
                $ref_col = array_search('reference', $headers);
                
                if($date_col === false) $date_col = 0;
                if($amount_col === false) $amount_col = 1;
                if($desc_col === false) $desc_col = 2;
                if($ref_col === false) $ref_col = 3;
                
                continue;
            }
            
            // Extract data
            $date = isset($data[$date_col]) ? date('Y-m-d', strtotime($data[$date_col])) : null;
            $amount = isset($data[$amount_col]) ? floatval($data[$amount_col]) : 0;
            $description = isset($data[$desc_col]) ? $data[$desc_col] : '';
            $reference = isset($data[$ref_col]) ? extractReference($data[$ref_col]) : extractReference($description);
            
            if($date && $amount > 0) {
                $transactions[] = [
                    'date' => $date,
                    'amount' => $amount,
                    'description' => $description,
                    'reference' => $reference,
                    'row' => $row
                ];
            }
        }
        fclose($handle);
    }
    
    // Save to database
    $db->beginTransaction();
    
    try {
        // Create bank statement record
        $stmt = $db->prepare("INSERT INTO bank_statements (file_name, file_path, file_type, file_size, uploaded_by) 
                              VALUES (:name, :path, 'CSV', :size, :user)");
        $stmt->execute([
            ':name' => $file['name'],
            ':path' => 'assets/uploads/statements/' . $upload['filename'],
            ':size' => $file['size'],
            ':user' => $_SESSION['user_id']
        ]);
        
        $statement_id = $db->lastInsertId();
        
        $matched = 0;
        $unmatched = 0;
        
        // Insert bank transactions
        foreach($transactions as $txn) {
            $stmt = $db->prepare("INSERT INTO bank_transactions 
                                  (statement_id, transaction_date, amount, description, extracted_reference) 
                                  VALUES (:sid, :date, :amount, :desc, :ref)");
            $stmt->execute([
                ':sid' => $statement_id,
                ':date' => $txn['date'],
                ':amount' => $txn['amount'],
                ':desc' => $txn['description'],
                ':ref' => $txn['reference']
            ]);
            
            $bank_txn_id = $db->lastInsertId();
            
            // Try to match
            if(!empty($txn['reference'])) {
                $match = matchTransaction($txn['reference'], $txn['amount']);
                if($match) {
                    $update = $db->prepare("UPDATE bank_transactions SET matched_transaction_id = :txn_id, match_confidence = 'auto' WHERE id = :id");
                    $update->execute([':txn_id' => $match, ':id' => $bank_txn_id]);
                    
                    $upd = $db->prepare("UPDATE transactions SET status = 'paid', paid_at = NOW() WHERE id = :id");
                    $upd->execute([':id' => $match]);
                    
                    $matched++;
                } else {
                    $unmatched++;
                }
            } else {
                $unmatched++;
            }
        }
        
        // Update statement stats
        $stmt = $db->prepare("UPDATE bank_statements SET processed = TRUE, matched_count = :matched, unmatched_count = :unmatched WHERE id = :id");
        $stmt->execute([
            ':matched' => $matched,
            ':unmatched' => $unmatched,
            ':id' => $statement_id
        ]);
        
        $db->commit();
        
        $response['success'] = true;
        $response['message'] = "CSV processed successfully!";
        $response['data'] = [
            'statement_id' => $statement_id,
            'total_transactions' => count($transactions),
            'matched' => $matched,
            'unmatched' => $unmatched,
            'transactions' => array_slice($transactions, 0, 10) // First 10 for preview
        ];
        
    } catch(Exception $e) {
        $db->rollBack();
        $response['message'] = 'Database error: ' . $e->getMessage();
    }
    
} else {
    $response['message'] = 'No file uploaded';
}

echo json_encode($response);

// Helper function to extract reference code
function extractReference($text) {
    preg_match('/S2T-\d{8}-\d{6}/', $text, $matches);
    return $matches[0] ?? '';
}

// Helper function to match transaction
function matchTransaction($reference, $amount) {
    global $db;
    
    $query = "SELECT id FROM transactions 
              WHERE reference_code = :ref 
              AND amount_sek = :amount 
              AND status = 'pending'
              LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([':ref' => $reference, ':amount' => $amount]);
    
    return $stmt->fetchColumn();
}
?>