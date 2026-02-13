<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$report_type = $_GET['type'] ?? 'today'; // today, week, month, custom
$date_from = $_GET['date_from'] ?? date('Y-m-d');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Set date ranges based on report type
switch($report_type) {
    case 'today':
        $date_from = date('Y-m-d');
        $date_to = date('Y-m-d');
        $date_label = 'Today';
        break;
    case 'week':
        $date_from = date('Y-m-d', strtotime('monday this week'));
        $date_to = date('Y-m-d', strtotime('sunday this week'));
        $date_label = 'This Week';
        break;
    case 'month':
        $date_from = date('Y-m-01');
        $date_to = date('Y-m-t');
        $date_label = 'This Month';
        break;
    case 'custom':
        $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
        $date_to = $_GET['date_to'] ?? date('Y-m-d');
        $date_label = 'Custom Period';
        break;
}

// Get summary statistics for the period
$summary_query = "SELECT 
                    COUNT(DISTINCT t.id) as total_transactions,
                    COALESCE(SUM(t.amount_sek), 0) as total_volume_sek,
                    COALESCE(SUM(t.amount_try), 0) as total_volume_try,
                    COUNT(DISTINCT t.user_id) as unique_users,
                    COALESCE(SUM(CASE WHEN t.status = 'paid' THEN t.amount_sek END), 0) as paid_volume_sek,
                    COALESCE(SUM(CASE WHEN t.status = 'paid' THEN t.amount_try END), 0) as paid_volume_try,
                    COUNT(CASE WHEN t.status = 'paid' THEN 1 END) as paid_count,
                    COUNT(CASE WHEN t.status = 'pending' THEN 1 END) as pending_count,
                    COUNT(CASE WHEN t.status = 'rejected' THEN 1 END) as rejected_count
                  FROM transactions t
                  WHERE DATE(t.created_at) BETWEEN :from AND :to";

$stmt = $db->prepare($summary_query);
$stmt->bindParam(':from', $date_from);
$stmt->bindParam(':to', $date_to);
$stmt->execute();
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

// Get per-user breakdown
$users_query = "SELECT 
                    u.id,
                    u.full_name,
                    u.email,
                    u.phone,
                    COUNT(DISTINCT t.id) as transaction_count,
                    COALESCE(SUM(t.amount_sek), 0) as total_sek,
                    COALESCE(SUM(t.amount_try), 0) as total_try,
                    COALESCE(SUM(CASE WHEN t.status = 'paid' THEN t.amount_sek END), 0) as paid_sek,
                    COALESCE(SUM(CASE WHEN t.status = 'paid' THEN t.amount_try END), 0) as paid_try,
                    COUNT(CASE WHEN t.status = 'paid' THEN 1 END) as paid_count,
                    COUNT(CASE WHEN t.status = 'pending' THEN 1 END) as pending_count,
                    COUNT(CASE WHEN t.status = 'rejected' THEN 1 END) as rejected_count,
                    MAX(t.created_at) as last_transaction
                FROM users u
                LEFT JOIN transactions t ON u.id = t.user_id AND DATE(t.created_at) BETWEEN :from AND :to
                WHERE u.role = 'user'
                GROUP BY u.id, u.full_name, u.email, u.phone
                ORDER BY total_sek DESC";

$stmt = $db->prepare($users_query);
$stmt->bindParam(':from', $date_from);
$stmt->bindParam(':to', $date_to);
$stmt->execute();
$user_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get detailed transaction list
$transactions_query = "SELECT 
                            t.*,
                            u.full_name,
                            u.email,
                            u.phone
                        FROM transactions t
                        JOIN users u ON t.user_id = u.id
                        WHERE DATE(t.created_at) BETWEEN :from AND :to
                        ORDER BY t.created_at DESC";

$stmt = $db->prepare($transactions_query);
$stmt->bindParam(':from', $date_from);
$stmt->bindParam(':to', $date_to);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daily breakdown for chart
$daily_query = "SELECT 
                    DATE(created_at) as date,
                    COUNT(*) as transaction_count,
                    SUM(amount_sek) as daily_sek,
                    SUM(amount_try) as daily_try
                FROM transactions
                WHERE DATE(created_at) BETWEEN :from AND :to
                GROUP BY DATE(created_at)
                ORDER BY date ASC";

