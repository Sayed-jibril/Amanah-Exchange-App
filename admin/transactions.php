<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$success_alert = false;
$alert_data = [];
$error = '';

// Handle transaction approval/rejection
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $transaction_id = cleanInput($_POST['transaction_id']);
    $action = $_POST['action'];
    $admin_note = cleanInput($_POST['admin_note'] ?? '');
    
    // Get transaction details for notification
    $t_query = "SELECT t.*, u.full_name, u.email FROM transactions t 
                JOIN users u ON t.user_id = u.id 
                WHERE t.id = :id";
    $t_stmt = $db->prepare($t_query);
    $t_stmt->bindParam(':id', $transaction_id);
    $t_stmt->execute();
    $transaction = $t_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($action == 'approve') {
        $query = "UPDATE transactions SET status = 'paid', paid_at = NOW(), admin_note = :note WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':note', $admin_note);
        $stmt->bindParam(':id', $transaction_id);
        
        if($stmt->execute()) {
            addNotification($transaction['user_id'], 'Transaction Approved', 
                "Your transaction #{$transaction['reference_code']} has been approved and processed.", 'success');
            logActivity($_SESSION['user_id'], 'APPROVE_TRANSACTION', 'transaction', $transaction_id);
            
            $success_alert = true;
            $alert_data = [
                'type' => 'approve',
                'title' => 'Transaction Approved',
                'message' => "Transaction #{$transaction['reference_code']} has been approved successfully.",
                'transaction' => $transaction
            ];
        }
    } elseif($action == 'reject') {
        if(empty($admin_note)) {
            $error = 'Please provide a reason for rejection';
        } else {
            $query = "UPDATE transactions SET status = 'rejected', admin_note = :note WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':note', $admin_note);
            $stmt->bindParam(':id', $transaction_id);
            
            if($stmt->execute()) {
                addNotification($transaction['user_id'], 'Transaction Rejected', 
                    "Your transaction #{$transaction['reference_code']} has been rejected. Reason: {$admin_note}", 'danger');
                logActivity($_SESSION['user_id'], 'REJECT_TRANSACTION', 'transaction', $transaction_id);
                
                $success_alert = true;
                $alert_data = [
                    'type' => 'reject',
                    'title' => 'Transaction Rejected',
                    'message' => "Transaction #{$transaction['reference_code']} has been rejected.",
                    'transaction' => $transaction,
                    'reason' => $admin_note
                ];
            }
        }
    }
}

// Filters
$status_filter = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT t.*, u.full_name, u.email 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE DATE(t.created_at) BETWEEN :date_from AND :date_to";
$params = [
    ':date_from' => $date_from,
    ':date_to' => $date_to
];

if($status_filter != 'all') {
    $query .= " AND t.status = :status";
    $params[':status'] = $status_filter;
}

