<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();

// Pagination
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filters
$status_filter = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$search = $_GET['search'] ?? '';

// Build query for count
$count_query = "SELECT COUNT(*) as total FROM transactions WHERE user_id = :user_id";
$count_params = [':user_id' => $user['id']];

if($status_filter != 'all') {
    $count_query .= " AND status = :status";
    $count_params[':status'] = $status_filter;
}

if(!empty($date_from) && !empty($date_to)) {
    $count_query .= " AND DATE(created_at) BETWEEN :date_from AND :date_to";
    $count_params[':date_from'] = $date_from;
    $count_params[':date_to'] = $date_to;
}

if(!empty($search)) {
    $count_query .= " AND (reference_code LIKE :search OR sender_name LIKE :search)";
    $count_params[':search'] = "%$search%";
}

$stmt = $db->prepare($count_query);
foreach($count_params as $key => &$val) {
    $stmt->bindParam($key, $val);
}
$stmt->execute();
$total_records = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_records / $limit);

// Build query for data
$query = "SELECT * FROM transactions WHERE user_id = :user_id";
$params = [':user_id' => $user['id']];

if($status_filter != 'all') {
    $query .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if(!empty($date_from) && !empty($date_to)) {
    $query .= " AND DATE(created_at) BETWEEN :date_from AND :date_to";
    $params[':date_from'] = $date_from;
    $params[':date_to'] = $date_to;
}

if(!empty($search)) {
    $query .= " AND (reference_code LIKE :search OR sender_name LIKE :search)";
    $params[':search'] = "%$search%";
}

$query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
$params[':limit'] = $limit;
$params[':offset'] = $offset;

$stmt = $db->prepare($query);
foreach($params as $key => &$val) {
    if($key == ':limit' || $key == ':offset') {
        $stmt->bindParam($key, $val, PDO::PARAM_INT);
    } else {
        $stmt->bindParam($key, $val);
    }
}
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics for summary
$stats_query = "SELECT 
    COUNT(*) as total,
    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_sek END), 0) as total_sent,
    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_try END), 0) as total_received,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
    COUNT(CASE WHEN status = 'paid' THEN 1 END) as completed,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected
    FROM transactions 
    WHERE user_id = :user_id";
