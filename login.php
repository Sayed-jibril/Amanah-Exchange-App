<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: /exchange-system/admin/dashboard.php');
    } else {
        header('Location: /exchange-system/user/dashboard.php');
    }
    exit();
}

$error = '';
$success = isset($_GET['registered']) ? 'Registration successful! Please check your email to verify your account.' : '';
$logged_out = isset($_GET['logged_out']) ? 'You have been successfully logged out.' : '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    $email = cleanInput($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    $query = "SELECT * FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($password, $user['password_hash'])) {
            if ($user['status'] == 'active') {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                // Remember me - set cookie for 30 days
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expires = time() + (30 * 24 * 60 * 60);
                    setcookie('remember_token', $token, $expires, '/');
                    
                    // Store token in database (create remember_tokens table if not exists)
                    try {
                        $db->query("CREATE TABLE IF NOT EXISTS remember_tokens (
                            id INT PRIMARY KEY AUTO_INCREMENT,
                            user_id INT NOT NULL,
                            token VARCHAR(255) NOT NULL,
                            expires DATETIME NOT NULL,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                        )");
                        
                        $expire_date = date('Y-m-d H:i:s', $expires);
                        $insert = "INSERT INTO remember_tokens (user_id, token, expires) VALUES (:user_id, :token, :expires)";
                        $stmt = $db->prepare($insert);
                        $stmt->bindParam(':user_id', $user['id']);
                        $stmt->bindParam(':token', $token);
                        $stmt->bindParam(':expires', $expire_date);
                        $stmt->execute();
                    } catch (PDOException $e) {
                        error_log("Remember token error: " . $e->getMessage());
                    }
                }
                
                // Update last login
                $update = "UPDATE users SET last_login = NOW() WHERE id = :id";
                $stmt2 = $db->prepare($update);
                $stmt2->bindParam(':id', $user['id']);
                $stmt2->execute();
                
                // Log activity
                logActivity($user['id'], 'LOGIN', 'user', $user['id']);
                
                if ($user['role'] == 'admin') {
                    header("Location: /exchange-system/admin/dashboard.php");
                } else {
                    header("Location: /exchange-system/user/dashboard.php");
                }
                exit();
            } else {
                $error = 'Your account is ' . $user['status'] . '. Please contact support.';
            }
        } else {
            $error = 'Invalid email or password';
        }
    } else {
        $error = 'No account found with this email';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Sign In - Exchange System</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
    /* ===== GLOBAL STYLES ===== */
    :root {
        --primary: #2563eb;
        --primary-dark: #1e4bb3;
        --primary-light: #60a5fa;
        --primary-soft: #eff6ff;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --dark: #0f172a;
        --gray-dark: #334155;
        --gray: #64748b;
        --gray-light: #94a3b8;
        --light: #f8fafc;
        --border: #e2e8f0;
        --white: #ffffff;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-md: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        --radius: 24px;
        --radius-md: 16px;
        --radius-sm: 12px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background: linear-gradient(145deg, #f8fafc, #f1f5f9);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        position: relative;
        color: var(--dark);
        line-height: 1.6;
    }

    /* Animated background */
    .bg-animation {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: -1;
        overflow: hidden;
    }

    .bg-circle {
        position: absolute;
        border-radius: 50%;
        background: linear-gradient(145deg, var(--primary-light), var(--primary));
        opacity: 0.03;
        animation: float 20s infinite;
    }

    .circle-1 {
        width: 400px;
        height: 400px;
        top: -100px;
        right: -100px;
        animation-delay: 0s;
    }

    .circle-2 {
        width: 600px;
        height: 600px;
        bottom: -200px;
        left: -200px;
        animation-delay: 5s;
    }

    .circle-3 {
        width: 300px;
        height: 300px;
        bottom: 50%;
        right: 20%;
        animation-delay: 10s;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0) rotate(0deg);
        }

        50% {
            transform: translateY(-30px) rotate(10deg);
        }
    }

    /* ===== LOGIN CONTAINER ===== */
    .login-wrapper {
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        position: relative;
        z-index: 10;
    }

    /* Back to Home Button */
    .back-home {
        position: absolute;
        top: -60px;
        left: 0;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--gray);
        text-decoration: none;
        font-weight: 500;
        font-size: 15px;
        transition: all 0.2s;
        padding: 10px 20px;
        background: var(--white);
        border-radius: 40px;
        box-shadow: var(--shadow-sm);
    }

    .back-home i {
        font-size: 14px;
        transition: transform 0.2s;
    }

    .back-home:hover {
        color: var(--primary);
        transform: translateX(-5px);
        box-shadow: var(--shadow);
    }

    .back-home:hover i {
        transform: translateX(-3px);
    }

    /* ===== LOGIN CARD ===== */
    .login-container {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: var(--white);
        border-radius: 40px;
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        animation: slideUp 0.6s ease-out;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* ===== LEFT PANEL - BRANDING ===== */
    .brand-panel {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        padding: 48px 40px;
        color: white;
        display: flex;
        flex-direction: column;
        position: relative;
        overflow: hidden;
    }

    .brand-panel::before {
        content: '💱';
        position: absolute;
        bottom: -50px;
        right: -50px;
        font-size: 300px;
        opacity: 0.1;
        transform: rotate(15deg);
        pointer-events: none;
    }

    .brand-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 28px;
        font-weight: 800;
        margin-bottom: 40px;
        position: relative;
    }

    .brand-logo span:first-child {
        font-size: 40px;
    }

    .brand-title {
        font-size: 42px;
        font-weight: 800;
        line-height: 1.2;
        margin-bottom: 20px;
        position: relative;
    }

    .brand-highlight {
        background: linear-gradient(145deg, #ffffff, #e0f2fe);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        display: inline-block;
    }

    .brand-description {
        font-size: 18px;
        line-height: 1.6;
        opacity: 0.9;
        margin-bottom: 48px;
        position: relative;
    }

    /* Features List */
    .features-list {
        list-style: none;
        margin-top: auto;
        position: relative;
    }

    .features-list li {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 20px;
        font-size: 16px;
        opacity: 0.9;
    }

    .features-list li i {
        width: 24px;
        font-size: 20px;
        color: rgba(255, 255, 255, 0.9);
    }

    /* Trust Badges */
    .trust-badges {
        display: flex;
        gap: 24px;
        margin-top: 48px;
        padding-top: 32px;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
    }

    .trust-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
    }

    .trust-item i {
        font-size: 16px;
    }

    /* Rate Card */
    .rate-card {
        margin-top: 32px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        padding: 24px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        gap: 20px;
        animation: pulse 3s infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.02);
        }
    }

    .rate-icon {
        width: 56px;
        height: 56px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .rate-info h4 {
        font-size: 14px;
        font-weight: 500;
        opacity: 0.8;
        margin-bottom: 4px;
    }

    .rate-value {
        font-size: 28px;
        font-weight: 800;
        letter-spacing: 1px;
    }

    .rate-currency {
        font-size: 16px;
        font-weight: 500;
        opacity: 0.8;
        margin-left: 4px;
    }

    /* ===== RIGHT PANEL - FORM ===== */
    .form-panel {
        padding: 48px 48px;
        background: var(--white);
        display: flex;
        flex-direction: column;
    }

    .form-header {
        margin-bottom: 32px;
    }

    .form-header h2 {
        font-size: 32px;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 8px;
    }

    .form-header p {
        color: var(--gray);
        font-size: 16px;
    }

    .form-header p a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
        transition: color 0.2s;
    }

    .form-header p a:hover {
        color: var(--primary-dark);
        text-decoration: underline;
    }

    /* Alert Messages */
    .alert {
        padding: 16px 20px;
        border-radius: var(--radius-sm);
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 15px;
        animation: slideIn 0.3s ease;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-10px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    .alert-danger {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fee2e2;
    }

    .alert-success {
        background: #f0fdf4;
        color: #166534;
        border: 1px solid #dcfce7;
    }

    .alert i {
        font-size: 18px;
    }

    /* Form Groups */
    .form-group {
        margin-bottom: 24px;
    }

    .form-label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        font-size: 14px;
        color: var(--dark);
    }

    .input-group {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-icon {
        position: absolute;
        left: 16px;
        color: var(--gray-light);
        font-size: 18px;
        transition: color 0.2s;
    }

    .form-control {
        width: 100%;
        padding: 16px 16px 16px 52px;
        border: 2px solid var(--border);
        border-radius: var(--radius-sm);
        font-size: 16px;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
        background: var(--white);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
    }

    .form-control:focus+.input-icon {
        color: var(--primary);
    }

    .form-control.is-invalid {
        border-color: var(--danger);
        background: #fef2f2;
    }

    /* Password Field */
    .password-toggle {
        position: absolute;
        right: 16px;
        background: none;
        border: none;
        color: var(--gray-light);
        cursor: pointer;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: color 0.2s;
    }

    .password-toggle:hover {
        color: var(--primary);
    }

    /* Form Options */
    .form-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 32px;
    }

    .remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }

    .remember-me input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: var(--primary);
        border-radius: 4px;
    }

    .remember-me span {
        font-size: 15px;
        color: var(--gray);
        font-weight: 500;
    }

    .forgot-link {
        color: var(--primary);
        text-decoration: none;
        font-size: 15px;
        font-weight: 600;
        transition: color 0.2s;
    }

    .forgot-link:hover {
        color: var(--primary-dark);
        text-decoration: underline;
    }

    /* Login Button */
    .btn-login {
        width: 100%;
        padding: 16px 24px;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
        border: none;
        border-radius: var(--radius-sm);
        font-size: 18px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }

    .btn-login::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }

    .btn-login:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.4);
    }

    .btn-login:hover::before {
        width: 300px;
        height: 300px;
    }

    .btn-login i {
        font-size: 18px;
    }

    /* Divider */
    .divider {
        display: flex;
        align-items: center;
        text-align: center;
        color: var(--gray);
        font-size: 14px;
        margin-bottom: 24px;
    }

    .divider::before,
    .divider::after {
        content: '';
        flex: 1;
        border-bottom: 1px solid var(--border);
    }

    .divider span {
        margin: 0 16px;
        font-weight: 500;
    }

    /* Social Login */
    .social-login {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 32px;
    }

    .btn-social {
        padding: 14px;
        border: 2px solid var(--border);
        border-radius: var(--radius-sm);
        background: var(--white);
        color: var(--dark);
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
    }

    .btn-social i {
        font-size: 18px;
    }

    .btn-social:hover {
        border-color: var(--primary);
        background: var(--primary-soft);
        transform: translateY(-2px);
    }

    .btn-google:hover {
        border-color: #ea4335;
        color: #ea4335;
    }

    .btn-facebook:hover {
        border-color: #1877f2;
        color: #1877f2;
    }

    /* Sign Up Link */
    .signup-link {
        text-align: center;
        margin-top: 24px;
        padding-top: 24px;
        border-top: 1px solid var(--border);
    }

    .signup-link p {
        color: var(--gray);
        font-size: 15px;
    }

    .signup-link a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 700;
        margin-left: 6px;
        transition: color 0.2s;
    }

    .signup-link a:hover {
        color: var(--primary-dark);
        text-decoration: underline;
    }

    /* Testimonial */
    .testimonial {
        margin-top: 32px;
        padding: 24px;
        background: #f8fafc;
        border-radius: var(--radius-sm);
        border-left: 4px solid var(--primary);
    }

    .testimonial-text {
        font-style: italic;
        color: var(--gray-dark);
        margin-bottom: 16px;
        line-height: 1.6;
        font-size: 15px;
    }

    .testimonial-author {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .author-avatar {
        width: 40px;
        height: 40px;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 16px;
    }

    .author-info h5 {
        font-weight: 700;
        margin-bottom: 2px;
        color: var(--dark);
    }

    .author-info p {
        font-size: 12px;
        color: var(--gray);
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .brand-title {
            font-size: 36px;
        }

        .rate-value {
            font-size: 24px;
        }
    }

    @media (max-width: 900px) {
        .login-container {
            grid-template-columns: 1fr;
            max-width: 500px;
            margin: 0 auto;
        }

        .brand-panel {
            display: none;
        }

        .form-panel {
            padding: 40px 32px;
        }

        .back-home {
            top: -50px;
            left: 50%;
            transform: translateX(-50%);
            white-space: nowrap;
        }

        .back-home:hover {
            transform: translateX(-50%) translateX(-5px);
        }
    }

    @media (max-width: 640px) {
        body {
            padding: 16px;
            background: var(--white);
        }

        .login-container {
            border-radius: 32px;
            box-shadow: var(--shadow-md);
        }

        .form-panel {
            padding: 32px 24px;
        }

        .form-header h2 {
            font-size: 28px;
        }

        .social-login {
            grid-template-columns: 1fr;
        }

        .trust-badges {
            flex-direction: column;
            gap: 12px;
        }

        .rate-card {
            padding: 20px;
        }

        .rate-icon {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }

        .rate-value {
            font-size: 22px;
        }
    }

    @media (max-width: 480px) {
        .form-panel {
            padding: 28px 20px;
        }

        .form-header h2 {
            font-size: 26px;
        }

        .form-control {
            padding: 14px 14px 14px 48px;
            font-size: 15px;
        }

        .btn-login {
            padding: 14px 20px;
            font-size: 16px;
        }

        .testimonial {
            padding: 20px;
        }
    }

    /* Landscape Mode */
    @media (max-height: 700px) and (orientation: landscape) {
        .brand-panel {
            padding: 24px;
        }

        .brand-logo {
            margin-bottom: 20px;
        }

        .brand-title {
            font-size: 28px;
            margin-bottom: 12px;
        }

        .brand-description {
            margin-bottom: 24px;
        }

        .features-list li {
            margin-bottom: 12px;
        }
    }

    /* Dark Mode Support */
    @media (prefers-color-scheme: dark) {
        body {
            background: linear-gradient(145deg, #0f172a, #1e293b);
        }

        .login-container {
            background: #1e293b;
        }

        .form-panel {
            background: #1e293b;
        }

        .form-header h2 {
            color: #f1f5f9;
        }

        .form-header p {
            color: #94a3b8;
        }

        .form-label {
            color: #e2e8f0;
        }

        .form-control {
            background: #0f172a;
            border-color: #334155;
            color: #f1f5f9;
        }

        .form-control:focus {
            border-color: var(--primary);
        }

        .testimonial {
            background: #0f172a;
        }

        .testimonial-text {
            color: #e2e8f0;
        }

        .divider::before,
        .divider::after {
            border-color: #334155;
        }

        .btn-social {
            background: #0f172a;
            border-color: #334155;
            color: #e2e8f0;
        }

        .back-home {
            background: #1e293b;
            color: #94a3b8;
        }

        .back-home:hover {
            color: var(--primary);
        }
    }

    /* Loading State */
    .btn-login.loading {
        background: var(--gray);
        pointer-events: none;
        opacity: 0.7;
    }

    .btn-login.loading i {
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        from {
            transform: rotate(0deg);
        }

        to {
            transform: rotate(360deg);
        }
    }

    /* PWA Install Banner */
    .install-pwa {
        position: fixed;
        bottom: 20px;
        right: 20px;
        background: var(--dark);
        color: white;
        padding: 12px 24px;
        border-radius: 40px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: var(--shadow-lg);
        cursor: pointer;
        z-index: 1000;
        border: none;
        display: none;
        transition: all 0.3s;
    }

    .install-pwa.show {
        display: flex;
        animation: slideUp 0.3s ease;
    }

    .install-pwa:hover {
        transform: translateY(-2px);
        background: var(--primary);
    }

    .install-pwa i {
        font-size: 20px;
    }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <div class="bg-circle circle-1"></div>
        <div class="bg-circle circle-2"></div>
        <div class="bg-circle circle-3"></div>
    </div>

    <div class="login-wrapper">
        <!-- Back to Home Button -->
        <a href="/exchange-system/" class="back-home">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Home</span>
        </a>

        <!-- Login Container -->
        <div class="login-container">
            <!-- Left Panel - Branding -->
            <div class="brand-panel">
                <div class="brand-logo">
                    <span>💱</span>
                    <span>Exchange</span>
                </div>

                <h1 class="brand-title">
                    Welcome <span class="brand-highlight">Back!</span>
                </h1>

                <p class="brand-description">
                    Access your account to send money from Sweden to Turkey with the best exchange rates.
                </p>

                <ul class="features-list">
                    <li>
                        <i class="fas fa-bolt"></i>
                        <span>Instant transfers</span>
                    </li>
                    <li>
                        <i class="fas fa-shield-alt"></i>
                        <span>Bank-grade security</span>
                    </li>
                    <li>
                        <i class="fas fa-chart-line"></i>
                        <span>Real-time exchange rates</span>
                    </li>
                    <li>
                        <i class="fas fa-headset"></i>
                        <span>24/7 customer support</span>
                    </li>
                </ul>

                <!-- Live Exchange Rate Card -->
                <?php
                $db = (new Database())->getConnection();
                $rate = getCurrentExchangeRate();
                ?>
                <div class="rate-card">
                    <div class="rate-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="rate-info">
                        <h4>Current Exchange Rate</h4>
                        <div>
                            <span class="rate-value">1 SEK = <?php echo number_format($rate, 4); ?></span>
                            <span class="rate-currency">TRY</span>
                        </div>
                    </div>
                </div>

                <div class="trust-badges">
                    <div class="trust-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Licensed</span>
                    </div>
                    <div class="trust-item">
                        <i class="fas fa-lock"></i>
                        <span>Secure</span>
                    </div>
                    <div class="trust-item">
                        <i class="fas fa-clock"></i>
                        <span>24/7</span>
                    </div>
                </div>
            </div>

            <!-- Right Panel - Login Form -->
            <div class="form-panel">
                <div class="form-header">
                    <h2>Sign In</h2>
                    <p>Don't have an account? <a href="/exchange-system/register.php">Create one</a></p>
                </div>

                <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>

                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
                <?php endif; ?>

                <?php if ($logged_out): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $logged_out; ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="" id="loginForm">
                    <!-- Email Field -->
                    <div class="form-group">
                        <label class="form-label" for="email">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" class="form-control" id="email" name="email"
                                placeholder="your@email.com"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="form-group">
                        <label class="form-label" for="password">Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" class="form-control" id="password" name="password"
                                placeholder="Enter your password" required>
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <i class="fas fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Form Options -->
                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember"
                                <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                            <span>Remember me</span>
                        </label>
                        <a href="/exchange-system/forgot-password.php" class="forgot-link">
                            Forgot password?
                        </a>
                    </div>

                    <!-- Login Button -->
                    <button type="submit" class="btn-login" id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                </form>

                <!-- Testimonial -->
                <div class="testimonial">
                    <p class="testimonial-text">
                        "The best exchange rates I've found! Money arrives in Turkey within minutes."
                    </p>
                    <div class="testimonial-author">
                        <div class="author-avatar">AY</div>
                        <div class="author-info">
                            <h5>Ahmet Yılmaz</h5>
                            <p>Customer since 2023</p>
                        </div>
                    </div>
                </div>

                <!-- Sign Up Link (Mobile) -->
                <div class="signup-link mobile-only">
                    <p>New to Exchange System? <a href="/exchange-system/register.php">Sign up now</a></p>
                </div>
            </div>
        </div>
    </div>

    <!-- PWA Install Button -->
    <button id="installPWA" class="install-pwa">
        <i class="fas fa-download"></i>
        <span>Install App</span>
    </button>

    <script>
    // ===== PASSWORD TOGGLE =====
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggleIcon');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }

    // ===== LOADING STATE =====
    document.getElementById('loginForm')?.addEventListener('submit', function(e) {
        const btn = document.getElementById('loginBtn');
        btn.classList.add('loading');
        btn.innerHTML = '<i class="fas fa-spinner"></i> Signing in...';
    });

    // ===== PWA INSTALLATION =====
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        const installBtn = document.getElementById('installPWA');
        if (installBtn) {
            installBtn.classList.add('show');

            installBtn.addEventListener('click', async () => {
                installBtn.classList.remove('show');
                deferredPrompt.prompt();
                const {
                    outcome
                } = await deferredPrompt.userChoice;
                console.log(`User response to the install prompt: ${outcome}`);
                deferredPrompt = null;
            });
        }
    });

    // ===== REMEMBER ME SMOOTH SCROLL =====
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });

    // ===== AUTO-HIDE ALERTS =====
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // ===== EMAIL AUTOCOMPLETE FIX =====
    if (window.location.hash === '#registered') {
        document.getElementById('email')?.focus();
    }

    // ===== RESPONSIVE DETECTION =====
    function updateMobileVisibility() {
        const signupLink = document.querySelector('.signup-link');
        if (window.innerWidth <= 900) {
            signupLink?.classList.add('mobile-only');
        } else {
            signupLink?.classList.remove('mobile-only');
        }
    }

    window.addEventListener('load', updateMobileVisibility);
    window.addEventListener('resize', updateMobileVisibility);
    </script>

    <style>
    /* Mobile only class */
    .mobile-only {
        display: none;
    }

    @media (max-width: 900px) {
        .mobile-only {
            display: block;
        }
    }
    </style>
</body>

</html>