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
$reference = $_GET['ref'] ?? '';

if(empty($reference)) {
    echo json_encode(['success' => false, 'message' => 'Reference code is required']);
    exit();
}

// Check if reference exists and get transaction details
$query = "SELECT t.*, u.full_name, u.email 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE t.reference_code = :ref";

// If user is not admin, only show their own transactions
if(!isAdmin()) {
    $query .= " AND t.user_id = :user_id";
}

$stmt = $db->prepare($query);
$stmt->bindParam(':ref', $reference);

if(!isAdmin()) {
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
}

$stmt->execute();

if($stmt->rowCount() > 0) {
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'exists' => true,
        'transaction' => [
            'id' => $transaction['id'],
            'reference_code' => $transaction['reference_code'],
            'amount_sek' => $transaction['amount_sek'],
            'amount_try' => $transaction['amount_try'],
            'status' => $transaction['status'],
            'created_at' => $transaction['created_at'],
            'user_name' => $transaction['full_name'],
            'user_email' => $transaction['email']
        ]
    ]);
} else {
    echo json_encode([
        'success' => true,
        'exists' => false,
        'message' => 'Transaction reference not found'
    ]);
}
?>