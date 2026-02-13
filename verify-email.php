<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = (new Database())->getConnection();
$message = '';
$error = '';
$token = $_GET['token'] ?? '';

if(empty($token)) {
    header('Location: index.php');
    exit();
}

// Verify token
$query = "SELECT id, email, full_name FROM users WHERE verification_token = :token AND email_verified = FALSE";
$stmt = $db->prepare($query);
$stmt->bindParam(':token', $token);
$stmt->execute();

if($stmt->rowCount() > 0) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Update user
    $update = "UPDATE users SET email_verified = TRUE, verification_token = NULL WHERE id = :id";
    $stmt = $db->prepare($update);
    $stmt->bindParam(':id', $user['id']);
    
    if($stmt->execute()) {
        $message = 'Email verified successfully! Your account is now pending admin approval.';
        logActivity($user['id'], 'EMAIL_VERIFIED', 'user', $user['id']);
        
        // Notify admins
        $admin_query = "SELECT id FROM users WHERE role = 'admin'";
        $admin_stmt = $db->prepare($admin_query);
        $admin_stmt->execute();
        $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach($admins as $admin_id) {
            addNotification($admin_id, 'Email Verified', 
                          "User {$user['full_name']} has verified their email.", 'info');
        }
    } else {
        $error = 'Failed to verify email. Please try again.';
    }
} else {
    $error = 'Invalid or expired verification token.';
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
    <title>Email Verification - Exchange System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="bg-gradient">
    <div class="container">
        <div class="login-card">
            <div class="logo-container">
                <div class="logo">📧</div>
                <h1>Email Verification</h1>
            </div>

            <?php if($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php" class="btn btn-primary">Login</a>
            </div>
            <?php endif; ?>

            <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="register.php" class="btn btn-primary">Register Again</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
</body>

</html>