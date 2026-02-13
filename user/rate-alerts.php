<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();
$error = '';
$success = '';

// Check if rate_alerts table exists, create if not
try {
    $db->query("SELECT 1 FROM rate_alerts LIMIT 1");
} catch(PDOException $e) {
    $sql = "CREATE TABLE IF NOT EXISTS rate_alerts (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        target_rate DECIMAL(10,4) NOT NULL,
        from_currency VARCHAR(10) DEFAULT 'SEK',
        to_currency VARCHAR(10) DEFAULT 'TRY',
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        triggered_at TIMESTAMP NULL,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $db->exec($sql);
}

// Handle new alert creation
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['target_rate'])) {
    $target_rate = floatval($_POST['target_rate']);
    
    if($target_rate > 0) {
        $query = "INSERT INTO rate_alerts (user_id, target_rate) VALUES (:user_id, :rate)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user['id']);
        $stmt->bindParam(':rate', $target_rate);
        
        if($stmt->execute()) {
            $success = 'Rate alert created successfully! You will be notified when 1 SEK reaches ' . $target_rate . ' TRY.';
            logActivity($user['id'], 'CREATE_RATE_ALERT', 'rate_alert', $db->lastInsertId());
        }
    } else {
        $error = 'Please enter a valid target rate';
    }
}

// Handle alert deletion
if(isset($_GET['delete'])) {
    $alert_id = $_GET['delete'];
    
    $query = "DELETE FROM rate_alerts WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $alert_id);
    $stmt->bindParam(':user_id', $user['id']);
    
    if($stmt->execute()) {
        $success = 'Alert deleted successfully';
    }
}

// Handle toggle active status
if(isset($_GET['toggle'])) {
    $alert_id = $_GET['toggle'];
    
    $query = "UPDATE rate_alerts SET is_active = NOT is_active WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $alert_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
}

// Get user's alerts
$query = "SELECT * FROM rate_alerts WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get current rate
$current_rate = getCurrentExchangeRate();

// Get rate history for chart
$history_query = "SELECT DATE(updated_at) as date, AVG(rate) as avg_rate 
                  FROM exchange_rates 
                  WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  GROUP BY DATE(updated_at)
                  ORDER BY date ASC";
