<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();

// Get today's stats
$today = date('Y-m-d');
$query = "SELECT 
    COUNT(*) as total_today,
    COALESCE(SUM(amount_sek), 0) as volume_today,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_today
    FROM transactions WHERE DATE(created_at) = :today";
$stmt = $db->prepare($query);
$stmt->bindParam(':today', $today);
$stmt->execute();
$today_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get total stats
$query = "SELECT 
    COUNT(*) as total_transactions,
    COALESCE(SUM(amount_sek), 0) as total_volume,
    COUNT(DISTINCT user_id) as total_users
    FROM transactions";
$stmt = $db->prepare($query);
$stmt->execute();
$total_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get pending users
$query = "SELECT COUNT(*) as pending_users FROM users WHERE status = 'pending'";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_users = $stmt->fetchColumn();

// Get recent transactions
$query = "SELECT t.*, u.full_name FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          ORDER BY t.created_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current rate
$current_rate = getCurrentExchangeRate();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Admin Dashboard - Exchange System</title>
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
        --radius-lg: 20px;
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

    /* Professional Header */
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 32px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .welcome-section {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .welcome-avatar {
        width: 56px;
        height: 56px;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 24px;
        box-shadow: var(--shadow-lg);
    }

    .welcome-text h1 {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 6px;
        color: var(--gray-800);
        letter-spacing: -0.02em;
    }

    .welcome-text p {
        color: var(--gray-500);
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rate-card {
        background: white;
        padding: 20px 28px;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(10px);
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .rate-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
    }

    .rate-info small {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .rate-info .rate-value {
        font-size: 26px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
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
        border: 1px solid var(--gray-100);
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--primary-light));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
    }

    .stat-card:hover::before {
        opacity: 1;
    }

    .stat-icon {
        width: 52px;
        height: 52px;
        background: var(--primary-soft);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
        margin-bottom: 20px;
    }

    .stat-label {
        color: var(--gray-500);
        font-size: 14px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
    }

    .stat-value {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
        letter-spacing: -0.02em;
    }

    .stat-sub {
        color: var(--gray-500);
        font-size: 13px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .stat-sub i {
        color: var(--success);
    }

    /* Quick Actions */
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 20px;
        margin-bottom: 40px;
    }

    .action-card {
        background: white;
        padding: 24px;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-md);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-100);
        text-decoration: none;
        color: inherit;
    }

    .action-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-xl);
        border-color: var(--primary-light);
    }

    .action-icon {
        width: 64px;
        height: 64px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 28px;
    }

    .action-content {
        flex: 1;
    }

    .action-title {
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 6px;
        color: var(--gray-800);
    }

    .action-desc {
        color: var(--gray-500);
        font-size: 14px;
    }

    .action-arrow {
        color: var(--gray-400);
        font-size: 20px;
        transition: transform 0.3s ease;
    }

    .action-card:hover .action-arrow {
        transform: translateX(6px);
        color: var(--primary);
    }

    /* Card for Current Rate */
    .card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        margin-bottom: 32px;
    }

    .card-header {
        padding: 24px 28px;
        background: white;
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
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .card-title i {
        font-size: 24px;
        color: var(--primary);
    }

    .card-body {
        padding: 28px;
    }

    /* Transactions Section */
    .transactions-section {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        margin-bottom: 32px;
    }

    .section-header {
        padding: 24px 28px;
        background: white;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .section-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .section-title i {
        font-size: 24px;
        color: var(--primary);
    }

    .section-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    /* Transaction Cards (Mobile) */
    .transaction-cards {
        display: none;
        padding: 20px;
        background: var(--gray-50);
    }

    .transaction-item {
        background: white;
        border-radius: var(--radius-md);
        padding: 20px;
        margin-bottom: 16px;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
    }

    .transaction-item:hover {
        box-shadow: var(--shadow-md);
        border-color: var(--gray-200);
    }

    .transaction-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 12px;
    }

    .transaction-ref {
        font-weight: 700;
        color: var(--gray-800);
        font-size: 15px;
        letter-spacing: 0.5px;
    }

    .user-info {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid var(--gray-100);
    }

    .user-avatar {
        width: 36px;
        height: 36px;
        background: var(--primary-soft);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 18px;
    }

    .user-name {
        font-weight: 600;
        color: var(--gray-800);
    }

    .status-badge {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: capitalize;
    }

    .status-paid {
        background: var(--success-light);
        color: var(--success);
    }

    .status-pending {
        background: var(--warning-light);
        color: var(--warning);
    }

    .status-failed {
        background: var(--danger-light);
        color: var(--danger);
    }

    .transaction-details {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 12px;
    }

    .amount-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .amount-label {
        color: var(--gray-500);
        font-size: 14px;
    }

    .amount-value {
        font-weight: 600;
        color: var(--gray-800);
    }

    .amount-value.success {
        color: var(--success);
    }

    .transaction-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 16px;
        padding-top: 16px;
        border-top: 1px solid var(--gray-100);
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
    }

    .transactions-table tr:hover td {
        background: var(--gray-50);
    }

    .btn {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        background: var(--primary-dark);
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
        border-color: var(--gray-400);
    }

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
    }

    /* Rate Display */
    .rate-display {
        display: flex;
        align-items: center;
        gap: 32px;
        flex-wrap: wrap;
    }

    .rate-big {
        font-size: 42px;
        font-weight: 800;
        color: var(--primary);
        line-height: 1.2;
    }

    .rate-updated {
        color: var(--gray-500);
        font-size: 14px;
    }

    .rate-updated i {
        margin-right: 4px;
    }

    /* Help Section */
    .help-section {
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-radius: var(--radius-lg);
        padding: 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 24px;
        border: 1px solid var(--gray-200);
        margin-top: 32px;
    }

    .help-content {
        display: flex;
        align-items: center;
        gap: 24px;
    }

    .help-icon {
        width: 72px;
        height: 72px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 32px;
    }

    .help-text h3 {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 8px;
        color: var(--gray-800);
    }

    .help-text p {
        color: var(--gray-500);
        font-size: 15px;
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

    /* Responsive Design */
    @media screen and (max-width: 1280px) {
        .container {
            padding: 20px 24px;
        }

        .stats-grid {
            gap: 20px;
        }
    }

    @media screen and (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .quick-actions-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .dashboard-header {
            flex-direction: column;
            align-items: stretch;
        }

        .rate-card {
            width: 100%;
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
        }

        .welcome-section {
            width: 100%;
        }

        .welcome-text h1 {
            font-size: 24px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .quick-actions-grid {
            grid-template-columns: 1fr;
        }

        .transactions-table {
            display: none;
        }

        .transaction-cards {
            display: block;
        }

        .mobile-bottom-nav {
            display: block;
        }

        body {
            padding-bottom: 80px;
        }

        .rate-big {
            font-size: 32px;
        }

        .card-body {
            padding: 20px;
        }

        .help-section {
            flex-direction: column;
            text-align: center;
        }

        .help-content {
            flex-direction: column;
            text-align: center;
        }
    }

    @media screen and (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .stat-card {
            flex-direction: row;
            align-items: center;
            gap: 16px;
        }

        .stat-icon {
            margin-bottom: 0;
        }

        .stat-info {
            flex: 1;
        }

        .welcome-avatar {
            width: 48px;
            height: 48px;
        }

        .welcome-text h1 {
            font-size: 20px;
        }

        .rate-card {
            padding: 16px;
        }

        .rate-info .rate-value {
            font-size: 22px;
        }

        .action-card {
            padding: 20px;
        }

        .action-icon {
            width: 56px;
            height: 56px;
            font-size: 24px;
        }

        .rate-display {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
        }
    }

    /* Animations */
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
    .action-card,
    .transaction-item {
        animation: fadeInUp 0.6s ease-out;
    }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <!-- Professional Mobile Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item active">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item">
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

    <div class="container">
        <!-- Professional Welcome Header -->
        <div class="dashboard-header">
            <div class="welcome-section">
                <div class="welcome-avatar">
                    <i class="ri-shield-user-fill"></i>
                </div>
                <div class="welcome-text">
                    <h1>Admin Dashboard</h1>
                    <p>
                        <i class="ri-calendar-line"></i>
                        <?php echo date('l, d F Y'); ?> •
                        <i class="ri-time-line"></i>
                        <?php echo date('H:i'); ?>
                    </p>
                </div>
            </div>

            <div class="rate-card">
                <div class="rate-icon">
                    <i class="ri-exchange-line"></i>
                </div>
                <div class="rate-info">
                    <small>Current Exchange Rate</small>
                    <div class="rate-value">
                        1 SEK = <?php echo number_format($current_rate, 4); ?> TRY
                    </div>
                </div>
            </div>
        </div>

        <!-- Professional Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-money-dollar-circle-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Today's Volume</div>
                    <div class="stat-value"><?php echo number_format($today_stats['volume_today'], 0); ?> SEK</div>
                    <div class="stat-sub">
                        <i class="ri-arrow-up-line"></i>
                        <?php echo $today_stats['total_today']; ?> transactions
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-time-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Pending Today</div>
                    <div class="stat-value"><?php echo $today_stats['pending_today']; ?></div>
                    <div class="stat-sub">
                        <i class="ri-alert-line"></i>
                        Require attention
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-bar-chart-2-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Volume</div>
                    <div class="stat-value"><?php echo number_format($total_stats['total_volume'], 0); ?> SEK</div>
                    <div class="stat-sub">
                        <i class="ri-stack-line"></i>
                        All time
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-group-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value"><?php echo $total_stats['total_users']; ?></div>
                    <div class="stat-sub">
                        <i class="ri-user-star-line"></i>
                        <?php echo $pending_users; ?> pending
                    </div>
                </div>
            </div>
        </div>

        <!-- Professional Quick Actions -->
        <div class="quick-actions-grid">
            <a href="transactions.php" class="action-card">
                <div class="action-icon">
                    <i class="ri-swap-line"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">All Transactions</div>
                    <div class="action-desc">View and manage transfers</div>
                </div>
                <i class="ri-arrow-right-s-line action-arrow"></i>
            </a>

            <a href="users.php" class="action-card">
                <div class="action-icon">
                    <i class="ri-user-settings-line"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">User Management</div>
                    <div class="action-desc">Manage users & approvals</div>
                </div>
                <i class="ri-arrow-right-s-line action-arrow"></i>
            </a>

            <a href="rates.php" class="action-card">
                <div class="action-icon">
                    <i class="ri-exchange-funds-line"></i>
                </div>
                <div class="action-content">
                    <div class="action-title">Exchange Rates</div>
                    <div class="action-desc">Update currency rates</div>
                </div>
                <i class="ri-arrow-right-s-line action-arrow"></i>
            </a>
        </div>

        <!-- Current Rate Card -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-exchange-line"></i>
                    <h2>Current Exchange Rate</h2>
                </div>
                <a href="rates.php" class="btn btn-primary btn-sm">
                    <i class="ri-edit-line"></i>
                    Update Rate
                </a>
            </div>
            <div class="card-body">
                <div class="rate-display">
                    <div class="rate-big">1 SEK = <?php echo number_format($current_rate, 4); ?> TRY</div>
                    <div class="rate-updated">
                        <i class="ri-time-line"></i>
                        Last updated: <?php 
                            $query = "SELECT updated_at FROM exchange_rates ORDER BY id DESC LIMIT 1";
                            $stmt = $db->prepare($query);
                            $stmt->execute();
                            echo date('d M Y H:i', strtotime($stmt->fetchColumn()));
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions Section -->
        <div class="transactions-section">
            <div class="section-header">
                <div class="section-title">
                    <i class="ri-history-line"></i>
                    <h2>Recent Transactions</h2>
                </div>
                <a href="transactions.php" class="btn btn-outline btn-sm">
                    <i class="ri-external-link-line"></i>
                    View All
                </a>
            </div>

            <!-- Mobile Transaction Cards -->
            <div class="transaction-cards">
                <?php if(empty($recent_transactions)): ?>
                <div
                    style="text-align: center; padding: 48px 24px; background: white; border-radius: var(--radius-md);">
                    <i class="ri-inbox-line" style="font-size: 48px; color: var(--gray-400); margin-bottom: 16px;"></i>
                    <h3 style="color: var(--gray-700); margin-bottom: 8px;">No transactions yet</h3>
                    <p style="color: var(--gray-500);">Transactions will appear here</p>
                </div>
                <?php else: ?>
                <?php foreach($recent_transactions as $t): ?>
                <div class="transaction-item">
                    <div class="transaction-header">
                        <span class="transaction-ref">
                            <i class="ri-barcode-line" style="margin-right: 8px; color: var(--gray-400);"></i>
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
                                case 'failed':
                                    $statusClass = 'status-failed';
                                    $statusIcon = 'ri-error-warning-fill';
                                    break;
                                default:
                                    $statusClass = 'status-pending';
                                    $statusIcon = 'ri-time-fill';
                            }
                        ?>
                        <span class="status-badge <?php echo $statusClass; ?>">
                            <i class="<?php echo $statusIcon; ?>"></i>
                            <?php echo ucfirst($t['status']); ?>
                        </span>
                    </div>

                    <div class="user-info">
                        <div class="user-avatar">
                            <i class="ri-user-line"></i>
                        </div>
                        <div class="user-name"><?php echo $t['full_name']; ?></div>
                    </div>

                    <div class="transaction-details">
                        <div class="amount-row">
                            <span class="amount-label">Amount (SEK)</span>
                            <span class="amount-value"><?php echo number_format($t['amount_sek'], 2); ?> SEK</span>
                        </div>
                        <div class="amount-row">
                            <span class="amount-label">Amount (TRY)</span>
                            <span class="amount-value success"><?php echo number_format($t['amount_try'], 2); ?>
                                TRY</span>
                        </div>
                        <div class="amount-row">
                            <span class="amount-label">Rate</span>
                            <span class="amount-value">1 SEK = <?php echo $t['exchange_rate_used']; ?> TRY</span>
                        </div>
                    </div>

                    <div class="transaction-footer">
                        <span style="color: var(--gray-500); font-size: 13px;">
                            <i class="ri-calendar-line"></i>
                            <?php echo date('d M Y H:i', strtotime($t['created_at'])); ?>
                        </span>
                        <a href="transaction-detail.php?id=<?php echo $t['id']; ?>" class="btn btn-outline btn-sm">
                            <i class="ri-eye-line"></i>
                            View
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Desktop Table -->
            <table class="transactions-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>User</th>
                        <th>Amount (SEK)</th>
                        <th>Amount (TRY)</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($recent_transactions)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 48px;">
                            <i class="ri-inbox-line"
                                style="font-size: 32px; color: var(--gray-400); margin-bottom: 16px; display: block;"></i>
                            <p style="color: var(--gray-500);">No transactions found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach($recent_transactions as $t): ?>
                    <tr>
                        <td>
                            <strong style="color: var(--gray-800);"><?php echo $t['reference_code']; ?></strong>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <div
                                    style="width: 32px; height: 32px; background: var(--primary-soft); border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                                    <i class="ri-user-line" style="color: var(--primary); font-size: 16px;"></i>
                                </div>
                                <span><?php echo $t['full_name']; ?></span>
                            </div>
                        </td>
                        <td><?php echo number_format($t['amount_sek'], 2); ?> SEK</td>
                        <td style="font-weight: 600; color: var(--success);">
                            <?php echo number_format($t['amount_try'], 2); ?> TRY</td>
                        <td>
                            <span class="status-badge <?php 
                                echo $t['status'] == 'paid' ? 'status-paid' : ($t['status'] == 'pending' ? 'status-pending' : 'status-failed'); 
                            ?>">
                                <i class="<?php 
                                    echo $t['status'] == 'paid' ? 'ri-checkbox-circle-fill' : ($t['status'] == 'pending' ? 'ri-time-fill' : 'ri-error-warning-fill'); 
                                ?>"></i>
                                <?php echo ucfirst($t['status']); ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y H:i', strtotime($t['created_at'])); ?></td>
                        <td>
                            <a href="transaction-detail.php?id=<?php echo $t['id']; ?>" class="btn btn-outline btn-sm">
                                <i class="ri-eye-line"></i>
                                View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <script src="/assets/js/app.js"></script>

    <script>
    // Smooth scroll and animation enhancements
    document.addEventListener('DOMContentLoaded', function() {
        // Add active state to mobile navigation based on current page
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });

        // Add subtle hover effects to cards
        const cards = document.querySelectorAll('.stat-card, .action-card, .transaction-item');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transition = 'all 0.3s ease';
            });
        });
    });
    </script>
</body>

</html>