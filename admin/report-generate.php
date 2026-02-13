<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();

$report_type = $_GET['type'] ?? 'transactions';
$date_from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$date_to = $_GET['to'] ?? date('Y-m-d');
$format = $_GET['format'] ?? 'html';

// Generate report based on type
switch($report_type) {
    case 'transactions':
        $report = generateTransactionReport($db, $date_from, $date_to);
        $title = 'Transaction Report';
        break;
    case 'revenue':
        $report = generateRevenueReport($db, $date_from, $date_to);
        $title = 'Revenue Report';
        break;
    case 'users':
        $report = generateUserReport($db, $date_from, $date_to);
        $title = 'User Activity Report';
        break;
    case 'reconciliation':
        $report = generateReconciliationReport($db, $date_from, $date_to);
        $title = 'Reconciliation Report';
        break;
    default:
        $report = generateTransactionReport($db, $date_from, $date_to);
        $title = 'Transaction Report';
}

// Output in requested format
if($format == 'csv') {
    outputCSV($report, $title);
} elseif($format == 'pdf') {
    outputPDF($report, $title);
} else {
    outputHTML($report, $title, $date_from, $date_to);
}

function generateTransactionReport($db, $from, $to) {
    // Summary
    $query = "SELECT 
                COUNT(*) as total_transactions,
                SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                COALESCE(SUM(amount_sek), 0) as total_volume_sek,
                COALESCE(SUM(amount_try), 0) as total_volume_try,
                AVG(exchange_rate_used) as avg_rate
              FROM transactions 
              WHERE DATE(created_at) BETWEEN :from AND :to";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Daily breakdown
    $query = "SELECT 
                DATE(created_at) as date,
                COUNT(*) as transactions,
                SUM(amount_sek) as volume
              FROM transactions 
              WHERE DATE(created_at) BETWEEN :from AND :to
              GROUP BY DATE(created_at)
              ORDER BY date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $daily = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Top users
    $query = "SELECT 
                u.id, u.full_name, u.email,
                COUNT(t.id) as transaction_count,
                SUM(t.amount_sek) as total_volume
              FROM users u
              JOIN transactions t ON u.id = t.user_id
              WHERE DATE(t.created_at) BETWEEN :from AND :to
              GROUP BY u.id
              ORDER BY total_volume DESC
              LIMIT 10";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $top_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'summary' => $summary,
        'daily' => $daily,
        'top_users' => $top_users,
        'total_days' => count($daily)
    ];
}

function generateRevenueReport($db, $from, $to) {
    // Revenue summary
    $query = "SELECT 
                COALESCE(SUM(amount_sek), 0) as gross_revenue,
                COALESCE(SUM(amount_try), 0) as gross_try,
                COUNT(*) as transaction_count
              FROM transactions 
              WHERE status = 'paid'
              AND DATE(created_at) BETWEEN :from AND :to";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Monthly breakdown
    $query = "SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as month,
                COUNT(*) as transactions,
                SUM(amount_sek) as revenue
              FROM transactions 
              WHERE status = 'paid'
              AND DATE(created_at) BETWEEN :from AND :to
              GROUP BY DATE_FORMAT(created_at, '%Y-%m')
              ORDER BY month DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $monthly = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'summary' => $summary,
        'monthly' => $monthly,
        'currency' => 'SEK'
    ];
}

function generateUserReport($db, $from, $to) {
    // User statistics
    $query = "SELECT 
                COUNT(*) as total_users,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                SUM(CASE WHEN email_verified = 1 THEN 1 ELSE 0 END) as verified
              FROM users
              WHERE DATE(created_at) BETWEEN :from AND :to";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Daily registrations
    $query = "SELECT 
                DATE(created_at) as date,
                COUNT(*) as new_users
              FROM users
              WHERE DATE(created_at) BETWEEN :from AND :to
              GROUP BY DATE(created_at)
              ORDER BY date DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $daily = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'summary' => $summary,
        'daily' => $daily,
        'total_days' => count($daily)
    ];
}

function generateReconciliationReport($db, $from, $to) {
    // Reconciliation statistics
    $query = "SELECT 
                COUNT(*) as total_statements,
                SUM(processed) as processed,
                SUM(matched_count) as total_matched,
                SUM(unmatched_count) as total_unmatched
              FROM bank_statements
              WHERE DATE(uploaded_at) BETWEEN :from AND :to";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Unmatched transactions
    $query = "SELECT 
                bt.*, bs.file_name
              FROM bank_transactions bt
              JOIN bank_statements bs ON bt.statement_id = bs.id
              WHERE bt.matched_transaction_id IS NULL
              AND DATE(bt.created_at) BETWEEN :from AND :to
              ORDER BY bt.transaction_date DESC
              LIMIT 100";
    
    $stmt = $db->prepare($query);
    $stmt->execute([':from' => $from, ':to' => $to]);
    $unmatched = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'summary' => $summary,
        'unmatched' => $unmatched,
        'unmatched_count' => count($unmatched)
    ];
}

