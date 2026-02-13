<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$user_id = $_GET['id'] ?? 0;

// Get user details
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$user) {
    header('Location: users.php?error=not_found');
    exit();
}

// Get user statistics
$stats_query = "SELECT 
                    COUNT(*) as total_transactions,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_sek END), 0) as total_sent,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_try END), 0) as total_received,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                    COUNT(CASE WHEN status = 'paid' THEN 1 END) as completed,
                    COALESCE(AVG(exchange_rate_used), 0) as avg_rate
                FROM transactions 
                WHERE user_id = :user_id";
$stmt = $db->prepare($stats_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Get recent transactions
$txn_query = "SELECT * FROM transactions 
              WHERE user_id = :user_id 
              ORDER BY created_at DESC 
              LIMIT 10";
$stmt = $db->prepare($txn_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get audit logs for this user
$log_query = "SELECT * FROM audit_logs 
              WHERE entity_type = 'user' AND entity_id = :user_id 
              ORDER BY created_at DESC 
              LIMIT 20";
$stmt = $db->prepare($log_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - <?php echo $user['full_name']; ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="users.php" style="color: var(--gray); text-decoration: none;">← Back to Users</a>
        </div>

        <!-- User Header -->
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 30px;">
            <div style="display: flex; align-items: center; gap: 20px;">
                <div
                    style="width: 80px; height: 80px; background: linear-gradient(145deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 32px;">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
                <div>
                    <h1 style="margin-bottom: 5px;"><?php echo $user['full_name']; ?></h1>
                    <p style="color: var(--gray);"><?php echo $user['email']; ?> • <?php echo $user['phone']; ?></p>
                </div>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="user-edit.php?id=<?php echo $user_id; ?>" class="btn btn-primary">Edit User</a>
                <?php if($user['status'] == 'active'): ?>
                <a href="users.php?action=suspend&id=<?php echo $user_id; ?>" class="btn btn-warning"
                    onclick="return confirm('Suspend this user?')">Suspend</a>
                <?php elseif($user['status'] == 'suspended'): ?>
                <a href="users.php?action=approve&id=<?php echo $user_id; ?>" class="btn btn-success">Activate</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👤</div>
                <div class="stat-label">Account Status</div>
                <div class="stat-value"><?php echo getStatusBadge($user['status']); ?></div>
                <div style="margin-top: 8px;">Role: <?php echo ucfirst($user['role']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-label">Member Since</div>
                <div class="stat-value" style="font-size: 20px;">
                    <?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                <div style="margin-top: 8px;"><?php echo time_elapsed_string($user['created_at']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🔑</div>
                <div class="stat-label">Last Login</div>
                <div class="stat-value" style="font-size: 18px;">
                    <?php echo $user['last_login'] ? formatDate($user['last_login']) : 'Never'; ?></div>
                <div style="margin-top: 8px;">Email verified: <?php echo $user['email_verified'] ? '✅' : '❌'; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-label">Transactions</div>
                <div class="stat-value"><?php echo $stats['total_transactions']; ?></div>
                <div style="margin-top: 8px;"><?php echo $stats['completed']; ?> completed</div>
            </div>
        </div>

        <!-- Detailed Stats -->
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <!-- Main Content -->
            <div>
                <!-- Transaction Summary -->
                <div class="card">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>💰 Transaction Summary</h2>
                        <a href="user-transactions.php?user_id=<?php echo $user_id; ?>" class="btn btn-sm">View All</a>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div style="background: #f8fafc; padding: 20px; border-radius: var(--radius-sm);">
                            <div style="color: var(--gray); margin-bottom: 5px;">Total Sent</div>
                            <div style="font-size: 28px; font-weight: 700; color: var(--primary);">
                                <?php echo formatMoney($stats['total_sent'], 'SEK'); ?>
                            </div>
                        </div>
                        <div style="background: #f8fafc; padding: 20px; border-radius: var(--radius-sm);">
                            <div style="color: var(--gray); margin-bottom: 5px;">Total Received</div>
                            <div style="font-size: 28px; font-weight: 700; color: var(--success);">
                                <?php echo formatMoney($stats['total_received'], 'TRY'); ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                        <div>
                            <div style="color: var(--gray);">Average Rate</div>
                            <div style="font-size: 20px; font-weight: 600;">1 SEK =
                                <?php echo number_format($stats['avg_rate'], 4); ?> TRY</div>
                        </div>
                        <div>
                            <div style="color: var(--gray);">Pending Transactions</div>
                            <div style="font-size: 20px; font-weight: 600; color: var(--warning);">
                                <?php echo $stats['pending']; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="card">
                    <h2 style="margin-bottom: 20px;">📋 Recent Transactions</h2>

                    <?php if(count($transactions) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Amount</th>
                                    <th>TRY</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($transactions as $t): ?>
                                <tr>
                                    <td><strong><?php echo $t['reference_code']; ?></strong></td>
                                    <td><?php echo formatMoney($t['amount_sek'], 'SEK'); ?></td>
                                    <td><?php echo formatMoney($t['amount_try'], 'TRY'); ?></td>
                                    <td><?php echo getStatusBadge($t['status']); ?></td>
                                    <td><?php echo formatDate($t['created_at']); ?></td>
                                    <td>
                                        <a href="transaction-detail.php?id=<?php echo $t['id']; ?>"
                                            class="btn btn-sm">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 40px;">
                        <div style="font-size: 48px; margin-bottom: 20px;">📭</div>
                        <p style="color: var(--gray);">No transactions yet</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div>
                <!-- Account Activity -->
                <div class="card">
                    <h3 style="margin-bottom: 20px;">📊 Account Activity</h3>

                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach(array_slice($logs, 0, 5) as $log): ?>
                        <div style="display: flex; align-items: start; gap: 12px;">
                            <div
                                style="width: 32px; height: 32px; background: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <?php
                                $icon = '📝';
                                if(strpos($log['action'], 'LOGIN') !== false) $icon = '🔑';
                                elseif(strpos($log['action'], 'UPDATE') !== false) $icon = '✏️';
                                elseif(strpos($log['action'], 'CREATE') !== false) $icon = '➕';
                                echo $icon;
                                ?>
                            </div>
                            <div style="flex: 1;">
                                <div style="font-weight: 600;"><?php echo $log['action']; ?></div>
                                <div style="color: var(--gray); font-size: 12px;">
                                    <?php echo formatDate($log['created_at']); ?></div>
                                <div style="color: var(--gray); font-size: 11px;">IP:
                                    <?php echo $log['ip_address'] ?: 'N/A'; ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin-top: 20px; text-align: center;">
                        <a href="audit-logs.php?user_id=<?php echo $user_id; ?>" class="btn btn-sm">View All
                            Activity</a>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <h3 style="margin-bottom: 20px;">⚡ Quick Actions</h3>

                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="mailto:<?php echo $user['email']; ?>" class="btn btn-block" style="text-align: left;">
                            📧 Send Email
                        </a>
                        <a href="user-transactions.php?user_id=<?php echo $user_id; ?>" class="btn btn-block"
                            style="text-align: left;">
                            📋 View All Transactions
                        </a>
                        <a href="user-edit.php?id=<?php echo $user_id; ?>" class="btn btn-block"
                            style="text-align: left;">
                            ✏️ Edit Profile
                        </a>
                        <?php if($user['status'] == 'active'): ?>
                        <a href="users.php?action=suspend&id=<?php echo $user_id; ?>" class="btn btn-block"
                            style="text-align: left; color: var(--danger);"
                            onclick="return confirm('Suspend this user?')">
                            ⚠️ Suspend Account
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>

</html>