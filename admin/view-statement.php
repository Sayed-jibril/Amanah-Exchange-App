<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$statement_id = $_GET['id'] ?? 0;

// Get statement details
$query = "SELECT bs.*, u.full_name as uploaded_by_name 
          FROM bank_statements bs 
          LEFT JOIN users u ON bs.uploaded_by = u.id 
          WHERE bs.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $statement_id);
$stmt->execute();
$statement = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$statement) {
    header('Location: reconcile.php?error=not_found');
    exit();
}

// Get bank transactions from this statement
$query = "SELECT bt.*, 
          t.reference_code, t.user_id, t.amount_sek, t.status,
          u.full_name as user_name
          FROM bank_transactions bt 
          LEFT JOIN transactions t ON bt.matched_transaction_id = t.id
          LEFT JOIN users u ON t.user_id = u.id
          WHERE bt.statement_id = :id 
          ORDER BY bt.transaction_date DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $statement_id);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$matched = array_filter($transactions, fn($t) => $t['matched_transaction_id']);
$unmatched = array_filter($transactions, fn($t) => !$t['matched_transaction_id']);
$total_amount = array_sum(array_column($transactions, 'amount'));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Statement - Reconciliation</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="reconcile.php" style="color: var(--gray); text-decoration: none;">← Back to Reconciliation</a>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Bank Statement Details</h1>
            <a href="<?php echo $statement['file_path']; ?>" class="btn btn-primary" download>
                📥 Download Original File
            </a>
        </div>

        <!-- Statement Info -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">File Name</div>
                <div class="stat-value" style="font-size: 20px;"><?php echo $statement['file_name']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Uploaded By</div>
                <div class="stat-value" style="font-size: 20px;"><?php echo $statement['uploaded_by_name']; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Upload Date</div>
                <div class="stat-value" style="font-size: 20px;"><?php echo formatDate($statement['uploaded_at']); ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Status</div>
                <div class="stat-value">
                    <?php if($statement['processed']): ?>
                    <span class="badge badge-success">Processed</span>
                    <?php else: ?>
                    <span class="badge badge-warning">Pending</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Summary -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-label">Total Transactions</div>
                <div class="stat-value"><?php echo count($transactions); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-label">Matched</div>
                <div class="stat-value" style="color: var(--success);"><?php echo count($matched); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">❌</div>
                <div class="stat-label">Unmatched</div>
                <div class="stat-value" style="color: var(--danger);"><?php echo count($unmatched); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-label">Total Amount</div>
                <div class="stat-value"><?php echo formatMoney($total_amount, 'SEK'); ?></div>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Bank Transactions</h2>
                <div class="d-flex gap-2">
                    <select id="filterStatus" class="form-control" onchange="filterTransactions()">
                        <option value="all">All Transactions</option>
                        <option value="matched">Matched</option>
                        <option value="unmatched">Unmatched</option>
                    </select>
                </div>
            </div>

            <div class="table-responsive">
                <table id="transactionsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Reference</th>
                            <th>Match Status</th>
                            <th>Matched Transaction</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($transactions as $t): ?>
                        <tr class="<?php echo $t['matched_transaction_id'] ? 'matched-row' : 'unmatched-row'; ?>">
                            <td><?php echo formatDate($t['transaction_date']); ?></td>
                            <td><strong><?php echo formatMoney($t['amount'], 'SEK'); ?></strong></td>
                            <td><?php echo substr($t['description'], 0, 50); ?>...</td>
                            <td>
                                <?php if($t['extracted_reference']): ?>
                                <code><?php echo $t['extracted_reference']; ?></code>
                                <?php else: ?>
                                <span class="badge badge-danger">No ref</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($t['matched_transaction_id']): ?>
                                <span class="badge badge-success">Matched (<?php echo $t['match_confidence']; ?>)</span>
                                <?php else: ?>
                                <span class="badge badge-warning">Unmatched</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($t['matched_transaction_id']): ?>
                                <a href="transaction-detail.php?id=<?php echo $t['matched_transaction_id']; ?>">
                                    <?php echo $t['reference_code']; ?><br>
                                    <small><?php echo $t['user_name']; ?></small>
                                </a>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if(!$t['matched_transaction_id']): ?>
                                <a href="manual-match.php?txn_id=<?php echo $t['id']; ?>"
                                    class="btn btn-sm btn-primary">
                                    Match
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    function filterTransactions() {
        const filter = document.getElementById('filterStatus').value;
        const rows = document.querySelectorAll('#transactionsTable tbody tr');

        rows.forEach(row => {
            if (filter === 'all') {
                row.style.display = '';
            } else if (filter === 'matched') {
                row.style.display = row.classList.contains('matched-row') ? '' : 'none';
            } else if (filter === 'unmatched') {
                row.style.display = row.classList.contains('unmatched-row') ? '' : 'none';
            }
        });
    }
    </script>

    <style>
    .matched-row {
        background-color: rgba(16, 185, 129, 0.05);
    }

    .unmatched-row {
        background-color: rgba(239, 68, 68, 0.05);
    }
    </style>

    <script src="/assets/js/app.js"></script>
</body>

</html>