<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();

// Pagination
$page = $_GET['page'] ?? 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Get total count
$count_query = "SELECT COUNT(*) FROM exchange_rates";
$stmt = $db->prepare($count_query);
$stmt->execute();
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get rate history with user details
$query = "SELECT er.*, u.full_name as updated_by_name, u.email 
          FROM exchange_rates er 
          LEFT JOIN users u ON er.updated_by = u.id 
          ORDER BY er.updated_at DESC 
          LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
                    COUNT(*) as total_updates,
                    MIN(rate) as min_rate,
                    MAX(rate) as max_rate,
                    AVG(rate) as avg_rate,
                    MAX(updated_at) as last_update
                FROM exchange_rates";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rate History - Admin</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="rates.php" style="color: var(--gray); text-decoration: none;">← Back to Rates</a>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Exchange Rate History</h1>
            <a href="rates.php" class="btn btn-primary">Update New Rate</a>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-label">Total Updates</div>
                <div class="stat-value"><?php echo $stats['total_updates']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-label">Highest Rate</div>
                <div class="stat-value"><?php echo $stats['max_rate']; ?> TRY</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📉</div>
                <div class="stat-label">Lowest Rate</div>
                <div class="stat-value"><?php echo $stats['min_rate']; ?> TRY</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚖️</div>
                <div class="stat-label">Average Rate</div>
                <div class="stat-value"><?php echo number_format($stats['avg_rate'], 4); ?> TRY</div>
            </div>
        </div>

        <!-- Rate Chart -->
        <div class="card">
            <h2 style="margin-bottom: 20px;">📈 Rate Trend (Last 30 Days)</h2>
            <div style="height: 400px;">
                <canvas id="rateChart"></canvas>
            </div>
        </div>

        <!-- Rate History Table -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Rate Change History</h2>
                <span class="badge badge-info"><?php echo $total_records; ?> total updates</span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Rate</th>
                            <th>Change</th>
                            <th>Updated By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $previous_rate = null;
                        foreach($rates as $index => $rate): 
                        ?>
                        <tr>
                            <td><?php echo formatDate($rate['updated_at']); ?></td>
                            <td><strong><?php echo $rate['from_currency']; ?></strong></td>
                            <td><strong><?php echo $rate['to_currency']; ?></strong></td>
                            <td style="font-size: 16px; font-weight: 700; color: var(--primary);">
                                <?php echo $rate['rate']; ?>
                            </td>
                            <td>
                                <?php 
                                if($index < count($rates) - 1) {
                                    $change = $rate['rate'] - $rates[$index + 1]['rate'];
                                    $change_percent = ($change / $rates[$index + 1]['rate']) * 100;
                                    
                                    if($change > 0) {
                                        echo '<span style="color: var(--success);">▲ +' . number_format($change, 4) . ' (+' . number_format($change_percent, 2) . '%)</span>';
                                    } elseif($change < 0) {
                                        echo '<span style="color: var(--danger);">▼ ' . number_format($change, 4) . ' (' . number_format($change_percent, 2) . '%)</span>';
                                    } else {
                                        echo '<span style="color: var(--gray);">— No change</span>';
                                    }
                                } else {
                                    echo '<span style="color: var(--gray);">—</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php if($rate['updated_by_name']): ?>
                                <strong><?php echo $rate['updated_by_name']; ?></strong>
                                <br><small style="color: var(--gray);"><?php echo $rate['email']; ?></small>
                                <?php else: ?>
                                <span class="badge">System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button onclick="showRateDetails(<?php echo htmlspecialchars(json_encode($rate)); ?>)"
                                    class="btn btn-sm">Details</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div style="display: flex; justify-content: center; gap: 8px; margin-top: 30px;">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="btn btn-sm <?php echo $i == $page ? 'btn-primary' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Rate Details Modal -->
    <div id="rateModal"
        style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: var(--radius); box-shadow: var(--shadow); z-index: 1000; max-width: 500px; width: 90%;">
        <h3 style="margin-bottom: 20px;">💰 Rate Details</h3>
        <div id="rateDetails"></div>
        <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
            <button onclick="closeModal()" class="btn btn-primary">Close</button>
        </div>
    </div>

    <div id="modalOverlay" onclick="closeModal()"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 999;">
    </div>

    <script>
    // Rate Chart
    const ctx = document.getElementById('rateChart').getContext('2d');

    // Get last 30 days of data
    <?php
    $chart_query = "SELECT DATE(updated_at) as date, AVG(rate) as avg_rate 
                    FROM exchange_rates 
                    WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    GROUP BY DATE(updated_at)
                    ORDER BY date ASC";
    $stmt = $db->prepare($chart_query);
    $stmt->execute();
    $chart_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: [<?php foreach($chart_data as $d) echo "'" . date('M d', strtotime($d['date'])) . "',"; ?>],
            datasets: [{
                label: 'Exchange Rate (SEK → TRY)',
                data: [<?php foreach($chart_data as $d) echo $d['avg_rate'] . ','; ?>],
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                borderColor: 'rgba(37, 99, 235, 1)',
                borderWidth: 2,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: 'rgba(37, 99, 235, 1)',
                pointBorderColor: 'white',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return '1 SEK = ' + context.raw.toFixed(4) + ' TRY';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    ticks: {
                        callback: function(value) {
                            return value.toFixed(4) + ' TRY';
                        }
                    }
                }
            }
        }
    });

    function showRateDetails(rate) {
        const details = document.getElementById('rateDetails');

        let changeInfo = '';
        <?php 
        // This would need to be calculated properly in a real implementation
        ?>

        details.innerHTML = `
            <div style="display: grid; gap: 16px;">
                <div style="display: flex; justify-content: space-between; padding: 12px; background: #f8fafc; border-radius: var(--radius-sm);">
                    <span style="color: var(--gray);">Rate ID</span>
                    <span style="font-weight: 600;">#${rate.id}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--gray);">From Currency</span>
                    <span style="font-weight: 600;">${rate.from_currency}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--gray);">To Currency</span>
                    <span style="font-weight: 600;">${rate.to_currency}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--gray);">Exchange Rate</span>
                    <span style="font-size: 20px; font-weight: 700; color: var(--primary);">1 ${rate.from_currency} = ${rate.rate} ${rate.to_currency}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--gray);">Updated By</span>
                    <span style="font-weight: 600;">${rate.updated_by_name || 'System'}</span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--gray);">Updated At</span>
                    <span>${new Date(rate.updated_at).toLocaleString()}</span>
                </div>
            </div>
        `;

        document.getElementById('rateModal').style.display = 'block';
        document.getElementById('modalOverlay').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('rateModal').style.display = 'none';
        document.getElementById('modalOverlay').style.display = 'none';
    }
    </script>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
    <script src="/assets/js/charts.js"></script>
</body>

</html>