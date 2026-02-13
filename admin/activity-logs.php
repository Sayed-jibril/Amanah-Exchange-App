<?php
// admin/activity-logs.php - FIXED VERSION
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();

// Pagination
$page = $_GET['page'] ?? 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$user_id = $_GET['user_id'] ?? '';
$action = $_GET['action'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');
$entity = $_GET['entity'] ?? '';

// Build query - FIXED: Use correct column name
$where_conditions = ["DATE(a.created_at) BETWEEN :date_from AND :date_to"];
$params = [
    ':date_from' => $date_from,
    ':date_to' => $date_to
];

if(!empty($user_id)) {
    $where_conditions[] = "a.user_id = :user_id";
    $params[':user_id'] = $user_id;
}

if(!empty($action)) {
    $where_conditions[] = "a.action = :action";
    $params[':action'] = $action;
}

if(!empty($entity)) {
    $where_conditions[] = "a.entity_type = :entity";
    $params[':entity'] = $entity;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count - FIXED: Use table alias
$count_query = "SELECT COUNT(*) FROM audit_logs a WHERE $where_clause";
$stmt = $db->prepare($count_query);
foreach($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get activity logs - FIXED: Use correct column names
$query = "SELECT a.*, u.full_name, u.email, u.role 
          FROM audit_logs a 
          LEFT JOIN users u ON a.user_id = u.id 
          WHERE $where_clause 
          ORDER BY a.created_at DESC 
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get filter options
$users_query = "SELECT DISTINCT u.id, u.full_name, u.email 
                FROM users u 
                JOIN audit_logs a ON u.id = a.user_id 
                ORDER BY u.full_name";
$stmt = $db->prepare($users_query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$actions_query = "SELECT DISTINCT action FROM audit_logs ORDER BY action";
$stmt = $db->prepare($actions_query);
$stmt->execute();
$actions = $stmt->fetchAll(PDO::FETCH_COLUMN);

$entities_query = "SELECT DISTINCT entity_type FROM audit_logs ORDER BY entity_type";
$stmt = $db->prepare($entities_query);
$stmt->execute();
$entities = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get summary statistics - FIXED: Use correct column name
$summary_query = "SELECT 
                    COUNT(*) as total_events,
                    COUNT(DISTINCT user_id) as active_users,
                    COUNT(DISTINCT DATE(created_at)) as active_days,
                    MAX(created_at) as last_activity
                  FROM audit_logs a 
                  WHERE $where_clause";
$stmt = $db->prepare($summary_query);
foreach($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->execute();
$summary = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - Admin</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">

    <link rel="stylesheet" href="/exchange-system/assets/css/style.css">
    <link rel="stylesheet" href="/exchange-system/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <div class="admin-main">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1 style="font-size: 28px; font-weight: 700; margin-bottom: 8px;">
                    <i class="fas fa-history" style="color: var(--primary);"></i>
                    Activity Logs
                </h1>
                <p style="color: var(--gray); font-size: 16px;">
                    Complete audit trail of system activities
                </p>
            </div>
            <div>
                <a href="?export=csv&<?php echo http_build_query($_GET); ?>" class="btn btn-success">
                    <i class="fas fa-download"></i> Export CSV
                </a>
            </div>
        </div>

        <!-- Summary Cards -->
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px;">
            <div style="background: white; padding: 24px; border-radius: 16px; border: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <div style="color: var(--gray); font-size: 14px; margin-bottom: 8px;">Total Events</div>
                        <div style="font-size: 32px; font-weight: 700; color: var(--primary);">
                            <?php echo number_format($summary['total_events'] ?? 0); ?>
                        </div>
                    </div>
                    <div style="background: #eff6ff; padding: 12px; border-radius: 12px;">
                        <i class="fas fa-clipboard-list" style="color: var(--primary); font-size: 20px;"></i>
                    </div>
                </div>
            </div>

            <div style="background: white; padding: 24px; border-radius: 16px; border: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <div style="color: var(--gray); font-size: 14px; margin-bottom: 8px;">Active Users</div>
                        <div style="font-size: 32px; font-weight: 700; color: var(--success);">
                            <?php echo $summary['active_users'] ?? 0; ?>
                        </div>
                    </div>
                    <div style="background: #d1fae5; padding: 12px; border-radius: 12px;">
                        <i class="fas fa-users" style="color: var(--success); font-size: 20px;"></i>
                    </div>
                </div>
            </div>

            <div style="background: white; padding: 24px; border-radius: 16px; border: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <div style="color: var(--gray); font-size: 14px; margin-bottom: 8px;">Active Days</div>
                        <div style="font-size: 32px; font-weight: 700; color: #f59e0b;">
                            <?php echo $summary['active_days'] ?? 0; ?>
                        </div>
                    </div>
                    <div style="background: #ffedd5; padding: 12px; border-radius: 12px;">
                        <i class="fas fa-calendar" style="color: #f59e0b; font-size: 20px;"></i>
                    </div>
                </div>
            </div>

            <div style="background: white; padding: 24px; border-radius: 16px; border: 1px solid var(--border);">
                <div style="display: flex; justify-content: space-between; align-items: start;">
                    <div>
                        <div style="color: var(--gray); font-size: 14px; margin-bottom: 8px;">Last Activity</div>
                        <div style="font-size: 16px; font-weight: 700;">
                            <?php echo $summary['last_activity'] ? time_elapsed_string($summary['last_activity']) : 'N/A'; ?>
                        </div>
                    </div>
                    <div style="background: #f3f4f6; padding: 12px; border-radius: 12px;">
                        <i class="fas fa-clock" style="color: var(--gray); font-size: 20px;"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div
            style="background: white; border-radius: 16px; padding: 24px; margin-bottom: 30px; border: 1px solid var(--border);">
            <form method="GET" class="filters-form">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px;">
                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 14px; margin-bottom: 8px; display: block;">
                            <i class="fas fa-user"></i> User
                        </label>
                        <select name="user_id" class="form-control">
                            <option value="">All Users</option>
                            <?php foreach($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"
                                <?php echo $user_id == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo $user['email']; ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 14px; margin-bottom: 8px; display: block;">
                            <i class="fas fa-tag"></i> Action
                        </label>
                        <select name="action" class="form-control">
                            <option value="">All Actions</option>
                            <?php foreach($actions as $act): ?>
                            <option value="<?php echo $act; ?>" <?php echo $action == $act ? 'selected' : ''; ?>>
                                <?php echo $act; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 14px; margin-bottom: 8px; display: block;">
                            <i class="fas fa-database"></i> Entity
                        </label>
                        <select name="entity" class="form-control">
                            <option value="">All Entities</option>
                            <?php foreach($entities as $ent): ?>
                            <option value="<?php echo $ent; ?>" <?php echo $entity == $ent ? 'selected' : ''; ?>>
                                <?php echo ucfirst($ent); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 14px; margin-bottom: 8px; display: block;">
                            <i class="fas fa-calendar-alt"></i> From Date
                        </label>
                        <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; font-size: 14px; margin-bottom: 8px; display: block;">
                            <i class="fas fa-calendar-alt"></i> To Date
                        </label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                    </div>

                    <div style="display: flex; align-items: flex-end; gap: 8px;">
                        <button type="submit" class="btn btn-primary" style="padding: 12px 24px;">
                            <i class="fas fa-filter"></i> Apply
                        </button>
                        <a href="activity-logs.php" class="btn" style="padding: 12px 24px;">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Activity Timeline -->
        <div style="background: white; border-radius: 16px; padding: 24px; border: 1px solid var(--border);">
            <h2
                style="font-size: 20px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-stream" style="color: var(--primary);"></i>
                Activity Timeline
            </h2>

            <?php if(!empty($logs)): ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach($logs as $log): ?>
                <div style="background: #f8fafc; border-radius: 12px; padding: 20px; border-left: 4px solid <?php
                            switch($log['action']) {
                                case 'LOGIN': echo '#3b82f6'; break;
                                case 'UPDATE_PROFILE': echo '#10b981'; break;
                                case 'CHANGE_PASSWORD': echo '#f59e0b'; break;
                                case 'CREATE_USER': echo '#8b5cf6'; break;
                                case 'DELETE_USER': echo '#ef4444'; break;
                                default: echo '#6b7280';
                            }
                        ?>;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div
                                style="width: 40px; height: 40px; background: <?php
                                        switch($log['action']) {
                                            case 'LOGIN': return '#dbeafe'; break;
                                            case 'UPDATE_PROFILE': return '#d1fae5'; break;
                                            case 'CHANGE_PASSWORD': return '#ffedd5'; break;
                                            case 'CREATE_USER': return '#ede9fe'; break;
                                            case 'DELETE_USER': return '#fee2e2'; break;
                                            default: return '#f3f4f6';
                                        }
                                    ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas <?php
                                            switch($log['action']) {
                                                case 'LOGIN': echo 'fa-sign-in-alt'; break;
                                                case 'UPDATE_PROFILE': echo 'fa-user-edit'; break;
                                                case 'CHANGE_PASSWORD': echo 'fa-key'; break;
                                                case 'CREATE_USER': echo 'fa-user-plus'; break;
                                                case 'DELETE_USER': echo 'fa-user-minus'; break;
                                                default: echo 'fa-history';
                                            }
                                        ?>" style="color: <?php
                                            switch($log['action']) {
                                                case 'LOGIN': echo '#3b82f6'; break;
                                                case 'UPDATE_PROFILE': echo '#10b981'; break;
                                                case 'CHANGE_PASSWORD': echo '#f59e0b'; break;
                                                case 'CREATE_USER': echo '#8b5cf6'; break;
                                                case 'DELETE_USER': echo '#ef4444'; break;
                                                default: echo '#6b7280';
                                            }
                                        ?>; font-size: 16px;"></i>
                            </div>
                            <div>
                                <span style="font-weight: 700; font-size: 16px; display: block; margin-bottom: 4px;">
                                    <?php echo str_replace('_', ' ', $log['action']); ?>
                                </span>
                                <span style="color: var(--gray); font-size: 14px;">
                                    <?php echo $log['full_name'] ?? 'System'; ?>
                                    <?php echo $log['email'] ? '(' . $log['email'] . ')' : ''; ?>
                                </span>
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: 600; font-size: 14px; margin-bottom: 4px;">
                                <?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?>
                            </div>
                            <div style="color: var(--gray); font-size: 13px;">
                                <i class="fas fa-clock"></i> <?php echo time_elapsed_string($log['created_at']); ?>
                            </div>
                        </div>
                    </div>

                    <div
                        style="display: flex; gap: 24px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--border);">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-database" style="color: var(--gray); font-size: 13px;"></i>
                            <span style="color: var(--gray); font-size: 13px;">Entity:</span>
                            <span
                                style="font-weight: 600; font-size: 13px;"><?php echo ucfirst($log['entity_type']); ?></span>
                        </div>
                        <?php if($log['entity_id']): ?>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-hashtag" style="color: var(--gray); font-size: 13px;"></i>
                            <span style="color: var(--gray); font-size: 13px;">ID:</span>
                            <span style="font-weight: 600; font-size: 13px;">#<?php echo $log['entity_id']; ?></span>
                        </div>
                        <?php endif; ?>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-globe" style="color: var(--gray); font-size: 13px;"></i>
                            <span style="color: var(--gray); font-size: 13px;">IP:</span>
                            <span
                                style="font-family: monospace; font-size: 13px;"><?php echo $log['ip_address'] ?: 'N/A'; ?></span>
                        </div>
                    </div>

                    <?php if($log['old_values'] || $log['new_values']): ?>
                    <div style="margin-top: 16px; padding: 16px; background: white; border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                            <?php if($log['old_values']): ?>
                            <div>
                                <div
                                    style="font-weight: 600; color: var(--danger); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-history"></i> Previous Values
                                </div>
                                <pre
                                    style="font-size: 12px; max-height: 200px; overflow-y: auto; background: #f8fafc; padding: 12px; border-radius: 8px;"><?php 
                                                    $old = json_decode($log['old_values'], true);
                                                    echo htmlspecialchars(json_encode($old, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                                                ?></pre>
                            </div>
                            <?php endif; ?>

                            <?php if($log['new_values']): ?>
                            <div>
                                <div
                                    style="font-weight: 600; color: var(--success); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-check-circle"></i> New Values
                                </div>
                                <pre
                                    style="font-size: 12px; max-height: 200px; overflow-y: auto; background: #f8fafc; padding: 12px; border-radius: 8px;"><?php 
                                                    $new = json_decode($log['new_values'], true);
                                                    echo htmlspecialchars(json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                                                ?></pre>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; gap: 8px; margin-top: 30px;">
                <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>&entity=<?php echo $entity; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                    class="btn btn-sm" style="padding: 10px 16px;">
                    <i class="fas fa-chevron-left"></i> Previous
                </a>
                <?php endif; ?>

                <?php for($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                <a href="?page=<?php echo $i; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>&entity=<?php echo $entity; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                    class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : ''; ?>"
                    style="padding: 10px 16px; <?php echo $i == $page ? '' : 'background: white;'; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>

                <?php if($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&user_id=<?php echo $user_id; ?>&action=<?php echo $action; ?>&entity=<?php echo $entity; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                    class="btn btn-sm" style="padding: 10px 16px;">
                    Next <i class="fas fa-chevron-right"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php else: ?>
            <div style="text-align: center; padding: 60px 20px;">
                <div style="font-size: 64px; margin-bottom: 20px; opacity: 0.3;">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <h3 style="font-size: 20px; font-weight: 700; margin-bottom: 8px;">No Activity Found</h3>
                <p
                    style="color: var(--gray); margin-bottom: 24px; max-width: 400px; margin-left: auto; margin-right: auto;">
                    No audit logs match your filter criteria. Try adjusting your filters or date range.
                </p>
                <a href="activity-logs.php" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Reset Filters
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="/exchange-system/assets/js/app.js"></script>
    <script src="/exchange-system/assets/js/admin.js"></script>
</body>

</html>