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
$limit = 20;
$offset = ($page - 1) * $limit;

// Filter by read/unread
$filter = $_GET['filter'] ?? 'all';

// Build query for count
$count_query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id";
$count_params = [':user_id' => $user['id']];

if($filter == 'unread') {
    $count_query .= " AND is_read = FALSE";
} elseif($filter == 'read') {
    $count_query .= " AND is_read = TRUE";
}

$stmt = $db->prepare($count_query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get notifications
$query = "SELECT * FROM notifications WHERE user_id = :user_id";

if($filter == 'unread') {
    $query .= " AND is_read = FALSE";
} elseif($filter == 'read') {
    $query .= " AND is_read = TRUE";
}

$query .= " ORDER BY 
            CASE WHEN is_read = FALSE THEN 0 ELSE 1 END,
            created_at DESC 
            LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread count
$unread_query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = FALSE";
$stmt = $db->prepare($unread_query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$unread_count = $stmt->fetchColumn();

// Mark all as read
if(isset($_GET['mark_all'])) {
    $update = "UPDATE notifications SET is_read = TRUE WHERE user_id = :user_id AND is_read = FALSE";
    $stmt = $db->prepare($update);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    header('Location: notifications.php');
    exit();
}

// Mark single as read
if(isset($_GET['mark_read']) && isset($_GET['id'])) {
    $update = "UPDATE notifications SET is_read = TRUE WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($update);
    $stmt->bindParam(':id', $_GET['id']);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    header('Location: notifications.php' . ($filter != 'all' ? '?filter=' . $filter : ''));
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Notifications - Exchange System</title>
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
        --radius-full: 9999px;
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
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 32px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .header-title h1 {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: -0.02em;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .header-subtitle {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--gray-500);
        font-size: 15px;
    }

    .header-actions {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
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
    }

    .stat-badge {
        background: var(--primary);
        color: white;
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        margin-left: 12px;
    }

    /* Filter Tabs */
    .filter-tabs {
        display: flex;
        gap: 12px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .filter-tab {
        padding: 10px 20px;
        border-radius: 30px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1px solid var(--gray-200);
        color: var(--gray-600);
    }

    .filter-tab:hover {
        background: var(--gray-50);
        border-color: var(--gray-300);
    }

    .filter-tab.active {
        background: var(--primary);
        border-color: var(--primary);
        color: white;
    }

    .filter-tab i {
        font-size: 16px;
    }

    /* Notifications Container */
    .notifications-container {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .notifications-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .notifications-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .notifications-title i {
        font-size: 24px;
        color: var(--primary);
    }

    .notifications-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .unread-badge {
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

    /* Notification Items */
    .notification-list {
        display: flex;
        flex-direction: column;
    }

    .notification-item {
        padding: 24px 28px;
        border-bottom: 1px solid var(--gray-200);
        transition: all 0.3s ease;
        display: flex;
        gap: 16px;
        position: relative;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-item.unread {
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-left: 4px solid var(--primary);
    }

    .notification-item:hover {
        background: var(--gray-50);
    }

    .notification-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
    }

    .notification-icon.success {
        background: var(--success-light);
        color: var(--success);
    }

    .notification-icon.danger {
        background: var(--danger-light);
        color: var(--danger);
    }

    .notification-icon.warning {
        background: var(--warning-light);
        color: var(--warning);
    }

    .notification-icon.info {
        background: var(--info-light);
        color: var(--info);
    }

    .notification-content {
        flex: 1;
    }

    .notification-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 8px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .notification-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--gray-800);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .notification-badge {
        color: white;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .notification-message {
        color: var(--gray-600);
        font-size: 15px;
        margin-bottom: 12px;
        line-height: 1.6;
    }

    .notification-meta {
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }

    .notification-time {
        display: flex;
        align-items: center;
        gap: 6px;
        color: var(--gray-500);
        font-size: 13px;
    }

    .notification-time i {
        font-size: 16px;
    }

    .notification-actions {
        display: flex;
        gap: 12px;
        margin-left: auto;
    }

    .btn {
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 13px;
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
        padding: 8px;
        aspect-ratio: 1;
    }

    .btn-mark-read {
        background: var(--gray-100);
        color: var(--gray-600);
        border: 1px solid var(--gray-200);
    }

    .btn-mark-read:hover {
        background: var(--gray-200);
        color: var(--gray-800);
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
        background: linear-gradient(145deg, var(--gray-100), white);
        border-radius: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        color: var(--gray-400);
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
    }

    @media screen and (max-width: 1024px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .header-actions {
            width: 100%;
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

        .header-title h1 {
            font-size: 28px;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .notification-item {
            flex-direction: column;
            padding: 20px;
        }

        .notification-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .notification-actions {
            margin-left: 0;
            width: 100%;
            justify-content: flex-start;
        }

        .notification-meta {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }

        .notifications-header {
            padding: 20px;
        }

        body {
            padding-bottom: 80px;
        }
    }

    @media screen and (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .header-title h1 {
            font-size: 24px;
        }

        .stat-card {
            flex-direction: row;
            align-items: center;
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

        .filter-tabs {
            gap: 8px;
        }

        .filter-tab {
            padding: 8px 16px;
            font-size: 13px;
        }

        .notification-icon {
            width: 40px;
            height: 40px;
            font-size: 20px;
        }

        .notification-title {
            font-size: 15px;
        }

        .notification-message {
            font-size: 14px;
        }

        .pagination {
            gap: 4px;
        }

        .pagination-item {
            min-width: 36px;
            height: 36px;
        }

        .empty-icon {
            width: 100px;
            height: 100px;
            font-size: 40px;
        }

        .empty-title {
            font-size: 20px;
        }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .notification-item {
        animation: slideIn 0.4s ease-out;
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
            <a href="history.php" class="mobile-nav-item">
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
            <div class="header-title">
                <h1>
                    <i class="ri-notification-3-line" style="color: var(--primary);"></i>
                    Notifications
                </h1>
                <div class="header-subtitle">
                    <i class="ri-information-line"></i>
                    <span>Stay updated with your transaction status</span>
                </div>
            </div>
            <div class="header-actions">
                <?php if($unread_count > 0): ?>
                <a href="?mark_all=1" class="btn btn-outline"
                    onclick="return confirm('Mark all notifications as read?')">
                    <i class="ri-check-double-line"></i>
                    Mark All Read
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-notification-4-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Notifications</div>
                    <div class="stat-value"><?php echo number_format($total_records); ?></div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-mail-unread-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Unread</div>
                    <div class="stat-value">
                        <?php echo number_format($unread_count); ?>
                        <?php if($unread_count > 0): ?>
                        <span class="stat-badge">New</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">
                    <i class="ri-mail-check-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Read</div>
                    <div class="stat-value"><?php echo number_format($total_records - $unread_count); ?></div>
                </div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?filter=all" class="filter-tab <?php echo $filter == 'all' ? 'active' : ''; ?>">
                <i class="ri-notification-3-line"></i>
                All
            </a>
            <a href="?filter=unread" class="filter-tab <?php echo $filter == 'unread' ? 'active' : ''; ?>">
                <i class="ri-mail-unread-line"></i>
                Unread
                <?php if($unread_count > 0): ?>
                <span style="background: rgba(255,255,255,0.2); padding: 2px 8px; border-radius: 20px;">
                    <?php echo $unread_count; ?>
                </span>
                <?php endif; ?>
            </a>
            <a href="?filter=read" class="filter-tab <?php echo $filter == 'read' ? 'active' : ''; ?>">
                <i class="ri-mail-check-line"></i>
                Read
            </a>
        </div>

        <!-- Notifications List -->
        <div class="notifications-container">
            <div class="notifications-header">
                <div class="notifications-title">
                    <i class="ri-history-line"></i>
                    <h2>Recent Notifications</h2>
                </div>
                <span class="unread-badge">
                    <i class="ri-mail-unread-line"></i>
                    <?php echo $unread_count; ?> unread
                </span>
            </div>

            <?php if(count($notifications) > 0): ?>
            <div class="notification-list">
                <?php foreach($notifications as $n): ?>
                <?php
                        $icon_class = 'info';
                        $icon_name = 'ri-information-line';
                        switch($n['type']) {
                            case 'success':
                                $icon_class = 'success';
                                $icon_name = 'ri-checkbox-circle-line';
                                break;
                            case 'danger':
                                $icon_class = 'danger';
                                $icon_name = 'ri-close-circle-line';
                                break;
                            case 'warning':
                                $icon_class = 'warning';
                                $icon_name = 'ri-alert-line';
                                break;
                            case 'info':
                                $icon_class = 'info';
                                $icon_name = 'ri-information-line';
                                break;
                        }
                    ?>
                <div class="notification-item <?php echo !$n['is_read'] ? 'unread' : ''; ?>">
                    <div class="notification-icon <?php echo $icon_class; ?>">
                        <i class="<?php echo $icon_name; ?>"></i>
                    </div>

                    <div class="notification-content">
                        <div class="notification-header">
                            <div class="notification-title">
                                <?php echo htmlspecialchars($n['title']); ?>
                                <?php if(!$n['is_read']): ?>
                                <span class="notification-badge">New</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="notification-message">
                            <?php echo htmlspecialchars($n['message']); ?>
                        </div>

                        <div class="notification-meta">
                            <span class="notification-time">
                                <i class="ri-time-line"></i>
                                <?php 
                                    $time = strtotime($n['created_at']);
                                    $now = time();
                                    $diff = $now - $time;
                                    
                                    if($diff < 60) {
                                        echo 'Just now';
                                    } elseif($diff < 3600) {
                                        echo floor($diff / 60) . ' minutes ago';
                                    } elseif($diff < 86400) {
                                        echo floor($diff / 3600) . ' hours ago';
                                    } else {
                                        echo date('d M Y, H:i', $time);
                                    }
                                    ?>
                            </span>

                            <div class="notification-actions">
                                <?php if(!$n['is_read']): ?>
                                <a href="?mark_read=1&id=<?php echo $n['id']; ?>&filter=<?php echo $filter; ?>"
                                    class="btn btn-mark-read btn-sm">
                                    <i class="ri-mail-check-line"></i>
                                    Mark Read
                                </a>
                                <?php endif; ?>

                                <?php if(!empty($n['link'])): ?>
                                <a href="<?php echo htmlspecialchars($n['link']); ?>" class="btn btn-primary btn-sm">
                                    <i class="ri-eye-line"></i>
                                    View Details
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&filter=<?php echo $filter; ?>" class="pagination-item">
                    <i class="ri-arrow-left-s-line"></i>
                </a>
                <?php endif; ?>

                <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    
                    if($start > 1): ?>
                <a href="?page=1&filter=<?php echo $filter; ?>" class="pagination-item">1</a>
                <?php if($start > 2): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <?php endif; ?>

                <?php for($i = $start; $i <= $end; $i++): ?>
                <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>"
                    class="pagination-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>

                <?php if($end < $total_pages): ?>
                <?php if($end < $total_pages - 1): ?>
                <span class="pagination-dots">...</span>
                <?php endif; ?>
                <a href="?page=<?php echo $total_pages; ?>&filter=<?php echo $filter; ?>"
                    class="pagination-item"><?php echo $total_pages; ?></a>
                <?php endif; ?>

                <?php if($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&filter=<?php echo $filter; ?>" class="pagination-item">
                    <i class="ri-arrow-right-s-line"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="ri-notification-off-line"></i>
                </div>
                <h3 class="empty-title">No Notifications</h3>
                <p class="empty-text">
                    <?php if($filter == 'unread'): ?>
                    You don't have any unread notifications. Great job staying caught up!
                    <?php elseif($filter == 'read'): ?>
                    You haven't read any notifications yet.
                    <?php else: ?>
                    You're all caught up! Check back later for updates on your transactions.
                    <?php endif; ?>
                </p>
                <?php if($filter != 'all'): ?>
                <a href="?filter=all" class="btn btn-outline" style="margin-top: 16px;">
                    <i class="ri-notification-3-line"></i>
                    View All Notifications
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Auto-refresh notifications every 30 seconds
    setTimeout(function() {
        location.reload();
    }, 30000);

    // Active mobile nav
    document.addEventListener('DOMContentLoaded', function() {
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === 'profile.php') {
                item.classList.remove('active');
            }
        });
    });

    // Smooth scroll to top when changing pages
    document.querySelectorAll('.pagination-item, .filter-tab').forEach(link => {
        link.addEventListener('click', function(e) {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>