<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = (new Database())->getConnection();
$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Verify token
if(empty($token)) {
    header('Location: forgot-password.php');
    exit();
}

$query = "SELECT id, email FROM users WHERE reset_token = :token AND reset_expires > NOW()";
$stmt = $db->prepare($query);
$stmt->bindParam(':token', $token);
$stmt->execute();

if($stmt->rowCount() == 0) {
    $error = 'Invalid or expired reset token. Please request a new password reset.';
} else {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if(strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        
        $update = "UPDATE users SET password_hash = :password, reset_token = NULL, reset_expires = NULL WHERE id = :id";
        $stmt = $db->prepare($update);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':id', $user['id']);
        
        if($stmt->execute()) {
            $success = 'Your password has been reset successfully. You can now login with your new password.';
            logActivity($user['id'], 'PASSWORD_RESET_COMPLETE', 'user', $user['id']);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Exchange System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="bg-gradient">
    <div class="container">
        <div class="login-card">
            <div class="logo-container">
                <div class="logo">🔑</div>
                <h1>Reset Password</h1>
                <p>Enter your new password</p>
            </div>

            <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php" class="btn btn-primary">Login Now</a>
            </div>
            <?php else: ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="password">New Password</label>
                    <input type="password" id="password" name="password" required placeholder="Minimum 6 characters">
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required
                        placeholder="Re-enter new password">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
            </form>

            <?php endif; ?>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
</body>

</html>