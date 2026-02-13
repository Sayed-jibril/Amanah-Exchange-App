<?php
// includes/admin-header.php - WITH MOBILE SIDEBAR AND PROFILE DROPDOWN (UPDATED TO MATCH USER HEADER)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /exchange-system/index.php');
    exit();
}

$db = (new Database())->getConnection();

// Get unread notifications count
$query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = FALSE";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$notif_count = $stmt->fetchColumn();

// Get user details for profile
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// If no user found, create a default array
if (!$user) {
    $user = [
        'email' => $_SESSION['user_email'] ?? 'admin@example.com',
        'name' => $_SESSION['user_name'] ?? 'Admin',
        'full_name' => $_SESSION['user_name'] ?? 'Administrator'
    ];
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo $page_title ?? 'Admin Panel'; ?> - Exchange System</title>
    <!-- Font Awesome 6 (Free) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/exchange-system/assets/css/style.css">
    <link rel="stylesheet" href="/exchange-system/assets/css/admin.css">

    <style>
    /* ===== MODERN ADMIN HEADER WITH PROFESSIONAL ICONS (MATCHING USER HEADER) ===== */
    :root {
        --primary: #2563eb;
        --primary-dark: #1d4ed8;
        --primary-light: #60a5fa;
        --secondary: #64748b;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --dark: #0f172a;
        --gray-50: #f8fafc;
        --gray-100: #f1f5f9;
        --gray-200: #e2e8f0;
        --gray-300: #cbd5e1;
        --gray-400: #94a3b8;
        --gray-500: #64748b;
        --gray-600: #475569;
        --gray-700: #334155;
        --gray-800: #1e293b;
        --gray-900: #0f172a;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px -1px rgba(0, 0, 0, 0.1);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -2px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1);
        --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        --shadow-inner: inset 0 2px 4px 0 rgba(0, 0, 0, 0.05);
        --radius-sm: 0.375rem;
        --radius: 0.5rem;
        --radius-md: 0.75rem;
        --radius-lg: 1rem;
        --radius-xl: 1.5rem;
        --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Admin Header */
    .admin-header {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: var(--shadow-sm);
        position: sticky;
        top: 0;
        z-index: 1000;
        width: 100%;
        border-bottom: 1px solid var(--gray-200);
    }

    .admin-nav {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0.75rem 2rem;
        max-width: 1440px;
        margin: 0 auto;
    }

    .nav-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    /* Mobile Menu Button */
    .mobile-menu-btn {
        display: none;
        background: none;
        border: none;
        font-size: 1.25rem;
        cursor: pointer;
        color: var(--gray-700);
        width: 2.5rem;
        height: 2.5rem;
        border-radius: var(--radius);
        align-items: center;
        justify-content: center;
        transition: var(--transition);
    }

    .mobile-menu-btn:hover {
        background: var(--gray-100);
        color: var(--primary);
    }

    .mobile-menu-btn i {
        font-size: 1.25rem;
    }

    /* Logo */
    .admin-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px;
        font-weight: 700;
        color: #2563eb;
        text-decoration: none;
    }

    /* Desktop Navigation Menu */
    .admin-menu {
        display: flex;
        gap: 0.25rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .admin-menu li {
        margin: 0;
        padding: 0;
    }

    .admin-menu a {
        color: var(--gray-600);
        text-decoration: none;
        font-weight: 500;
        padding: 0.5rem 1rem;
        border-radius: var(--radius);
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9375rem;
        position: relative;
    }

    .admin-menu a i {
        font-size: 1rem;
        color: var(--gray-400);
        transition: var(--transition);
    }

    .admin-menu a:hover {
        background: var(--gray-100);
        color: var(--gray-900);
    }

    .admin-menu a:hover i {
        color: var(--primary);
    }

    .admin-menu a.active {
        background: var(--primary);
        color: white;
        font-weight: 500;
        box-shadow: var(--shadow-sm);
    }

    .admin-menu a.active i {
        color: white;
    }

    /* Admin Actions Container */
    .admin-actions {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    /* Rate Badge - Optional for admin, can be removed if not needed */
    .rate-badge {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        background: linear-gradient(135deg, var(--gray-50), var(--gray-100));
        padding: 0.5rem 1rem;
        border-radius: 2rem;
        font-size: 0.875rem;
        font-weight: 500;
        color: var(--gray-700);
        border: 1px solid var(--gray-200);
        box-shadow: var(--shadow-sm);
        white-space: nowrap;
    }

    .rate-badge i {
        color: var(--primary);
        font-size: 1rem;
    }

    .rate-badge span:last-child {
        font-weight: 700;
        color: var(--primary);
        background: white;
        padding: 0.25rem 0.5rem;
        border-radius: var(--radius-sm);
        margin-left: 0.25rem;
        border: 1px solid var(--gray-200);
    }

    /* Notification Badge */
    .notification-badge {
        position: relative;
        text-decoration: none;
        color: #1f2937;
        padding: 8px;
        border-radius: 6px;
        transition: background 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .notification-badge:hover {
        background: #f3f4f6;
    }

    .notification-badge i {
        font-size: 1.25rem;
        color: var(--gray-600);
    }

    .notification-badge span:first-child {
        font-size: 20px;
        display: inline;
    }

    .badge-count {
        position: absolute;
        top: -4px;
        right: -4px;
        background: #ef4444;
        color: white;
        font-size: 11px;
        padding: 2px 6px;
        border-radius: 9999px;
        min-width: 18px;
        text-align: center;
    }

    /* Profile Dropdown */
    .profile-container {
        position: relative;
        display: flex;
        align-items: center;
    }

    .profile-btn {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        background: none;
        border: none;
        padding: 0.375rem 0.5rem 0.375rem 0.375rem;
        border-radius: 2rem;
        cursor: pointer;
        transition: var(--transition);
        color: var(--gray-700);
        border: 1px solid transparent;
    }

    .profile-btn:hover {
        background: var(--gray-100);
        border-color: var(--gray-200);
    }

    .profile-avatar {
        width: 2.25rem;
        height: 2.25rem;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 0.875rem;
        box-shadow: var(--shadow-sm);
    }

    .profile-name {
        font-weight: 500;
        font-size: 0.9375rem;
        display: none;
    }

    .profile-name.desktop {
        display: inline;
    }

    .profile-btn i:last-child {
        font-size: 0.75rem;
        color: var(--gray-400);
        transition: var(--transition);
    }

    .profile-btn:hover i:last-child {
        color: var(--primary);
    }

    /* Profile Dropdown Menu */
    .profile-dropdown {
        position: absolute;
        top: calc(100% + 0.75rem);
        right: 0;
        width: 280px;
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-200);
        display: none;
        z-index: 1001;
        overflow: hidden;
    }

    .profile-dropdown.show {
        display: block;
        animation: slideDown 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-0.75rem);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .dropdown-header {
        padding: 1.25rem;
        background: linear-gradient(135deg, var(--gray-50), white);
        border-bottom: 1px solid var(--gray-200);
    }

    .dropdown-user-name {
        font-weight: 600;
        color: var(--gray-900);
        margin-bottom: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .dropdown-user-name i {
        color: var(--primary);
        font-size: 0.875rem;
    }

    .dropdown-user-email {
        font-size: 0.8125rem;
        color: var(--gray-500);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .dropdown-user-email i {
        font-size: 0.75rem;
        color: var(--gray-400);
    }

    .dropdown-role {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--gray-200);
        font-size: 0.9375rem;
    }

    .dropdown-role span:first-child {
        color: var(--gray-600);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .dropdown-role span:first-child i {
        color: var(--warning);
        font-size: 0.875rem;
    }

    .dropdown-role span:last-child {
        font-weight: 700;
        color: var(--gray-900);
        background: var(--gray-100);
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
        font-size: 0.875rem;
    }

    .dropdown-menu {
        list-style: none;
        padding: 0.5rem;
        margin: 0;
    }

    .dropdown-menu li {
        margin: 0.125rem 0;
        padding: 0;
    }

    .dropdown-menu a {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.625rem 0.75rem;
        color: var(--gray-700);
        text-decoration: none;
        transition: var(--transition);
        border-radius: var(--radius);
        font-size: 0.875rem;
    }

    .dropdown-menu a i {
        width: 1.25rem;
        text-align: center;
        font-size: 0.875rem;
        color: var(--gray-400);
        transition: var(--transition);
    }

    .dropdown-menu a:hover {
        background: var(--gray-100);
        color: var(--gray-900);
    }

    .dropdown-menu a:hover i {
        color: var(--primary);
    }

    .dropdown-divider {
        height: 1px;
        background: var(--gray-200);
        margin: 0.5rem 0;
    }

    .dropdown-menu .btn-danger {
        background: transparent;
        color: var(--danger);
        padding: 0.625rem 0.75rem;
        border: none;
        width: 100%;
        text-align: left;
        font-weight: 500;
    }

    .dropdown-menu .btn-danger i {
        color: var(--danger);
    }

    .dropdown-menu .btn-danger:hover {
        background: rgba(239, 68, 68, 0.1);
        color: var(--danger);
    }

    /* ===== MOBILE SIDEBAR ===== */
    .mobile-sidebar-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 2000;
        display: none;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .mobile-sidebar-overlay.show {
        display: block;
        opacity: 1;
    }

    .mobile-sidebar {
        position: fixed;
        top: 0;
        left: -320px;
        width: 300px;
        height: 100vh;
        background: white;
        z-index: 2001;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        display: flex;
        flex-direction: column;
        box-shadow: var(--shadow-xl);
    }

    .mobile-sidebar.show {
        left: 0;
    }

    .sidebar-header {
        padding: 1.5rem 1rem;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        position: relative;
    }

    /* Sidebar Logo */
    .sidebar-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 20px;
        font-weight: 700;
        color: white;
        text-decoration: none;
        margin-bottom: 16px;
    }

    .sidebar-user {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .sidebar-avatar {
        width: 3rem;
        height: 3rem;
        background: rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(4px);
        border: 2px solid rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1.125rem;
        color: white;
    }

    .sidebar-user-info h4 {
        font-size: 1rem;
        font-weight: 600;
        margin-bottom: 0.25rem;
    }

    .sidebar-user-info p {
        font-size: 0.75rem;
        opacity: 0.9;
        display: flex;
        align-items: center;
        gap: 0.375rem;
    }

    .sidebar-role {
        margin-top: 1rem;
        padding: 0.75rem 1rem;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(4px);
        border-radius: var(--radius);
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.875rem;
    }

    .sidebar-role span:last-child {
        font-weight: 700;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.25rem 0.75rem;
        border-radius: 2rem;
    }

    .close-sidebar {
        position: absolute;
        top: 1rem;
        right: 1rem;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 2rem;
        height: 2rem;
        border-radius: var(--radius);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: var(--transition);
        font-size: 1rem;
    }

    .close-sidebar:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: scale(0.95);
    }

    .sidebar-menu {
        flex: 1;
        overflow-y: auto;
        padding: 1.5rem 0.75rem;
    }

    .sidebar-menu ul {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .sidebar-menu li {
        margin: 0.25rem 0;
    }

    .sidebar-menu a {
        display: flex;
        align-items: center;
        gap: 0.875rem;
        padding: 0.75rem 1rem;
        color: var(--gray-700);
        text-decoration: none;
        border-radius: var(--radius);
        transition: var(--transition);
        font-size: 0.9375rem;
    }

    .sidebar-menu a i {
        width: 1.25rem;
        text-align: center;
        font-size: 1rem;
        color: var(--gray-400);
        transition: var(--transition);
    }

    .sidebar-menu a:hover {
        background: var(--gray-100);
        color: var(--gray-900);
    }

    .sidebar-menu a:hover i {
        color: var(--primary);
    }

    .sidebar-menu a.active {
        background: var(--primary);
        color: white;
    }

    .sidebar-menu a.active i {
        color: white;
    }

    .sidebar-footer {
        padding: 1rem;
        border-top: 1px solid var(--gray-200);
        background: var(--gray-50);
    }

    .logout-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        color: var(--danger);
        text-decoration: none;
        border-radius: var(--radius);
        transition: var(--transition);
        font-weight: 500;
    }

    .logout-link:hover {
        background: rgba(239, 68, 68, 0.1);
    }

    .logout-link i {
        color: var(--danger);
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .admin-menu {
            display: none;
        }

        .mobile-menu-btn {
            display: flex;
        }

        .profile-name.desktop {
            display: none;
        }

        .profile-avatar {
            width: 2.5rem;
            height: 2.5rem;
        }

        .rate-badge {
            display: none;
        }

        .admin-nav {
            padding: 0.625rem 1.5rem;
        }
    }

    @media (max-width: 768px) {
        .admin-nav {
            padding: 0.625rem 1rem;
        }

        .mobile-sidebar {
            width: 280px;
        }
    }

    @media (max-width: 640px) {
        .admin-nav {
            padding: 0.5rem 1rem;
        }

        .admin-logo span:last-child {
            display: none;
        }

        .admin-logo {
            font-size: 24px;
        }

        .badge-count {
            top: -0.125rem;
            right: -0.125rem;
        }

        .profile-dropdown {
            width: 260px;
            right: -1rem;
        }
    }

    @media (max-width: 480px) {
        .admin-actions {
            gap: 0.5rem;
        }

        .notification-badge {
            padding: 0.375rem;
        }

        .profile-btn {
            padding: 0.25rem;
        }

        .profile-avatar {
            width: 2.25rem;
            height: 2.25rem;
        }
    }

    /* Print Styles */
    @media print {
        .admin-header {
            display: none;
        }
    }
    </style>
</head>

<body>
    <!-- Mobile Sidebar Overlay -->
    <div id="sidebarOverlay" class="mobile-sidebar-overlay" onclick="closeMobileSidebar()"></div>

    <!-- Mobile Sidebar -->
    <div id="mobileSidebar" class="mobile-sidebar">
        <div class="sidebar-header">
            <button class="close-sidebar" onclick="closeMobileSidebar()">
                <i class="fas fa-times"></i>
            </button>
            <a href="/exchange-system/admin/dashboard.php" class="sidebar-logo">
                <span>💱</span>
                <span>Exchange Admin</span>
            </a>
            <div class="sidebar-user">
                <div class="sidebar-avatar">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="sidebar-user-info">
                    <h4><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></h4>
                    <p>
                        <i class="fas fa-envelope"></i>
                        <?php echo htmlspecialchars($user['email'] ?? $user['email_address'] ?? 'admin@example.com'); ?>
                    </p>
                </div>
            </div>
            <div class="sidebar-role">
                <span><i class="fas fa-shield-alt"></i> Access Level</span>
                <span>Administrator</span>
            </div>
        </div>

        <div class="sidebar-menu">
            <ul>
                <li>
                    <a href="/exchange-system/admin/dashboard.php"
                        class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-pie"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/users.php"
                        class="<?php echo in_array($current_page, ['users.php', 'user-create.php', 'user-edit.php', 'user-view.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/transactions.php"
                        class="<?php echo in_array($current_page, ['transactions.php', 'transaction-detail.php', 'transaction-edit.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-exchange-alt"></i> Transactions
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/rates.php"
                        class="<?php echo in_array($current_page, ['rates.php', 'rate-history.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i> Rates
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/reconcile.php"
                        class="<?php echo in_array($current_page, ['reconcile.php', 'manual-match.php', 'view-statement.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-balance-scale"></i> Reconcile
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/reports.php"
                        class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                        <i class="fas fa-file-alt"></i> Reports
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/audit-logs.php"
                        class="<?php echo $current_page == 'audit-logs.php' ? 'active' : ''; ?>">
                        <i class="fas fa-history"></i> Audit Logs
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/settings.php"
                        class="<?php echo $current_page == 'settings.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/notifications.php"
                        class="<?php echo $current_page == 'notifications.php' ? 'active' : ''; ?>">
                        <i class="fas fa-bell"></i> Notifications
                        <?php if($notif_count > 0): ?>
                        <span
                            style="margin-left: auto; background: var(--danger); color: white; padding: 0.125rem 0.5rem; border-radius: 1rem; font-size: 0.75rem; font-weight: 600;">
                            <?php echo $notif_count; ?>
                        </span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-footer">
            <a href="/logout.php" class="logout-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <header class="admin-header">
        <nav class="admin-nav">
            <div class="nav-left">
                <button class="mobile-menu-btn" onclick="openMobileSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="/exchange-system/admin/dashboard.php" class="admin-logo">
                    <span>💱</span>
                    <span>Exchange Admin</span>
                </a>
            </div>

            <ul class="admin-menu">
                <li>
                    <a href="/exchange-system/admin/dashboard.php"
                        class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-pie"></i> Dashboard
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/users.php"
                        class="<?php echo in_array($current_page, ['users.php', 'user-create.php', 'user-edit.php', 'user-view.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/transactions.php"
                        class="<?php echo in_array($current_page, ['transactions.php', 'transaction-detail.php', 'transaction-edit.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-exchange-alt"></i> Transactions
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/rates.php"
                        class="<?php echo in_array($current_page, ['rates.php', 'rate-history.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i> Rates
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/reconcile.php"
                        class="<?php echo in_array($current_page, ['reconcile.php', 'manual-match.php', 'view-statement.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-balance-scale"></i> Reconcile
                    </a>
                </li>
                <li>
                    <a href="/exchange-system/admin/reports.php"
                        class="<?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                        <i class="fas fa-file-alt"></i> Reports
                    </a>
                </li>
            </ul>

            <div class="admin-actions">
                <a href="/exchange-system/admin/audit-logs.php" class="notification-badge" title="Audit Logs">
                    <i class="fas fa-history" style="font-size: 20px; color: var(--gray-600);"></i>
                </a>

                <!-- Notification Badge -->
                <a href="/exchange-system/admin/notifications.php" class="notification-badge">
                    <span style="font-size: 20px;">🔔</span>
                    <?php if($notif_count > 0): ?>
                    <span class="badge-count"><?php echo $notif_count; ?></span>
                    <?php endif; ?>
                </a>

                <!-- Profile Dropdown -->
                <div class="profile-container">
                    <button class="profile-btn" onclick="toggleProfileDropdown(event)">
                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1)); ?>
                        </div>
                        <span
                            class="profile-name desktop"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>

                    <div id="profileDropdown" class="profile-dropdown">
                        <div class="dropdown-header">
                            <div class="dropdown-user-name">
                                <i class="fas fa-user-shield"></i>
                                <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
                            </div>
                            <div class="dropdown-user-email">
                                <i class="fas fa-envelope"></i>
                                <?php echo htmlspecialchars($user['email'] ?? $user['email_address'] ?? 'admin@example.com'); ?>
                            </div>
                            <div class="dropdown-role">
                                <span><i class="fas fa-shield-alt"></i> Role</span>
                                <span>Administrator</span>
                            </div>
                        </div>
                        <ul class="dropdown-menu">
                            <li>
                                <a href="/exchange-system/admin/profile.php">
                                    <i class="fas fa-id-card"></i> My Profile
                                </a>
                            </li>
                            <li>
                                <a href="/exchange-system/admin/settings.php">
                                    <i class="fas fa-cog"></i> System Settings
                                </a>
                            </li>
                            <li>
                                <a href="/exchange-system/admin/activity-logs.php">
                                    <i class="fas fa-history"></i> Activity Log
                                </a>
                            </li>
                            <li class="dropdown-divider"></li>
                            <li>
                                <a href="/exchange-system/admin/support.php">
                                    <i class="fas fa-headset"></i> Help & Support
                                </a>
                            </li>
                            <li class="dropdown-divider"></li>
                            <li>
                                <a href="/logout.php" class="btn-danger">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <script>
    // Mobile Sidebar Functions
    function openMobileSidebar() {
        document.getElementById('mobileSidebar').classList.add('show');
        document.getElementById('sidebarOverlay').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileSidebar() {
        document.getElementById('mobileSidebar').classList.remove('show');
        document.getElementById('sidebarOverlay').classList.remove('show');
        document.body.style.overflow = '';
    }

    // Profile Dropdown
    function toggleProfileDropdown(event) {
        event.stopPropagation();
        const dropdown = document.getElementById('profileDropdown');
        dropdown.classList.toggle('show');

        // Update chevron icon
        const chevron = event.currentTarget.querySelector('.fa-chevron-down, .fa-chevron-up');
        if (chevron) {
            chevron.classList.toggle('fa-chevron-down');
            chevron.classList.toggle('fa-chevron-up');
        }
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        const dropdown = document.getElementById('profileDropdown');
        const profileBtn = document.querySelector('.profile-btn');

        if (dropdown && profileBtn && !profileBtn.contains(event.target) && !dropdown.contains(event.target)) {
            dropdown.classList.remove('show');

            // Reset chevron icon
            const chevron = profileBtn.querySelector('.fa-chevron-up, .fa-chevron-down');
            if (chevron) {
                chevron.classList.add('fa-chevron-down');
                chevron.classList.remove('fa-chevron-up');
            }
        }
    });

    // Close mobile sidebar on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeMobileSidebar();
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                dropdown.classList.remove('show');
                const profileBtn = document.querySelector('.profile-btn');
                if (profileBtn) {
                    const chevron = profileBtn.querySelector('.fa-chevron-up, .fa-chevron-down');
                    if (chevron) {
                        chevron.classList.add('fa-chevron-down');
                        chevron.classList.remove('fa-chevron-up');
                    }
                }
            }
        }
    });

    // Prevent body scroll when mobile sidebar is open and handle resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 1024) {
            closeMobileSidebar();
        }
    });

    // Close mobile sidebar when clicking on a link
    document.querySelectorAll('#mobileSidebar a').forEach(link => {
        link.addEventListener('click', function() {
            closeMobileSidebar();
        });
    });
    </script>
</body>

</html>