$stmt = $db->prepare($stats_query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Transaction History - Exchange System</title>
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

    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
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
        --radius-md: 16px;
        --radius-sm: 12px;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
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
        max-width: 1440px;
        margin: 0 auto;
        padding: 24px 32px;
    }

    /* Mobile Navigation */
    .mobile-bottom-nav {
        display: none;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: white;
        padding: 12px 16px;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.05);
        border-top: 1px solid var(--gray-200);
        z-index: 1000;
    }

    .mobile-nav-items {
        display: flex;
        justify-content: space-around;
        align-items: center;
    }

    .mobile-nav-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        color: var(--gray-500);
        transition: all 0.3s ease;
        gap: 6px;
    }

    .mobile-nav-item.active {
        color: var(--primary);
    }

    .mobile-nav-item i {
        font-size: 22px;
    }

    .mobile-nav-item span {
        font-size: 12px;
        font-weight: 500;
    }

    /* Page Header */
    .page-header {
        margin-bottom: 32px;
    }

    .page-title {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 8px;
    }

    .page-title h1 {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: -0.02em;
    }

    .page-subtitle {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--gray-500);
        font-size: 15px;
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
        padding: 24px;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-md);
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
        border-color: var(--primary-light);
    }

    .stat-icon {
        width: 56px;
        height: 56px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
    }

    .stat-info {
        flex: 1;
    }

    .stat-label {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .stat-value {
        font-size: 26px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
        letter-spacing: -0.02em;
    }

    .stat-trend {
        font-size: 12px;
        color: var(--gray-500);
        display: flex;
        align-items: center;
        gap: 4px;
        margin-top: 4px;
    }

    /* Filters Card */
    .filters-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        margin-bottom: 32px;
        overflow: hidden;
    }

    .filters-header {
        padding: 20px 24px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .filters-header i {
        font-size: 22px;
        color: var(--primary);
    }

    .filters-header h3 {
        font-size: 18px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .filters-body {
        padding: 24px;
    }

    .filters-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .filter-label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-700);
    }

    .filter-label i {
        color: var(--primary);
        font-size: 16px;
    }

    .filter-control {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid var(--gray-300);
        border-radius: var(--radius-sm);
        font-size: 14px;
        transition: all 0.3s ease;
        font-family: 'Inter', sans-serif;
        background: white;
    }

    .filter-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .search-wrapper {
        display: flex;
        gap: 8px;
    }

    .search-input {
        flex: 1;
        padding: 12px 16px;
        border: 1px solid var(--gray-300);
        border-radius: var(--radius-sm);
        font-size: 14px;
    }

    .btn {
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-family: 'Inter', sans-serif;
    }

    .btn-primary {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
    }

    .btn-outline {
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-300);
    }

    .btn-outline:hover {
        background: var(--gray-50);
        border-color: var(--gray-400);
    }

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
    }

    .btn-icon {
        padding: 12px;
        aspect-ratio: 1;
    }

    .btn-clear {
        background: var(--gray-100);
        color: var(--gray-600);
        border: 1px solid var(--gray-200);
    }

    .btn-clear:hover {
        background: var(--gray-200);
        color: var(--gray-700);
    }

    /* Transactions Card */
    .transactions-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .card-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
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
        font-size: 24px;
        color: var(--primary);
    }

    .card-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .total-badge {
        background: var(--primary-soft);
        color: var(--primary);
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Status Badges */
    .status-badge {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: capitalize;
        white-space: nowrap;
    }

    .status-paid {
        background: var(--success-light);
        color: var(--success);
    }

    .status-pending {
        background: var(--warning-light);
        color: var(--warning);
    }

    .status-rejected {
        background: var(--danger-light);
        color: var(--danger);
    }

    /* Mobile Transaction Cards */
    .transaction-cards-mobile {
        display: none;
        padding: 20px;
        background: var(--gray-50);
    }

    .mobile-transaction-item {
        background: white;
        border-radius: var(--radius-md);
        padding: 20px;
        margin-bottom: 16px;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-200);
        transition: all 0.3s ease;
    }

    .mobile-transaction-item:hover {
        box-shadow: var(--shadow-md);
        border-color: var(--gray-300);
    }

    .mobile-transaction-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 16px;
    }

    .transaction-ref {
        font-weight: 700;
        color: var(--gray-800);
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .transaction-ref i {
        color: var(--gray-400);
    }

    .mobile-transaction-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 16px;
        padding: 16px 0;
        border-top: 1px solid var(--gray-100);
        border-bottom: 1px solid var(--gray-100);
    }

    .detail-item {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .detail-label {
        font-size: 12px;
        color: var(--gray-500);
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .detail-value {
        font-size: 15px;
        font-weight: 600;
        color: var(--gray-800);
    }

    .detail-value.success {
        color: var(--success);
    }

    .mobile-transaction-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .transaction-date {
        display: flex;
        align-items: center;
        gap: 6px;
        color: var(--gray-500);
        font-size: 12px;
    }

    .transaction-actions {
        display: flex;
        gap: 8px;
    }

    /* Desktop Table */
    .transactions-table {
        width: 100%;
        border-collapse: collapse;
    }

    .transactions-table th {
        text-align: left;
        padding: 20px 24px;
        background: var(--gray-50);
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
    }

    .transactions-table td {
        padding: 20px 24px;
        border-bottom: 1px solid var(--gray-200);
        color: var(--gray-700);
        font-size: 14px;
        vertical-align: middle;
    }

    .transactions-table tr:hover td {
        background: var(--gray-50);
    }

    .bank-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .bank-name {
        font-weight: 600;
        color: var(--gray-800);
    }

    .account-number {
        font-size: 12px;
        color: var(--gray-500);
    }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 24px 28px;
        border-top: 1px solid var(--gray-200);
        flex-wrap: wrap;
    }

    .pagination-item {
        min-width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: white;
        border: 1px solid var(--gray-200);
        color: var(--gray-700);
        font-weight: 500;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .pagination-item:hover {
        background: var(--gray-50);
        border-color: var(--gray-300);
    }

    .pagination-item.active {
        background: var(--primary);
        border-color: var(--primary);
        color: white;
    }

    .pagination-dots {
        color: var(--gray-500);
        padding: 0 4px;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 64px 24px;
        background: white;
    }

    .empty-icon {
        width: 120px;
        height: 120px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        color: var(--primary);
        font-size: 48px;
    }

    .empty-title {
        font-size: 24px;
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 12px;
    }

    .empty-text {
        color: var(--gray-500);
        font-size: 15px;
        max-width: 400px;
        margin: 0 auto 24px;
    }

    /* Responsive Design */
    @media screen and (max-width: 1280px) {
        .container {
            padding: 20px 24px;
        }

        .stats-grid {
            gap: 20px;
        }

        .filters-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .filters-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 90px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .page-title h1 {
            font-size: 28px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .stat-card {
            padding: 16px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }

        .stat-value {
            font-size: 22px;
        }

        .filters-grid {
            grid-template-columns: 1fr;
        }

        .filters-body {
            padding: 20px;
        }

        .transactions-table {
            display: none;
        }

        .transaction-cards-mobile {
            display: block;
        }

        .card-header {
            padding: 20px;
        }

        .card-title h2 {
            font-size: 18px;
        }

        body {
            padding-bottom: 80px;
        }
    }

    @media screen and (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .page-title h1 {
            font-size: 24px;
        }

        .stat-card {
            flex-direction: row;
            align-items: center;
        }

        .mobile-transaction-details {
            grid-template-columns: 1fr;
            gap: 12px;
        }

        .mobile-transaction-footer {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .transaction-actions {
            width: 100%;
            justify-content: flex-start;
        }

        .pagination {
            gap: 4px;
        }

        .pagination-item {
            min-width: 36px;
            height: 36px;
        }
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .stat-card,
    .mobile-transaction-item {
        animation: fadeInUp 0.6s ease-out;
    }
    </style>
</head>

<body>
    <!-- Mobile Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Home</span>
            </a>
            <a href="new-transaction.php" class="mobile-nav-item">
                <i class="ri-send-plane-line"></i>
                <span>Send</span>
            </a>
            <a href="history.php" class="mobile-nav-item active">
                <i class="ri-history-line"></i>
                <span>History</span>
            </a>
            <a href="profile.php" class="mobile-nav-item">
                <i class="ri-user-line"></i>
                <span>Profile</span>
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title">
                <h1>Transaction History</h1>
            </div>
            <div class="page-subtitle">
                <i class="ri-exchange-line"></i>
                <span>View and track all your money transfers</span>
            </div>
        </div>

        <!-- Summary Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-swap-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Transactions</div>
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-trend">
                        <i class="ri-calendar-line"></i>
                        All time
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-checkbox-circle-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Completed</div>
                    <div class="stat-value"><?php echo number_format($stats['completed']); ?></div>
                    <div class="stat-trend" style="color: var(--success);">
                        <i class="ri-arrow-up-line"></i>
                        <?php echo $stats['total'] > 0 ? round(($stats['completed'] / $stats['total']) * 100) : 0; ?>%
                        success rate
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-time-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value"><?php echo number_format($stats['pending']); ?></div>
                    <div class="stat-trend">
                        <i class="ri-hourglass-line"></i>
                        Awaiting confirmation
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-money-euro-circle-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Sent</div>
                    <div class="stat-value"><?php echo number_format($stats['total_sent'] ?? 0, 0); ?> SEK</div>
                    <div class="stat-trend">
                        <i class="ri-money-lira-circle-line"></i>
                        ≈ <?php echo number_format(($stats['total_sent'] ?? 0) * 0.095, 0); ?> USD
                    </div>
                </div>
            </div>
        </div>

        <!-- Advanced Filters -->
        <div class="filters-card">
            <div class="filters-header">
                <i class="ri-filter-3-line"></i>
                <h3>Filter Transactions</h3>
            </div>
            <div class="filters-body">
                <form method="GET" action="" id="filterForm">
                    <div class="filters-grid">
                        <div class="filter-group">
                            <span class="filter-label">
                                <i class="ri-flag-line"></i>
                                Status
                            </span>
                            <select name="status" class="filter-control" onchange="this.form.submit()">
                                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All
                                    Transactions</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>
                                    Pending</option>
                                <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Completed
                                </option>
                                <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>
                                    Rejected</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <span class="filter-label">
                                <i class="ri-calendar-line"></i>
                                From Date
                            </span>
                            <input type="date" name="date_from" class="filter-control" value="<?php echo $date_from; ?>"
                                onchange="this.form.submit()">
                        </div>

                        <div class="filter-group">
                            <span class="filter-label">
                                <i class="ri-calendar-line"></i>
                                To Date
                            </span>
                            <input type="date" name="date_to" class="filter-control" value="<?php echo $date_to; ?>"
                                onchange="this.form.submit()">
                        </div>

                        <div class="filter-group">
                            <span class="filter-label">
                                <i class="ri-search-line"></i>
                                Search
                            </span>
                            <div class="search-wrapper">
                                <input type="text" name="search" class="search-input" placeholder="Reference or sender"
                                    value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-primary btn-icon">
                                    <i class="ri-search-line"></i>
                                </button>
                                <?php if(!empty($search) || $status_filter != 'all' || $date_from != date('Y-m-d', strtotime('-30 days'))): ?>
                                <a href="history.php" class="btn btn-clear">
                                    <i class="ri-close-line"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Transactions List -->
        <div class="transactions-card">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-history-line"></i>
                    <h2>Your Transactions</h2>
                </div>
                <span class="total-badge">
                    <i class="ri-file-list-line"></i>
                    <?php echo $total_records; ?> total
                </span>
            </div>

            <?php if(count($transactions) > 0): ?>
            <!-- Mobile View - Transaction Cards -->
            <div class="transaction-cards-mobile">
                <?php foreach($transactions as $t): ?>
                <div class="mobile-transaction-item">
                    <div class="mobile-transaction-header">
                        <span class="transaction-ref">
                            <i class="ri-barcode-line"></i>
                            <?php echo $t['reference_code']; ?>
                        </span>
                        <?php 
                            $statusClass = '';
                            $statusIcon = '';
                            switch($t['status']) {
                                case 'paid':
                                    $statusClass = 'status-paid';
                                    $statusIcon = 'ri-checkbox-circle-fill';
                                    break;
                                case 'pending':
                                    $statusClass = 'status-pending';
                                    $statusIcon = 'ri-time-fill';
                                    break;
                                case 'rejected':
                                    $statusClass = 'status-rejected';
                                    $statusIcon = 'ri-close-circle-fill';
                                    break;
                            }
                            ?>
                        <span class="status-badge <?php echo $statusClass; ?>">
                            <i class="<?php echo $statusIcon; ?>"></i>
                            <?php echo ucfirst($t['status']); ?>
                        </span>
                    </div>

                    <div class="mobile-transaction-details">
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="ri-user-line"></i>
                                Sender
                            </span>
                            <span class="detail-value"><?php echo $t['sender_name']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="ri-bank-line"></i>
                                Bank
                            </span>
                            <span class="detail-value"><?php echo $t['bank_name']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="ri-money-euro-circle-line"></i>
                                Sent
                            </span>
                            <span class="detail-value"><?php echo number_format($t['amount_sek'], 2); ?> SEK</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="ri-money-lira-circle-line"></i>
                                Received
                            </span>
                            <span class="detail-value success"><?php echo number_format($t['amount_try'], 2); ?>
                                TRY</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="ri-exchange-line"></i>
                                Rate
                            </span>
                            <span class="detail-value">1 SEK = <?php echo $t['exchange_rate_used']; ?> TRY</span>
                        </div>
                    </div>

                    <div class="mobile-transaction-footer">
                        <span class="transaction-date">
                            <i class="ri-calendar-line"></i>
                            <?php echo date('d M Y, H:i', strtotime($t['created_at'])); ?>
                        </span>
                        <div class="transaction-actions">
                            <?php if($t['status'] == 'pending' && empty($t['receipt_data'])): ?>
                            <a href="upload-receipt.php?id=<?php echo $t['id']; ?>" class="btn btn-primary btn-sm">
                                <i class="ri-upload-2-line"></i>
                                Receipt
                            </a>
                            <?php endif; ?>
                            <a href="transaction-detail.php?id=<?php echo $t['id']; ?>" class="btn btn-outline btn-sm">
                                <i class="ri-eye-line"></i>
                                Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Desktop View - Table -->
            <div class="table-responsive">
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Sender</th>
                            <th>Bank</th>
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
                                <strong style="color: var(--gray-800);"><?php echo $t['reference_code']; ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($t['sender_name']); ?></td>
                            <td>
                                <div class="bank-info">
                                    <span class="bank-name"><?php echo htmlspecialchars($t['bank_name']); ?></span>
                                    <span class="account-number"><?php echo substr($t['account_number'], -4); ?></span>
                                </div>
                            </td>
                            <td><?php echo number_format($t['amount_sek'], 2); ?> SEK</td>
                            <td style="font-weight: 700; color: var(--success);">
                                <?php echo number_format($t['amount_try'], 2); ?> TRY
                            </td>
                            <td><?php echo $t['exchange_rate_used']; ?></td>
                            <td>
                                <?php 
                                    $statusClass = '';
                                    $statusIcon = '';
                                    switch($t['status']) {
                                        case 'paid':
                                            $statusClass = 'status-paid';
                                            $statusIcon = 'ri-checkbox-circle-fill';
                                            break;
                                        case 'pending':
                                            $statusClass = 'status-pending';
                                            $statusIcon = 'ri-time-fill';
                                            break;
                                        case 'rejected':
                                            $statusClass = 'status-rejected';
                                            $statusIcon = 'ri-close-circle-fill';
                                            break;
                                    }
                                    ?>
                                <span class="status-badge <?php echo $statusClass; ?>">
                                    <i class="<?php echo $statusIcon; ?>"></i>
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($t['created_at'])); ?></td>
                            <td>
                                <div style="display: flex; gap: 8px;">
                                    <a href="transaction-detail.php?id=<?php echo $t['id']; ?>"
                                        class="btn btn-outline btn-sm">
                                        <i class="ri-eye-line"></i>
                                        View
                                    </a>
                                    <?php if($t['status'] == 'pending' && empty($t['receipt_data'])): ?>
                                    <a href="upload-receipt.php?id=<?php echo $t['id']; ?>"
                                        class="btn btn-primary btn-sm">
                                        <i class="ri-upload-2-line"></i>
                                        Upload
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>"
                    class="pagination-item">
                    <i class="ri-arrow-left-s-line"></i>
                </a>
                <?php endif; ?>

                <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    if($start > 1): ?>
                <a href="?page=1&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>"
                    class="pagination-item">1</a>
                <?php if($start > 2): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <?php endif; ?>

                <?php for($i = $start; $i <= $end; $i++): ?>
                <a href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>"
                    class="pagination-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>

                <?php if($end < $total_pages): ?>
                <?php if($end < $total_pages - 1): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <a href="?page=<?php echo $total_pages; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>"
                    class="pagination-item"><?php echo $total_pages; ?></a>
                <?php endif; ?>

                <?php if($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&status=<?php echo $status_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&search=<?php echo urlencode($search); ?>"
                    class="pagination-item">
                    <i class="ri-arrow-right-s-line"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="ri-inbox-unarchive-line"></i>
                </div>
                <h3 class="empty-title">No transactions found</h3>
                <p class="empty-text">
                    <?php if(!empty($search) || $status_filter != 'all' || $date_from != date('Y-m-d', strtotime('-30 days'))): ?>
                    No transactions match your current filters. Try adjusting your search criteria.
                    <?php else: ?>
                    You haven't made any transactions yet. Start by sending your first transfer.
                    <?php endif; ?>
                </p>
                <a href="new-transaction.php" class="btn btn-primary" style="padding: 14px 32px;">
                    <i class="ri-send-plane-line"></i>
                    Send Money Now
                </a>
                <?php if(!empty($search) || $status_filter != 'all' || $date_from != date('Y-m-d', strtotime('-30 days'))): ?>
                <a href="history.php" class="btn btn-outline" style="margin-left: 12px; padding: 14px 32px;">
                    <i class="ri-close-line"></i>
                    Clear Filters
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Auto-submit form when date fields change
    document.addEventListener('DOMContentLoaded', function() {
        const dateInputs = document.querySelectorAll('input[type="date"]');
        dateInputs.forEach(input => {
            input.addEventListener('change', function() {
                document.getElementById('filterForm').submit();
            });
        });

        // Active mobile nav
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });
    });

    // Debounce search input
    let searchTimeout;
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('filterForm').submit();
            }, 800);
        });
    }
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>