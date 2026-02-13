<?php
if(!isUser()) return;

// Get unread notifications count
$db = (new Database())->getConnection();
$query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = FALSE";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$notif_count = $stmt->fetchColumn();

// Get current rate
$current_rate = getCurrentExchangeRate();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside
    style="position: fixed; left: 0; top: 0; bottom: 0; width: 280px; background: white; border-right: 1px solid var(--border); overflow-y: auto; z-index: 1000; display: none;">
    <!-- Logo -->
    <div style="padding: 24px; border-bottom: 1px solid var(--border);">
        <a href="/user/dashboard.php" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
            <span style="font-size: 32px;">💱</span>
            <div>
                <span style="font-size: 20px; font-weight: 700; color: var(--dark);">Exchange</span>
                <span style="display: block; font-size: 12px; color: var(--gray);">Multi-Currency</span>
            </div>
        </a>
    </div>

    <!-- Rate Card -->
    <div
        style="padding: 20px; margin: 16px; background: linear-gradient(145deg, var(--primary), var(--primary-dark)); border-radius: var(--radius); color: white;">
        <div style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">Current Exchange Rate</div>
        <div style="font-size: 28px; font-weight: 700; margin-bottom: 4px;">1 SEK = <?php echo $current_rate; ?> TRY
        </div>
        <div style="font-size: 12px; opacity: 0.9;">Updated: <?php echo date('H:i'); ?></div>
    </div>

    <!-- Navigation -->
    <nav style="padding: 16px;">
        <ul style="list-style: none; padding: 0;">
            <li style="margin-bottom: 4px;">
                <a href="/user/dashboard.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'dashboard.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'dashboard.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm); transition: all 0.2s;">
                    <span style="font-size: 20px;">🏠</span>
                    <span style="flex: 1; font-weight: 500;">Dashboard</span>
                </a>
            </li>

            <li style="margin-bottom: 4px;">
                <a href="/user/new-transaction.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'new-transaction.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'new-transaction.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                    <span style="font-size: 20px;">💰</span>
                    <span style="flex: 1; font-weight: 500;">Send Money</span>
                </a>
            </li>

            <li style="margin-bottom: 4px;">
                <a href="/user/history.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'history.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'history.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                    <span style="font-size: 20px;">📋</span>
                    <span style="flex: 1; font-weight: 500;">Transaction History</span>
                </a>
            </li>

            <li style="margin-bottom: 4px;">
                <a href="/user/rate-alerts.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'rate-alerts.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'rate-alerts.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                    <span style="font-size: 20px;">🔔</span>
                    <span style="flex: 1; font-weight: 500;">Rate Alerts</span>
                </a>
            </li>

            <li style="margin: 24px 0; border-top: 1px solid var(--border);"></li>

            <li style="margin-bottom: 4px;">
                <a href="/user/profile.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo in_array($current_page, ['profile.php', 'profile-edit.php', 'change-password.php']) ? 'white' : 'var(--dark)'; ?>; background: <?php echo in_array($current_page, ['profile.php', 'profile-edit.php', 'change-password.php']) ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                    <span style="font-size: 20px;">👤</span>
                    <span style="flex: 1; font-weight: 500;">Profile</span>
                </a>
            </li>

            <li style="margin-bottom: 4px;">
                <a href="/user/notifications.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'notifications.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'notifications.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm); position: relative;">
                    <span style="font-size: 20px;">🔔</span>
                    <span style="flex: 1; font-weight: 500;">Notifications</span>
                    <?php if($notif_count > 0): ?>
                    <span
                        style="background: var(--danger); color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;"><?php echo $notif_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li style="margin-bottom: 4px;">
                <a href="/user/support.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo in_array($current_page, ['support.php', 'faq.php']) ? 'white' : 'var(--dark)'; ?>; background: <?php echo in_array($current_page, ['support.php', 'faq.php']) ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                    <span style="font-size: 20px;">🆘</span>
                    <span style="flex: 1; font-weight: 500;">Help & Support</span>
                </a>
            </li>

            <li style="margin: 24px 0; border-top: 1px solid var(--border);"></li>

            <li style="margin-bottom: 4px;">
                <a href="/logout.php"
                    style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: var(--danger); border-radius: var(--radius-sm);">
                    <span style="font-size: 20px;">🚪</span>
                    <span style="flex: 1; font-weight: 500;">Sign Out</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- App Version -->
    <div style="position: absolute; bottom: 24px; left: 24px; right: 24px; text-align: center;">
        <div style="color: var(--gray); font-size: 12px;">
            Version 1.0.0
        </div>
        <div style="color: var(--gray); font-size: 11px; margin-top: 4px;">
            PWA Enabled
        </div>
    </div>
</aside>

<!-- Mobile Menu Toggle -->
<script>
function toggleSidebar() {
    const sidebar = document.querySelector('aside');
    if (sidebar.style.display === 'none' || sidebar.style.display === '') {
        sidebar.style.display = 'block';
    } else {
        sidebar.style.display = 'none';
    }
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.querySelector('aside');
    const menuBtn = document.querySelector('.mobile-menu-btn');

    if (window.innerWidth <= 768) {
        if (!sidebar.contains(event.target) && !menuBtn?.contains(event.target)) {
            sidebar.style.display = 'none';
        }
    }
});
</script>

<!-- Main content wrapper -->
<main style="margin-left: 280px; padding: 24px; min-height: 100vh; background: #f8fafc;">

    <style>
    @media (max-width: 768px) {
        aside {
            margin-left: -280px;
            transition: margin-left 0.3s ease;
        }

        aside.show {
            margin-left: 0;
        }

        main {
            margin-left: 0 !important;
            padding: 16px !important;
        }
    }
    </style>