if(!empty($search)) {
    $query .= " AND (t.reference_code LIKE :search OR u.full_name LIKE :search OR u.email LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $db->prepare($query);
foreach($params as $key => &$val) {
    $stmt->bindParam($key, $val);
}
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_volume = array_sum(array_column($transactions, 'amount_sek'));
$pending_count = count(array_filter($transactions, fn($t) => $t['status'] == 'pending'));
$paid_count = count(array_filter($transactions, fn($t) => $t['status'] == 'paid'));
$rejected_count = count(array_filter($transactions, fn($t) => $t['status'] == 'rejected'));

// Get today's transactions
$today_count = count(array_filter($transactions, fn($t) => date('Y-m-d', strtotime($t['created_at'])) == date('Y-m-d')));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Transaction Management - Admin Dashboard</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">

    <!-- Professional Icon Libraries -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.1.0/fonts/remixicon.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Canvas Confetti -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>

    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        -webkit-tap-highlight-color: transparent;
    }

    :root {
        --primary: #2563eb;
        --primary-dark: #1d4ed8;
        --primary-light: #60a5fa;
        --primary-soft: #eff6ff;
        --success: #10b981;
        --success-light: #d1fae5;
        --warning: #f59e0b;
        --warning-light: #ffedd5;
        --danger: #ef4444;
        --danger-light: #fee2e2;
        --info: #3b82f6;
        --info-light: #dbeafe;
        --purple: #8b5cf6;
        --purple-light: #ede9fe;
        --pink: #ec4899;
        --pink-light: #fce7f3;
        --gray-50: #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-300: #d1d5db;
        --gray-400: #9ca3af;
        --gray-500: #6b7280;
        --gray-600: #4b5563;
        --gray-700: #374151;
        --gray-800: #1f2937;
        --gray-900: #111827;
        --radius-lg: 24px;
        --radius-md: 18px;
        --radius-sm: 14px;
        --radius-xs: 10px;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        --shadow-2xl: 0 25px 50px -12px rgb(0 0 0 / 0.25);
    }

    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, var(--gray-50) 0%, #ffffff 100%);
        color: var(--gray-800);
        line-height: 1.6;
        margin: 0;
        padding: 0;
        min-height: 100vh;
    }

    .container {
        max-width: 1600px;
        margin: 0 auto;
        padding: 24px 32px;
    }

    /* Animated Background */
    .bg-animation {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        overflow: hidden;
    }

    .bg-animation span {
        position: absolute;
        display: block;
        width: 20px;
        height: 20px;
        background: rgba(37, 99, 235, 0.03);
        animation: animate 25s linear infinite;
        bottom: -150px;
        border-radius: 50%;
    }

    @keyframes animate {
        0% {
            transform: translateY(0) rotate(0deg);
            opacity: 1;
        }

        100% {
            transform: translateY(-1000px) rotate(720deg);
            opacity: 0;
        }
    }

    /* Page Header */
    .page-header {
        margin-bottom: 32px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .page-header h1 {
        font-size: 36px;
        font-weight: 800;
        background: linear-gradient(135deg, var(--gray-900), var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
        letter-spacing: -0.02em;
    }

    .page-header p {
        color: var(--gray-500);
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .header-actions {
        display: flex;
        gap: 12px;
    }

    .btn {
        padding: 12px 24px;
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        white-space: nowrap;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
    }

    .btn-outline {
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-300);
    }

    .btn-outline:hover {
        background: var(--gray-50);
        border-color: var(--primary);
        color: var(--primary);
        transform: translateY(-2px);
    }

    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
        margin-bottom: 32px;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius-lg);
        padding: 24px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--purple));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-2xl);
    }

    .stat-card:hover::before {
        opacity: 1;
    }

    .stat-icon {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 28px;
        transition: all 0.3s ease;
    }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
        background: linear-gradient(135deg, var(--primary), var(--purple));
        color: white;
    }

    .stat-content {
        flex: 1;
    }

    .stat-label {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
    }

    .stat-sub {
        font-size: 12px;
        color: var(--gray-400);
        margin-top: 4px;
        display: flex;
        gap: 12px;
    }

    .stat-sub-item {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .stat-sub-item i {
        font-size: 14px;
    }

    /* Filter Section */
    .filter-section {
        background: white;
        border-radius: var(--radius-lg);
        padding: 28px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr 2fr auto;
        gap: 20px;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .filter-group label {
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .filter-group label i {
        color: var(--primary);
        font-size: 16px;
    }

    .filter-select,
    .filter-input {
        padding: 14px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        color: var(--gray-800);
        background: white;
        transition: all 0.3s ease;
        width: 100%;
    }

    .filter-select:hover,
    .filter-input:hover {
        border-color: var(--primary-light);
    }

    .filter-select:focus,
    .filter-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .filter-input {
        padding-left: 44px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%239ca3af'%3E%3Cpath d='M18.031 16.6168L22.3137 20.8995L20.8995 22.3137L16.6168 18.031C15.0769 19.263 13.124 20 11 20C6.032 20 2 15.968 2 11C2 6.032 6.032 2 11 2C15.968 2 20 6.032 20 11C20 13.124 19.263 15.0769 18.031 16.6168ZM16.0247 15.8748C17.2475 14.6146 18 12.8956 18 11C18 7.1325 14.8675 4 11 4C7.1325 4 4 7.1325 4 11C4 14.8675 7.1325 18 11 18C12.8956 18 14.6146 17.2475 15.8748 16.0247L16.0247 15.8748Z'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: 16px center;
        background-size: 18px;
    }

    .btn-reset {
        padding: 14px 24px;
        background: var(--gray-100);
        border: none;
        border-radius: var(--radius-sm);
        color: var(--gray-700);
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        height: 52px;
    }

    .btn-reset:hover {
        background: var(--gray-200);
        transform: translateY(-2px);
    }

    .btn-filter {
        padding: 14px 28px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        border: none;
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        height: 52px;
    }

    .btn-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
    }

    /* Transactions Card */
    .transactions-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xl);
        overflow: hidden;
        border: 1px solid var(--gray-100);
    }

    .card-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, white, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .card-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .card-title i {
        width: 44px;
        height: 44px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 22px;
    }

    .card-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
    }

    .card-badge {
        background: var(--primary-soft);
        color: var(--primary);
        padding: 8px 16px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Table Styles */
    .table-container {
        overflow-x: auto;
        padding: 0 24px 24px 24px;
    }

    .transactions-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1400px;
    }

    .transactions-table th {
        text-align: left;
        padding: 16px 12px;
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
    }

    .transactions-table td {
        padding: 16px 12px;
        border-bottom: 1px solid var(--gray-100);
        color: var(--gray-700);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .transactions-table tbody tr {
        transition: all 0.3s ease;
    }

    .transactions-table tbody tr:hover {
        background: var(--gray-50);
        transform: scale(1.01);
        box-shadow: var(--shadow-md);
    }

    .reference-code {
        font-family: 'Inter', monospace;
        font-weight: 600;
        color: var(--primary);
        background: var(--primary-soft);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        display: inline-block;
    }

    .user-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .user-name {
        font-weight: 600;
        color: var(--gray-800);
    }

    .user-email {
        font-size: 11px;
        color: var(--gray-500);
    }

    .amount-sek {
        font-weight: 600;
        color: var(--primary);
    }

    .amount-try {
        font-weight: 600;
        color: var(--success);
    }

    .status-badge {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .status-badge.paid {
        background: var(--success-light);
        color: var(--success);
    }

    .status-badge.pending {
        background: var(--warning-light);
        color: var(--warning);
    }

    .status-badge.rejected {
        background: var(--danger-light);
        color: var(--danger);
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .btn-action {
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-200);
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-action.approve {
        background: var(--success-light);
        color: var(--success);
        border-color: var(--success);
    }

    .btn-action.approve:hover {
        background: var(--success);
        color: white;
    }

    .btn-action.reject {
        background: var(--danger-light);
        color: var(--danger);
        border-color: var(--danger);
    }

    .btn-action.reject:hover {
        background: var(--danger);
        color: white;
    }

    .btn-action.view {
        background: var(--info-light);
        color: var(--info);
        border-color: var(--info);
    }

    .btn-action.view:hover {
        background: var(--info);
        color: white;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 80px 24px;
    }

    .empty-icon {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, var(--gray-100), white);
        border-radius: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 48px;
        color: var(--gray-400);
    }

    .empty-state h3 {
        font-size: 24px;
        font-weight: 700;
        color: var(--gray-700);
        margin-bottom: 8px;
    }

    .empty-state p {
        color: var(--gray-500);
        font-size: 16px;
        margin-bottom: 24px;
    }

    /* Mobile Bottom Navigation - Updated from users.php */
    .mobile-bottom-nav {
        display: none;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        padding: 12px 16px 8px;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1);
        border-top: 1px solid var(--gray-200);
        z-index: 1000;
        -webkit-backdrop-filter: blur(10px);
    }

    .mobile-nav-items {
        display: flex;
        justify-content: space-around;
        align-items: center;
        max-width: 400px;
        margin: 0 auto;
    }

    .mobile-nav-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        color: var(--gray-500);
        transition: all 0.3s ease;
        gap: 6px;
        font-size: 12px;
        padding: 8px 12px;
        border-radius: 30px;
    }

    .mobile-nav-item.active {
        color: var(--primary);
        font-weight: 600;
    }

    .mobile-nav-item i {
        font-size: 22px;
    }

    /* SweetAlert2 Custom Styles */
    .swal2-popup {
        border-radius: 24px !important;
        padding: 1.5em !important;
    }

    .swal2-title {
        font-family: 'Inter', sans-serif !important;
        font-weight: 700 !important;
        color: #1f2937 !important;
    }

    .swal2-html-container {
        font-family: 'Inter', sans-serif !important;
        margin: 1em 0 !important;
    }

    .swal2-confirm {
        border-radius: 12px !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
        font-family: 'Inter', sans-serif !important;
    }

    .swal2-cancel {
        border-radius: 12px !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
        font-family: 'Inter', sans-serif !important;
    }

    .swal2-timer-progress-bar {
        background: linear-gradient(90deg, #2563eb, #60a5fa) !important;
    }

    /* Responsive Design */
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .filter-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1024px) {
        .container {
            padding: 20px;
        }

        .filter-grid {
            grid-template-columns: 1fr;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .header-actions {
            width: 100%;
        }

        .btn {
            flex: 1;
            justify-content: center;
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 80px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .page-header h1 {
            font-size: 28px;
        }

        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .action-buttons {
            flex-direction: column;
        }

        .btn-action {
            width: 100%;
            justify-content: center;
        }

        .mobile-bottom-nav {
            display: block;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 16px;
        }

        .stat-card {
            padding: 20px;
        }

        .stat-value {
            font-size: 24px;
        }
    }

    /* Touch-friendly improvements */
    button,
    .btn,
    .btn-action,
    .mobile-nav-item {
        min-height: 44px;
        touch-action: manipulation;
    }

    input,
    select,
    textarea {
        font-size: 16px !important;
        /* Prevents zoom on iOS */
    }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <?php for($i = 0; $i < 20; $i++): ?>
        <span
            style="left: <?php echo rand(0, 100); ?>%; animation-duration: <?php echo rand(15, 30); ?>s; animation-delay: <?php echo rand(0, 10); ?>s;"></span>
        <?php endfor; ?>
    </div>

    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <!-- Mobile Bottom Navigation - Updated from users.php with active state for transactions -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item active">
                <i class="ri-swap-line"></i>
                <span>Transactions</span>
            </a>
            <a href="users.php" class="mobile-nav-item">
                <i class="ri-user-settings-line"></i>
                <span>Users</span>
            </a>
            <a href="rates.php" class="mobile-nav-item">
                <i class="ri-exchange-line"></i>
                <span>Rates</span>
            </a>
        </div>
    </div>

    <div class="container" style="padding-bottom: 80px;">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div>
                <h1>
                    <i class="ri-swap-line" style="margin-right: 12px;"></i>
                    Transaction Management
                </h1>
                <p>
                    <i class="ri-file-list-3-line"></i>
                    Monitor and manage all transactions in the system
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="exportToCSV()">
                    <i class="ri-download-line"></i>
                    Export CSV
                </button>
                <button class="btn btn-primary" onclick="window.location.href='?status=pending'">
                    <i class="ri-time-line"></i>
                    View Pending
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon">
                    <i class="ri-swap-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Transactions</div>
                    <div class="stat-value"><?php echo count($transactions); ?></div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-calendar-line"></i>
                            <?php echo $today_count; ?> today
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon">
                    <i class="ri-money-euro-circle-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Volume</div>
                    <div class="stat-value"><?php echo number_format($total_volume, 0); ?> SEK</div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-money-lira-circle-line"></i>
                            ≈ <?php echo number_format($total_volume * getCurrentExchangeRate(), 0); ?> TRY
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon">
                    <i class="ri-time-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value" style="color: var(--warning);"><?php echo $pending_count; ?></div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-arrow-right-line"></i>
                            Requires action
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon">
                    <i class="ri-checkbox-circle-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Completion Rate</div>
                    <div class="stat-value">
                        <?php echo count($transactions) > 0 ? round(($paid_count / count($transactions)) * 100) : 0; ?>%
                    </div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-check-line" style="color: var(--success);"></i>
                            <?php echo $paid_count; ?> completed
                        </span>
                        <span class="stat-sub-item">
                            <i class="ri-close-line" style="color: var(--danger);"></i>
                            <?php echo $rejected_count; ?> rejected
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section" data-aos="fade-up">
            <form method="GET" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>
                            <i class="ri-flag-line"></i>
                            Status
                        </label>
                        <select name="status" class="filter-select">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All
                                Transactions
                            </option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending
                            </option>
                            <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>
                                Rejected
                            </option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>
                            <i class="ri-calendar-line"></i>
                            From Date
                        </label>
                        <input type="date" name="date_from" class="filter-input" value="<?php echo $date_from; ?>">
                    </div>

                    <div class="filter-group">
                        <label>
                            <i class="ri-calendar-line"></i>
                            To Date
                        </label>
                        <input type="date" name="date_to" class="filter-input" value="<?php echo $date_to; ?>">
                    </div>

                    <div class="filter-group">
                        <label>
                            <i class="ri-search-line"></i>
                            Search
                        </label>
                        <input type="text" name="search" class="filter-input" placeholder="Reference, name, email..."
                            value="<?php echo htmlspecialchars($search); ?>">
                    </div>

                    <div style="display: flex; gap: 12px;">
                        <button type="submit" class="btn-filter">
                            <i class="ri-filter-3-line"></i>
                            Apply Filters
                        </button>
                        <a href="transactions.php" class="btn-reset">
                            <i class="ri-restart-line"></i>
                            Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Error Alert -->
        <?php if($error): ?>
        <div
            style="background: var(--danger-light); border-left: 4px solid var(--danger); padding: 16px 20px; border-radius: var(--radius-sm); margin-bottom: 24px; display: flex; align-items: center; gap: 12px;">
            <i class="ri-error-warning-line" style="color: var(--danger); font-size: 20px;"></i>
            <span style="color: var(--danger);"><?php echo $error; ?></span>
        </div>
        <?php endif; ?>

        <!-- Transactions Table -->
        <div class="transactions-card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-file-list-3-line"></i>
                    <h2>Transaction History</h2>
                </div>
                <div class="card-badge">
                    <i class="ri-database-2-line"></i>
                    <?php echo count($transactions); ?> transactions found
                </div>
            </div>

            <?php if(count($transactions) > 0): ?>
            <div class="table-container">
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>User</th>
                            <th>Sender</th>
                            <th>Amount (SEK)</th>
                            <th>Amount (TRY)</th>
                            <th>Rate</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($transactions as $t): ?>
                        <tr>
                            <td>
                                <span class="reference-code"><?php echo $t['reference_code']; ?></span>
                            </td>
                            <td>
                                <div class="user-info">
                                    <span class="user-name"><?php echo htmlspecialchars($t['full_name']); ?></span>
                                    <span class="user-email"><?php echo $t['email']; ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($t['sender_name']); ?></td>
                            <td>
                                <span class="amount-sek"><?php echo number_format($t['amount_sek'], 2); ?> SEK</span>
                            </td>
                            <td>
                                <span class="amount-try"><?php echo number_format($t['amount_try'], 2); ?> TRY</span>
                            </td>
                            <td>
                                <span style="font-weight: 500;">1 SEK =
                                    <?php echo number_format($t['exchange_rate_used'], 4); ?> TRY</span>
                            </td>
                            <td>
                                <?php 
                                    $status_class = '';
                                    $status_icon = '';
                                    switch($t['status']) {
                                        case 'paid':
                                            $status_class = 'paid';
                                            $status_icon = 'ri-checkbox-circle-line';
                                            break;
                                        case 'pending':
                                            $status_class = 'pending';
                                            $status_icon = 'ri-time-line';
                                            break;
                                        case 'rejected':
                                            $status_class = 'rejected';
                                            $status_icon = 'ri-close-circle-line';
                                            break;
                                    }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <i class="<?php echo $status_icon; ?>"></i>
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i', strtotime($t['created_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <?php if($t['status'] == 'pending'): ?>
                                    <button class="btn-action approve"
                                        onclick="showApproveModal(<?php echo $t['id']; ?>, '<?php echo $t['reference_code']; ?>', '<?php echo addslashes($t['full_name']); ?>', <?php echo $t['amount_sek']; ?>)">
                                        <i class="ri-check-line"></i>
                                        Approve
                                    </button>
                                    <button class="btn-action reject"
                                        onclick="showRejectModal(<?php echo $t['id']; ?>, '<?php echo $t['reference_code']; ?>', '<?php echo addslashes($t['full_name']); ?>', <?php echo $t['amount_sek']; ?>)">
                                        <i class="ri-close-line"></i>
                                        Reject
                                    </button>
                                    <?php endif; ?>
                                    <a href="transaction-detail.php?id=<?php echo $t['id']; ?>" class="btn-action view">
                                        <i class="ri-eye-line"></i>
                                        Details
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="ri-inbox-line"></i>
                </div>
                <h3>No Transactions Found</h3>
                <p>No transactions match your current filters. Try adjusting your search criteria.</p>
                <a href="transactions.php" class="btn-primary"
                    style="text-decoration: none; padding: 12px 24px; display: inline-flex;">
                    <i class="ri-restart-line"></i>
                    Reset Filters
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if($success_alert): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if($alert_data['type'] == 'approve'): ?>
        // Confetti for approvals
        confetti({
            particleCount: 150,
            spread: 70,
            origin: {
                y: 0.6
            },
            colors: ['#10b981', '#2563eb', '#f59e0b']
        });

        setTimeout(() => {
            confetti({
                particleCount: 100,
                angle: 60,
                spread: 55,
                origin: {
                    x: 0,
                    y: 0.5
                },
                colors: ['#10b981']
            });
            confetti({
                particleCount: 100,
                angle: 120,
                spread: 55,
                origin: {
                    x: 1,
                    y: 0.5
                },
                colors: ['#2563eb']
            });
        }, 200);

        Swal.fire({
            icon: 'success',
            title: '<?php echo $alert_data['title']; ?>',
            html: `
                <div style="text-align: center;">
                    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                                padding: 20px;
                                border-radius: 16px;
                                margin: 15px 0 20px 0;
                                box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);">
                        <i class="ri-checkbox-circle-fill" style="font-size: 48px; color: white;"></i>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #64748b;">Reference:</span>
                            <span style="font-weight: 700; color: #2563eb;"><?php echo $alert_data['transaction']['reference_code']; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #64748b;">User:</span>
                            <span style="font-weight: 600; color: #1e293b;"><?php echo addslashes($alert_data['transaction']['full_name']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #64748b;">Amount:</span>
                            <span style="font-weight: 600; color: #10b981;"><?php echo number_format($alert_data['transaction']['amount_sek'], 2); ?> SEK</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: #64748b;">Recipient gets:</span>
                            <span style="font-weight: 600; color: #10b981;"><?php echo number_format($alert_data['transaction']['amount_try'], 2); ?> TRY</span>
                        </div>
                    </div>

                    <div style="background: #fef3c7; border-radius: 12px; padding: 15px; text-align: left;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <i class="ri-mail-send-line" style="color: #d97706; font-size: 20px;"></i>
                            <span style="color: #92400e; font-size: 13px;">
                                User has been notified via email and in-app notification.
                            </span>
                        </div>
                    </div>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'Continue',
            confirmButtonColor: '#2563eb',
            timer: 5000,
            timerProgressBar: true
        });

        <?php elseif($alert_data['type'] == 'reject'): ?>
        Swal.fire({
            icon: 'warning',
            title: '<?php echo $alert_data['title']; ?>',
            html: `
                <div style="text-align: center;">
                    <div style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
                                padding: 20px;
                                border-radius: 16px;
                                margin: 15px 0 20px 0;
                                color: white;">
                        <i class="ri-close-circle-fill" style="font-size: 48px;"></i>
                    </div>
                    
                    <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #64748b;">Reference:</span>
                            <span style="font-weight: 700; color: #ef4444;"><?php echo $alert_data['transaction']['reference_code']; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #64748b;">User:</span>
                            <span style="font-weight: 600; color: #1e293b;"><?php echo addslashes($alert_data['transaction']['full_name']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                            <span style="color: #64748b;">Reason:</span>
                            <span style="font-weight: 500; color: #ef4444;"><?php echo addslashes($alert_data['reason']); ?></span>
                        </div>
                    </div>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'Continue',
            confirmButtonColor: '#2563eb',
            timer: 5000,
            timerProgressBar: true
        });
        <?php endif; ?>
    });
    </script>
    <?php endif; ?>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100,
        disable: window.innerWidth < 768 ? true : false // Disable on mobile for performance
    });

    // Approve Modal with SweetAlert
    function showApproveModal(id, reference, userName, amount) {
        Swal.fire({
            title: 'Approve Transaction',
            html: `
                <div style="text-align: left; margin: 15px 0;">
                    <div style="background: #f8fafc; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                        <p style="margin: 8px 0;"><strong>Reference:</strong> <span style="color: #2563eb;">${reference}</span></p>
                        <p style="margin: 8px 0;"><strong>User:</strong> ${userName}</p>
                        <p style="margin: 8px 0;"><strong>Amount:</strong> ${amount.toFixed(2)} SEK</p>
                    </div>
                    
                    <div class="form-group" style="margin-top: 15px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">
                            <i class="ri-pencil-line" style="margin-right: 6px;"></i>
                            Admin Note (Optional)
                        </label>
                        <textarea id="adminNote" class="swal2-textarea" 
                            placeholder="Add a note about this approval..." 
                            style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; font-family: 'Inter', sans-serif;"></textarea>
                    </div>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, approve',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            preConfirm: () => {
                const note = document.getElementById('adminNote').value;
                return {
                    note: note
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Create and submit form
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="transaction_id" value="${id}">
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="admin_note" value="${result.value?.note || ''}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Reject Modal with SweetAlert
    function showRejectModal(id, reference, userName, amount) {
        Swal.fire({
            title: 'Reject Transaction',
            html: `
                <div style="text-align: left; margin: 15px 0;">
                    <div style="background: #f8fafc; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                        <p style="margin: 8px 0;"><strong>Reference:</strong> <span style="color: #ef4444;">${reference}</span></p>
                        <p style="margin: 8px 0;"><strong>User:</strong> ${userName}</p>
                        <p style="margin: 8px 0;"><strong>Amount:</strong> ${amount.toFixed(2)} SEK</p>
                    </div>
                    
                    <div class="form-group" style="margin-top: 15px;">
                        <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #374151;">
                            <i class="ri-pencil-line" style="margin-right: 6px;"></i>
                            Reason for Rejection <span style="color: #ef4444;">*</span>
                        </label>
                        <textarea id="rejectReason" class="swal2-textarea" 
                            placeholder="Please provide a reason for rejection..." 
                            style="width: 100%; padding: 12px; border: 2px solid #e5e7eb; border-radius: 12px; font-family: 'Inter', sans-serif;" required></textarea>
                    </div>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, reject',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            preConfirm: () => {
                const reason = document.getElementById('rejectReason').value;
                if (!reason) {
                    Swal.showValidationMessage('Please provide a reason for rejection');
                    return false;
                }
                return {
                    reason: reason
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Create and submit form
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="transaction_id" value="${id}">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="admin_note" value="${result.value?.reason || ''}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Export to CSV
    function exportToCSV() {
        const rows = document.querySelectorAll('.transactions-table tbody tr');
        const csv = [];

        // Headers
        csv.push(['Reference', 'User', 'Email', 'Sender', 'Amount (SEK)', 'Amount (TRY)', 'Rate', 'Status', 'Date']
            .join(','));

        // Data
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            const reference = cells[0]?.textContent?.trim() || '';
            const userName = cells[1]?.querySelector('.user-name')?.textContent?.trim() || '';
            const userEmail = cells[1]?.querySelector('.user-email')?.textContent?.trim() || '';
            const sender = cells[2]?.textContent?.trim() || '';
            const amountSEK = cells[3]?.textContent?.trim() || '';
            const amountTRY = cells[4]?.textContent?.trim() || '';
            const rate = cells[5]?.textContent?.trim() || '';
            const status = cells[6]?.textContent?.trim() || '';
            const date = cells[7]?.textContent?.trim() || '';

            csv.push([reference, userName, userEmail, sender, amountSEK, amountTRY, rate, status, date].join(
                ','));
        });

        // Download
        const blob = new Blob([csv.join('\n')], {
            type: 'text/csv'
        });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'transactions_export_' + new Date().toISOString().slice(0, 10) + '.csv';
        a.click();

        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Export Complete',
            text: 'Transactions have been exported to CSV successfully.',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }

    // Keyboard shortcut for pending filter (Ctrl+Shift+P)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.shiftKey && e.key === 'P') {
            e.preventDefault();
            window.location.href = '?status=pending';
        }
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>