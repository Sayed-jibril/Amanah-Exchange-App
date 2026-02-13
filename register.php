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

$db = (new Database())->getConnection();
$error = '';
$success = '';
$form_data = $_POST;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate form
    $validation = validateRegistrationForm($_POST);
    
    if ($validation['valid']) {
        $full_name = cleanInput($_POST['full_name']);
        $email = cleanInput($_POST['email']);
        $phone = cleanInput($_POST['phone']);
        $password = $_POST['password'];
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $verification_token = bin2hex(random_bytes(32));
        
        $query = "INSERT INTO users (full_name, email, phone, password_hash, verification_token, status) 
                  VALUES (:name, :email, :phone, :password, :token, 'pending')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':token', $verification_token);
        
        if ($stmt->execute()) {
            $user_id = $db->lastInsertId();
            
            // Send verification email (simulated)
            $success = 'Registration successful! Please check your email to verify your account.';
            
            // Log activity
            logActivity($user_id, 'REGISTER', 'user', $user_id);
            
            // Notify admins
            $admin_query = "SELECT id FROM users WHERE role = 'admin'";
            $admin_stmt = $db->prepare($admin_query);
            $admin_stmt->execute();
            $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($admins as $admin_id) {
                addNotification($admin_id, 'New Registration', 
                              "New user registered: $full_name ($email)", 'info');
            }
            
            // Clear form
            $_POST = [];
            $form_data = [];
        } else {
            $error = 'Registration failed. Please try again.';
        }
    } else {
        $errors = $validation['errors'];
        $error = implode('<br>', $errors['full_name'] ?? $errors['email'] ?? $errors['phone'] ?? $errors['password'] ?? ['Please check your inputs']);
    }
}

