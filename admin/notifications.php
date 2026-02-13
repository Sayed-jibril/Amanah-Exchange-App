<?php
// admin/notifications.php - FIXED VERSION
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();

// Handle bulk actions
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $notification_ids = $_POST['notification_ids'] ?? [];
    
    if($action == 'mark_read' && !empty($notification_ids)) {
        $placeholders = implode(',', array_fill(0, count($notification_ids), '?'));
        $query = "UPDATE notifications SET is_read = TRUE WHERE id IN ($placeholders)";
        $stmt = $db->prepare($query);
        $stmt->execute($notification_ids);
        logActivity($_SESSION['user_id'], 'BULK_MARK_READ', 'notification', 0);
    } elseif($action == 'delete' && !empty($notification_ids)) {
        $placeholders = implode(',', array_fill(0, count($notification_ids), '?'));
        $query = "DELETE FROM notifications WHERE id IN ($placeholders)";
        $stmt = $db->prepare($query);
        $stmt->execute($notification_ids);
        logActivity($_SESSION['user_id'], 'BULK_DELETE_NOTIFICATIONS', 'notification', 0);
    }
    
    header('Location: notifications.php');
    exit();
}

// Mark all as read
if(isset($_GET['mark_all'])) {
    $query = "UPDATE notifications SET is_read = TRUE WHERE user_id IN (SELECT id FROM users WHERE role = 'admin')";
    $db->prepare($query)->execute();
    logActivity($_SESSION['user_id'], 'MARK_ALL_READ', 'notification', 0);
    header('Location: notifications.php');
    exit();
}

// Get all admin notifications
$query = "SELECT n.*, u.full_name as sender_name, u.email as sender_email
          FROM notifications n 
          LEFT JOIN users u ON n.user_id = u.id 
          WHERE n.user_id IN (SELECT id FROM users WHERE role = 'admin')
          ORDER BY n.created_at DESC 
          LIMIT 100";
$stmt = $db->prepare($query);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get notification stats
$stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_read = FALSE THEN 1 ELSE 0 END) as unread,
                    COUNT(DISTINCT DATE(created_at)) as days,
                    MAX(created_at) as last_notification
                FROM notifications 
                WHERE user_id IN (SELECT id FROM users WHERE role = 'admin')";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Ensure stats have values
