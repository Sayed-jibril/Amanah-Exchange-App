<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();
$reference = $_GET['ref'] ?? '';
$error = '';
$success_alert = false;
$alert_data = [];

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $subject = cleanInput($_POST['subject']);
    $message = cleanInput($_POST['message']);
    $transaction_ref = cleanInput($_POST['transaction_ref'] ?? '');
    $priority = cleanInput($_POST['priority'] ?? 'normal');
    
    // Validate
    if(empty($subject) || empty($message)) {
        $error = 'Please fill in all required fields';
    } else {
        // Generate ticket number
        $ticket_number = 'SUP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        
        // Notify admins
        $admin_query = "SELECT id FROM users WHERE role = 'admin'";
        $admin_stmt = $db->prepare($admin_query);
        $admin_stmt->execute();
        $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach($admins as $admin_id) {
            $notify_msg = "Support request from {$user['full_name']}\n";
            $notify_msg .= "Ticket: $ticket_number\n";
            $notify_msg .= "Priority: " . strtoupper($priority) . "\n";
            $notify_msg .= "Subject: $subject\n\n";
            $notify_msg .= "Message: $message\n";
            
            if($transaction_ref) {
                $notify_msg .= "\nTransaction: $transaction_ref";
            }
            
            addNotification($admin_id, 'Support Request', $notify_msg, 'info');
        }
        
        // Log activity
        logActivity($user['id'], 'SUPPORT_REQUEST', 'support', 0, $ticket_number);
        
        // Set success alert data
        $success_alert = true;
        $alert_data = [
            'ticket' => $ticket_number,
            'subject' => $subject,
            'priority' => $priority,
            'transaction_ref' => $transaction_ref
        ];
        
        // Clear POST data
        $_POST = [];
    }
}

// Get recent transactions for quick reference
$query = "SELECT reference_code, created_at, amount_sek, amount_try, status 
          FROM transactions 
          WHERE user_id = :user_id 
          ORDER BY created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get support response time
