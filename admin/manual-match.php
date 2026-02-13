<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$bank_txn_id = $_GET['txn_id'] ?? 0;

// Get bank transaction details
$query = "SELECT bt.*, bs.file_name 
          FROM bank_transactions bt 
          JOIN bank_statements bs ON bt.statement_id = bs.id 
          WHERE bt.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $bank_txn_id);
$stmt->execute();
$bank_txn = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$bank_txn) {
    header('Location: reconcile.php?error=not_found');
    exit();
}

// Get pending transactions for matching
$query = "SELECT t.*, u.full_name, u.email 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE t.status = 'pending' 
          ORDER BY t.created_at DESC 
          LIMIT 50";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual Match - Reconciliation</title>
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

        <h1>Manual Transaction Matching</h1>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <!-- Bank Transaction Details -->
            <div class="card">
                <h2 style="margin-bottom: 20px;">🏦 Bank Transaction</h2>

                <div style="background: #f8fafc; padding: 20px; border-radius: var(--radius); margin-bottom: 20px;">
                    <div style="display: grid; gap: 16px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Date:</span>
                            <span
                                style="font-weight: 600;"><?php echo formatDate($bank_txn['transaction_date']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Amount:</span>
                            <span style="font-weight: 700; font-size: 20px; color: var(--primary);">
                                <?php echo formatMoney($bank_txn['amount'], 'SEK'); ?>
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Reference:</span>
                            <span
                                style="font-family: monospace;"><?php echo $bank_txn['extracted_reference'] ?: 'Not found'; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Description:</span>
                            <span><?php echo substr($bank_txn['description'], 0, 50); ?>...</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Source File:</span>
                            <span><?php echo $bank_txn['file_name']; ?></span>
                        </div>
                    </div>
                </div>

                <!-- Auto-suggestions -->
                <h3 style="margin-bottom: 16px;">✨ Suggested Matches</h3>
                <div id="suggestions-container">
                    <div class="text-center" style="padding: 40px;">
                        <div class="spinner" style="margin: 0 auto 20px;"></div>
                        <p>Loading suggestions...</p>
                    </div>
                </div>
            </div>

            <!-- Pending Transactions -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>⏳ Pending Transactions</h2>
                    <span class="badge badge-warning"><?php echo count($pending_transactions); ?> pending</span>
                </div>

                <!-- Search -->
                <div style="margin-bottom: 20px;">
                    <input type="text" id="searchInput" class="form-control"
                        placeholder="Search by reference, name, or email..." onkeyup="searchTransactions()">
                </div>

                <div style="max-height: 600px; overflow-y: auto;">
                    <?php foreach($pending_transactions as $t): ?>
                    <div class="transaction-card transaction-item" data-reference="<?php echo $t['reference_code']; ?>"
                        data-amount="<?php echo $t['amount_sek']; ?>"
                        data-name="<?php echo strtolower($t['full_name']); ?>"
                        data-email="<?php echo strtolower($t['email']); ?>">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <span class="transaction-ref"><?php echo $t['reference_code']; ?></span>
                            <span style="font-weight: 700;"><?php echo formatMoney($t['amount_sek'], 'SEK'); ?></span>
                        </div>
                        <div style="margin-bottom: 8px;">
                            <div><?php echo $t['full_name']; ?></div>
                            <small style="color: var(--gray);"><?php echo $t['email']; ?></small>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <small style="color: var(--gray);"><?php echo formatDate($t['created_at']); ?></small>
                            <button onclick="matchTransaction(<?php echo $t['id']; ?>)" class="btn btn-sm btn-success">
                                Match
                            </button>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Load suggestions on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadSuggestions();
    });

    function loadSuggestions() {
        fetch('/api/match-transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_suggestions&bank_txn_id=<?php echo $bank_txn_id; ?>'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displaySuggestions(data.suggestions);
                }
            });
    }

    function displaySuggestions(suggestions) {
        const container = document.getElementById('suggestions-container');

        if (suggestions.length === 0) {
            container.innerHTML = `
                <div class="text-center" style="padding: 40px;">
                    <div style="font-size: 48px; margin-bottom: 20px;">🔍</div>
                    <h3 style="margin-bottom: 10px;">No Suggestions Found</h3>
                    <p style="color: var(--gray);">Try searching manually from the pending transactions list.</p>
                </div>
            `;
            return;
        }

        let html = '';
        suggestions.forEach(t => {
            html += `
                <div style="background: #eff6ff; border: 2px solid var(--primary); border-radius: var(--radius-sm); padding: 16px; margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="font-weight: 700; color: var(--primary);">${t.reference_code}</span>
                        <span style="font-weight: 700;">${formatMoney(t.amount_sek, 'SEK')}</span>
                    </div>
                    <div style="margin-bottom: 8px;">
                        <div>${t.full_name}</div>
                        <small>${t.email}</small>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <small>${formatDate(t.created_at)}</small>
                        <button onclick="matchTransaction(${t.id})" class="btn btn-sm btn-primary">
                            Match This Transaction
                        </button>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }

    function matchTransaction(transactionId) {
        if (!confirm('Are you sure you want to match this transaction?')) {
            return;
        }

        fetch('/api/match-transaction.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=manual_match&bank_txn_id=<?php echo $bank_txn_id; ?>&transaction_id=${transactionId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Transaction matched successfully!');
                    window.location.href = 'reconcile.php?success=matched';
                } else {
                    alert('Error: ' + data.message);
                }
            });
    }

    function searchTransactions() {
        const search = document.getElementById('searchInput').value.toLowerCase();
        const items = document.querySelectorAll('.transaction-item');

        items.forEach(item => {
            const reference = item.dataset.reference.toLowerCase();
            const name = item.dataset.name;
            const email = item.dataset.email;

            if (reference.includes(search) || name.includes(search) || email.includes(search)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function formatMoney(amount, currency) {
        return new Intl.NumberFormat('tr-TR', {
            style: 'currency',
            currency: currency,
            minimumFractionDigits: 2
        }).format(amount);
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('tr-TR') + ' ' + date.toLocaleTimeString('tr-TR');
    }
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>