$stmt = $db->prepare($history_query);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Rate Alerts - Exchange System</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <!-- Mobile Navigation -->
    <div class="mobile-nav">
        <ul>
            <li><a href="dashboard.php"><span class="icon">🏠</span><span>Home</span></a></li>
            <li><a href="new-transaction.php"><span class="icon">💰</span><span>Send</span></a></li>
            <li><a href="history.php"><span class="icon">📋</span><span>History</span></a></li>
            <li><a href="profile.php"><span class="icon">👤</span><span>Profile</span></a></li>
        </ul>
    </div>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="profile.php" style="color: var(--gray); text-decoration: none;">← Back to Profile</a>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1>Exchange Rate Alerts</h1>
                <p style="color: var(--gray);">Get notified when rates reach your target</p>
            </div>
            <div style="background: var(--primary); color: white; padding: 16px 24px; border-radius: var(--radius);">
                <div style="font-size: 14px; opacity: 0.9;">Current Rate</div>
                <div style="font-size: 28px; font-weight: 700;">1 SEK = <?php echo $current_rate; ?> TRY</div>
            </div>
        </div>

        <!-- Rate Chart -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">📈 30-Day Rate History</h2>
            <div style="height: 300px;">
                <canvas id="rateChart"></canvas>
            </div>
        </div>

        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Create New Alert -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">🔔 Create New Alert</h2>

            <form method="POST" style="display: flex; gap: 20px; align-items: flex-end;">
                <div style="flex: 1;">
                    <label for="target_rate">Target Exchange Rate (1 SEK = ? TRY)</label>
                    <input type="number" id="target_rate" name="target_rate" required step="0.0001"
                        placeholder="e.g., 3.0000" value="<?php echo number_format($current_rate * 1.1, 4); ?>"
                        class="form-control">
                </div>
                <button type="submit" class="btn btn-primary">Create Alert</button>
            </form>

            <div style="margin-top: 16px; color: var(--gray); font-size: 14px;">
                💡 You'll receive a notification when the exchange rate reaches or exceeds your target.
            </div>
        </div>

        <!-- Your Active Alerts -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2>Your Active Alerts</h2>
                <span class="badge badge-info"><?php echo count($alerts); ?> alerts</span>
            </div>

            <?php if(count($alerts) > 0): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
                <?php foreach($alerts as $alert): ?>
                <div
                    style="background: <?php echo $alert['is_active'] ? '#f8fafc' : '#f1f5f9'; ?>; padding: 20px; border-radius: var(--radius-sm); border-left: 4px solid <?php echo $alert['is_active'] ? 'var(--success)' : 'var(--gray)'; ?>;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 16px;">
                        <div>
                            <div
                                style="font-size: 24px; font-weight: 700; color: <?php echo $alert['is_active'] ? 'var(--primary)' : 'var(--gray)'; ?>;">
                                1 SEK = <?php echo $alert['target_rate']; ?> TRY
                            </div>
                            <div style="color: var(--gray); font-size: 14px; margin-top: 4px;">
                                Created: <?php echo formatDate($alert['created_at']); ?>
                            </div>
                        </div>
                        <div>
                            <?php if($alert['is_active']): ?>
                            <span class="badge badge-success">Active</span>
                            <?php else: ?>
                            <span class="badge">Paused</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div style="display: flex; gap: 16px; justify-content: flex-end;">
                        <?php if($alert['is_active']): ?>
                        <a href="?toggle=<?php echo $alert['id']; ?>" class="btn btn-sm btn-warning">Pause</a>
                        <?php else: ?>
                        <a href="?toggle=<?php echo $alert['id']; ?>" class="btn btn-sm btn-success">Resume</a>
                        <?php endif; ?>
                        <a href="?delete=<?php echo $alert['id']; ?>" class="btn btn-sm btn-danger"
                            onclick="return confirm('Delete this rate alert?')">Delete</a>
                    </div>

                    <?php if($current_rate >= $alert['target_rate'] && $alert['is_active']): ?>
                    <div
                        style="margin-top: 16px; padding: 12px; background: #d1fae5; border-radius: var(--radius-sm); color: #065f46;">
                        ✅ Target reached! Current rate: <?php echo $current_rate; ?> TRY
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 40px;">
                <div style="font-size: 48px; margin-bottom: 20px;">🔕</div>
                <h3 style="margin-bottom: 10px;">No Rate Alerts</h3>
                <p style="color: var(--gray);">Create your first alert to get notified when rates are favorable.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Rate Tips -->
        <div class="card" style="background: linear-gradient(145deg, #f59e0b, #d97706); color: white;">
            <div style="display: flex; align-items: center; gap: 30px; flex-wrap: wrap;">
                <div style="font-size: 48px;">💡</div>
                <div style="flex: 1;">
                    <h3 style="color: white; margin-bottom: 8px;">Smart Rate Alerts</h3>
                    <p style="opacity: 0.9;">Set multiple alerts at different rates to catch the best exchange
                        opportunities. You can have up to 10 active alerts.</p>
                </div>
                <div style="background: rgba(255,255,255,0.2); padding: 16px 24px; border-radius: var(--radius);">
                    <div style="font-size: 14px; opacity: 0.9;">30-day average</div>
                    <div style="font-size: 24px; font-weight: 700;">
                        <?php 
                        $avg = array_sum(array_column($history, 'avg_rate')) / count($history);
                        echo number_format($avg, 4); 
                        ?> TRY
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Rate Chart
    const ctx = document.getElementById('rateChart').getContext('2d');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: [<?php foreach($history as $h) echo "'" . date('M d', strtotime($h['date'])) . "',"; ?>],
            datasets: [{
                label: 'Exchange Rate (SEK → TRY)',
                data: [<?php foreach($history as $h) echo $h['avg_rate'] . ','; ?>],
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                borderColor: 'rgba(37, 99, 235, 1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return '1 SEK = ' + context.raw.toFixed(4) + ' TRY';
                        }
                    }
                }
            }
        }
    });
    </script>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/charts.js"></script>
</body>

</html>