$avg_response_time = getSetting('avg_response_time', '2 hours');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Support Center - Exchange System</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">

    <!-- Professional Icon Libraries -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.1.0/fonts/remixicon.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Canvas Confetti -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>

    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --primary: #2563eb;
        --primary-dark: #1d4ed8;
        --primary-light: #60a5fa;
        --primary-soft: #eff6ff;
        --success: #10b981;
        --success-light: #d1fae5;
        --warning: #f59e0b;
        --warning-light: #ffedd5;
        --danger: #ef4444;
        --danger-light: #fee2e2;
        --info: #3b82f6;
        --info-light: #dbeafe;
        --gray-50: #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-300: #d1d5db;
        --gray-400: #9ca3af;
        --gray-500: #6b7280;
        --gray-600: #4b5563;
        --gray-700: #374151;
        --gray-800: #1f2937;
        --gray-900: #111827;
        --radius-lg: 24px;
        --radius-md: 16px;
        --radius-sm: 12px;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
    }

    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, var(--gray-50) 0%, #ffffff 100%);
        color: var(--gray-800);
        line-height: 1.6;
        margin: 0;
        padding: 0;
        min-height: 100vh;
    }

    .container {
        max-width: 1440px;
        margin: 0 auto;
        padding: 24px 32px;
    }

    /* Mobile Navigation */
    .mobile-bottom-nav {
        display: none;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: white;
        padding: 12px 16px;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.05);
        border-top: 1px solid var(--gray-200);
        z-index: 1000;
    }

    .mobile-nav-items {
        display: flex;
        justify-content: space-around;
        align-items: center;
    }

    .mobile-nav-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-decoration: none;
        color: var(--gray-500);
        transition: all 0.3s ease;
        gap: 6px;
    }

    .mobile-nav-item.active {
        color: var(--primary);
    }

    .mobile-nav-item i {
        font-size: 22px;
    }

    .mobile-nav-item span {
        font-size: 12px;
        font-weight: 500;
    }

    /* Page Header */
    .page-header {
        margin-bottom: 32px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .header-content {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .header-icon {
        width: 60px;
        height: 60px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 28px;
    }

    .header-text h1 {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: -0.02em;
        margin-bottom: 6px;
    }

    .header-text p {
        color: var(--gray-500);
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .availability-badge {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        background: white;
        border-radius: 40px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--gray-200);
    }

    .status-dot {
        width: 10px;
        height: 10px;
        background: var(--success);
        border-radius: 50%;
        position: relative;
    }

    .status-dot::after {
        content: '';
        position: absolute;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: rgba(16, 185, 129, 0.2);
        top: -2px;
        left: -2px;
        animation: pulse 2s infinite;
    }

    /* Alert Messages - only for errors now */
    .alert {
        padding: 20px 24px;
        border-radius: var(--radius-md);
        margin-bottom: 32px;
        display: flex;
        align-items: center;
        gap: 16px;
        border-left: 6px solid;
        animation: slideIn 0.3s ease-out;
    }

    .alert-success {
        background: linear-gradient(145deg, var(--success-light), #ffffff);
        border-left-color: var(--success);
        color: var(--success);
    }

    .alert-danger {
        background: linear-gradient(145deg, var(--danger-light), #ffffff);
        border-left-color: var(--danger);
        color: var(--danger);
    }

    .alert-icon {
        width: 40px;
        height: 40px;
        background: white;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .alert-content {
        flex: 1;
        color: var(--gray-700);
    }

    .alert-content strong {
        color: var(--gray-900);
    }

    /* Main Layout */
    .support-layout {
        display: grid;
        grid-template-columns: 1fr 360px;
        gap: 32px;
        align-items: start;
    }

    /* Form Card */
    .form-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .card-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .card-header i {
        font-size: 24px;
        color: var(--primary);
    }

    .card-header h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .card-body {
        padding: 28px;
    }

    .form-group {
        margin-bottom: 24px;
    }

    .form-group label {
        display: block;
        font-size: 14px;
        font-weight: 600;
        color: var(--gray-700);
        margin-bottom: 8px;
    }

    /* FIXED: Icon and text on same line - EXACTLY like profile page */
    .input-wrapper {
        display: flex;
        align-items: center;
        height: 52px;
        /* fixed professional height */
        border: 1px solid var(--gray-300);
        border-radius: var(--radius-sm);
        background: white;
        transition: all 0.3s ease;
    }


    .input-wrapper:focus-within {
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .input-icon {
        width: 52px;
        /* same as height */
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--gray-400);
        font-size: 18px;
        border-right: 1px solid var(--gray-200);
        /* optional premium look */
    }

    .form-control {
        flex: 1;
        height: 100%;
        border: none;
        padding: 0 16px;
        font-size: 15px;
        background: transparent;
    }


    .form-control:focus {
        outline: none;
    }

    select.form-control {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236b7280'%3E%3Cpath d='M12 15.5L6 9.5L7.5 8L12 12.5L16.5 8L18 9.5L12 15.5Z'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 16px center;
        background-size: 20px;
        padding-right: 48px;
    }

    textarea.form-control {
        padding: 16px;
        min-height: 140px;
        resize: vertical;
    }

    .priority-group {
        display: flex;
        gap: 16px;
    }

    .priority-option {
        flex: 1;
        position: relative;
    }

    .priority-input {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .priority-label {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: var(--gray-50);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-sm);
        cursor: pointer;
        transition: all 0.3s ease;
        gap: 8px;
    }

    .priority-label i {
        font-size: 24px;
        color: var(--gray-500);
    }

    .priority-label span {
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-600);
    }

    .priority-input:checked+.priority-label {
        background: var(--primary-soft);
        border-color: var(--primary);
    }

    .priority-input:checked+.priority-label i {
        color: var(--primary);
    }

    .priority-input:checked+.priority-label span {
        color: var(--primary);
    }

    /* Datalist styling */
    datalist {
        display: none;
    }

    /* Checkbox - EXACTLY like profile page */
    .checkbox-wrapper {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px;
        background: var(--gray-50);
        border-radius: var(--radius-sm);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .checkbox-wrapper:hover {
        background: var(--primary-soft);
    }

    .checkbox-custom {
        width: 22px;
        height: 22px;
        border: 2px solid var(--gray-300);
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: white;
        flex-shrink: 0;
    }

    .checkbox-custom.checked {
        background: var(--primary);
        border-color: var(--primary);
        color: white;
    }

    .checkbox-custom i {
        font-size: 14px;
        display: none;
    }

    .checkbox-custom.checked i {
        display: block;
    }

    .checkbox-label {
        flex: 1;
        font-size: 14px;
        color: var(--gray-600);
    }

    .btn {
        padding: 14px 28px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 15px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-family: 'Inter', sans-serif;
    }

    .btn-primary {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
        box-shadow: 0 8px 16px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(37, 99, 235, 0.3);
    }

    .btn-block {
        width: 100%;
        padding: 16px;
        font-size: 16px;
    }

    /* Sidebar Cards */
    .sidebar {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    .sidebar-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .live-chat-card {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
    }

    .live-chat-content {
        padding: 28px;
        text-align: center;
    }

    .chat-icon {
        width: 80px;
        height: 80px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 36px;
        backdrop-filter: blur(10px);
    }

    .chat-title {
        font-size: 22px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .chat-text {
        font-size: 14px;
        opacity: 0.9;
        margin-bottom: 24px;
    }

    .btn-chat {
        background: white;
        color: var(--primary);
        border: none;
        width: 100%;
        padding: 14px;
        font-weight: 600;
    }

    .btn-chat:hover {
        background: rgba(255, 255, 255, 0.9);
        transform: translateY(-2px);
    }

    .info-card {
        padding: 24px;
    }

    .info-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 20px;
    }

    .info-title i {
        color: var(--primary);
        font-size: 20px;
    }

    .contact-list {
        list-style: none;
    }

    .contact-item {
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 14px 0;
        border-bottom: 1px solid var(--gray-100);
    }

    .contact-item:last-child {
        border-bottom: none;
    }

    .contact-icon {
        width: 44px;
        height: 44px;
        background: var(--primary-soft);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 20px;
    }

    .contact-detail {
        flex: 1;
    }

    .contact-detail h4 {
        font-size: 14px;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 4px;
    }

    .contact-detail p {
        color: var(--gray-500);
        font-size: 13px;
    }

    .faq-item {
        padding: 16px;
        border-bottom: 1px solid var(--gray-100);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .faq-item:hover {
        background: var(--gray-50);
    }

    .faq-question {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 8px;
    }

    .faq-answer {
        color: var(--gray-500);
        font-size: 13px;
        line-height: 1.6;
        display: none;
    }

    .faq-item.active .faq-answer {
        display: block;
    }

    .faq-item.active .faq-question i {
        transform: rotate(180deg);
    }

    .faq-link {
        display: block;
        text-align: center;
        margin-top: 16px;
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
        font-size: 14px;
    }

    .faq-link i {
        transition: transform 0.3s ease;
    }

    .faq-link:hover i {
        transform: translateX(4px);
    }

    /* SweetAlert2 Custom Styles */
    .swal2-popup {
        border-radius: 24px !important;
        padding: 1.5em !important;
    }

    .swal2-title {
        font-family: 'Inter', sans-serif !important;
        font-weight: 700 !important;
        color: #1f2937 !important;
    }

    .swal2-html-container {
        font-family: 'Inter', sans-serif !important;
        margin: 1em 0 !important;
    }

    .swal2-confirm {
        border-radius: 12px !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
        font-family: 'Inter', sans-serif !important;
    }

    .swal2-cancel {
        border-radius: 12px !important;
        padding: 12px 24px !important;
        font-weight: 600 !important;
        font-family: 'Inter', sans-serif !important;
    }

    .swal2-timer-progress-bar {
        background: linear-gradient(90deg, #2563eb, #60a5fa) !important;
    }

    /* Responsive Design */
    @media screen and (max-width: 1280px) {
        .container {
            padding: 20px 24px;
        }

        .support-layout {
            gap: 24px;
        }
    }

    @media screen and (max-width: 1024px) {
        .support-layout {
            grid-template-columns: 1fr 300px;
            gap: 24px;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .availability-badge {
            width: 100%;
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 90px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .support-layout {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .header-content {
            width: 100%;
        }

        .header-text h1 {
            font-size: 28px;
        }

        .card-body {
            padding: 24px;
        }

        .card-header {
            padding: 20px 24px;
        }

        .priority-group {
            flex-direction: column;
        }

        .sidebar {
            order: -1;
        }

        body {
            padding-bottom: 80px;
        }

        .form-control {
            padding: 12px 16px 12px 10px;
            font-size: 14px;
        }

        .input-icon {
            padding-left: 14px;
            font-size: 16px;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
        }

        .header-content {
            flex-direction: column;
            text-align: center;
        }

        .header-text h1 {
            font-size: 24px;
        }

        .card-body {
            padding: 20px;
        }

        .card-header {
            padding: 16px 20px;
        }

        .card-header h2 {
            font-size: 18px;
        }

        .contact-item {
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .contact-icon {
            margin: 0 auto;
        }

        .chat-icon {
            width: 70px;
            height: 70px;
            font-size: 32px;
        }

        .chat-title {
            font-size: 20px;
        }

        .form-control {
            padding: 12px 14px 12px 8px;
        }

        .input-icon {
            padding-left: 12px;
        }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
            opacity: 0.6;
        }

        70% {
            transform: scale(1.5);
            opacity: 0;
        }

        100% {
            transform: scale(1.5);
            opacity: 0;
        }
    }
    </style>
</head>

<body>
    <!-- Mobile Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Home</span>
            </a>
            <a href="new-transaction.php" class="mobile-nav-item">
                <i class="ri-send-plane-line"></i>
                <span>Send</span>
            </a>
            <a href="history.php" class="mobile-nav-item">
                <i class="ri-history-line"></i>
                <span>History</span>
            </a>
            <a href="profile.php" class="mobile-nav-item">
                <i class="ri-user-line"></i>
                <span>Profile</span>
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-icon">
                    <i class="ri-customer-service-2-fill"></i>
                </div>
                <div class="header-text">
                    <h1>Support Center</h1>
                    <p>
                        <i class="ri-phone-line"></i>
                        24/7 Customer Support
                    </p>
                </div>
            </div>
            <div class="availability-badge">
                <div class="status-dot"></div>
                <div>
                    <span style="font-weight: 600; color: var(--gray-800);">Avg. Response:</span>
                    <span style="color: var(--gray-600);"><?php echo $avg_response_time; ?></span>
                </div>
            </div>
        </div>

        <!-- Error Alert (only shown for errors) -->
        <?php if($error): ?>
        <div class="alert alert-danger">
            <div class="alert-icon">
                <i class="ri-error-warning-line"></i>
            </div>
            <div class="alert-content">
                <?php echo $error; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Main Support Layout -->
        <div class="support-layout">
            <!-- Contact Form -->
            <div class="form-card">
                <div class="card-header">
                    <i class="ri-mail-send-line"></i>
                    <h2>Contact Support</h2>
                </div>
                <div class="card-body">
                    <form method="POST" id="supportForm" onsubmit="return confirmSupportSubmit(event)">
                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <div class="input-wrapper">
                                <i class="ri-questionnaire-line input-icon"></i>
                                <select id="subject" name="subject" class="form-control" required>
                                    <option value="">Select a topic</option>
                                    <option value="Transaction Issue"
                                        <?php echo ($_POST['subject'] ?? '') == 'Transaction Issue' ? 'selected' : ''; ?>>
                                        Transaction Issue</option>
                                    <option value="Account Problem"
                                        <?php echo ($_POST['subject'] ?? '') == 'Account Problem' ? 'selected' : ''; ?>>
                                        Account Problem</option>
                                    <option value="Payment Not Received"
                                        <?php echo ($_POST['subject'] ?? '') == 'Payment Not Received' ? 'selected' : ''; ?>>
                                        Payment Not Received</option>
                                    <option value="Technical Support"
                                        <?php echo ($_POST['subject'] ?? '') == 'Technical Support' ? 'selected' : ''; ?>>
                                        Technical Support</option>
                                    <option value="General Inquiry"
                                        <?php echo ($_POST['subject'] ?? '') == 'General Inquiry' ? 'selected' : ''; ?>>
                                        General Inquiry</option>
                                    <option value="Feedback"
                                        <?php echo ($_POST['subject'] ?? '') == 'Feedback' ? 'selected' : ''; ?>>
                                        Feedback</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Priority</label>
                            <div class="priority-group">
                                <div class="priority-option">
                                    <input type="radio" name="priority" id="priority_low" value="low"
                                        class="priority-input"
                                        <?php echo ($_POST['priority'] ?? 'normal') == 'low' ? 'checked' : ''; ?>>
                                    <label for="priority_low" class="priority-label">
                                        <i class="ri-arrow-down-line"></i>
                                        <span>Low</span>
                                    </label>
                                </div>
                                <div class="priority-option">
                                    <input type="radio" name="priority" id="priority_normal" value="normal"
                                        class="priority-input"
                                        <?php echo ($_POST['priority'] ?? 'normal') == 'normal' ? 'checked' : ''; ?>>
                                    <label for="priority_normal" class="priority-label">
                                        <i class="ri-equal-line"></i>
                                        <span>Normal</span>
                                    </label>
                                </div>
                                <div class="priority-option">
                                    <input type="radio" name="priority" id="priority_high" value="high"
                                        class="priority-input"
                                        <?php echo ($_POST['priority'] ?? '') == 'high' ? 'checked' : ''; ?>>
                                    <label for="priority_high" class="priority-label">
                                        <i class="ri-arrow-up-line"></i>
                                        <span>High</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="transaction_ref">Related Transaction (optional)</label>
                            <div class="input-wrapper">
                                <i class="ri-barcode-line input-icon"></i>
                                <input type="text" id="transaction_ref" name="transaction_ref" class="form-control"
                                    list="recent_refs" value="<?php echo $_POST['transaction_ref'] ?? $reference; ?>"
                                    placeholder="e.g., S2T-20231225-000001">
                                <datalist id="recent_refs">
                                    <?php foreach($recent_transactions as $t): ?>
                                    <option value="<?php echo $t['reference_code']; ?>">
                                        <?php endforeach; ?>
                                </datalist>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea id="message" name="message" class="form-control"
                                placeholder="Please describe your issue in detail. Include any relevant information that might help us assist you better..."
                                required><?php echo $_POST['message'] ?? ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label class="checkbox-wrapper"
                                onclick="toggleCheckbox(this.querySelector('.checkbox-custom'))">
                                <span class="checkbox-custom checked">
                                    <i class="ri-check-line"></i>
                                </span>
                                <input type="checkbox" id="confirm" name="confirm" required style="display: none;"
                                    checked>
                                <div class="checkbox-label">
                                    I confirm that the information provided is accurate and complete
                                </div>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                            <i class="ri-send-plane-line"></i>
                            Submit Ticket
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Live Chat Card -->
                <div class="sidebar-card live-chat-card">
                    <div class="live-chat-content">
                        <div class="chat-icon">
                            <i class="ri-chat-3-line"></i>
                        </div>
                        <div class="chat-title">Live Chat</div>
                        <div class="chat-text">Get instant help from our support team. Average wait time: 2 minutes
                        </div>
                        <button class="btn btn-chat" onclick="startLiveChat()">
                            <i class="ri-chat-3-line"></i>
                            Start Live Chat
                        </button>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="sidebar-card">
                    <div class="info-card">
                        <div class="info-title">
                            <i class="ri-contacts-line"></i>
                            <h4>Other Ways to Reach Us</h4>
                        </div>
                        <ul class="contact-list">
                            <li class="contact-item">
                                <div class="contact-icon">
                                    <i class="ri-mail-line"></i>
                                </div>
                                <div class="contact-detail">
                                    <h4>Email Support</h4>
                                    <p><?php echo getSetting('contact_email', 'support@exchange.com'); ?></p>
                                    <span style="font-size: 12px; color: var(--gray-400);">Response within 4
                                        hours</span>
                                </div>
                            </li>
                            <li class="contact-item">
                                <div class="contact-icon">
                                    <i class="ri-phone-line"></i>
                                </div>
                                <div class="contact-detail">
                                    <h4>Phone Support</h4>
                                    <p><?php echo getSetting('contact_phone', '+90 555 123 4567'); ?></p>
                                    <span style="font-size: 12px; color: var(--gray-400);">24/7 Available</span>
                                </div>
                            </li>
                            <li class="contact-item">
                                <div class="contact-icon">
                                    <i class="ri-time-line"></i>
                                </div>
                                <div class="contact-detail">
                                    <h4>Business Hours</h4>
                                    <p>24/7 - Always available</p>
                                    <span style="font-size: 12px; color: var(--gray-400);">Support is online now</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- FAQ Section -->
                <div class="sidebar-card">
                    <div class="info-card">
                        <div class="info-title">
                            <i class="ri-question-line"></i>
                            <h4>Frequently Asked</h4>
                        </div>

                        <div class="faq-item active">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>How long do transfers take?</span>
                                <i class="ri-arrow-down-s-line"></i>
                            </div>
                            <div class="faq-answer">
                                Transfers typically take 1-2 business days after approval. Once the receipt is uploaded
                                and verified, we process the payment to the recipient's TRY account.
                            </div>
                        </div>

                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>What are your fees?</span>
                                <i class="ri-arrow-down-s-line"></i>
                            </div>
                            <div class="faq-answer">
                                We have no hidden fees. The exchange rate shown is the rate you get. We earn from the
                                spread in the exchange rate, not from separate transaction fees.
                            </div>
                        </div>

                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>How do I track my transfer?</span>
                                <i class="ri-arrow-down-s-line"></i>
                            </div>
                            <div class="faq-answer">
                                You can track all your transfers in the Transaction History page. Each transaction has a
                                status indicator and detailed view with complete information.
                            </div>
                        </div>

                        <div class="faq-item">
                            <div class="faq-question" onclick="toggleFaq(this)">
                                <span>What is the minimum amount?</span>
                                <i class="ri-arrow-down-s-line"></i>
                            </div>
                            <div class="faq-answer">
                                The minimum transaction amount is
                                <?php echo getSetting('min_transaction_amount', 100); ?> SEK, and the maximum is
                                <?php echo getSetting('max_transaction_amount', 50000); ?> SEK.
                            </div>
                        </div>

                        <a href="#" class="faq-link">
                            View all FAQs
                            <i class="ri-arrow-right-s-line"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if($success_alert && isset($alert_data)): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Trigger confetti for support ticket
        confetti({
            particleCount: 100,
            spread: 70,
            origin: {
                y: 0.6
            },
            colors: ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6']
        });

        // Show success message with ticket details
        Swal.fire({
            icon: 'success',
            title: 'Support Ticket Submitted!',
            html: `
                <div style="text-align: center;">
                    <!-- Ticket Number Card -->
                    <div style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                                padding: 20px;
                                border-radius: 16px;
                                margin: 15px 0 20px 0;
                                box-shadow: 0 10px 25px rgba(37, 99, 235, 0.3);">
                        <div style="font-size: 12px; color: #bfdbfe; margin-bottom: 5px; letter-spacing: 1px; text-transform: uppercase;">
                            Ticket Number
                        </div>
                        <div style="font-size: 24px; font-weight: 700; color: white; letter-spacing: 2px; font-family: monospace; word-break: break-all;">
                            <?php echo $alert_data['ticket']; ?>
                        </div>
                    </div>

                    <!-- Ticket Summary -->
                    <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
                            <i class="ri-questionnaire-line" style="color: #2563eb; font-size: 24px;"></i>
                            <span style="font-weight: 600; color: #1e293b;"><?php echo htmlspecialchars($alert_data['subject']); ?></span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span style="color: #64748b;">Priority:</span>
                            <span style="font-weight: 600; padding: 4px 12px; border-radius: 30px; 
                                       background: <?php echo $alert_data['priority'] == 'high' ? '#fee2e2' : ($alert_data['priority'] == 'low' ? '#d1fae5' : '#dbeafe'); ?>;
                                       color: <?php echo $alert_data['priority'] == 'high' ? '#991b1b' : ($alert_data['priority'] == 'low' ? '#065f46' : '#1e40af'); ?>;">
                                <?php echo ucfirst($alert_data['priority']); ?>
                            </span>
                        </div>

                        <?php if(!empty($alert_data['transaction_ref'])): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #64748b;">Related Transaction:</span>
                            <span style="font-family: monospace; font-weight: 600; color: #4b5563;">
                                <?php echo $alert_data['transaction_ref']; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Response Time Card -->
                    <div style="background: #fef3c7; border-radius: 12px; padding: 15px; margin: 20px 0; border-left: 4px solid #f59e0b; text-align: left;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <i class="ri-time-line" style="color: #d97706; font-size: 20px;"></i>
                            <div>
                                <span style="color: #92400e; font-weight: 600; font-size: 14px; display: block; margin-bottom: 4px;">
                                    Expected Response Time
                                </span>
                                <span style="color: #b45309; font-size: 13px;">
                                    We'll get back to you within <strong><?php echo $avg_response_time; ?></strong>. You'll receive an email notification when we respond.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button onclick="copyTicketNumber('<?php echo $alert_data['ticket']; ?>')" 
                                style="flex: 1; background: #f1f5f9; border: none; border-radius: 10px; padding: 10px; font-size: 13px; color: #475569; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px;">
                            <i class="ri-file-copy-line"></i>
                            Copy Ticket
                        </button>
                        <button onclick="window.location.href='history.php'" 
                                style="flex: 1; background: #f1f5f9; border: none; border-radius: 10px; padding: 10px; font-size: 13px; color: #475569; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px;">
                            <i class="ri-history-line"></i>
                            View History
                        </button>
                    </div>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'Got It',
            confirmButtonColor: '#2563eb',
            showCancelButton: false,
            background: '#ffffff',
            width: 550,
            padding: '1.5rem',
            timer: 8000,
            timerProgressBar: true,
            customClass: {
                popup: 'animated fadeInDown'
            },
            willClose: () => {
                // Small confetti burst when closing
                confetti({
                    particleCount: 50,
                    spread: 50,
                    origin: {
                        y: 0.5
                    }
                });
            }
        });
    });

    // Function to copy ticket number
    function copyTicketNumber(ticket) {
        navigator.clipboard.writeText(ticket).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'Copied!',
                text: 'Ticket number copied to clipboard',
                showConfirmButton: false,
                timer: 1500,
                toast: true,
                position: 'top-end',
                background: '#ffffff',
                iconColor: '#10b981',
                customClass: {
                    popup: 'swal2-toast'
                }
            });
        }).catch(() => {
            alert('Ticket number: ' + ticket);
        });
    }
    </script>
    <?php endif; ?>

    <script>
    // Toggle custom checkbox
    function toggleCheckbox(element) {
        const checkbox = element.closest('.checkbox-wrapper').querySelector('input[type="checkbox"]');
        element.classList.toggle('checked');
        checkbox.checked = element.classList.contains('checked');
    }

    // Toggle FAQ items
    function toggleFaq(element) {
        const faqItem = element.closest('.faq-item');
        faqItem.classList.toggle('active');
    }

    // Live chat function
    function startLiveChat() {
        Swal.fire({
            icon: 'info',
            title: 'Live Chat',
            text: 'Live chat is coming soon! Our team is available via email and phone.',
            confirmButtonColor: '#2563eb'
        });
    }

    // Confirm support ticket submission
    function confirmSupportSubmit(event) {
        event.preventDefault();

        // Validate form
        const subject = document.getElementById('subject').value;
        const message = document.getElementById('message').value;
        const confirmCheckbox = document.getElementById('confirm');

        if (!subject || !message) {
            Swal.fire({
                icon: 'error',
                title: 'Incomplete Form',
                text: 'Please fill in all required fields.',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        if (!confirmCheckbox.checked) {
            Swal.fire({
                icon: 'warning',
                title: 'Confirmation Required',
                text: 'Please confirm that the information is accurate.',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        // Show loading state
        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Submitting...';

        // Show confirmation dialog
        Swal.fire({
            title: 'Submit Support Ticket?',
            html: `
                <div style="text-align: left; margin: 15px 0;">
                    <p><strong>Subject:</strong> ${subject}</p>
                    <p><strong>Priority:</strong> ${document.querySelector('input[name="priority"]:checked').value}</p>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Submit',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            background: '#ffffff',
            customClass: {
                popup: 'animated fadeInDown'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('supportForm').submit();
            } else {
                // Reset button state
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="ri-send-plane-line"></i> Submit Ticket';
            }
        });

        return false;
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize custom checkbox
        const checkboxWrapper = document.querySelector('.checkbox-wrapper');
        if (checkboxWrapper) {
            const checkbox = checkboxWrapper.querySelector('input[type="checkbox"]');
            const customCheckbox = checkboxWrapper.querySelector('.checkbox-custom');
            if (checkbox && checkbox.checked) {
                customCheckbox.classList.add('checked');
            }
        }

        // Initialize FAQ - first item active by default
        const firstFaq = document.querySelector('.faq-item');
        if (firstFaq && !firstFaq.classList.contains('active')) {
            firstFaq.classList.add('active');
        }

        // Active mobile nav
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });

        // Auto-submit transaction reference from URL
        <?php if(!empty($reference)): ?>
        const refInput = document.getElementById('transaction_ref');
        if (refInput) {
            refInput.value = '<?php echo $reference; ?>';
        }
        <?php endif; ?>
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>