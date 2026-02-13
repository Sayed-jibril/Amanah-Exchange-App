<?php
if(!isAdmin()) return;

// Get unread notifications count
$db = (new Database())->getConnection();
$query = "SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = FALSE";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$notif_count = $stmt->fetchColumn();

// Get pending counts
$pending_users = $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$pending_transactions = $db->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending'")->fetchColumn();
$unmatched_count = $db->query("SELECT COUNT(*) FROM bank_transactions WHERE matched_transaction_id IS NULL")->fetchColumn();

$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside
    style="position: fixed; left: 0; top: 0; bottom: 0; width: 280px; background: white; border-right: 1px solid var(--border); overflow-y: auto; z-index: 1000;">
    <!-- Logo -->
    <div style="padding: 24px; border-bottom: 1px solid var(--border);">
        <a href="/admin/dashboard.php" style="display: flex; align-items: center; gap: 12px; text-decoration: none;">
            <span style="font-size: 32px;">💱</span>
            <div>
                <span style="font-size: 20px; font-weight: 700; color: var(--dark);">Exchange</span>
                <span style="display: block; font-size: 12px; color: var(--primary);">Admin Panel</span>
            </div>
        </a>
    </div>

    <!-- Navigation -->
    <nav style="padding: 24px 16px;">
        <!-- Main -->
        <div style="margin-bottom: 32px;">
            <h4
                style="font-size: 12px; text-transform: uppercase; color: var(--gray); margin-bottom: 16px; padding-left: 12px;">
                Main</h4>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 4px;">
                    <a href="/admin/dashboard.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'dashboard.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'dashboard.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm); transition: all 0.2s;">
                        <span style="font-size: 20px;">📊</span>
                        <span style="flex: 1; font-weight: 500;">Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Management -->
        <div style="margin-bottom: 32px;">
            <h4
                style="font-size: 12px; text-transform: uppercase; color: var(--gray); margin-bottom: 16px; padding-left: 12px;">
                Management</h4>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 4px;">
                    <a href="/admin/users.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo in_array($current_page, ['users.php', 'user-create.php', 'user-edit.php', 'user-view.php']) ? 'white' : 'var(--dark)'; ?>; background: <?php echo in_array($current_page, ['users.php', 'user-create.php', 'user-edit.php', 'user-view.php']) ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">👥</span>
                        <span style="flex: 1; font-weight: 500;">Users</span>
                        <?php if($pending_users > 0): ?>
                        <span
                            style="background: var(--warning); color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;"><?php echo $pending_users; ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li style="margin-bottom: 4px;">
                    <a href="/admin/transactions.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo in_array($current_page, ['transactions.php', 'transaction-detail.php', 'transaction-edit.php']) ? 'white' : 'var(--dark)'; ?>; background: <?php echo in_array($current_page, ['transactions.php', 'transaction-detail.php', 'transaction-edit.php']) ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">💰</span>
                        <span style="flex: 1; font-weight: 500;">Transactions</span>
                        <?php if($pending_transactions > 0): ?>
                        <span
                            style="background: var(--warning); color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;"><?php echo $pending_transactions; ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li style="margin-bottom: 4px;">
                    <a href="/admin/rates.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo in_array($current_page, ['rates.php', 'rate-history.php']) ? 'white' : 'var(--dark)'; ?>; background: <?php echo in_array($current_page, ['rates.php', 'rate-history.php']) ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">💱</span>
                        <span style="flex: 1; font-weight: 500;">Exchange Rates</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Operations -->
        <div style="margin-bottom: 32px;">
            <h4
                style="font-size: 12px; text-transform: uppercase; color: var(--gray); margin-bottom: 16px; padding-left: 12px;">
                Operations</h4>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 4px;">
                    <a href="/admin/reconcile.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo in_array($current_page, ['reconcile.php', 'manual-match.php', 'view-statement.php']) ? 'white' : 'var(--dark)'; ?>; background: <?php echo in_array($current_page, ['reconcile.php', 'manual-match.php', 'view-statement.php']) ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">🔄</span>
                        <span style="flex: 1; font-weight: 500;">Reconciliation</span>
                        <?php if($unmatched_count > 0): ?>
                        <span
                            style="background: var(--danger); color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px;"><?php echo $unmatched_count; ?></span>
                        <?php endif; ?>
                    </a>
                </li>

                <li style="margin-bottom: 4px;">
                    <a href="/admin/reports.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'reports.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'reports.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">📈</span>
                        <span style="flex: 1; font-weight: 500;">Reports</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- System -->
        <div style="margin-bottom: 32px;">
            <h4
                style="font-size: 12px; text-transform: uppercase; color: var(--gray); margin-bottom: 16px; padding-left: 12px;">
                System</h4>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 4px;">
                    <a href="/admin/settings.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'settings.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'settings.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">⚙️</span>
                        <span style="flex: 1; font-weight: 500;">Settings</span>
                    </a>
                </li>

                <li style="margin-bottom: 4px;">
                    <a href="/admin/audit-logs.php"
                        style="display: flex; align-items: center; gap: 12px; padding: 12px; text-decoration: none; color: <?php echo $current_page == 'audit-logs.php' ? 'white' : 'var(--dark)'; ?>; background: <?php echo $current_page == 'audit-logs.php' ? 'var(--primary)' : 'transparent'; ?>; border-radius: var(--radius-sm);">
                        <span style="font-size: 20px;">📋</span>
                        <span style="flex: 1; font-weight: 500;">Audit Logs</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- User -->
        <div style="position: absolute; bottom: 24px; left: 16px; right: 16px;">
            <div style="padding: 16px; background: #f8fafc; border-radius: var(--radius);">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                    <div
                        style="width: 40px; height: 40px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">
                        <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-weight: 600;"><?php echo $_SESSION['user_name']; ?></div>
                        <div style="color: var(--gray); font-size: 12px;">Administrator</div>
                    </div>
                </div>
                <a href="/logout.php"
                    style="display: block; text-align: center; padding: 8px; background: white; color: var(--danger); text-decoration: none; border-radius: var(--radius-sm); border: 1px solid var(--border);">
                    Sign Out
                </a>
            </div>
        </div>
    </nav>
</aside>

<!-- Main content wrapper -->
<main style="margin-left: 280px; padding: 24px; min-height: 100vh; background: #f8fafc;">