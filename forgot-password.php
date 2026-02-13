<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = (new Database())->getConnection();
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = cleanInput($_POST['email']);
    
    $query = "SELECT id, full_name FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $update = "UPDATE users SET reset_token = :token, reset_expires = :expires WHERE id = :id";
        $stmt = $db->prepare($update);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':expires', $expires);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        
        // Send email (simulated)
        $success = "Password reset link has been sent to your email. Please check your inbox.";
        
        // Log activity
        logActivity($user['id'], 'PASSWORD_RESET_REQUEST', 'user', $user['id']);
    } else {
        $error = 'Email address not found in our system.';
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
    <title>Forgot Password - Exchange System</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="bg-gradient">
    <div class="container">
        <div class="login-card">
            <div class="logo-container">
                <div class="logo">🔐</div>
                <h1>Forgot Password?</h1>
                <p>Enter your email to reset your password</p>
            </div>

            <?php if($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="index.php" class="btn btn-primary">Return to Login</a>
            </div>
            <?php else: ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required placeholder="your@email.com">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>

                <div class="form-footer">
                    <a href="index.php">Back to Login</a>
                    <a href="register.php">Create Account</a>
                </div>
            </form>

            <?php endif; ?>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
</body>

</html>