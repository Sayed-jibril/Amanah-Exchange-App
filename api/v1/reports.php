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

if($method == 'GET') {
    $type = $_GET['type'] ?? 'transactions';
    $from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
    $to = $_GET['to'] ?? date('Y-m-d');
    $format = $_GET['format'] ?? 'json';
    
    switch($type) {
        case 'transactions':
            // Transaction report
            $sql = "SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as transactions,
                        SUM(amount_sek) as volume_sek,
                        SUM(amount_try) as volume_try,
                        AVG(exchange_rate_used) as avg_rate,
                        SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                    FROM transactions 
                    WHERE DATE(created_at) BETWEEN ? AND ?
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$from, $to]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Summary
            $summary_sql = "SELECT 
                                COUNT(*) as total_transactions,
                                COALESCE(SUM(amount_sek), 0) as total_volume,
                                COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_sek END), 0) as paid_volume
                            FROM transactions 
                            WHERE DATE(created_at) BETWEEN ? AND ?";
            
            $stmt = $db->prepare($summary_sql);
            $stmt->execute([$from, $to]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            break;
            
        case 'revenue':
            // Revenue report
            $sql = "SELECT 
                        DATE_FORMAT(created_at, '%Y-%m') as month,
                        COUNT(*) as transactions,
                        SUM(amount_sek) as revenue_sek,
                        SUM(amount_try) as revenue_try
                    FROM transactions 
                    WHERE status = 'paid'
                    AND DATE(created_at) BETWEEN ? AND ?
                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                    ORDER BY month DESC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$from, $to]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Summary
            $summary_sql = "SELECT 
                                COALESCE(SUM(amount_sek), 0) as total_revenue,
                                COUNT(*) as total_transactions,
                                AVG(amount_sek) as avg_transaction
                            FROM transactions 
                            WHERE status = 'paid'
                            AND DATE(created_at) BETWEEN ? AND ?";
            
            $stmt = $db->prepare($summary_sql);
            $stmt->execute([$from, $to]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            break;
            
        case 'users':
            // User report
            $sql = "SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as new_users,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                    FROM users 
                    WHERE DATE(created_at) BETWEEN ? AND ?
                    GROUP BY DATE(created_at)
                    ORDER BY date DESC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$from, $to]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Summary
            $summary_sql = "SELECT 
                                COUNT(*) as total_users,
                                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_users
                            FROM users 
                            WHERE DATE(created_at) BETWEEN ? AND ?";
            
            $stmt = $db->prepare($summary_sql);
            $stmt->execute([$from, $to]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            break;
            
        case 'reconciliation':
            // Reconciliation report
            $sql = "SELECT 
                        bs.id,
                        bs.file_name,
                        bs.uploaded_at,
                        bs.matched_count,
                        bs.unmatched_count,
                        u.full_name as uploaded_by
                    FROM bank_statements bs
                    LEFT JOIN users u ON bs.uploaded_by = u.id
                    WHERE DATE(bs.uploaded_at) BETWEEN ? AND ?
                    ORDER BY bs.uploaded_at DESC";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$from, $to]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Summary
            $summary_sql = "SELECT 
                                COUNT(*) as total_statements,
                                SUM(matched_count) as total_matched,
                                SUM(unmatched_count) as total_unmatched
                            FROM bank_statements 
                            WHERE DATE(uploaded_at) BETWEEN ? AND ?";
            
            $stmt = $db->prepare($summary_sql);
            $stmt->execute([$from, $to]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
            
            break;
    }
    
    $response['success'] = true;
    $response['data'] = $data;
    $response['summary'] = $summary;
    $response['meta'] = [
        'type' => $type,
        'from' => $from,
        'to' => $to,
        'generated_at' => date('Y-m-d H:i:s')
    ];
}

echo json_encode($response);
?>