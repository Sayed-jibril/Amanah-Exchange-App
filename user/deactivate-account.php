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

// Check if user has pending transactions
$query = "SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$pending_count = $stmt->fetchColumn();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    $password = $_POST['password'] ?? '';
    $reason = cleanInput($_POST['reason'] ?? '');
    
    if($confirm != 'DEACTIVATE') {
        $error = 'Please type DEACTIVATE to confirm';
    } elseif($pending_count > 0) {
        $error = "You have $pending_count pending transaction(s). Please cancel them before deactivating.";
    } else {
        // Verify password
        $query = "SELECT password_hash FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        $current_hash = $stmt->fetchColumn();
        
        if(password_verify($password, $current_hash)) {
            // Deactivate account
            $update = "UPDATE users SET status = 'suspended' WHERE id = :id";
            $stmt = $db->prepare($update);
            $stmt->bindParam(':id', $user['id']);
            
            if($stmt->execute()) {
                // Log activity
                logActivity($user['id'], 'DEACTIVATE_ACCOUNT', 'user', $user['id'], 
                           json_encode(['status' => 'active']), 
                           json_encode(['status' => 'suspended', 'reason' => $reason]));
                
                // Notify admins
                $admin_query = "SELECT id FROM users WHERE role = 'admin'";
                $admin_stmt = $db->prepare($admin_query);
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
                
                foreach($admins as $admin_id) {
                    addNotification($admin_id, 'Account Deactivated', 
                                  "User {$user['full_name']} has deactivated their account. Reason: $reason", 'warning');
                }
                
                // Logout
                session_destroy();
                $success = 'Your account has been deactivated successfully.';
            }
        } else {
            $error = 'Incorrect password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Deactivate Account - Exchange System</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <!-- Mobile Navigation -->
    <div class="mobile-nav">
        <ul>
            <li><a href="dashboard.php"><span class="icon">🏠</span><span>Home</span></a></li>
            <li><a href="new-transaction.php"><span class="icon">💰</span><span>Send</span></a></li>
            <li><a href="history.php"><span class="icon">📋</span><span>History</span></a></li>
            <li><a href="profile.php" class="active"><span class="icon">👤</span><span>Profile</span></a></li>
        </ul>
    </div>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="profile.php" style="color: var(--gray); text-decoration: none;">← Back to Profile</a>
        </div>

        <div style="max-width: 600px; margin: 0 auto;">
            <div class="card" style="border: 2px solid var(--danger);">
                <div style="text-align: center; margin-bottom: 30px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">⚠️</div>
                    <h1 style="color: var(--danger);">Deactivate Account</h1>
                    <p style="color: var(--gray);">This action cannot be undone</p>
                </div>

                <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="/index.php" class="btn btn-primary">Return to Login</a>
                </div>
                <?php else: ?>

                <?php if($pending_count > 0): ?>
                <div class="alert alert-warning">
                    <strong>⚠️ You have <?php echo $pending_count; ?> pending transaction(s)</strong>
                    <p style="margin-top: 10px;">Please wait for these transactions to be processed or contact support
                        before deactivating your account.</p>
                </div>
                <?php endif; ?>

                <div style="background: #fee2e2; padding: 20px; border-radius: var(--radius-sm); margin-bottom: 30px;">
                    <h3 style="color: var(--danger); margin-bottom: 10px;">Before you deactivate:</h3>
                    <ul style="color: var(--danger); list-style-position: inside;">
                        <li style="margin-bottom: 8px;">You will not be able to create new transactions</li>
                        <li style="margin-bottom: 8px;">Your pending transactions will be cancelled</li>
                        <li style="margin-bottom: 8px;">You will lose access to your account</li>
                        <li>You can reactivate your account by contacting support</li>
                    </ul>
                </div>

                <form method="POST">
                    <div class="form-group">
                        <label for="reason">Reason for deactivation (optional)</label>
                        <textarea id="reason" name="reason" class="form-control" rows="3"
                            placeholder="Please let us know why you're leaving..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="confirm">Type <strong style="color: var(--danger);">DEACTIVATE</strong> to
                            confirm</label>
                        <input type="text" id="confirm" name="confirm" class="form-control" required
                            placeholder="DEACTIVATE" style="text-transform: uppercase;">
                    </div>

                    <div class="form-group">
                        <label for="password">Enter your password</label>
                        <input type="password" id="password" name="password" class="form-control" required
                            placeholder="Current password">
                    </div>

                    <div style="display: flex; gap: 16px; margin-top: 30px;">
                        <button type="submit" class="btn btn-danger btn-block"
                            onclick="return confirm('Are you absolutely sure you want to deactivate your account? This action cannot be undone.')">
                            Permanently Deactivate Account
                        </button>
                        <a href="profile.php" class="btn btn-block">Cancel</a>
                    </div>
                </form>

                <div
                    style="margin-top: 30px; padding: 20px; background: #f8fafc; border-radius: var(--radius-sm); text-align: center;">
                    <p style="color: var(--gray);">Changed your mind? <a href="profile.php"
                            style="color: var(--primary);">Go back to profile</a></p>
                </div>

                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
</body>

</html>