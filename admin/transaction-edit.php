<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$transaction_id = $_GET['id'] ?? 0;

// Get transaction details
$query = "SELECT t.*, u.full_name, u.email 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          WHERE t.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $transaction_id);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$transaction) {
    header('Location: transactions.php?error=not_found');
    exit();
}

// Only allow editing pending transactions
if($transaction['status'] != 'pending') {
    header('Location: transaction-detail.php?id=' . $transaction_id . '&error=cannot_edit');
    exit();
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_name = cleanInput($_POST['sender_name']);
    $bank_name = cleanInput($_POST['bank_name']);
    $account_number = cleanInput($_POST['account_number']);
    $amount_sek = floatval($_POST['amount_sek']);
    $exchange_rate = floatval($_POST['exchange_rate']);
    $admin_note = cleanInput($_POST['admin_note'] ?? '');
    
    // Validation
    $errors = [];
    
    if(empty($sender_name)) $errors[] = 'Sender name is required';
    if(empty($bank_name)) $errors[] = 'Bank name is required';
    if(empty($account_number)) $errors[] = 'Account number is required';
    if($amount_sek <= 0) $errors[] = 'Amount must be greater than 0';
    if($exchange_rate <= 0) $errors[] = 'Exchange rate must be greater than 0';
    
    if(empty($errors)) {
        $amount_try = $amount_sek * $exchange_rate;
        
        $old_values = json_encode([
            'sender' => $transaction['sender_name'],
            'bank' => $transaction['bank_name'],
            'account' => $transaction['account_number'],
            'amount_sek' => $transaction['amount_sek'],
            'rate' => $transaction['exchange_rate_used'],
            'amount_try' => $transaction['amount_try']
        ]);
        
        $query = "UPDATE transactions SET 
                  sender_name = :sender, 
                  bank_name = :bank, 
                  account_number = :account,
                  amount_sek = :sek,
                  exchange_rate_used = :rate,
                  amount_try = :try,
                  admin_note = :note
                  WHERE id = :id";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':sender', $sender_name);
        $stmt->bindParam(':bank', $bank_name);
        $stmt->bindParam(':account', $account_number);
        $stmt->bindParam(':sek', $amount_sek);
        $stmt->bindParam(':rate', $exchange_rate);
        $stmt->bindParam(':try', $amount_try);
        $stmt->bindParam(':note', $admin_note);
        $stmt->bindParam(':id', $transaction_id);
        
        if($stmt->execute()) {
            $new_values = json_encode([
                'sender' => $sender_name,
                'bank' => $bank_name,
                'account' => $account_number,
                'amount_sek' => $amount_sek,
                'rate' => $exchange_rate,
                'amount_try' => $amount_try
            ]);
            
            logActivity($_SESSION['user_id'], 'EDIT_TRANSACTION', 'transaction', $transaction_id, $old_values, $new_values);
            addNotification($transaction['user_id'], 'Transaction Updated', 
                          "Transaction {$transaction['reference_code']} has been updated by an administrator.", 'info');
            
            $success = 'Transaction updated successfully!';
            
            // Refresh transaction data
            $stmt = $db->prepare("SELECT t.*, u.full_name, u.email FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.id = :id");
            $stmt->bindParam(':id', $transaction_id);
            $stmt->execute();
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaction - <?php echo $transaction['reference_code']; ?></title>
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
            <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>"
                style="color: var(--gray); text-decoration: none;">← Back to Transaction</a>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Edit Transaction</h1>
            <div>
                <span class="badge badge-pending">Pending</span>
                <span
                    style="font-family: monospace; margin-left: 10px;"><?php echo $transaction['reference_code']; ?></span>
            </div>
        </div>

        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <!-- Edit Form -->
            <div class="card">
                <form method="POST">
                    <h3 style="margin-bottom: 20px;">Sender Information</h3>

                    <div class="form-group">
                        <label for="sender_name">Sender Full Name *</label>
                        <input type="text" id="sender_name" name="sender_name" required
                            value="<?php echo $_POST['sender_name'] ?? $transaction['sender_name']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="bank_name">Bank Name *</label>
                        <input type="text" id="bank_name" name="bank_name" required
                            value="<?php echo $_POST['bank_name'] ?? $transaction['bank_name']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="account_number">Account Number *</label>
                        <input type="text" id="account_number" name="account_number" required
                            value="<?php echo $_POST['account_number'] ?? $transaction['account_number']; ?>">
                    </div>

                    <h3 style="margin: 30px 0 20px;">Transaction Amount</h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group">
                            <label for="amount_sek">Amount (SEK) *</label>
                            <input type="number" id="amount_sek" name="amount_sek" required step="0.01"
                                value="<?php echo $_POST['amount_sek'] ?? $transaction['amount_sek']; ?>"
                                oninput="calculateTRY()">
                        </div>

                        <div class="form-group">
                            <label for="exchange_rate">Exchange Rate *</label>
                            <input type="number" id="exchange_rate" name="exchange_rate" required step="0.0001"
                                value="<?php echo $_POST['exchange_rate'] ?? $transaction['exchange_rate_used']; ?>"
                                oninput="calculateTRY()">
                        </div>

                        <div class="form-group">
                            <label for="amount_try">Amount (TRY)</label>
                            <input type="text" id="amount_try" readonly
                                value="<?php echo $_POST['amount_try'] ?? $transaction['amount_try']; ?>"
                                style="background: #f8fafc; font-weight: 700; color: var(--success);">
                        </div>
                    </div>

                    <h3 style="margin: 30px 0 20px;">Admin Notes</h3>

                    <div class="form-group">
                        <label for="admin_note">Note (Optional)</label>
                        <textarea id="admin_note" name="admin_note" class="form-control"
                            rows="3"><?php echo $_POST['admin_note'] ?? $transaction['admin_note']; ?></textarea>
                    </div>

                    <div style="display: flex; gap: 16px; margin-top: 30px;">
                        <button type="submit" class="btn btn-primary">Update Transaction</button>
                        <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>" class="btn">Cancel</a>
                    </div>
                </form>
            </div>

            <!-- Sidebar -->
            <div>
                <div class="card">
                    <h3 style="margin-bottom: 20px;">📋 Transaction Info</h3>

                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Reference</span>
                            <span style="font-family: monospace;"><?php echo $transaction['reference_code']; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">User</span>
                            <span><strong><?php echo $transaction['full_name']; ?></strong></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Email</span>
                            <span><?php echo $transaction['email']; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Created</span>
                            <span><?php echo formatDate($transaction['created_at']); ?></span>
                        </div>
                    </div>

                    <hr style="margin: 20px 0;">

                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="user-view.php?id=<?php echo $transaction['user_id']; ?>" class="btn btn-block">
                            View User Profile
                        </a>
                        <a href="user-transactions.php?user_id=<?php echo $transaction['user_id']; ?>"
                            class="btn btn-block">
                            View All User Transactions
                        </a>
                    </div>
                </div>

                <div class="card" style="background: #fff3cd; border-left: 4px solid #ffc107;">
                    <h3 style="margin-bottom: 10px; color: #856404;">⚠️ Warning</h3>
                    <p style="color: #856404; font-size: 14px;">
                        Editing a transaction will update the amounts and may affect reconciliation.
                        Make sure to verify all changes before saving.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
    function calculateTRY() {
        const sek = document.getElementById('amount_sek').value;
        const rate = document.getElementById('exchange_rate').value;
        const tryAmount = document.getElementById('amount_try');

        if (sek && rate && !isNaN(sek) && !isNaN(rate)) {
            const result = (parseFloat(sek) * parseFloat(rate)).toFixed(2);
            tryAmount.value = result;
        }
    }
    </script>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>

</html>