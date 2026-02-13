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

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    $query = "SELECT password_hash FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $user['id']);
    $stmt->execute();
    $current_hash = $stmt->fetchColumn();
    
    if(!password_verify($current_password, $current_hash)) {
        $error = 'Current password is incorrect';
    } elseif(strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters';
    } elseif($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } else {
        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $query = "UPDATE users SET password_hash = :hash WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':hash', $new_hash);
        $stmt->bindParam(':id', $user['id']);
        
        if($stmt->execute()) {
            logActivity($user['id'], 'CHANGE_PASSWORD', 'user', $user['id']);
            
            // Send notification email (simulated)
            addNotification($user['id'], 'Password Changed', 
                          'Your password was successfully changed. If you did not make this change, please contact support immediately.', 'warning');
            
            $success = 'Password changed successfully!';
            
            // Clear form
            $_POST = [];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Change Password - Exchange System</title>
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

        <div style="max-width: 500px; margin: 0 auto;">
            <div class="card">
                <div style="text-align: center; margin-bottom: 30px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">🔒</div>
                    <h1>Change Password</h1>
                    <p style="color: var(--gray);">Update your password to keep your account secure</p>
                </div>

                <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" id="current_password" name="current_password" required
                            placeholder="Enter your current password">
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" required
                            placeholder="Minimum 6 characters">
                        <small style="color: var(--gray);">Use at least 6 characters with a mix of letters and
                            numbers</small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                            placeholder="Re-enter your new password">
                    </div>

                    <!-- Password Strength Meter -->
                    <div style="margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span style="color: var(--gray);">Password strength</span>
                            <span id="strengthText" style="font-weight: 600;">Enter password</span>
                        </div>
                        <div style="display: flex; gap: 5px;">
                            <div id="strength1" style="height: 5px; flex: 1; background: #e5e7eb; border-radius: 5px;">
                            </div>
                            <div id="strength2" style="height: 5px; flex: 1; background: #e5e7eb; border-radius: 5px;">
                            </div>
                            <div id="strength3" style="height: 5px; flex: 1; background: #e5e7eb; border-radius: 5px;">
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 16px; margin-top: 30px;">
                        <button type="submit" class="btn btn-primary btn-block">Update Password</button>
                    </div>
                </form>

                <div style="margin-top: 30px; padding: 20px; background: #f8fafc; border-radius: var(--radius-sm);">
                    <h4 style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px; color: var(--gray);">
                        <span>🛡️</span> Password Tips
                    </h4>
                    <ul style="color: var(--gray); font-size: 14px; list-style-position: inside;">
                        <li>Use at least 6 characters</li>
                        <li>Mix uppercase and lowercase letters</li>
                        <li>Include numbers and special characters</li>
                        <li>Don't use common words or personal information</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Password strength checker
    document.getElementById('new_password').addEventListener('input', function() {
        const password = this.value;
        const strength1 = document.getElementById('strength1');
        const strength2 = document.getElementById('strength2');
        const strength3 = document.getElementById('strength3');
        const strengthText = document.getElementById('strengthText');

        let strength = 0;

        if (password.length >= 6) strength++;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/) && password.match(/[^a-zA-Z0-9]/)) strength++;

        // Reset colors
        strength1.style.background = '#e5e7eb';
        strength2.style.background = '#e5e7eb';
        strength3.style.background = '#e5e7eb';

        if (password.length === 0) {
            strengthText.textContent = 'Enter password';
        } else if (strength === 0) {
            strength1.style.background = '#ef4444';
            strengthText.textContent = 'Too weak';
            strengthText.style.color = '#ef4444';
        } else if (strength === 1) {
            strength1.style.background = '#f59e0b';
            strengthText.textContent = 'Fair';
            strengthText.style.color = '#f59e0b';
        } else if (strength === 2) {
            strength1.style.background = '#3b82f6';
            strength2.style.background = '#3b82f6';
            strengthText.textContent = 'Good';
            strengthText.style.color = '#3b82f6';
        } else if (strength === 3) {
            strength1.style.background = '#10b981';
            strength2.style.background = '#10b981';
            strength3.style.background = '#10b981';
            strengthText.textContent = 'Strong';
            strengthText.style.color = '#10b981';
        }
    });
    </script>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/validation.js"></script>
</body>

</html>