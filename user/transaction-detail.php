<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();
$transaction_id = $_GET['id'] ?? 0;

// Get transaction details - verify it belongs to user
$query = "SELECT * FROM transactions WHERE id = :id AND user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $transaction_id);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$transaction) {
    header('Location: history.php?error=not_found');
    exit();
}

// Get bank match if any
$query = "SELECT bt.*, bs.file_name 
          FROM bank_transactions bt 
          JOIN bank_statements bs ON bt.statement_id = bs.id 
          WHERE bt.matched_transaction_id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $transaction_id);
$stmt->execute();
$bank_match = $stmt->fetch(PDO::FETCH_ASSOC);

// Get timeline events with null checks
$timeline = [
    [
        'status' => 'created',
        'date' => $transaction['created_at'] ?? null,
        'title' => 'Transaction Created',
        'description' => 'Your transfer request has been submitted',
        'icon' => 'ri-file-copy-line',
        'completed' => true
    ],
    [
        'status' => 'processing',
        'date' => $transaction['updated_at'] ?? $transaction['created_at'] ?? null,
        'title' => $transaction['status'] == 'rejected' ? 'Transaction Rejected' : 'Payment Verification',
        'description' => $transaction['status'] == 'rejected' ? 
                        ($transaction['admin_note'] ?? 'Your transaction was rejected') : 
                        'Your payment is being verified',
        'icon' => $transaction['status'] == 'rejected' ? 'ri-close-circle-line' : 'ri-time-line',
        'completed' => in_array($transaction['status'] ?? '', ['paid', 'rejected'])
    ],
    [
        'status' => 'completed',
        'date' => $transaction['paid_at'] ?? null,
        'title' => 'Transaction Completed',
        'description' => 'Funds have been sent to the recipient',
        'icon' => 'ri-checkbox-circle-line',
        'completed' => ($transaction['status'] ?? '') == 'paid'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Transaction #<?php echo $transaction['reference_code'] ?? ''; ?> - Exchange System</title>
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
        --radius-full: 9999px;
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
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 24px;
    }

    .back-link {
        display: flex;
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
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 32px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .header-title h1 {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: -0.02em;
        margin-bottom: 8px;
    }

    .header-subtitle {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--gray-500);
        font-size: 15px;
    }

    .reference-code {
        font-family: 'Inter', monospace;
        background: var(--gray-100);
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 14px;
        color: var(--gray-700);
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .header-actions {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    /* Status Badges */
    .status-badge {
        padding: 8px 20px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-transform: capitalize;
    }

    .status-paid {
        background: var(--success-light);
        color: var(--success);
    }

    .status-pending {
        background: var(--warning-light);
        color: var(--warning);
    }

    .status-rejected {
        background: var(--danger-light);
        color: var(--danger);
    }

    .badge-completed {
        background: var(--gray-100);
        color: var(--gray-600);
        padding: 6px 16px;
        border-radius: 30px;
        font-size: 12px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    /* Timeline */
    .timeline-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        margin-bottom: 32px;
        overflow: hidden;
    }

    .timeline-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .timeline-header i {
        font-size: 24px;
        color: var(--primary);
    }

    .timeline-header h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .timeline {
        padding: 28px;
        position: relative;
    }

    .timeline::before {
        content: '';
        position: absolute;
        left: 44px;
        top: 28px;
        bottom: 28px;
        width: 2px;
        background: var(--gray-200);
    }

    .timeline-item {
        display: flex;
        gap: 20px;
        position: relative;
        margin-bottom: 28px;
    }

    .timeline-item:last-child {
        margin-bottom: 0;
    }

    .timeline-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        color: white;
        flex-shrink: 0;
        position: relative;
        z-index: 2;
    }

    .timeline-icon.completed {
        background: var(--success);
        box-shadow: 0 0 0 4px var(--success-light);
    }

    .timeline-icon.pending {
        background: var(--warning);
        box-shadow: 0 0 0 4px var(--warning-light);
    }

    .timeline-icon.rejected {
        background: var(--danger);
        box-shadow: 0 0 0 4px var(--danger-light);
    }

    .timeline-icon.inactive {
        background: var(--gray-300);
        box-shadow: 0 0 0 4px var(--gray-100);
    }

    .timeline-content {
        flex: 1;
        padding-bottom: 8px;
    }

    .timeline-title {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 6px;
        flex-wrap: wrap;
        gap: 8px;
    }

    .timeline-title h4 {
        font-size: 16px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .timeline-date {
        font-size: 12px;
        color: var(--gray-500);
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .timeline-description {
        color: var(--gray-600);
        font-size: 14px;
    }

    .rejection-message {
        margin-top: 16px;
        padding: 20px;
        background: var(--danger-light);
        border-radius: var(--radius-md);
        border-left: 4px solid var(--danger);
    }

    .rejection-message strong {
        color: var(--danger);
        display: block;
        margin-bottom: 8px;
    }

    .rejection-message p {
        color: var(--gray-700);
        font-size: 14px;
    }

    /* Main Layout */
    .transaction-layout {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 32px;
        align-items: start;
    }

    /* Content Cards */
    .content-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .content-card:last-child {
        margin-bottom: 0;
    }

    .card-header {
        padding: 20px 24px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .card-header i {
        font-size: 22px;
        color: var(--primary);
    }

    .card-header h3 {
        font-size: 18px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .card-body {
        padding: 24px;
    }

    /* Amount Display */
    .amount-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 24px;
    }

    .amount-item {
        padding: 20px;
        background: var(--gray-50);
        border-radius: var(--radius-md);
        border: 1px solid var(--gray-200);
    }

    .amount-label {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
    }

    .amount-value {
        font-size: 28px;
        font-weight: 800;
        line-height: 1.2;
    }

    .amount-value.primary {
        color: var(--primary);
    }

    .amount-value.success {
        color: var(--success);
    }

    .amount-sub {
        color: var(--gray-500);
        font-size: 13px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .info-label {
        color: var(--gray-500);
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .info-value {
        font-size: 16px;
        font-weight: 600;
        color: var(--gray-800);
    }

    .info-value.mono {
        font-family: monospace;
        font-size: 15px;
    }

    /* Receipt Card */
    .receipt-card {
        background: var(--gray-50);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-md);
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }

    .receipt-icon {
        width: 56px;
        height: 56px;
        background: white;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 28px;
        box-shadow: var(--shadow-sm);
    }

    .receipt-info {
        flex: 1;
    }

    .receipt-name {
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 4px;
    }

    .receipt-meta {
        font-size: 12px;
        color: var(--gray-500);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .receipt-actions {
        display: flex;
        gap: 12px;
    }

    /* Bank Verification */
    .verification-badge {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 20px;
        background: var(--primary-soft);
        border-radius: var(--radius-md);
        border-left: 4px solid var(--primary);
    }

    .verification-icon {
        width: 48px;
        height: 48px;
        background: white;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
    }

    .verification-content {
        flex: 1;
    }

    .verification-title {
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 4px;
    }

    .verification-text {
        color: var(--gray-600);
        font-size: 13px;
    }

    /* Sidebar Cards */
    .sidebar-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .sidebar-card:last-child {
        margin-bottom: 0;
    }

    .support-card {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
    }

    .support-content {
        padding: 28px;
        text-align: center;
    }

    .support-icon {
        width: 72px;
        height: 72px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        font-size: 32px;
        backdrop-filter: blur(10px);
    }

    .support-title {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .support-text {
        font-size: 14px;
        opacity: 0.9;
        margin-bottom: 24px;
    }

    .btn-support {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
        width: 100%;
        padding: 14px;
    }

    .btn-support:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: translateY(-2px);
    }

    .summary-list {
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .summary-label {
        color: var(--gray-500);
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .summary-value {
        font-weight: 600;
        color: var(--gray-800);
    }

    .summary-divider {
        height: 1px;
        background: var(--gray-200);
        margin: 8px 0;
    }

    .action-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        padding: 20px;
    }

    .btn {
        padding: 12px 24px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-family: 'Inter', sans-serif;
    }

    .btn-primary {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
    }

    .btn-outline {
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-300);
    }

    .btn-outline:hover {
        background: var(--gray-50);
        border-color: var(--gray-400);
    }

    .btn-block {
        width: 100%;
    }

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
    }

    /* Print Styles */
    @media print {

        .mobile-bottom-nav,
        .back-navigation,
        .header-actions,
        .btn,
        .support-card,
        .action-buttons {
            display: none !important;
        }

        body {
            background: white;
            padding: 20px;
        }

        .container {
            max-width: 100%;
            padding: 0;
        }

        .content-card,
        .sidebar-card,
        .timeline-card {
            box-shadow: none;
            border: 1px solid var(--gray-200);
            break-inside: avoid;
        }

        .timeline::before {
            display: none;
        }
    }

    /* Responsive Design */
    @media screen and (max-width: 1280px) {
        .container {
            padding: 20px 24px;
        }

        .transaction-layout {
            gap: 24px;
        }
    }

    @media screen and (max-width: 1024px) {
        .transaction-layout {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .header-actions {
            width: 100%;
            justify-content: flex-start;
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

        .header-title h1 {
            font-size: 28px;
        }

        .amount-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .info-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .timeline::before {
            left: 24px;
        }

        .timeline-icon {
            width: 40px;
            height: 40px;
            font-size: 18px;
        }

        .receipt-card {
            flex-direction: column;
            text-align: center;
        }

        .receipt-actions {
            width: 100%;
            justify-content: center;
        }

        .action-buttons {
            grid-template-columns: 1fr;
        }

        body {
            padding-bottom: 80px;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
        }

        .header-title h1 {
            font-size: 24px;
        }

        .timeline-header {
            padding: 20px;
        }

        .timeline {
            padding: 20px;
        }

        .card-body {
            padding: 20px;
        }

        .card-header {
            padding: 16px 20px;
        }

        .amount-value {
            font-size: 24px;
        }

        .reference-code {
            font-size: 12px;
            padding: 4px 10px;
        }

        .support-icon {
            width: 60px;
            height: 60px;
            font-size: 28px;
        }

        .support-title {
            font-size: 18px;
        }
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .content-card,
    .sidebar-card,
    .timeline-card {
        animation: fadeIn 0.5s ease-out;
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
            <a href="history.php" class="back-link">
                <i class="ri-arrow-left-line"></i>
                Back to History
            </a>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <div class="header-title">
                <h1>Transaction Details</h1>
                <div class="header-subtitle">
                    <span class="reference-code">
                        <i class="ri-barcode-line"></i>
                        <?php echo $transaction['reference_code'] ?? 'N/A'; ?>
                    </span>
                </div>
            </div>
            <div class="header-actions">
                <?php 
                $status = $transaction['status'] ?? 'pending';
                $statusClass = '';
                $statusIcon = '';
                switch($status) {
                    case 'paid':
                        $statusClass = 'status-paid';
                        $statusIcon = 'ri-checkbox-circle-fill';
                        break;
                    case 'pending':
                        $statusClass = 'status-pending';
                        $statusIcon = 'ri-time-fill';
                        break;
                    case 'rejected':
                        $statusClass = 'status-rejected';
                        $statusIcon = 'ri-close-circle-fill';
                        break;
                }
                ?>
                <span class="status-badge <?php echo $statusClass; ?>">
                    <i class="<?php echo $statusIcon; ?>"></i>
                    <?php echo ucfirst($status); ?>
                </span>
                <?php if($status == 'paid' && !empty($transaction['paid_at'])): ?>
                <span class="badge-completed">
                    <i class="ri-calendar-line"></i>
                    Completed <?php echo date('d M Y', strtotime($transaction['paid_at'])); ?>
                </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status Timeline -->
        <div class="timeline-card">
            <div class="timeline-header">
                <i class="ri-timer-line"></i>
                <h2>Transaction Timeline</h2>
            </div>
            <div class="timeline">
                <?php foreach($timeline as $index => $event): ?>
                <div class="timeline-item">
                    <div class="timeline-icon 
                        <?php 
                        if($event['completed']) echo 'completed';
                        elseif($status == 'rejected' && $index == 1) echo 'rejected';
                        elseif($index == 0) echo 'completed';
                        else echo 'inactive';
                        ?>">
                        <i class="<?php echo $event['icon']; ?>"></i>
                    </div>
                    <div class="timeline-content">
                        <div class="timeline-title">
                            <h4><?php echo $event['title']; ?></h4>
                            <?php if(!empty($event['date'])): ?>
                            <span class="timeline-date">
                                <i class="ri-time-line"></i>
                                <?php 
                                $time = strtotime($event['date']);
                                echo date('d M Y, H:i', $time);
                                ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-description">
                            <?php echo $event['description']; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if($status == 'rejected' && !empty($transaction['admin_note'])): ?>
                <div class="rejection-message">
                    <strong>
                        <i class="ri-information-line"></i>
                        Rejection Reason:
                    </strong>
                    <p><?php echo nl2br(htmlspecialchars($transaction['admin_note'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Transaction Layout -->
        <div class="transaction-layout">
            <!-- Main Content -->
            <div>
                <!-- Transaction Information -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-exchange-line"></i>
                        <h3>Transaction Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="amount-grid">
                            <div class="amount-item">
                                <div class="amount-label">You Sent</div>
                                <div class="amount-value primary">
                                    <?php echo number_format($transaction['amount_sek'] ?? 0, 2); ?> SEK
                                </div>
                                <div class="amount-sub">
                                    <i class="ri-bank-line"></i>
                                    Swedish Krona
                                </div>
                            </div>
                            <div class="amount-item">
                                <div class="amount-label">Recipient Receives</div>
                                <div class="amount-value success">
                                    <?php echo number_format($transaction['amount_try'] ?? 0, 2); ?> TRY
                                </div>
                                <div class="amount-sub">
                                    <i class="ri-bank-card-line"></i>
                                    Turkish Lira
                                </div>
                            </div>
                        </div>

                        <div
                            style="display: flex; gap: 16px; margin-top: 24px; padding-top: 24px; border-top: 1px solid var(--gray-200);">
                            <div style="flex: 1;">
                                <div class="info-label">
                                    <i class="ri-exchange-cny-line"></i>
                                    Exchange Rate
                                </div>
                                <div class="info-value">
                                    1 SEK = <?php echo $transaction['exchange_rate_used'] ?? '0.0000'; ?> TRY
                                </div>
                            </div>
                            <div style="flex: 1;">
                                <div class="info-label">
                                    <i class="ri-calendar-line"></i>
                                    Transaction Date
                                </div>
                                <div class="info-value">
                                    <?php 
                                    $created_date = !empty($transaction['created_at']) ? date('d M Y, H:i', strtotime($transaction['created_at'])) : 'N/A';
                                    echo $created_date;
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sender Information -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-user-line"></i>
                        <h3>Sender Information</h3>
                    </div>
                    <div class="card-body">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="ri-user-3-line"></i>
                                    Sender Name
                                </span>
                                <span
                                    class="info-value"><?php echo htmlspecialchars($transaction['sender_name'] ?? ''); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="ri-bank-line"></i>
                                    Bank Name
                                </span>
                                <span
                                    class="info-value"><?php echo htmlspecialchars($transaction['bank_name'] ?? ''); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="ri-bank-card-line"></i>
                                    Account Number
                                </span>
                                <span
                                    class="info-value mono"><?php echo htmlspecialchars($transaction['account_number'] ?? ''); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Receipt -->
                <?php if(!empty($transaction['receipt_data'])): ?>
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-file-pdf-line"></i>
                        <h3>Payment Receipt</h3>
                    </div>
                    <div class="card-body">
                        <div class="receipt-card">
                            <div class="receipt-icon">
                                <i class="ri-file-pdf-fill"></i>
                            </div>
                            <div class="receipt-info">
                                <div class="receipt-name">
                                    <?php echo htmlspecialchars($transaction['receipt_name']); ?>
                                </div>
                                <div class="receipt-meta">
                                    <span>
                                        <i class="ri-calendar-line"></i>
                                        Uploaded <?php 
                                        $upload_date = !empty($transaction['updated_at']) ? $transaction['updated_at'] : ($transaction['created_at'] ?? '');
                                        echo !empty($upload_date) ? date('d M Y', strtotime($upload_date)) : 'N/A';
                                        ?>
                                    </span>
                                </div>
                            </div>
                            <div class="receipt-actions">
                                <a href="receipt.php?id=<?php echo $transaction['id']; ?>&download=1"
                                    class="btn btn-primary btn-sm">

                                    <i class="ri-download-line"></i>
                                    Download
                                </a>
                                <a href="receipt.php?id=<?php echo $transaction['id']; ?>"
                                    class="btn btn-outline btn-sm" target="_blank">

                                    <i class="ri-eye-line"></i>
                                    View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php else: ?>
                <?php if($status == 'pending'): ?>
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-upload-2-line"></i>
                        <h3>Upload Receipt</h3>
                    </div>
                    <div class="card-body">
                        <p style="color: var(--gray-600); margin-bottom: 20px;">
                            Please upload your payment receipt to help us process your transaction faster.
                        </p>
                        <a href="upload-receipt.php?id=<?php echo $transaction['id'] ?? ''; ?>" class="btn btn-primary">
                            <i class="ri-upload-2-line"></i>
                            Upload Receipt Now
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>

                <!-- Bank Verification -->
                <?php if(!empty($bank_match)): ?>
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-shield-check-line"></i>
                        <h3>Bank Verification</h3>
                    </div>
                    <div class="card-body">
                        <div class="verification-badge">
                            <div class="verification-icon">
                                <i class="ri-checkbox-circle-fill"></i>
                            </div>
                            <div class="verification-content">
                                <div class="verification-title">Payment Verified</div>
                                <div class="verification-text">
                                    This transaction has been matched with bank statement
                                    #<?php echo $bank_match['statement_id'] ?? ''; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar -->
            <div>
                <!-- Support Card -->
                <div class="sidebar-card support-card">
                    <div class="support-content">
                        <div class="support-icon">
                            <i class="ri-customer-service-2-fill"></i>
                        </div>
                        <div class="support-title">Need Help?</div>
                        <div class="support-text">
                            Our support team is available 24/7 to assist you with this transaction
                        </div>
                        <a href="support.php?ref=<?php echo urlencode($transaction['reference_code'] ?? ''); ?>"
                            class="btn btn-support">
                            <i class="ri-headphone-line"></i>
                            Contact Support
                        </a>
                    </div>
                </div>

                <!-- Transaction Summary -->
                <div class="sidebar-card">
                    <div class="card-header">
                        <i class="ri-file-info-line"></i>
                        <h3>Transaction Summary</h3>
                    </div>
                    <div class="summary-list">
                        <div class="summary-item">
                            <span class="summary-label">
                                <i class="ri-hashtag"></i>
                                Transaction ID
                            </span>
                            <span class="summary-value">#<?php echo $transaction['id'] ?? ''; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">
                                <i class="ri-barcode-line"></i>
                                Reference
                            </span>
                            <span class="summary-value"><?php echo $transaction['reference_code'] ?? ''; ?></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">
                                <i class="ri-money-euro-circle-line"></i>
                                Amount
                            </span>
                            <span class="summary-value"><?php echo number_format($transaction['amount_sek'] ?? 0, 2); ?>
                                SEK</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">
                                <i class="ri-exchange-line"></i>
                                Rate
                            </span>
                            <span class="summary-value">1 SEK =
                                <?php echo $transaction['exchange_rate_used'] ?? '0.0000'; ?> TRY</span>
                        </div>
                        <div class="summary-divider"></div>
                        <div class="summary-item">
                            <span class="summary-label">
                                <i class="ri-money-lira-circle-line"></i>
                                Recipient Gets
                            </span>
                            <span class="summary-value" style="color: var(--success);">
                                <?php echo number_format($transaction['amount_try'] ?? 0, 2); ?> TRY
                            </span>
                        </div>
                        <div class="summary-divider"></div>
                        <div class="summary-item">
                            <span class="summary-label">
                                <i class="ri-flag-line"></i>
                                Status
                            </span>
                            <?php 
                            $badge_status = $transaction['status'] ?? 'pending';
                            $badge_class = '';
                            $badge_icon = '';
                            switch($badge_status) {
                                case 'paid':
                                    $badge_class = 'status-paid';
                                    $badge_icon = 'ri-checkbox-circle-fill';
                                    break;
                                case 'pending':
                                    $badge_class = 'status-pending';
                                    $badge_icon = 'ri-time-fill';
                                    break;
                                case 'rejected':
                                    $badge_class = 'status-rejected';
                                    $badge_icon = 'ri-close-circle-fill';
                                    break;
                            }
                            ?>
                            <span class="status-badge <?php echo $badge_class; ?>" style="padding: 4px 12px;">
                                <i class="<?php echo $badge_icon; ?>"></i>
                                <?php echo ucfirst($badge_status); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="sidebar-card">
                    <div class="action-buttons">
                        <button onclick="window.print()" class="btn btn-outline">
                            <i class="ri-printer-line"></i>
                            Print
                        </button>
                        <button onclick="copyToClipboard('<?php echo $transaction['reference_code'] ?? ''; ?>')"
                            class="btn btn-outline">
                            <i class="ri-file-copy-line"></i>
                            Copy Ref
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Copy reference code to clipboard
    function copyToClipboard(text) {
        if (!text) {
            alert('No reference code available');
            return;
        }
        navigator.clipboard.writeText(text).then(() => {
            // Show success toast/notification
            alert('Reference code copied to clipboard!');
        }).catch(err => {
            console.error('Failed to copy: ', err);
            alert('Failed to copy reference code');
        });
    }

    // Active mobile nav
    document.addEventListener('DOMContentLoaded', function() {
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