if(!$stats) {
    $stats = [
        'total' => 0,
        'unread' => 0,
        'days' => 0,
        'last_notification' => null
    ];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>System Notifications - Admin Dashboard</title>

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

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        transition: all 0.3s ease;
        background: var(--gray-100);
        color: var(--gray-700);
        border: none;
        cursor: pointer;
    }

    .btn-sm:hover {
        background: var(--primary-soft);
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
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
        color: var(--gray-500);
        margin-top: 4px;
        display: flex;
        gap: 12px;
    }

    .stat-sub-item {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    /* Filter Section */
    .filter-section {
        background: white;
        border-radius: var(--radius-lg);
        padding: 24px;
        margin-bottom: 24px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-100);
    }

    .filter-grid {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        align-items: center;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-group label {
        display: block;
        margin-bottom: 8px;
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
        width: 100%;
        padding: 14px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        color: var(--gray-800);
        background: white;
        transition: all 0.3s ease;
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

    /* Bulk Actions */
    .bulk-actions {
        background: white;
        border-radius: var(--radius-md);
        padding: 20px;
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        border: 1px solid var(--gray-200);
        box-shadow: var(--shadow-md);
    }

    .select-all-container {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .select-all-container input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: var(--primary);
    }

    .bulk-action-select {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .bulk-action-select select {
        padding: 12px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        min-width: 160px;
    }

    /* Notification Items */
    .notifications-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .notification-item {
        background: white;
        border-radius: var(--radius-lg);
        padding: 20px;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
        position: relative;
        overflow: hidden;
    }

    .notification-item.unread {
        background: var(--primary-soft);
        border-left: 4px solid var(--primary);
    }

    .notification-item:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
        border-color: var(--primary-light);
    }

    .notification-item.unread:hover {
        background: linear-gradient(145deg, var(--primary-soft), white);
    }

    .notification-checkbox {
        position: absolute;
        top: 20px;
        left: 20px;
    }

    .notification-checkbox input {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: var(--primary);
    }

    .notification-content {
        margin-left: 40px;
    }

    .notification-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 12px;
    }

    .notification-title {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .notification-title h3 {
        font-size: 16px;
        font-weight: 600;
        color: var(--gray-800);
        margin: 0;
    }

    .notification-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .notification-badge {
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: white;
    }

    .notification-time {
        display: flex;
        align-items: center;
        gap: 6px;
        color: var(--gray-500);
        font-size: 13px;
    }

    .notification-message {
        color: var(--gray-600);
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 16px;
        padding-left: 52px;
    }

    .notification-footer {
        display: flex;
        gap: 24px;
        flex-wrap: wrap;
        padding-left: 52px;
        font-size: 13px;
        color: var(--gray-500);
    }

    .notification-footer span {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .notification-footer i {
        font-size: 14px;
        color: var(--gray-400);
    }

    .notification-actions {
        display: flex;
        gap: 12px;
        margin-left: auto;
    }

    .notification-actions a {
        color: var(--primary);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .notification-actions a:hover {
        color: var(--primary-dark);
        transform: translateX(2px);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 80px 24px;
        background: white;
        border-radius: var(--radius-lg);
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
        max-width: 400px;
        margin-left: auto;
        margin-right: auto;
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

    /* Responsive Design */
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1200px) {
        .container {
            padding: 20px;
        }
    }

    @media screen and (max-width: 1024px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .filter-grid {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-group {
            width: 100%;
        }

        .bulk-actions {
            flex-direction: column;
            align-items: flex-start;
        }

        .bulk-action-select {
            width: 100%;
        }

        .bulk-action-select select {
            flex: 1;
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

        .card-title i {
            width: 36px;
            height: 36px;
            font-size: 18px;
        }

        .card-title h2 {
            font-size: 18px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .notification-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .notification-footer {
            flex-direction: column;
            gap: 12px;
            padding-left: 0;
        }

        .notification-message {
            padding-left: 0;
        }

        .notification-actions {
            margin-left: 0;
        }

        .notification-content {
            margin-left: 0;
        }

        .notification-checkbox {
            position: relative;
            top: 0;
            left: 0;
            margin-bottom: 12px;
        }

        .stat-card {
            padding: 16px;
        }

        .stat-value {
            font-size: 24px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            font-size: 22px;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
            padding-bottom: 80px;
        }

        .page-header h1 {
            font-size: 24px;
        }

        .card {
            padding: 16px;
        }

        .notification-item {
            padding: 16px;
        }

        .notification-title h3 {
            font-size: 15px;
        }

        .notification-time {
            font-size: 12px;
        }

        .notification-message {
            font-size: 13px;
        }

        .stat-label {
            font-size: 11px;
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

    /* Touch-friendly improvements */
    button,
    .btn,
    .mobile-nav-item,
    .notification-item {
        min-height: 44px;
        touch-action: manipulation;
    }

    input,
    select,
    textarea {
        font-size: 16px !important;
    }

    /* Animations */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* Print styles */
    @media print {

        .mobile-bottom-nav,
        .bg-animation,
        .btn,
        .header-actions,
        .filter-section,
        .bulk-actions {
            display: none !important;
        }

        .container {
            padding: 0;
        }

        .card {
            break-inside: avoid;
            box-shadow: none;
            border: 1px solid #ddd;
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
                <span>Home</span>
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

        </div>
    </div>

    <div class="container" style="padding-bottom: 80px;">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div>
                <h1>
                    <i class="ri-notification-3-line" style="margin-right: 12px;"></i>
                    System Notifications
                </h1>
                <p>
                    <i class="ri-alert-line"></i>
                    Monitor system events and alerts
                </p>
            </div>
            <div class="header-actions">
                <a href="?mark_all=1" class="btn btn-outline" onclick="return confirmMarkAll()">
                    <i class="ri-check-double-line"></i>
                    <span class="hide-mobile">Mark All Read</span>
                    <span class="show-mobile">Mark All</span>
                </a>
                <a href="notifications.php" class="btn btn-primary">
                    <i class="ri-refresh-line"></i>
                    <span class="hide-mobile">Refresh</span>
                    <span class="show-mobile">Refresh</span>
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon">
                    <i class="ri-notification-3-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Notifications</div>
                    <div class="stat-value"><?php echo number_format($stats['total']); ?></div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-calendar-line"></i>
                            Lifetime
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon">
                    <i class="ri-mail-unread-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Unread</div>
                    <div class="stat-value" style="color: var(--danger);"><?php echo number_format($stats['unread']); ?>
                    </div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-mail-line"></i>
                            Need attention
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon">
                    <i class="ri-calendar-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Last 30 Days</div>
                    <div class="stat-value" style="color: var(--warning);"><?php echo number_format($stats['days']); ?>
                        days</div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-history-line"></i>
                            Active period
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon">
                    <i class="ri-time-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Last Notification</div>
                    <div class="stat-value" style="font-size: 18px;">
                        <?php echo $stats['last_notification'] ? time_elapsed_string($stats['last_notification']) : 'Never'; ?>
                    </div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-clock-line"></i>
                            <?php echo $stats['last_notification'] ? date('H:i', strtotime($stats['last_notification'])) : '-'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section" data-aos="fade-up">
            <div class="filter-grid">
                <div class="filter-group">
                    <label>
                        <i class="ri-search-line"></i>
                        Search
                    </label>
                    <input type="text" id="searchInput" class="filter-input" placeholder="Search notifications..."
                        onkeyup="filterNotifications()">
                </div>

                <div class="filter-group">
                    <label>
                        <i class="ri-price-tag-3-line"></i>
                        Type
                    </label>
                    <select id="typeFilter" class="filter-select" onchange="filterNotifications()">
                        <option value="all">All Types</option>
                        <option value="info">Info</option>
                        <option value="success">Success</option>
                        <option value="warning">Warning</option>
                        <option value="danger">Danger</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>
                        <i class="ri-mail-check-line"></i>
                        Status
                    </label>
                    <select id="statusFilter" class="filter-select" onchange="filterNotifications()">
                        <option value="all">All Status</option>
                        <option value="unread">Unread Only</option>
                        <option value="read">Read Only</option>
                    </select>
                </div>

                <div style="display: flex; align-items: flex-end;">
                    <button class="btn btn-outline" onclick="resetFilters()">
                        <i class="ri-restart-line"></i>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <!-- Bulk Actions -->
        <form method="POST" id="notificationsForm" onsubmit="return confirmBulkAction()">
            <div class="bulk-actions" data-aos="fade-up">
                <div class="select-all-container">
                    <input type="checkbox" id="select-all">
                    <label for="select-all" style="font-weight: 500;">Select All</label>
                    <span style="color: var(--gray-500); font-size: 14px;" id="selectedCount">0 selected</span>
                </div>

                <div class="bulk-action-select">
                    <select name="action" id="bulk-action" required>
                        <option value="">Bulk Actions</option>
                        <option value="mark_read">✓ Mark as Read</option>
                        <option value="delete">🗑️ Delete</option>
                    </select>
                    <button type="submit" class="btn btn-primary">Apply</button>
                </div>
            </div>

            <!-- Notifications List -->
            <?php if(!empty($notifications)): ?>
            <div class="notifications-list">
                <?php foreach($notifications as $n): ?>
                <div class="notification-item <?php echo !$n['is_read'] ? 'unread' : ''; ?>"
                    data-type="<?php echo $n['type']; ?>" data-read="<?php echo $n['is_read'] ? 'read' : 'unread'; ?>"
                    data-search="<?php echo strtolower($n['title'] . ' ' . $n['message'] . ' ' . ($n['sender_name'] ?? '')); ?>"
                    data-aos="fade-up">

                    <div class="notification-checkbox">
                        <input type="checkbox" name="notification_ids[]" value="<?php echo $n['id']; ?>"
                            class="select-item">
                    </div>

                    <div class="notification-content">
                        <div class="notification-header">
                            <div class="notification-title">
                                <div class="notification-icon" style="background: <?php
                                    $colors = [
                                        'danger' => '#fee2e2',
                                        'success' => '#d1fae5',
                                        'warning' => '#ffedd5',
                                        'info' => '#dbeafe'
                                    ];
                                    echo $colors[$n['type']] ?? '#f3f4f6';
                                ?>;">
                                    <i class="ri-<?php 
                                        $icons = [
                                            'danger' => 'error-warning-line',
                                            'success' => 'checkbox-circle-line',
                                            'warning' => 'alert-line',
                                            'info' => 'information-line'
                                        ];
                                        echo $icons[$n['type']] ?? 'notification-line';
                                    ?>" style="color: <?php
                                        $icon_colors = [
                                            'danger' => '#ef4444',
                                            'success' => '#10b981',
                                            'warning' => '#f59e0b',
                                            'info' => '#3b82f6'
                                        ];
                                        echo $icon_colors[$n['type']] ?? '#6b7280';
                                    ?>;"></i>
                                </div>
                                <h3><?php echo htmlspecialchars($n['title']); ?></h3>
                                <?php if(!$n['is_read']): ?>
                                <span class="notification-badge">
                                    <i class="ri-mail-line"></i>
                                    New
                                </span>
                                <?php endif; ?>
                            </div>
                            <div class="notification-time">
                                <i class="ri-time-line"></i>
                                <?php echo time_elapsed_string($n['created_at']); ?>
                            </div>
                        </div>

                        <div class="notification-message">
                            <?php echo nl2br(htmlspecialchars($n['message'])); ?>
                        </div>

                        <div class="notification-footer">
                            <?php if($n['sender_name']): ?>
                            <span>
                                <i class="ri-user-line"></i>
                                From: <?php echo htmlspecialchars($n['sender_name']); ?>
                                <?php if($n['sender_email']): ?>
                                <span
                                    style="color: var(--gray-400);">(<?php echo htmlspecialchars($n['sender_email']); ?>)</span>
                                <?php endif; ?>
                            </span>
                            <?php endif; ?>

                            <span>
                                <i class="ri-calendar-line"></i>
                                <?php echo date('d M Y H:i', strtotime($n['created_at'])); ?>
                            </span>

                            <div class="notification-actions">
                                <?php if($n['link']): ?>
                                <a href="<?php echo htmlspecialchars($n['link']); ?>">
                                    <i class="ri-eye-line"></i> View Details
                                </a>
                                <?php endif; ?>

                                <?php if(!$n['is_read']): ?>
                                <a href="mark-read.php?id=<?php echo $n['id']; ?>&from=notifications">
                                    <i class="ri-check-line"></i> Mark as Read
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="ri-notification-off-line"></i>
                </div>
                <h3>No Notifications</h3>
                <p>You're all caught up! No system notifications at this time.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="ri-dashboard-line"></i>
                    Go to Dashboard
                </a>
            </div>
            <?php endif; ?>
        </form>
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

    // Select all checkbox
    document.getElementById('select-all')?.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.select-item');
        checkboxes.forEach(cb => cb.checked = this.checked);
        updateSelectedCount();
    });

    // Update selected count
    document.querySelectorAll('.select-item').forEach(cb => {
        cb.addEventListener('change', updateSelectedCount);
    });

    function updateSelectedCount() {
        const selected = document.querySelectorAll('.select-item:checked').length;
        const countEl = document.getElementById('selectedCount');
        if (countEl) {
            countEl.textContent = selected + ' selected';
        }
    }

    // Confirm bulk action
    function confirmBulkAction() {
        const action = document.getElementById('bulk-action')?.value;
        const selected = document.querySelectorAll('.select-item:checked').length;

        if (selected === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'No Selection',
                text: 'Please select at least one notification',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        if (action === 'delete') {
            return Swal.fire({
                title: 'Delete Notifications?',
                text: `Are you sure you want to delete ${selected} notification(s)?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('notificationsForm').submit();
                }
            });
        }

        if (action === 'mark_read') {
            return Swal.fire({
                title: 'Mark as Read?',
                text: `Mark ${selected} notification(s) as read?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, mark as read'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('notificationsForm').submit();
                }
            });
        }

        if (!action) {
            Swal.fire({
                icon: 'error',
                title: 'No Action Selected',
                text: 'Please select an action',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        return true;
    }

    // Confirm mark all
    function confirmMarkAll() {
        return Swal.fire({
            title: 'Mark All as Read?',
            text: 'This will mark all notifications as read. Continue?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, mark all'
        });
    }

    // Filter notifications
    function filterNotifications() {
        const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';
        const typeFilter = document.getElementById('typeFilter')?.value || 'all';
        const statusFilter = document.getElementById('statusFilter')?.value || 'all';

        const notifications = document.querySelectorAll('.notification-item');

        notifications.forEach(notification => {
            let show = true;

            // Search filter
            if (searchTerm) {
                const searchText = notification.dataset.search || '';
                if (!searchText.includes(searchTerm)) {
                    show = false;
                }
            }

            // Type filter
            if (show && typeFilter !== 'all') {
                const type = notification.dataset.type;
                if (type !== typeFilter) {
                    show = false;
                }
            }

            // Status filter
            if (show && statusFilter !== 'all') {
                const readStatus = notification.dataset.read;
                if (statusFilter === 'unread' && readStatus !== 'unread') {
                    show = false;
                }
                if (statusFilter === 'read' && readStatus !== 'read') {
                    show = false;
                }
            }

            notification.style.display = show ? 'block' : 'none';
        });
    }

    // Reset filters
    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('typeFilter').value = 'all';
        document.getElementById('statusFilter').value = 'all';
        filterNotifications();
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

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl+F for focus search
        if (e.ctrlKey && e.key === 'f') {
            e.preventDefault();
            document.getElementById('searchInput')?.focus();
        }

        // Escape to clear search
        if (e.key === 'Escape') {
            resetFilters();
        }
    });
    </script>

    <style>
    /* Additional styles for SweetAlert2 */
    .swal2-popup {
        border-radius: 24px !important;
        font-family: 'Inter', sans-serif !important;
    }

    .swal2-title {
        font-size: 20px !important;
        font-weight: 700 !important;
    }

    .swal2-html-container {
        font-size: 14px !important;
    }

    .swal2-confirm {
        border-radius: 12px !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
    }

    .swal2-cancel {
        border-radius: 12px !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
    }

    @media screen and (max-width: 768px) {
        .swal2-popup {
            width: 90% !important;
            padding: 15px !important;
        }

        .swal2-title {
            font-size: 18px !important;
        }

        .swal2-html-container {
            font-size: 13px !important;
        }
    }
    </style>
</body>

</html>