$stmt = $db->prepare($daily_query);
$stmt->bindParam(':from', $date_from);
$stmt->bindParam(':to', $date_to);
$stmt->execute();
$daily_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Financial Reports - Admin Dashboard</title>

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

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
        flex-wrap: wrap;
    }

    .btn {
        padding: 12px 24px;
        border-radius: var(--radius-sm);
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

    .btn-success {
        background: linear-gradient(135deg, var(--success), #0f9e6a);
        color: white;
    }

    .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3);
    }

    /* Report Type Tabs */
    .report-tabs {
        display: flex;
        gap: 10px;
        background: white;
        padding: 8px;
        border-radius: 50px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--gray-200);
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .tab-btn {
        padding: 10px 24px;
        border-radius: 30px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        color: var(--gray-600);
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .tab-btn i {
        font-size: 18px;
    }

    .tab-btn.active {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .tab-btn:hover:not(.active) {
        background: var(--gray-100);
        color: var(--primary);
    }

    /* Period Badge */
    .period-badge {
        background: var(--primary-soft);
        color: var(--primary);
        padding: 8px 20px;
        border-radius: 40px;
        font-size: 14px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 1px solid var(--primary-light);
    }

    /* Stats Cards */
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

    .stat-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
    }

    .stat-label {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
        margin-bottom: 4px;
    }

    .stat-sub {
        color: var(--gray-500);
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .stat-sub i {
        font-size: 14px;
    }

    .stat-badge {
        background: var(--gray-100);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        color: var(--gray-600);
    }

    /* Cards */
    .card {
        background: white;
        border-radius: var(--radius-lg);
        padding: 28px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: var(--shadow-2xl);
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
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

    /* Filter Form */
    .filter-form {
        display: flex;
        gap: 16px;
        align-items: flex-end;
        flex-wrap: wrap;
        background: var(--gray-50);
        padding: 20px;
        border-radius: var(--radius-md);
    }

    .form-group {
        flex: 1;
        min-width: 200px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .form-actions {
        display: flex;
        gap: 12px;
    }

    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
        border-radius: var(--radius-md);
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        text-align: left;
        padding: 16px 12px;
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
        background: var(--gray-50);
        white-space: nowrap;
    }

    td {
        padding: 16px 12px;
        border-bottom: 1px solid var(--gray-100);
        color: var(--gray-700);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    tbody tr {
        transition: all 0.3s ease;
    }

    tbody tr:hover {
        background: var(--gray-50);
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-weight: 600;
        font-size: 16px;
    }

    .user-details {
        display: flex;
        flex-direction: column;
    }

    .user-name {
        font-weight: 600;
        color: var(--gray-800);
    }

    .user-email {
        font-size: 12px;
        color: var(--gray-500);
    }

    /* Badges */
    .badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .badge-success {
        background: var(--success-light);
        color: var(--success);
    }

    .badge-warning {
        background: var(--warning-light);
        color: var(--warning);
    }

    .badge-danger {
        background: var(--danger-light);
        color: var(--danger);
    }

    .badge-info {
        background: var(--info-light);
        color: var(--info);
    }

    .amount {
        font-weight: 600;
    }

    .amount-sek {
        color: var(--primary);
    }

    .amount-try {
        color: var(--success);
    }

    /* Chart Container */
    .chart-container {
        height: 300px;
        position: relative;
        margin-top: 20px;
    }

    /* Mobile Bottom Navigation */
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

    /* Responsive Design */
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1024px) {
        .container {
            padding: 20px;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .report-tabs {
            width: 100%;
            overflow-x: auto;
            justify-content: flex-start;
        }

        .tab-btn {
            padding: 8px 16px;
            font-size: 13px;
            white-space: nowrap;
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

        .card {
            padding: 20px;
        }

        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .chart-container {
            height: 250px;
        }

        .filter-form {
            flex-direction: column;
        }

        .form-group {
            width: 100%;
        }

        .form-actions {
            width: 100%;
        }

        .form-actions .btn {
            flex: 1;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
        }

        .page-header h1 {
            font-size: 24px;
        }

        .stat-value {
            font-size: 24px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            font-size: 20px;
        }

        .card-title i {
            width: 36px;
            height: 36px;
            font-size: 18px;
        }

        .card-title h2 {
            font-size: 18px;
        }
    }

    .hide-mobile {
        display: inline;
    }

    .show-mobile {
        display: none;
    }

    @media screen and (max-width: 768px) {
        .hide-mobile {
            display: none;
        }

        .show-mobile {
            display: inline;
        }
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

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item">
                <i class="ri-swap-line"></i>
                <span>Trans.</span>
            </a>
            <a href="users.php" class="mobile-nav-item">
                <i class="ri-user-settings-line"></i>
                <span>Users</span>
            </a>
            <a href="rates.php" class="mobile-nav-item">
                <i class="ri-exchange-line"></i>
                <span>Rates</span>
            </a>
            <a href="reports.php" class="mobile-nav-item active">
                <i class="ri-bar-chart-2-line"></i>
                <span>Reports</span>
            </a>
        </div>
    </div>

    <div class="container" style="padding-bottom: 80px;">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div>
                <h1>
                    <i class="ri-bar-chart-2-line" style="margin-right: 12px;"></i>
                    Financial Reports
                </h1>
                <p>
                    <i class="ri-calendar-line"></i>
                    <span class="period-badge">
                        <i class="ri-calendar-check-line"></i>
                        <?php echo $date_label; ?>: <?php echo date('d M Y', strtotime($date_from)); ?> -
                        <?php echo date('d M Y', strtotime($date_to)); ?>
                    </span>
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="exportToCSV('transactions')">
                    <i class="ri-download-line"></i>
                    <span class="hide-mobile">Export Transactions</span>
                    <span class="show-mobile">Export</span>
                </button>
                <button class="btn btn-outline" onclick="exportToCSV('users')">
                    <i class="ri-download-line"></i>
                    <span class="hide-mobile">Export Users</span>
                    <span class="show-mobile">Users</span>
                </button>
            </div>
        </div>

        <!-- Report Type Tabs -->
        <div class="report-tabs" data-aos="fade-up">
            <a href="?type=today" class="tab-btn <?php echo $report_type == 'today' ? 'active' : ''; ?>">
                <i class="ri-sun-line"></i>
                <span>Today</span>
            </a>
            <a href="?type=week" class="tab-btn <?php echo $report_type == 'week' ? 'active' : ''; ?>">
                <i class="ri-calendar-2-line"></i>
                <span>This Week</span>
            </a>
            <a href="?type=month" class="tab-btn <?php echo $report_type == 'month' ? 'active' : ''; ?>">
                <i class="ri-calendar-check-line"></i>
                <span>This Month</span>
            </a>
            <a href="?type=custom" class="tab-btn <?php echo $report_type == 'custom' ? 'active' : ''; ?>">
                <i class="ri-settings-line"></i>
                <span>Custom</span>
            </a>
        </div>

        <!-- Custom Date Filter (shown only for custom type) -->
        <?php if($report_type == 'custom'): ?>
        <div class="card" data-aos="fade-up">
            <form method="GET" class="filter-form">
                <input type="hidden" name="type" value="custom">

                <div class="form-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                </div>

                <div class="form-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-filter-3-line"></i>
                        Apply
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- Summary Statistics -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-swap-line"></i>
                    </div>
                    <div class="stat-label">Total Transactions</div>
                </div>
                <div class="stat-value"><?php echo number_format($summary['total_transactions']); ?></div>
                <div class="stat-sub">
                    <i class="ri-group-line"></i>
                    <?php echo $summary['unique_users']; ?> unique users
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-money-euro-circle-line"></i>
                    </div>
                    <div class="stat-label">Total Volume (SEK)</div>
                </div>
                <div class="stat-value"><?php echo number_format($summary['total_volume_sek'], 0); ?> SEK</div>
                <div class="stat-sub">
                    <i class="ri-money-lira-circle-line"></i>
                    ≈ <?php echo number_format($summary['total_volume_try'], 0); ?> TRY
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-checkbox-circle-line"></i>
                    </div>
                    <div class="stat-label">Paid Volume</div>
                </div>
                <div class="stat-value"><?php echo number_format($summary['paid_volume_sek'], 0); ?> SEK</div>
                <div class="stat-sub">
                    <span class="stat-badge">
                        <i class="ri-check-line"></i>
                        <?php echo $summary['paid_count']; ?> paid
                    </span>
                    <span class="stat-badge">
                        <i class="ri-time-line"></i>
                        <?php echo $summary['pending_count']; ?> pending
                    </span>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-percent-line"></i>
                    </div>
                    <div class="stat-label">Success Rate</div>
                </div>
                <div class="stat-value">
                    <?php echo $summary['total_transactions'] > 0 ? round(($summary['paid_count'] / $summary['total_transactions']) * 100) : 0; ?>%
                </div>
                <div class="stat-sub">
                    <i class="ri-close-line"></i>
                    <?php echo $summary['rejected_count']; ?> rejected
                </div>
            </div>
        </div>

        <!-- Daily Chart -->
        <?php if(!empty($daily_stats) && $report_type != 'custom'): ?>
        <div class="card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-line-chart-line"></i>
                    <h2>Daily Breakdown - <?php echo $date_label; ?></h2>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- User Breakdown Table -->
        <div class="card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-group-line"></i>
                    <h2>User Breakdown</h2>
                </div>
                <span class="card-badge">
                    <i class="ri-user-line"></i>
                    <?php echo count($user_stats); ?> active users
                </span>
            </div>

            <div class="table-responsive">
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Transactions</th>
                            <th>Total (SEK)</th>
                            <th>Total (TRY)</th>
                            <th>Paid</th>
                            <th>Pending</th>
                            <th>Last Transaction</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($user_stats)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px;">
                                <i class="ri-inbox-line"
                                    style="font-size: 40px; color: var(--gray-400); margin-bottom: 10px; display: block;"></i>
                                <p style="color: var(--gray-500);">No user activity in this period</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($user_stats as $user): ?>
                        <?php if($user['transaction_count'] > 0 || true): ?>
                        <tr>
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                                    </div>
                                    <div class="user-details">
                                        <span
                                            class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                        <span class="user-email">ID: #<?php echo $user['id']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <span><i class="ri-mail-line" style="color: var(--gray-400);"></i>
                                        <?php echo $user['email']; ?></span>
                                    <span><i class="ri-phone-line" style="color: var(--gray-400);"></i>
                                        <?php echo $user['phone'] ?: 'N/A'; ?></span>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 600;"><?php echo $user['transaction_count']; ?></span>
                            </td>
                            <td>
                                <span class="amount amount-sek"><?php echo number_format($user['total_sek'], 2); ?>
                                    SEK</span>
                            </td>
                            <td>
                                <span class="amount amount-try"><?php echo number_format($user['total_try'], 2); ?>
                                    TRY</span>
                            </td>
                            <td>
                                <span class="badge badge-success">
                                    <i class="ri-check-line"></i>
                                    <?php echo $user['paid_count']; ?>
                                    (<?php echo number_format($user['paid_sek'], 0); ?> SEK)
                                </span>
                            </td>
                            <td>
                                <?php if($user['pending_count'] > 0): ?>
                                <span class="badge badge-warning">
                                    <i class="ri-time-line"></i>
                                    <?php echo $user['pending_count']; ?>
                                </span>
                                <?php else: ?>
                                <span class="badge badge-info">0</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($user['last_transaction']): ?>
                                <div style="display: flex; flex-direction: column;">
                                    <span><?php echo date('d M Y', strtotime($user['last_transaction'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i', strtotime($user['last_transaction'])); ?></span>
                                </div>
                                <?php else: ?>
                                <span class="badge badge-info">No transactions</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="user-transactions.php?user_id=<?php echo $user['id']; ?>" class="btn btn-sm"
                                    style="background: var(--primary-soft); color: var(--primary); padding: 6px 12px; border-radius: 20px; text-decoration: none; font-size: 12px;">
                                    <i class="ri-eye-line"></i>
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Detailed Transactions Table -->
        <div class="card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-file-list-3-line"></i>
                    <h2>All Transactions</h2>
                </div>
                <span class="card-badge">
                    <i class="ri-database-2-line"></i>
                    <?php echo count($transactions); ?> transactions
                </span>
            </div>

            <div class="table-responsive">
                <table id="transactionsTable">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Reference</th>
                            <th>User</th>
                            <th>Sender</th>
                            <th>Amount (SEK)</th>
                            <th>Amount (TRY)</th>
                            <th>Rate</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($transactions)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px;">
                                <i class="ri-inbox-line"
                                    style="font-size: 40px; color: var(--gray-400); margin-bottom: 10px; display: block;"></i>
                                <p style="color: var(--gray-500);">No transactions in this period</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($transactions as $t): ?>
                        <tr>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i:s', strtotime($t['created_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <span
                                    style="font-family: monospace; font-weight: 600; color: var(--primary);"><?php echo $t['reference_code']; ?></span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo htmlspecialchars($t['full_name']); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo $t['email']; ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($t['sender_name']); ?></td>
                            <td>
                                <span
                                    style="font-weight: 600; color: var(--primary);"><?php echo number_format($t['amount_sek'], 2); ?>
                                    SEK</span>
                            </td>
                            <td>
                                <span
                                    style="font-weight: 600; color: var(--success);"><?php echo number_format($t['amount_try'], 2); ?>
                                    TRY</span>
                            </td>
                            <td>
                                <span
                                    style="font-weight: 500;"><?php echo number_format($t['exchange_rate_used'], 4); ?></span>
                            </td>
                            <td>
                                <?php 
                                    $status_class = '';
                                    $status_icon = '';
                                    switch($t['status']) {
                                        case 'paid':
                                            $status_class = 'badge-success';
                                            $status_icon = 'ri-checkbox-circle-line';
                                            break;
                                        case 'pending':
                                            $status_class = 'badge-warning';
                                            $status_icon = 'ri-time-line';
                                            break;
                                        case 'rejected':
                                            $status_class = 'badge-danger';
                                            $status_icon = 'ri-close-circle-line';
                                            break;
                                    }
                                ?>
                                <span class="badge <?php echo $status_class; ?>">
                                    <i class="<?php echo $status_icon; ?>"></i>
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="transaction-detail.php?id=<?php echo $t['id']; ?>" class="btn btn-sm"
                                    style="background: var(--info-light); color: var(--info); padding: 6px 12px; border-radius: 20px; text-decoration: none; font-size: 12px;">
                                    <i class="ri-eye-line"></i>
                                    Details
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100,
        disable: window.innerWidth < 768
    });

    <?php if(!empty($daily_stats) && $report_type != 'custom'): ?>
    // Daily Chart
    const ctx = document.getElementById('dailyChart').getContext('2d');

    const labels = [<?php foreach($daily_stats as $day): ?> '<?php echo date('d M', strtotime($day['date'])); ?>',
        <?php endforeach; ?>
    ];
    const sekData = [<?php foreach($daily_stats as $day): ?> <?php echo $day['daily_sek']; ?>, <?php endforeach; ?>];
    const tryData = [<?php foreach($daily_stats as $day): ?> <?php echo $day['daily_try']; ?>, <?php endforeach; ?>];

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                    label: 'Volume (SEK)',
                    data: sekData,
                    backgroundColor: 'rgba(37, 99, 235, 0.7)',
                    borderRadius: 8,
                    yAxisID: 'y'
                },
                {
                    label: 'Volume (TRY)',
                    data: tryData,
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    borderRadius: 8,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'SEK'
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'TRY'
                    },
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // Export to CSV function
    function exportToCSV(type) {
        let tableId = type === 'users' ? 'usersTable' : 'transactionsTable';
        let filename = type === 'users' ? 'user_report' : 'transaction_report';

        let csv = [];
        let rows = document.querySelectorAll(`#${tableId} tr`);

        rows.forEach(row => {
            let rowData = [];
            row.querySelectorAll('th, td').forEach(cell => {
                // Clean the text content (remove icons, etc)
                let text = cell.innerText.replace(/[^\x20-\x7E]/g, '').trim();
                rowData.push('"' + text.replace(/"/g, '""') + '"');
            });
            if (rowData.length > 0) {
                csv.push(rowData.join(','));
            }
        });

        let csvFile = new Blob([csv.join('\n')], {
            type: 'text/csv'
        });
        let downloadLink = document.createElement('a');
        downloadLink.download = filename + '_<?php echo $report_type; ?>_<?php echo date('Y-m-d'); ?>.csv';
        downloadLink.href = window.URL.createObjectURL(csvFile);
        downloadLink.style.display = 'none';
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);

        Swal.fire({
            icon: 'success',
            title: 'Export Complete',
            text: 'Report has been exported successfully.',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000
        });
    }

    // Responsive text helper
    function updateMobileVisibility() {
        const hideMobile = document.querySelectorAll('.hide-mobile');
        const showMobile = document.querySelectorAll('.show-mobile');

        if (window.innerWidth <= 768) {
            hideMobile.forEach(el => el.style.display = 'none');
            showMobile.forEach(el => el.style.display = 'inline');
        } else {
            hideMobile.forEach(el => el.style.display = 'inline');
            showMobile.forEach(el => el.style.display = 'none');
        }
    }

    window.addEventListener('load', updateMobileVisibility);
    window.addEventListener('resize', updateMobileVisibility);
    </script>

    <style>
    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-sm:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    </style>
</body>

</html>