function outputHTML($report, $title, $from, $to) {
    ?>
<!DOCTYPE html>
<html>

<head>
    <title><?php echo $title; ?> - <?php echo $from; ?> to <?php echo $to; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/print.css">
    <style>
    body {
        background: white;
        padding: 40px;
    }

    .report-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .report-meta {
        color: var(--gray);
        margin-top: 10px;
    }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 40px;
    }

    .summary-card {
        background: #f8fafc;
        padding: 20px;
        border-radius: 12px;
    }

    .summary-label {
        color: var(--gray);
        font-size: 14px;
    }

    .summary-value {
        font-size: 28px;
        font-weight: 700;
        color: var(--primary);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 40px;
    }

    th {
        background: #f1f5f9;
        padding: 12px;
        text-align: left;
    }

    td {
        padding: 12px;
        border-bottom: 1px solid var(--border);
    }

    .footer {
        margin-top: 50px;
        text-align: center;
        color: var(--gray);
        font-size: 12px;
    }

    @media print {
        .no-print {
            display: none;
        }

        body {
            padding: 0;
        }
    }
    </style>
</head>

<body>
    <div class="report-header">
        <h1><?php echo $title; ?></h1>
        <div class="report-meta">
            Period: <?php echo date('d/m/Y', strtotime($from)); ?> - <?php echo date('d/m/Y', strtotime($to)); ?>
            <br>Generated: <?php echo date('d/m/Y H:i'); ?>
        </div>
    </div>

    <!-- Summary Section -->
    <h2>Summary</h2>
    <div class="summary-grid">
        <?php foreach($report['summary'] as $key => $value): ?>
        <div class="summary-card">
            <div class="summary-label"><?php echo ucwords(str_replace('_', ' ', $key)); ?></div>
            <div class="summary-value">
                <?php 
                        if(strpos($key, 'amount') !== false || strpos($key, 'volume') !== false || strpos($key, 'revenue') !== false) {
                            echo formatMoney($value, 'SEK');
                        } elseif(strpos($key, 'try') !== false) {
                            echo formatMoney($value, 'TRY');
                        } else {
                            echo number_format($value);
                        }
                        ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Daily Breakdown -->
    <?php if(!empty($report['daily'])): ?>
    <h2>Daily Breakdown</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Transactions</th>
                <th>Volume (SEK)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($report['daily'] as $row): ?>
            <tr>
                <td><?php echo date('d/m/Y', strtotime($row['date'])); ?></td>
                <td><?php echo number_format($row['transactions']); ?></td>
                <td><?php echo formatMoney($row['volume'], 'SEK'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- Top Users -->
    <?php if(!empty($report['top_users'])): ?>
    <h2>Top Users by Volume</h2>
    <table>
        <thead>
            <tr>
                <th>User</th>
                <th>Email</th>
                <th>Transactions</th>
                <th>Total Volume</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($report['top_users'] as $user): ?>
            <tr>
                <td><?php echo $user['full_name']; ?></td>
                <td><?php echo $user['email']; ?></td>
                <td><?php echo number_format($user['transaction_count']); ?></td>
                <td><?php echo formatMoney($user['total_volume'], 'SEK'); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- Unmatched Transactions -->
    <?php if(!empty($report['unmatched'])): ?>
    <h2>Unmatched Transactions</h2>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Amount</th>
                <th>Reference</th>
                <th>Source File</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($report['unmatched'] as $txn): ?>
            <tr>
                <td><?php echo date('d/m/Y', strtotime($txn['transaction_date'])); ?></td>
                <td><?php echo formatMoney($txn['amount'], 'SEK'); ?></td>
                <td><?php echo $txn['extracted_reference'] ?: '-'; ?></td>
                <td><?php echo $txn['file_name']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <div class="footer no-print">
        <button onclick="window.print()" class="btn btn-primary">Print Report</button>
        <a href="?type=<?php echo $_GET['type']; ?>&from=<?php echo $from; ?>&to=<?php echo $to; ?>&format=csv"
            class="btn">Download CSV</a>
    </div>

    <div class="footer print-only">
        Report generated by Exchange System • <?php echo date('d/m/Y H:i'); ?>
    </div>
</body>

</html>
<?php
}

function outputCSV($report, $title) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . strtolower(str_replace(' ', '_', $title)) . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add title
    fputcsv($output, [$title]);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, []);
    
    // Summary
    fputcsv($output, ['SUMMARY']);
    foreach($report['summary'] as $key => $value) {
        fputcsv($output, [ucwords(str_replace('_', ' ', $key)), $value]);
    }
    fputcsv($output, []);
    
    // Daily breakdown
    if(!empty($report['daily'])) {
        fputcsv($output, ['DAILY BREAKDOWN']);
        fputcsv($output, array_keys($report['daily'][0]));
        foreach($report['daily'] as $row) {
            fputcsv($output, $row);
        }
    }
    
    // Top users
    if(!empty($report['top_users'])) {
        fputcsv($output, []);
        fputcsv($output, ['TOP USERS']);
        fputcsv($output, array_keys($report['top_users'][0]));
        foreach($report['top_users'] as $user) {
            fputcsv($output, $user);
        }
    }
    
    // Unmatched
    if(!empty($report['unmatched'])) {
        fputcsv($output, []);
        fputcsv($output, ['UNMATCHED TRANSACTIONS']);
        fputcsv($output, array_keys($report['unmatched'][0]));
        foreach($report['unmatched'] as $txn) {
            fputcsv($output, $txn);
        }
    }
    
    fclose($output);
}

function outputPDF($report, $title) {
    // This would integrate with a PDF library like Dompdf or TCPDF
    // For now, redirect to HTML version
    header('Location: ' . $_SERVER['REQUEST_URI'] . '&format=html');
    exit();
}
?>