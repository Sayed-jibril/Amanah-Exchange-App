<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();
$transaction_id = $_GET['id'] ?? 0;

// Verify transaction belongs to user and is pending
$query = "SELECT * FROM transactions WHERE id = :id AND user_id = :user_id AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $transaction_id);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$transaction) {
    header('Location: history.php?error=invalid_transaction');
    exit();
}

$error = '';
$success_alert = false;

// Handle file upload
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['receipt'])) {

    if($_FILES['receipt']['error'] === 0) {

        // Validate size (5MB max)
        if($_FILES['receipt']['size'] > 5 * 1024 * 1024) {
            $error = "File size must be less than 5MB.";
        } else {

            $receipt_data = file_get_contents($_FILES['receipt']['tmp_name']);
            $receipt_type = $_FILES['receipt']['type'];
            $receipt_name = $_FILES['receipt']['name'];

            $update = "UPDATE transactions 
                       SET receipt_data = :data,
                           receipt_type = :type,
                           receipt_name = :name
                       WHERE id = :id";

            $stmt = $db->prepare($update);
            $stmt->bindParam(':data', $receipt_data, PDO::PARAM_LOB);
            $stmt->bindParam(':type', $receipt_type);
            $stmt->bindParam(':name', $receipt_name);
            $stmt->bindParam(':id', $transaction_id);

            if($stmt->execute()) {

                // Notify admins
                $admin_query = "SELECT id FROM users WHERE role = 'admin'";
                $admin_stmt = $db->prepare($admin_query);
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll(PDO::FETCH_COLUMN);

                foreach($admins as $admin_id) {
                    addNotification($admin_id, 'Receipt Uploaded', 
                        "User {$user['full_name']} uploaded receipt for transaction {$transaction['reference_code']}", 
                        'info');
                }

                addNotification($user['id'], 'Receipt Uploaded', 
                    "Receipt uploaded successfully for transaction {$transaction['reference_code']}", 
                    'success');

                logActivity($user['id'], 'UPLOAD_RECEIPT', 'transaction', $transaction_id);

                $success_alert = true;
            }
        }

    } else {
        $error = "File upload error.";
    }
}
        
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Upload Receipt - Transaction #<?php echo $transaction['reference_code']; ?></title>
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

    /* Back Navigation */
    .back-navigation {
        margin-bottom: 24px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--gray-600);
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        padding: 10px 16px;
        border-radius: var(--radius-sm);
        background: white;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-200);
    }

    .back-link:hover {
        background: var(--gray-50);
        border-color: var(--gray-300);
        transform: translateX(-4px);
    }

    .back-link i {
        font-size: 18px;
    }

    /* Page Header */
    .page-header {
        text-align: center;
        margin-bottom: 32px;
    }

    .header-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        color: var(--primary);
        font-size: 40px;
        box-shadow: var(--shadow-lg);
    }

    .page-header h1 {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        margin-bottom: 8px;
    }

    .page-header p {
        color: var(--gray-500);
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .page-header p i {
        font-size: 18px;
    }

    /* Card */
    .card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
        max-width: 600px;
        margin: 0 auto;
    }

    .card-header {
        padding: 28px 32px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        text-align: center;
    }

    .card-header h2 {
        font-size: 24px;
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 8px;
    }

    .card-header p {
        color: var(--gray-500);
        font-size: 14px;
    }

    .card-body {
        padding: 32px;
    }

    /* Transaction Summary */
    .transaction-summary {
        background: linear-gradient(145deg, #f8fafc, #ffffff);
        padding: 24px;
        border-radius: var(--radius-md);
        margin-bottom: 30px;
        border: 1px solid var(--gray-200);
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid var(--gray-100);
    }

    .summary-row:last-child {
        border-bottom: none;
    }

    .summary-label {
        color: var(--gray-600);
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .summary-label i {
        color: var(--primary);
        font-size: 16px;
    }

    .summary-value {
        font-weight: 600;
        color: var(--gray-800);
    }

    .summary-value.success {
        color: var(--success);
        font-size: 18px;
    }

    /* Alert Messages */
    .alert {
        padding: 16px 20px;
        border-radius: var(--radius-sm);
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        border-left: 4px solid;
        animation: slideIn 0.3s ease-out;
    }

    .alert-danger {
        background: linear-gradient(145deg, var(--danger-light), #ffffff);
        border-left-color: var(--danger);
        color: var(--danger);
    }

    .alert-content {
        flex: 1;
        color: var(--gray-700);
    }

    /* Form */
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

    .upload-area {
        border: 2px dashed var(--gray-300);
        border-radius: var(--radius-md);
        padding: 40px 20px;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
        background: var(--gray-50);
    }

    .upload-area:hover {
        border-color: var(--primary);
        background: var(--primary-soft);
    }

    .upload-icon {
        font-size: 48px;
        color: var(--primary);
        margin-bottom: 16px;
        transition: transform 0.3s ease;
    }

    .upload-area:hover .upload-icon {
        transform: scale(1.1);
    }

    .upload-text {
        font-weight: 600;
        color: var(--gray-700);
        margin-bottom: 8px;
        font-size: 16px;
    }

    .upload-hint {
        font-size: 13px;
        color: var(--gray-500);
    }

    /* File Info */
    .file-info {
        margin-top: 16px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-radius: var(--radius-sm);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .file-card {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 16px;
    }

    .file-icon {
        width: 48px;
        height: 48px;
        background: var(--primary-soft);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: var(--primary);
    }

    .file-details {
        flex: 1;
    }

    .file-name {
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 4px;
        word-break: break-all;
    }

    .file-meta {
        font-size: 12px;
        color: var(--gray-500);
        display: flex;
        gap: 16px;
    }

    .file-remove {
        color: var(--danger);
        cursor: pointer;
        padding: 8px;
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    .file-remove:hover {
        background: var(--danger-light);
    }

    /* Button Styles */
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

    .btn-primary:hover:not(:disabled) {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(37, 99, 235, 0.3);
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-outline {
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-300);
    }

    .btn-outline:hover {
        background: var(--gray-50);
        border-color: var(--gray-400);
        transform: translateY(-2px);
    }

    .btn-block {
        width: 100%;
        padding: 16px;
        font-size: 16px;
    }

    .button-group {
        display: flex;
        gap: 16px;
        margin-top: 30px;
    }

    .button-group .btn {
        flex: 1;
    }

    /* Instructions Card */
    .instructions-card {
        margin-top: 30px;
        padding: 24px;
        background: linear-gradient(145deg, #eff6ff, #ffffff);
        border-radius: var(--radius-md);
        border: 1px solid var(--primary-soft);
    }

    .instructions-title {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px;
        color: var(--primary);
        font-size: 18px;
        font-weight: 700;
    }

    .instructions-title i {
        font-size: 24px;
    }

    .requirements-list {
        list-style: none;
    }

    .requirement-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        color: var(--gray-600);
        font-size: 14px;
        border-bottom: 1px solid var(--gray-200);
    }

    .requirement-item:last-child {
        border-bottom: none;
    }

    .requirement-item i {
        width: 20px;
        color: var(--primary);
        font-size: 16px;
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

    .swal2-timer-progress-bar {
        background: linear-gradient(90deg, #2563eb, #60a5fa) !important;
    }

    /* Responsive */
    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 90px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .card-body {
            padding: 24px;
        }

        .page-header h1 {
            font-size: 28px;
        }

        .button-group {
            flex-direction: column;
        }

        .button-group .btn {
            width: 100%;
        }

        .upload-area {
            padding: 30px 16px;
        }

        .upload-icon {
            font-size: 40px;
        }

        .upload-text {
            font-size: 15px;
        }
    }

    @media screen and (max-width: 480px) {
        .card-body {
            padding: 20px;
        }

        .page-header h1 {
            font-size: 24px;
        }

        .header-icon {
            width: 60px;
            height: 60px;
            font-size: 30px;
        }

        .file-card {
            flex-direction: column;
            text-align: center;
        }

        .file-meta {
            justify-content: center;
        }

        .requirement-item {
            font-size: 13px;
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
            <a href="history.php" class="mobile-nav-item active">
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
        <!-- Back Navigation -->
        <div class="back-navigation">
            <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>" class="back-link">
                <i class="ri-arrow-left-line"></i>
                Back to Transaction
            </a>
        </div>

        <!-- Main Card -->
        <div class="card">
            <div class="card-header">
                <div style="font-size: 64px; margin-bottom: 16px;">📎</div>
                <h2>Upload Payment Receipt</h2>
                <p>Transaction: <strong
                        style="color: var(--primary);"><?php echo $transaction['reference_code']; ?></strong></p>
            </div>
            <div class="card-body">
                <!-- Error Alert -->
                <?php if($error): ?>
                <div class="alert alert-danger">
                    <i class="ri-error-warning-line"></i>
                    <div class="alert-content"><?php echo $error; ?></div>
                </div>
                <?php endif; ?>

                <!-- Transaction Summary -->
                <div class="transaction-summary">
                    <div class="summary-row">
                        <span class="summary-label">
                            <i class="ri-money-euro-circle-line"></i>
                            Amount Sent:
                        </span>
                        <span class="summary-value"><?php echo number_format($transaction['amount_sek'], 2); ?>
                            SEK</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">
                            <i class="ri-money-lira-circle-line"></i>
                            Amount to Receive:
                        </span>
                        <span class="summary-value success"><?php echo number_format($transaction['amount_try'], 2); ?>
                            TRY</span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">
                            <i class="ri-bank-line"></i>
                            Bank:
                        </span>
                        <span class="summary-value"><?php echo $transaction['bank_name']; ?></span>
                    </div>
                    <div class="summary-row">
                        <span class="summary-label">
                            <i class="ri-bank-card-line"></i>
                            Account:
                        </span>
                        <span class="summary-value"><?php echo $transaction['account_number']; ?></span>
                    </div>
                </div>

                <!-- Upload Form -->
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="form-group">
                        <label for="receipt">Select Receipt File</label>
                        <div class="upload-area" onclick="document.getElementById('receipt').click()" id="uploadArea">
                            <div class="upload-icon" id="uploadIcon">
                                <i class="ri-upload-cloud-2-line"></i>
                            </div>
                            <div class="upload-text" id="uploadText">
                                Click to upload or drag and drop
                            </div>
                            <div class="upload-hint">
                                PDF, JPG, JPEG, PNG (Max 5MB)
                            </div>
                            <input type="file" id="receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png"
                                style="display: none;" required onchange="handleFileSelect(this)">
                        </div>
                        <div id="fileInfo" style="display: none;"></div>
                    </div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary" id="submitBtn" disabled
                            onclick="return confirmUpload(event)">
                            <i class="ri-upload-2-line"></i>
                            Upload Receipt
                        </button>
                        <a href="transaction-detail.php?id=<?php echo $transaction_id; ?>" class="btn btn-outline">
                            <i class="ri-close-line"></i>
                            Cancel
                        </a>
                    </div>
                </form>

                <!-- Instructions Card -->
                <div class="instructions-card">
                    <div class="instructions-title">
                        <i class="ri-information-line"></i>
                        Receipt Requirements
                    </div>
                    <ul class="requirements-list">
                        <li class="requirement-item">
                            <i class="ri-check-line"></i>
                            File must be PDF, JPG, JPEG, or PNG format
                        </li>
                        <li class="requirement-item">
                            <i class="ri-check-line"></i>
                            Maximum file size: 5MB
                        </li>
                        <li class="requirement-item">
                            <i class="ri-check-line"></i>
                            Receipt should clearly show the transaction amount and date
                        </li>
                        <li class="requirement-item">
                            <i class="ri-check-line"></i>
                            Make sure the reference code is visible
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php if($success_alert): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Trigger confetti celebration
        confetti({
            particleCount: 150,
            spread: 70,
            origin: {
                y: 0.6
            },
            colors: ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6']
        });

        // Additional burst after 200ms
        setTimeout(() => {
            confetti({
                particleCount: 100,
                angle: 60,
                spread: 55,
                origin: {
                    x: 0,
                    y: 0.5
                },
                colors: ['#2563eb', '#10b981']
            });
            confetti({
                particleCount: 100,
                angle: 120,
                spread: 55,
                origin: {
                    x: 1,
                    y: 0.5
                },
                colors: ['#f59e0b', '#8b5cf6']
            });
        }, 200);

        // Show success message
        Swal.fire({
            icon: 'success',
            title: 'Receipt Uploaded Successfully!',
            html: `
                <div style="text-align: center;">
                    <!-- Success Animation -->
                    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                                padding: 20px;
                                border-radius: 16px;
                                margin: 15px 0 20px 0;
                                box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);">
                        <i class="ri-checkbox-circle-fill" style="font-size: 64px; color: white;"></i>
                    </div>

                    <!-- Transaction Info -->
                    <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0;">
                            <i class="ri-file-list-3-line" style="color: #2563eb; font-size: 24px;"></i>
                            <span style="font-weight: 600; color: #1e293b;">Receipt uploaded for transaction</span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span style="color: #64748b;">Reference Code:</span>
                            <span style="font-family: monospace; font-weight: 700; color: #2563eb; font-size: 16px;">
                                <?php echo $transaction['reference_code']; ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                            <span style="color: #64748b;">File Name:</span>
                            <span style="font-weight: 500; color: #1e293b; max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                <?php echo $_FILES['receipt']['name'] ?? ''; ?>
                            </span>
                        </div>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #64748b;">File Size:</span>
                            <span style="font-weight: 500; color: #1e293b;">
                                <?php echo round($_FILES['receipt']['size'] / 1024, 2); ?> KB
                            </span>
                        </div>
                    </div>

                    <!-- Next Steps Card -->
                    <div style="background: #fef3c7; border-radius: 12px; padding: 15px; margin: 20px 0; border-left: 4px solid #f59e0b; text-align: left;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <i class="ri-time-line" style="color: #d97706; font-size: 20px;"></i>
                            <div>
                                <span style="color: #92400e; font-weight: 600; font-size: 14px; display: block; margin-bottom: 4px;">
                                    Next Steps
                                </span>
                                <span style="color: #b45309; font-size: 13px;">
                                    Your receipt has been uploaded and is pending verification. An admin will review it shortly. You'll receive a notification once approved.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button onclick="window.location.href='transaction-detail.php?id=<?php echo $transaction_id; ?>'" 
                                style="flex: 1; background: #2563eb; border: none; border-radius: 12px; padding: 12px; font-size: 14px; color: white; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <i class="ri-file-list-line"></i>
                            View Transaction
                        </button>
                        <button onclick="window.location.href='history.php'" 
                                style="flex: 1; background: #f1f5f9; border: none; border-radius: 12px; padding: 12px; font-size: 14px; color: #475569; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <i class="ri-history-line"></i>
                            All Transactions
                        </button>
                    </div>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'Continue',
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
                window.location.href = 'transaction-detail.php?id=<?php echo $transaction_id; ?>';
            }
        });
    });
    </script>
    <?php endif; ?>

    <script>
    // Handle file selection
    function handleFileSelect(input) {
        const fileInfo = document.getElementById('fileInfo');
        const submitBtn = document.getElementById('submitBtn');
        const uploadIcon = document.getElementById('uploadIcon');
        const uploadText = document.getElementById('uploadText');
        const uploadArea = document.getElementById('uploadArea');

        if (input.files && input.files[0]) {
            const file = input.files[0];
            const fileSizeKB = (file.size / 1024).toFixed(2);
            const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);

            // Validate file size
            if (file.size > 5 * 1024 * 1024) {
                fileInfo.innerHTML = `
                    <div class="file-info" style="display: block;">
                        <div class="file-card" style="background: #fee2e2;">
                            <div class="file-icon" style="background: #fee2e2; color: #ef4444;">
                                <i class="ri-error-warning-line"></i>
                            </div>
                            <div class="file-details">
                                <div class="file-name" style="color: #991b1b;">File too large. Maximum 5MB.</div>
                                <div class="file-meta">Current size: ${fileSizeMB} MB</div>
                            </div>
                        </div>
                    </div>
                `;
                fileInfo.style.display = 'block';
                submitBtn.disabled = true;
                return;
            }

            // Validate file type
            const validTypes = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
            if (!validTypes.includes(file.type)) {
                fileInfo.innerHTML = `
                    <div class="file-info" style="display: block;">
                        <div class="file-card" style="background: #fee2e2;">
                            <div class="file-icon" style="background: #fee2e2; color: #ef4444;">
                                <i class="ri-error-warning-line"></i>
                            </div>
                            <div class="file-details">
                                <div class="file-name" style="color: #991b1b;">Invalid file type. Please upload PDF, JPG, or PNG.</div>
                                <div class="file-meta">Selected: ${file.type}</div>
                            </div>
                        </div>
                    </div>
                `;
                fileInfo.style.display = 'block';
                submitBtn.disabled = true;
                return;
            }

            // Get file icon based on type
            let fileIcon = 'ri-file-pdf-line';
            let iconColor = '#ef4444';
            if (file.type.includes('image')) {
                fileIcon = 'ri-file-image-line';
                iconColor = '#10b981';
            }

            // Show file info
            fileInfo.innerHTML = `
                <div class="file-info" style="display: block;">
                    <div class="file-card">
                        <div class="file-icon" style="color: ${iconColor};">
                            <i class="${fileIcon}"></i>
                        </div>
                        <div class="file-details">
                            <div class="file-name">${file.name}</div>
                            <div class="file-meta">
                                <span>${fileSizeKB} KB</span>
                                <span>•</span>
                                <span>${file.type.split('/')[1].toUpperCase()}</span>
                            </div>
                        </div>
                        <div class="file-remove" onclick="clearFile()">
                            <i class="ri-close-line"></i>
                        </div>
                    </div>
                </div>
            `;
            fileInfo.style.display = 'block';

            // Update upload area
            uploadIcon.innerHTML = '<i class="ri-checkbox-circle-fill" style="color: #10b981;"></i>';
            uploadText.innerHTML = 'File selected successfully!';
            uploadArea.style.borderColor = '#10b981';
            uploadArea.style.background = '#d1fae5';
            submitBtn.disabled = false;
        }
    }

    // Clear selected file
    function clearFile() {
        const fileInput = document.getElementById('receipt');
        const fileInfo = document.getElementById('fileInfo');
        const submitBtn = document.getElementById('submitBtn');
        const uploadIcon = document.getElementById('uploadIcon');
        const uploadText = document.getElementById('uploadText');
        const uploadArea = document.getElementById('uploadArea');

        fileInput.value = '';
        fileInfo.style.display = 'none';
        uploadIcon.innerHTML = '<i class="ri-upload-cloud-2-line"></i>';
        uploadText.innerHTML = 'Click to upload or drag and drop';
        uploadArea.style.borderColor = '';
        uploadArea.style.background = '';
        submitBtn.disabled = true;
    }

    // Drag and drop functionality
    const uploadArea = document.getElementById('uploadArea');

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, highlight, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, unhighlight, false);
    });

    function highlight() {
        uploadArea.style.borderColor = 'var(--primary)';
        uploadArea.style.background = 'var(--primary-soft)';
    }

    function unhighlight() {
        if (!document.getElementById('receipt').files.length) {
            uploadArea.style.borderColor = '';
            uploadArea.style.background = '';
        }
    }

    uploadArea.addEventListener('drop', handleDrop, false);

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        const fileInput = document.getElementById('receipt');

        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect(fileInput);
        }
    }

    // Confirm upload
    function confirmUpload(event) {
        event.preventDefault();

        const fileInput = document.getElementById('receipt');
        if (!fileInput.files || !fileInput.files[0]) {
            Swal.fire({
                icon: 'warning',
                title: 'No File Selected',
                text: 'Please select a file to upload.',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        const file = fileInput.files[0];
        const fileSizeMB = (file.size / 1024 / 1024).toFixed(2);

        Swal.fire({
            title: 'Upload Receipt?',
            html: `
                <div style="text-align: left; margin: 15px 0;">
                    <p><strong>File:</strong> ${file.name}</p>
                    <p><strong>Size:</strong> ${fileSizeMB} MB</p>
                    <p><strong>Type:</strong> ${file.type.split('/')[1].toUpperCase()}</p>
                </div>
            `,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Upload',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            background: '#ffffff',
            customClass: {
                popup: 'animated fadeInDown'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const submitBtn = document.getElementById('submitBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Uploading...';
                document.getElementById('uploadForm').submit();
            }
        });

        return false;
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Active mobile nav
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === 'history.php') {
                item.classList.add('active');
            }
        });
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>