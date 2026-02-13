<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Must be logged in
if(!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit();
}

$db = (new Database())->getConnection();
$response = ['success' => false, 'message' => ''];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaction_id = $_POST['transaction_id'] ?? 0;
    
    // Verify transaction belongs to user
    $query = "SELECT * FROM transactions WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $transaction_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$transaction) {
        $response['message'] = 'Transaction not found';
        echo json_encode($response);
        exit();
    }
    
    if($transaction['status'] != 'pending') {
        $response['message'] = 'Cannot upload receipt for ' . $transaction['status'] . ' transaction';
        echo json_encode($response);
        exit();
    }
    
    // Handle file upload
    if(isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
        $upload = uploadFile($_FILES['receipt'], 'receipts');
        
        if($upload['success']) {
            // Update transaction with receipt file
            $update = "UPDATE transactions SET receipt_file = :file WHERE id = :id";
            $stmt = $db->prepare($update);
            $stmt->bindParam(':file', $upload['filename']);
            $stmt->bindParam(':id', $transaction_id);
            
            if($stmt->execute()) {
                // Add notification for admin
                $admin_query = "SELECT id FROM users WHERE role = 'admin'";
                $admin_stmt = $db->prepare($admin_query);
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach($admins as $admin_id) {
                    addNotification($admin_id, 'Receipt Uploaded', 
                                  "User uploaded receipt for transaction {$transaction['reference_code']}", 'info');
                }
                
                addNotification($_SESSION['user_id'], 'Receipt Uploaded', 
                              "Receipt uploaded successfully for transaction {$transaction['reference_code']}", 'success');
                
                logActivity($_SESSION['user_id'], 'UPLOAD_RECEIPT', 'transaction', $transaction_id,
                           null, json_encode(['file' => $upload['filename']]));
                
                $response['success'] = true;
                $response['message'] = 'Receipt uploaded successfully';
                $response['filename'] = $upload['filename'];
                $response['reference'] = $transaction['reference_code'];
            } else {
                $response['message'] = 'Failed to update transaction';
            }
        } else {
            $response['message'] = $upload['message'];
        }
    } else {
        $error = $_FILES['receipt']['error'] ?? 'No file uploaded';
        $response['message'] = 'File upload error: ' . $error;
    }
}

echo json_encode($response);
?>