$current_rate = getCurrentExchangeRate();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Create Account - Exchange System</title>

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
        --radius: 32px;
        --radius-md: 20px;
        --radius-sm: 14px;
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

    /* Animated Background */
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
        width: 500px;
        height: 500px;
        top: -150px;
        right: -150px;
        animation-delay: 0s;
    }

    .circle-2 {
        width: 700px;
        height: 700px;
        bottom: -250px;
        left: -250px;
        animation-delay: 5s;
    }

    .circle-3 {
        width: 400px;
        height: 400px;
        top: 30%;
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

    /* ===== REGISTER WRAPPER ===== */
    .register-wrapper {
        width: 100%;
        max-width: 1300px;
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
        z-index: 20;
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

    /* ===== REGISTER CARD ===== */
    .register-container {
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        background: var(--white);
        border-radius: var(--radius);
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
        font-size: 350px;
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
        font-size: 42px;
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
        margin-bottom: 40px;
        position: relative;
    }

    /* Benefits Grid */
    .benefits-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 40px;
        position: relative;
    }

    .benefit-item {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 15px;
        opacity: 0.9;
    }

    .benefit-item i {
        width: 24px;
        height: 24px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    /* Stats Counter */
    .stats-container {
        display: flex;
        gap: 30px;
        margin-top: auto;
        padding-top: 30px;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
    }

    .stat-item {
        flex: 1;
    }

    .stat-number {
        font-size: 28px;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .stat-label {
        font-size: 13px;
        opacity: 0.8;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    /* Trust Badges */
    .trust-badges {
        display: flex;
        gap: 20px;
        margin-top: 30px;
    }

    .trust-badge {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        padding: 8px 16px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 30px;
        backdrop-filter: blur(10px);
    }

    .trust-badge i {
        color: var(--success);
    }

    /* ===== RIGHT PANEL - FORM ===== */
    .form-panel {
        padding: 48px 40px;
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
        margin-bottom: 20px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 20px;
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

    /* Password Strength Meter */
    .password-strength {
        margin-top: 12px;
        padding: 16px;
        background: #f8fafc;
        border-radius: var(--radius-sm);
        border: 1px solid var(--border);
    }

    .strength-meter {
        display: flex;
        gap: 6px;
        margin-bottom: 12px;
    }

    .strength-bar {
        height: 8px;
        flex: 1;
        background: #e2e8f0;
        border-radius: 4px;
        transition: all 0.3s;
    }

    .strength-bar.active:nth-child(1) {
        background: #ef4444;
    }

    .strength-bar.active:nth-child(2) {
        background: #f59e0b;
    }

    .strength-bar.active:nth-child(3) {
        background: #3b82f6;
    }

    .strength-bar.active:nth-child(4) {
        background: #10b981;
    }

    .strength-text {
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 12px;
        display: block;
    }

    .strength-requirements {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .strength-requirements li {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: var(--gray);
    }

    .strength-requirements li i {
        width: 16px;
        font-size: 14px;
    }

    .requirement-met {
        color: var(--success);
    }

    .requirement-met i {
        color: var(--success);
    }

    /* Terms Checkbox */
    .terms-checkbox {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 24px 0;
        padding: 16px;
        background: #f8fafc;
        border-radius: var(--radius-sm);
        cursor: pointer;
        transition: all 0.2s;
    }

    .terms-checkbox:hover {
        background: #f1f5f9;
    }

    .terms-checkbox input[type="checkbox"] {
        width: 20px;
        height: 20px;
        cursor: pointer;
        accent-color: var(--primary);
    }

    .terms-checkbox label {
        font-size: 14px;
        color: var(--gray-dark);
        cursor: pointer;
        margin-bottom: 0;
        font-weight: 500;
    }

    .terms-checkbox a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
    }

    .terms-checkbox a:hover {
        text-decoration: underline;
    }

    /* Register Button */
    .btn-register {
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

    .btn-register::before {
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

    .btn-register:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.4);
    }

    .btn-register:hover::before {
        width: 300px;
        height: 300px;
    }

    .btn-register i {
        font-size: 18px;
    }

    .btn-register:disabled {
        opacity: 0.7;
        cursor: not-allowed;
        transform: none;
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

    /* Social Registration */
    .social-register {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin-bottom: 24px;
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

    /* Login Link */
    .login-link {
        text-align: center;
        margin-top: 24px;
        padding-top: 24px;
        border-top: 1px solid var(--border);
    }

    .login-link p {
        color: var(--gray);
        font-size: 15px;
    }

    .login-link a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 700;
        margin-left: 6px;
        transition: color 0.2s;
    }

    .login-link a:hover {
        color: var(--primary-dark);
        text-decoration: underline;
    }

    /* Feature Highlights */
    .feature-highlights {
        margin-top: 32px;
        padding: 24px;
        background: linear-gradient(145deg, #f8fafc, #f1f5f9);
        border-radius: var(--radius-sm);
        border-left: 4px solid var(--primary);
    }

    .feature-highlights h4 {
        font-size: 16px;
        font-weight: 700;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--dark);
    }

    .feature-highlights ul {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .feature-highlights li {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: var(--gray-dark);
    }

    .feature-highlights li i {
        color: var(--success);
        font-size: 14px;
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1024px) {
        .brand-title {
            font-size: 36px;
        }

        .benefits-grid {
            grid-template-columns: 1fr;
        }

        .stats-container {
            flex-direction: column;
            gap: 16px;
        }
    }

    @media (max-width: 900px) {
        .register-container {
            grid-template-columns: 1fr;
            max-width: 550px;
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

        .register-container {
            border-radius: 24px;
            box-shadow: var(--shadow-md);
        }

        .form-panel {
            padding: 32px 24px;
        }

        .form-header h2 {
            font-size: 28px;
        }

        .form-row {
            grid-template-columns: 1fr;
            gap: 0;
        }

        .social-register {
            grid-template-columns: 1fr;
        }

        .strength-requirements {
            grid-template-columns: 1fr;
        }

        .feature-highlights ul {
            grid-template-columns: 1fr;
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

        .btn-register {
            padding: 14px 20px;
            font-size: 16px;
        }

        .terms-checkbox {
            padding: 14px;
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
            margin-bottom: 20px;
        }

        .benefits-grid {
            margin-bottom: 20px;
        }
    }

    /* Dark Mode Support */
    @media (prefers-color-scheme: dark) {
        body {
            background: linear-gradient(145deg, #0f172a, #1e293b);
        }

        .register-container {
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

        .password-strength {
            background: #0f172a;
            border-color: #334155;
        }

        .strength-requirements li {
            color: #94a3b8;
        }

        .terms-checkbox {
            background: #ffffff;
        }

        .terms-checkbox label {
            color: #e2e8f0;
        }

        .feature-highlights {
            background: #0f172a;
        }

        .feature-highlights h4 {
            color: #f1f5f9;
        }

        .feature-highlights li {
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
    .btn-register.loading {
        background: var(--gray);
        pointer-events: none;
        opacity: 0.7;
    }

    .btn-register.loading i {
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

    /* Success Animation */
    .success-checkmark {
        width: 80px;
        height: 80px;
        margin: 0 auto 24px;
        position: relative;
    }

    .success-checkmark .check-icon {
        width: 80px;
        height: 80px;
        position: relative;
        border-radius: 50%;
        box-sizing: content-box;
        border: 4px solid var(--success);
    }

    .success-checkmark .check-icon::before {
        top: 50%;
        left: 50%;
        height: 40px;
        width: 20px;
        border-right: 4px solid var(--success);
        border-bottom: 4px solid var(--success);
        transform: translate(-50%, -50%) rotate(45deg) scale(1);
        content: '';
        position: absolute;
        animation: checkmark 0.3s ease;
    }

    @keyframes checkmark {
        0% {
            height: 0;
            width: 0;
            opacity: 0;
        }

        100% {
            height: 40px;
            width: 20px;
            opacity: 1;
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

    <div class="register-wrapper">
        <!-- Back to Home Button -->
        <a href="/exchange-system/" class="back-home">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Home</span>
        </a>

        <!-- Register Container -->
        <div class="register-container">
            <!-- Left Panel - Branding -->
            <div class="brand-panel">
                <div class="brand-logo">
                    <span>💱</span>
                    <span>Exchange</span>
                </div>

                <h1 class="brand-title">
                    Start Your <span class="brand-highlight">Journey</span>
                </h1>

                <p class="brand-description">
                    Join thousands of satisfied customers who save money on international transfers.
                </p>

                <div class="benefits-grid">
                    <div class="benefit-item">
                        <i class="fas fa-bolt"></i>
                        <span>Instant transfers</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-shield-alt"></i>
                        <span>Bank-grade security</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-chart-line"></i>
                        <span>Best exchange rates</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-headset"></i>
                        <span>24/7 support</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-mobile-alt"></i>
                        <span>Mobile app</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-gem"></i>
                        <span>No hidden fees</span>
                    </div>
                </div>

                <div class="stats-container">
                    <div class="stat-item">
                        <div class="stat-number">50K+</div>
                        <div class="stat-label">Happy Customers</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">₺100M+</div>
                        <div class="stat-label">Transferred</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">4.9</div>
                        <div class="stat-label">Trustpilot</div>
                    </div>
                </div>

                <div class="trust-badges">
                    <div class="trust-badge">
                        <i class="fas fa-check-circle"></i>
                        <span>Licensed</span>
                    </div>
                    <div class="trust-badge">
                        <i class="fas fa-lock"></i>
                        <span>Secure</span>
                    </div>
                    <div class="trust-badge">
                        <i class="fas fa-clock"></i>
                        <span>Fast</span>
                    </div>
                </div>
            </div>

            <!-- Right Panel - Registration Form -->
            <div class="form-panel">
                <div class="form-header">
                    <h2>Create Account</h2>
                    <p>Already have an account? <a href="/exchange-system/login.php">Sign in</a></p>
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
                <div style="text-align: center; margin-top: 20px;">
                    <div class="success-checkmark">
                        <div class="check-icon"></div>
                    </div>
                    <h3 style="margin-bottom: 16px; color: var(--success);">Registration Successful!</h3>
                    <p style="color: var(--gray); margin-bottom: 24px;">
                        We've sent a verification link to your email.<br>
                        Please check your inbox and verify your account.
                    </p>
                    <a href="/exchange-system/login.php" class="btn-register"
                        style="width: auto; padding: 14px 32px; display: inline-flex;">
                        <i class="fas fa-sign-in-alt"></i>
                        Proceed to Login
                    </a>
                </div>
                <?php else: ?>

                <form method="POST" action="" id="registerForm" novalidate>
                    <!-- Full Name & Email Row -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="full_name">
                                <i class="fas fa-user" style="margin-right: 8px; color: var(--primary);"></i>
                                Full Name
                            </label>
                            <div class="input-group">
                                <i class="fas fa-user-circle input-icon"></i>
                                <input type="text"
                                    class="form-control <?php echo isset($errors['full_name']) ? 'is-invalid' : ''; ?>"
                                    id="full_name" name="full_name" placeholder="John Doe"
                                    value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">
                                <i class="fas fa-envelope" style="margin-right: 8px; color: var(--primary);"></i>
                                Email Address
                            </label>
                            <div class="input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email"
                                    class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                                    id="email" name="email" placeholder="your@email.com"
                                    value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Phone Number -->
                    <div class="form-group">
                        <label class="form-label" for="phone">
                            <i class="fas fa-phone" style="margin-right: 8px; color: var(--primary);"></i>
                            Phone Number
                        </label>
                        <div class="input-group">
                            <i class="fas fa-phone-alt input-icon"></i>
                            <input type="tel"
                                class="form-control <?php echo isset($errors['phone']) ? 'is-invalid' : ''; ?>"
                                id="phone" name="phone" placeholder="+90 555 123 4567"
                                value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <!-- Password & Confirm Password Row -->
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">
                                <i class="fas fa-lock" style="margin-right: 8px; color: var(--primary);"></i>
                                Password
                            </label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-control" id="password" name="password"
                                    placeholder="Create a password" required>
                                <button type="button" class="password-toggle"
                                    onclick="togglePassword('password', 'toggleIcon1')">
                                    <i class="fas fa-eye" id="toggleIcon1"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="confirm_password">
                                <i class="fas fa-check-circle" style="margin-right: 8px; color: var(--primary);"></i>
                                Confirm Password
                            </label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" class="form-control" id="confirm_password"
                                    name="confirm_password" placeholder="Re-enter password" required>
                                <button type="button" class="password-toggle"
                                    onclick="togglePassword('confirm_password', 'toggleIcon2')">
                                    <i class="fas fa-eye" id="toggleIcon2"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Password Strength Meter -->
                    <div class="password-strength" id="passwordStrength" style="display: none;">
                        <div class="strength-meter">
                            <div class="strength-bar" id="strength1"></div>
                            <div class="strength-bar" id="strength2"></div>
                            <div class="strength-bar" id="strength3"></div>
                            <div class="strength-bar" id="strength4"></div>
                        </div>
                        <span class="strength-text" id="strengthText"></span>

                        <ul class="strength-requirements">
                            <li id="lengthCheck">
                                <i class="fas fa-times-circle"></i> 8+ characters
                            </li>
                            <li id="uppercaseCheck">
                                <i class="fas fa-times-circle"></i> Uppercase letter
                            </li>
                            <li id="lowercaseCheck">
                                <i class="fas fa-times-circle"></i> Lowercase letter
                            </li>
                            <li id="numberCheck">
                                <i class="fas fa-times-circle"></i> Number
                            </li>
                            <li id="specialCheck">
                                <i class="fas fa-times-circle"></i> Special character
                            </li>
                            <li id="matchCheck">
                                <i class="fas fa-times-circle"></i> Passwords match
                            </li>
                        </ul>
                    </div>

                    <!-- Terms and Conditions -->
                    <label class="terms-checkbox">
                        <input type="checkbox" name="terms" required>
                        <span>
                            I agree to the <a href="#">Terms of Service</a> and
                            <a href="#">Privacy Policy</a>
                        </span>
                    </label>

                    <!-- Register Button -->
                    <button type="submit" class="btn-register" id="registerBtn">
                        <i class="fas fa-user-plus"></i>
                        Create Free Account
                    </button>
                </form>


                <!-- Login Link (Mobile) -->
                <div class="login-link mobile-only">
                    <p>Already have an account? <a href="/exchange-system/login.php">Sign in</a></p>
                </div>

                <?php endif; ?>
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
    function togglePassword(inputId, iconId) {
        const passwordInput = document.getElementById(inputId);
        const toggleIcon = document.getElementById(iconId);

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

    // ===== PASSWORD STRENGTH CHECKER =====
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');
    const strengthDiv = document.getElementById('passwordStrength');
    const strengthBars = [strength1, strength2, strength3, strength4];
    const strengthText = document.getElementById('strengthText');

    // Requirement elements
    const lengthCheck = document.getElementById('lengthCheck');
    const uppercaseCheck = document.getElementById('uppercaseCheck');
    const lowercaseCheck = document.getElementById('lowercaseCheck');
    const numberCheck = document.getElementById('numberCheck');
    const specialCheck = document.getElementById('specialCheck');
    const matchCheck = document.getElementById('matchCheck');

    function checkPasswordStrength() {
        const password = passwordInput.value;
        const confirm = confirmInput.value;

        if (password.length > 0) {
            strengthDiv.style.display = 'block';

            // Calculate strength score
            let score = 0;

            // Length check
            if (password.length >= 8) {
                score++;
                updateRequirement(lengthCheck, true);
            } else {
                updateRequirement(lengthCheck, false);
            }

            // Uppercase check
            if (/[A-Z]/.test(password)) {
                score++;
                updateRequirement(uppercaseCheck, true);
            } else {
                updateRequirement(uppercaseCheck, false);
            }

            // Lowercase check
            if (/[a-z]/.test(password)) {
                score++;
                updateRequirement(lowercaseCheck, true);
            } else {
                updateRequirement(lowercaseCheck, false);
            }

            // Number check
            if (/[0-9]/.test(password)) {
                score++;
                updateRequirement(numberCheck, true);
            } else {
                updateRequirement(numberCheck, false);
            }

            // Special character check
            if (/[^a-zA-Z0-9]/.test(password)) {
                score++;
                updateRequirement(specialCheck, true);
            } else {
                updateRequirement(specialCheck, false);
            }

            // Password match check
            if (confirm.length > 0 && password === confirm) {
                updateRequirement(matchCheck, true);
            } else {
                updateRequirement(matchCheck, false);
            }

            // Update strength bars
            strengthBars.forEach((bar, index) => {
                if (index < score) {
                    bar.classList.add('active');
                } else {
                    bar.classList.remove('active');
                }
            });

            // Update strength text
            const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            const colors = ['#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#10b981'];
            strengthText.textContent = strengthLevels[score];
            strengthText.style.color = colors[score];

        } else {
            strengthDiv.style.display = 'none';
        }
    }

    function updateRequirement(element, isMet) {
        const icon = element.querySelector('i');
        if (isMet) {
            icon.className = 'fas fa-check-circle';
            icon.style.color = '#10b981';
            element.style.color = '#10b981';
        } else {
            icon.className = 'fas fa-times-circle';
            icon.style.color = '#ef4444';
            element.style.color = '#64748b';
        }
    }

    // Event listeners
    passwordInput.addEventListener('input', checkPasswordStrength);
    confirmInput.addEventListener('input', checkPasswordStrength);

    // ===== FORM VALIDATION =====
    document.getElementById('registerForm')?.addEventListener('submit', function(e) {
        const password = passwordInput.value;
        const confirm = confirmInput.value;
        const terms = document.querySelector('input[name="terms"]').checked;

        if (password !== confirm) {
            e.preventDefault();
            alert('Passwords do not match!');
            return;
        }

        if (!terms) {
            e.preventDefault();
            alert('You must agree to the Terms of Service');
            return;
        }

        // Loading state
        const btn = document.getElementById('registerBtn');
        btn.classList.add('loading');
        btn.innerHTML = '<i class="fas fa-spinner"></i> Creating Account...';
    });

    // ===== PHONE FORMATTING =====
    document.getElementById('phone')?.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 0) {
            if (value.startsWith('90')) {
                value = '+' + value;
            }
            if (value.length <= 3) {
                value = value;
            } else if (value.length <= 6) {
                value = value.slice(0, 3) + ' ' + value.slice(3);
            } else if (value.length <= 10) {
                value = value.slice(0, 3) + ' ' + value.slice(3, 6) + ' ' + value.slice(6);
            } else {
                value = value.slice(0, 3) + ' ' + value.slice(3, 6) + ' ' + value.slice(6, 10) + ' ' + value
                    .slice(10, 13);
            }
            e.target.value = value;
        }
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

    // ===== AUTO-HIDE ALERTS =====
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // ===== RESPONSIVE DETECTION =====
    function updateMobileVisibility() {
        const loginLink = document.querySelector('.login-link');
        if (window.innerWidth <= 900) {
            loginLink?.classList.add('mobile-only');
        } else {
            loginLink?.classList.remove('mobile-only');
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