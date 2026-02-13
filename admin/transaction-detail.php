<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$transaction_id = $_GET['id'] ?? 0;

// Get transaction details
$query = "SELECT t.*, u.full_name, u.email, u.phone, 
          u2.full_name as approved_by_name
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          LEFT JOIN users u2 ON t.approved_by = u2.id
          WHERE t.id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $transaction_id);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$transaction) {
    header('Location: transactions.php?error=not_found');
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

// Handle status update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $admin_note = cleanInput($_POST['admin_note'] ?? '');
    
    if($action == 'approve') {
        $update = "UPDATE transactions SET status = 'paid', paid_at = NOW(), admin_note = :note, approved_by = :admin WHERE id = :id";
        $stmt = $db->prepare($update);
        $stmt->bindParam(':note', $admin_note);
        $stmt->bindParam(':admin', $_SESSION['user_id']);
        $stmt->bindParam(':id', $transaction_id);
        
        if($stmt->execute()) {
            addNotification($transaction['user_id'], 'Transaction Approved', 
                          "Your transaction {$transaction['reference_code']} has been approved.", 'success');
            logActivity($_SESSION['user_id'], 'APPROVE_TRANSACTION', 'transaction', $transaction_id);
            header("Location: transaction-detail.php?id=$transaction_id&success=approved");
            exit();
        }
    } elseif($action == 'reject') {
        $update = "UPDATE transactions SET status = 'rejected', admin_note = :note, approved_by = :admin WHERE id = :id";
        $stmt = $db->prepare($update);
        $stmt->bindParam(':note', $admin_note);
        $stmt->bindParam(':admin', $_SESSION['user_id']);
        $stmt->bindParam(':id', $transaction_id);
        
        if($stmt->execute()) {
            addNotification($transaction['user_id'], 'Transaction Rejected', 
                          "Your transaction {$transaction['reference_code']} has been rejected. Reason: $admin_note", 'danger');
            logActivity($_SESSION['user_id'], 'REJECT_TRANSACTION', 'transaction', $transaction_id);
            header("Location: transaction-detail.php?id=$transaction_id&success=rejected");
            exit();
        }
    }
}

$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Transaction #<?php echo $transaction['reference_code']; ?> - Admin Dashboard</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">

    <!-- Professional Icon Libraries -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@4.1.0/fonts/remixicon.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- SweetAlert2 -->
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        -webkit-tap-highlight-color: transparent;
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
        --purple: #8b5cf6;
        --purple-light: #ede9fe;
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
        --radius-md: 18px;
        --radius-sm: 14px;
        --radius-xs: 10px;
        --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
        --shadow-2xl: 0 25px 50px -12px rgb(0 0 0 / 0.25);
    }

    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, var(--gray-50) 0%, #ffffff 100%);
        color: var(--gray-800);
        line-height: 1.5;
        margin: 0;
        padding: 0;
        min-height: 100vh;
        overflow-x: hidden;
    }

    .container {
        max-width: 1600px;
        margin: 0 auto;
        padding: 24px 32px;
    }

    /* Animated Background - Optimized for mobile */
    .bg-animation {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        overflow: hidden;
        pointer-events: none;
    }

    .bg-animation span {
        position: absolute;
        display: block;
        width: 20px;
        height: 20px;
        background: rgba(37, 99, 235, 0.03);
        animation: animate 25s linear infinite;
        bottom: -150px;
        border-radius: 50%;
    }

    @keyframes animate {
        0% {
            transform: translateY(0) rotate(0deg);
            opacity: 1;
        }

        100% {
            transform: translateY(-1000px) rotate(720deg);
            opacity: 0;
        }
    }

    /* Page Header - Mobile Optimized */
    .page-header {
        margin-bottom: 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .page-header h1 {
        font-size: clamp(24px, 5vw, 36px);
        font-weight: 800;
        background: linear-gradient(135deg, var(--gray-900), var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 6px;
        letter-spacing: -0.02em;
        line-height: 1.2;
    }

    .page-header p {
        color: var(--gray-500);
        font-size: clamp(13px, 3vw, 16px);
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .reference-badge {
        background: var(--gray-100);
        padding: 6px 14px;
        border-radius: 40px;
        font-family: monospace;
        font-size: clamp(14px, 4vw, 18px);
        font-weight: 600;
        color: var(--primary);
        border: 1px solid var(--gray-200);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .reference-badge i {
        flex-shrink: 0;
    }

    /* Back Button */
    .btn-back {
        padding: 10px 18px;
        border-radius: var(--radius-sm);
        background: white;
        color: var(--gray-600);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 500;
        font-size: 14px;
        border: 1px solid var(--gray-200);
        transition: all 0.3s ease;
        margin-bottom: 20px;
        width: fit-content;
    }

    .btn-back:hover {
        background: var(--gray-50);
        border-color: var(--primary);
        color: var(--primary);
        transform: translateX(-5px);
    }

    .btn-back i {
        font-size: 18px;
    }

    /* Action Buttons */
    .btn {
        padding: 12px 20px;
        border-radius: var(--radius-sm);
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
        white-space: nowrap;
        width: 100%;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:active {
        transform: scale(0.98);
        background: var(--primary-dark);
    }

    .btn-success {
        background: var(--success);
        color: white;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
    }

    .btn-success:active {
        transform: scale(0.98);
        background: #0f9e6a;
    }

    .btn-danger {
        background: var(--danger);
        color: white;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
    }

    .btn-danger:active {
        transform: scale(0.98);
        background: #dc2626;
    }

    .btn-outline {
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-300);
    }

    .btn-outline:active {
        background: var(--gray-100);
        transform: scale(0.98);
    }

    .btn-block {
        width: 100%;
    }

    /* Cards - Mobile Optimized */
    .card {
        background: white;
        border-radius: var(--radius-lg);
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
    }

    @media (min-width: 768px) {
        .card {
            padding: 28px;
            margin-bottom: 24px;
        }
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        flex-wrap: wrap;
        gap: 12px;
    }

    .card-header h2,
    .card-header h3 {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 700;
        font-size: clamp(16px, 4vw, 20px);
    }

    .card-header h2 i,
    .card-header h3 i {
        width: 36px;
        height: 36px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 18px;
        flex-shrink: 0;
    }

    /* Info Grid - Responsive */
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 16px;
    }

    @media (min-width: 768px) {
        .info-grid {
            gap: 24px;
        }
    }

    .info-item {
        padding: 14px;
        background: var(--gray-50);
        border-radius: var(--radius-md);
        transition: all 0.3s ease;
    }

    @media (min-width: 768px) {
        .info-item {
            padding: 16px;
        }
    }

    .info-item:active {
        background: white;
        box-shadow: var(--shadow-md);
    }

    .info-label {
        color: var(--gray-500);
        font-size: 11px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    @media (min-width: 768px) {
        .info-label {
            font-size: 13px;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
    }

    .info-value {
        font-size: 18px;
        font-weight: 700;
        color: var(--gray-800);
        line-height: 1.3;
        word-break: break-word;
    }

    .info-value-large {
        font-size: 22px;
        font-weight: 800;
    }

    @media (min-width: 768px) {
        .info-value {
            font-size: 20px;
        }

        .info-value-large {
            font-size: 28px;
        }
    }

    .info-sub {
        font-size: 12px;
        color: var(--gray-500);
        margin-top: 4px;
    }

    /* Badges */
    .badge {
        padding: 5px 12px;
        border-radius: 30px;
        font-size: 11px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    @media (min-width: 768px) {
        .badge {
            padding: 6px 14px;
            font-size: 12px;
            gap: 6px;
        }
    }

    .badge-success {
        background: var(--success-light);
        color: var(--success);
    }

    .badge-warning {
        background: var(--warning-light);
        color: var(--warning);
    }

    .badge-danger {
        background: var(--danger-light);
        color: var(--danger);
    }

    .badge-info {
        background: var(--info-light);
        color: var(--info);
    }

    .badge-purple {
        background: var(--purple-light);
        color: var(--purple);
    }

    /* Timeline - Mobile Optimized */
    .timeline {
        position: relative;
        padding-left: 30px;
    }

    @media (min-width: 768px) {
        .timeline {
            padding-left: 40px;
        }
    }

    .timeline-item {
        position: relative;
        padding-bottom: 25px;
    }

    .timeline-item:last-child {
        padding-bottom: 0;
    }

    .timeline-item::before {
        content: '';
        position: absolute;
        left: -24px;
        top: 6px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--gray-300);
        border: 2px solid white;
        box-shadow: var(--shadow-sm);
    }

    @media (min-width: 768px) {
        .timeline-item::before {
            left: -29px;
            width: 12px;
            height: 12px;
        }
    }

    .timeline-item::after {
        content: '';
        position: absolute;
        left: -20px;
        top: 24px;
        width: 2px;
        height: calc(100% - 24px);
        background: var(--gray-200);
    }

    @media (min-width: 768px) {
        .timeline-item::after {
            left: -24px;
        }
    }

    .timeline-item:last-child::after {
        display: none;
    }

    .timeline-item.completed::before {
        background: var(--success);
        box-shadow: 0 0 0 3px var(--success-light);
    }

    .timeline-item.active::before {
        background: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-soft);
        animation: pulse 2s infinite;
    }

    .timeline-item.rejected::before {
        background: var(--danger);
        box-shadow: 0 0 0 3px var(--danger-light);
    }

    .timeline-title {
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 4px;
        font-size: 14px;
    }

    @media (min-width: 768px) {
        .timeline-title {
            font-size: 15px;
        }
    }

    .timeline-date {
        font-size: 12px;
        color: var(--gray-500);
    }

    /* Receipt Card */
    .receipt-card {
        background: linear-gradient(145deg, #f8fafc, white);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-md);
        padding: 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        transition: all 0.3s ease;
        flex-wrap: wrap;
    }

    @media (min-width: 768px) {
        .receipt-card {
            padding: 20px;
            gap: 20px;
            flex-wrap: nowrap;
        }
    }

    .receipt-card:active {
        background: white;
        border-color: var(--primary-light);
        box-shadow: var(--shadow-md);
    }

    .receipt-icon {
        width: 48px;
        height: 48px;
        background: var(--primary-soft);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: var(--primary);
        flex-shrink: 0;
    }

    @media (min-width: 768px) {
        .receipt-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            font-size: 32px;
        }
    }

    .receipt-info {
        flex: 1;
        min-width: 150px;
    }

    .receipt-name {
        font-weight: 600;
        margin-bottom: 4px;
        font-size: 14px;
        word-break: break-word;
    }

    .receipt-type {
        color: var(--gray-500);
        font-size: 12px;
    }

    /* Bank Match Card */
    .bank-match-card {
        background: var(--info-light);
        border-radius: var(--radius-md);
        padding: 16px;
        border-left: 4px solid var(--info);
    }

    @media (min-width: 768px) {
        .bank-match-card {
            padding: 20px;
        }
    }

    /* Action Forms */
    .action-form {
        margin-bottom: 16px;
        padding: 16px;
        background: var(--gray-50);
        border-radius: var(--radius-md);
    }

    @media (min-width: 768px) {
        .action-form {
            margin-bottom: 20px;
            padding: 20px;
        }
    }

    .action-form:last-child {
        margin-bottom: 0;
    }

    .action-form h4 {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 14px;
        font-size: 15px;
    }

    @media (min-width: 768px) {
        .action-form h4 {
            margin-bottom: 16px;
            font-size: 16px;
        }
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        font-size: 12px;
        color: var(--gray-600);
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .form-control {
        width: 100%;
        padding: 12px 14px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        transition: all 0.3s ease;
        -webkit-appearance: none;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px var(--primary-soft);
    }

    /* Quick Actions */
    .quick-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    .quick-action-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px;
        background: var(--gray-50);
        border-radius: var(--radius-md);
        text-decoration: none;
        color: var(--gray-700);
        font-weight: 500;
        font-size: 14px;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
    }

    @media (min-width: 768px) {
        .quick-action-link {
            padding: 16px;
            gap: 12px;
        }
    }

    .quick-action-link:active {
        background: white;
        border-color: var(--primary);
        color: var(--primary);
        transform: translateX(5px);
        box-shadow: var(--shadow-md);
    }

    .quick-action-link i {
        width: 32px;
        height: 32px;
        background: white;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 16px;
        flex-shrink: 0;
    }

    @media (min-width: 768px) {
        .quick-action-link i {
            width: 36px;
            height: 36px;
            font-size: 18px;
        }
    }

    .quick-action-link span {
        flex: 1;
        word-break: break-word;
    }

    .quick-action-link i:last-child {
        width: auto;
        height: auto;
        background: none;
        color: var(--gray-400);
        margin-left: auto;
    }

    /* Alerts */
    .alert {
        padding: 14px 16px;
        border-radius: var(--radius-md);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        animation: slideIn 0.3s ease-out;
        font-size: 14px;
    }

    @media (min-width: 768px) {
        .alert {
            padding: 16px 20px;
            gap: 12px;
            font-size: 15px;
        }
    }

    .alert-success {
        background: var(--success-light);
        border-left: 4px solid var(--success);
        color: var(--success);
    }

    .alert-warning {
        background: var(--warning-light);
        border-left: 4px solid var(--warning);
        color: var(--warning);
    }

    /* Mobile Bottom Navigation - Updated from users.php */
    .mobile-bottom-nav {
        display: none;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(10px);
        padding: 12px 16px 8px;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1);
        border-top: 1px solid var(--gray-200);
        z-index: 1000;
        -webkit-backdrop-filter: blur(10px);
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
        font-size: 12px;
        padding: 8px 12px;
        border-radius: 30px;
    }

    .mobile-nav-item.active {
        color: var(--primary);
        font-weight: 600;
    }

    .mobile-nav-item i {
        font-size: 22px;
    }

    /* Layout */
    .two-column-layout {
        display: grid;
        grid-template-columns: 1fr;
        gap: 20px;
    }

    @media (min-width: 1024px) {
        .two-column-layout {
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
    }

    /* Status Badge Container */
    .status-badge-container {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    /* Responsive Utilities */
    .hide-mobile {
        display: none;
    }

    .show-mobile {
        display: block;
    }

    @media (min-width: 768px) {
        .hide-mobile {
            display: block;
        }

        .show-mobile {
            display: none;
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 80px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    /* Touch-friendly improvements */
    button,
    .btn,
    .quick-action-link,
    .mobile-nav-item {
        min-height: 44px;
        touch-action: manipulation;
    }

    input,
    select,
    textarea {
        font-size: 16px !important;
        /* Prevents zoom on iOS */
    }

    /* Animations */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-20px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @keyframes pulse {
        0% {
            box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.4);
        }

        70% {
            box-shadow: 0 0 0 8px rgba(37, 99, 235, 0);
        }

        100% {
            box-shadow: 0 0 0 0 rgba(37, 99, 235, 0);
        }
    }

    /* Print styles */
    @media print {

        .mobile-bottom-nav,
        .action-form,
        .quick-actions,
        .btn-back,
        .bg-animation {
            display: none !important;
        }

        body {
            background: white;
        }

        .card {
            break-inside: avoid;
            box-shadow: none;
            border: 1px solid #ddd;
        }
    }

    /* Small mobile devices */
    @media (max-width: 380px) {
        .container {
            padding: 16px;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .status-badge-container {
            width: 100%;
            justify-content: flex-start;
        }

        .reference-badge {
            font-size: 12px;
            padding: 5px 10px;
        }
    }

    /* Landscape orientation */
    @media (max-height: 500px) and (orientation: landscape) {
        .mobile-bottom-nav {
            display: none;
        }

        .container {
            padding-bottom: 20px;
        }
    }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <?php for($i = 0; $i < 10; $i++): // Reduced for mobile performance ?>
        <span
            style="left: <?php echo rand(0, 100); ?>%; animation-duration: <?php echo rand(15, 30); ?>s; animation-delay: <?php echo rand(0, 10); ?>s;"></span>
        <?php endfor; ?>
    </div>

    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <!-- Mobile Bottom Navigation - Updated from users.php with active state for transactions -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item active">
                <i class="ri-swap-line"></i>
                <span>Transactions</span>
            </a>
            <a href="users.php" class="mobile-nav-item">
                <i class="ri-user-settings-line"></i>
                <span>Users</span>
            </a>
            <a href="rates.php" class="mobile-nav-item">
                <i class="ri-exchange-line"></i>
                <span>Rates</span>
            </a>
        </div>
    </div>

    <div class="container" style="padding-bottom: 80px;">
        <!-- Back Button -->
        <a href="transactions.php" class="btn-back" data-aos="fade-right">
            <i class="ri-arrow-left-line"></i>
            <span class="hide-mobile">Back to Transactions</span>
            <span class="show-mobile">Back</span>
        </a>

        <!-- Success Alerts -->
        <?php if($success == 'approved'): ?>
        <div class="alert alert-success" data-aos="fade-right">
            <i class="ri-checkbox-circle-line"></i>
            <div>
                <strong>Transaction approved!</strong>
                <span class="hide-mobile"> The user has been notified.</span>
            </div>
        </div>
        <?php elseif($success == 'rejected'): ?>
        <div class="alert alert-warning" data-aos="fade-right">
            <i class="ri-error-warning-line"></i>
            <div>
                <strong>Transaction rejected.</strong>
                <span class="hide-mobile"> The user has been notified.</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div>
                <h1>
                    <i class="ri-swap-line" style="margin-right: 8px;"></i>
                    Transaction
                </h1>
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <p>
                        <i class="ri-file-copy-line"></i>
                        Reference:
                    </p>
                    <span class="reference-badge">
                        <i class="ri-hashtag"></i>
                        <?php echo $transaction['reference_code']; ?>
                    </span>
                </div>
            </div>
            <div class="status-badge-container">
                <?php 
                    $status_badge = '';
                    $status_icon = '';
                    switch($transaction['status']) {
                        case 'paid':
                            $status_badge = 'badge-success';
                            $status_icon = 'ri-checkbox-circle-line';
                            break;
                        case 'pending':
                            $status_badge = 'badge-warning';
                            $status_icon = 'ri-time-line';
                            break;
                        case 'rejected':
                            $status_badge = 'badge-danger';
                            $status_icon = 'ri-close-circle-line';
                            break;
                    }
                ?>
                <span class="badge <?php echo $status_badge; ?>" style="font-size: 13px; padding: 6px 14px;">
                    <i class="<?php echo $status_icon; ?>"></i>
                    <?php echo ucfirst($transaction['status']); ?>
                </span>

                <?php if($transaction['status'] == 'paid' && $transaction['paid_at']): ?>
                <span class="badge badge-info hide-mobile" style="font-size: 13px; padding: 6px 14px;">
                    <i class="ri-calendar-check-line"></i>
                    <?php echo date('d M H:i', strtotime($transaction['paid_at'])); ?>
                </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Two Column Layout -->
        <div class="two-column-layout">
            <!-- Left Column - Main Details -->
            <div>
                <!-- Transaction Information Card -->
                <div class="card" data-aos="fade-up">
                    <div class="card-header">
                        <h2>
                            <i class="ri-exchange-line"></i>
                            Transaction Info
                        </h2>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-bank-line"></i>
                                Sent (SEK)
                            </div>
                            <div class="info-value info-value-large" style="color: var(--primary);">
                                <?php echo number_format($transaction['amount_sek'], 2); ?> SEK
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-bank-line"></i>
                                Receive (TRY)
                            </div>
                            <div class="info-value info-value-large" style="color: var(--success);">
                                <?php echo number_format($transaction['amount_try'], 2); ?> TRY
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-percent-line"></i>
                                Rate
                            </div>
                            <div class="info-value">
                                1 SEK = <?php echo $transaction['exchange_rate_used']; ?> TRY
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-calendar-line"></i>
                                Date
                            </div>
                            <div class="info-value">
                                <?php echo date('d M Y', strtotime($transaction['created_at'])); ?>
                            </div>
                            <div class="info-sub">
                                <?php echo date('H:i', strtotime($transaction['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sender Information Card -->
                <div class="card" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header">
                        <h2>
                            <i class="ri-bank-card-line"></i>
                            Sender Info
                        </h2>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-user-line"></i>
                                Name
                            </div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($transaction['sender_name']); ?>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-bank-line"></i>
                                Bank
                            </div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($transaction['bank_name']); ?>
                            </div>
                        </div>

                        <div class="info-item" style="grid-column: 1/-1;">
                            <div class="info-label">
                                <i class="ri-barcode-line"></i>
                                Account
                            </div>
                            <div class="info-value" style="font-family: monospace; font-size: 16px;">
                                <?php echo htmlspecialchars($transaction['account_number']); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Information Card -->
                <div class="card" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header">
                        <h2>
                            <i class="ri-user-settings-line"></i>
                            User Info
                        </h2>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-user-line"></i>
                                Name
                            </div>
                            <div class="info-value">
                                <?php echo htmlspecialchars($transaction['full_name']); ?>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-mail-line"></i>
                                Email
                            </div>
                            <div class="info-value" style="font-size: 14px; word-break: break-all;">
                                <a href="mailto:<?php echo $transaction['email']; ?>"
                                    style="color: var(--primary); text-decoration: none;">
                                    <?php echo htmlspecialchars($transaction['email']); ?>
                                </a>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-phone-line"></i>
                                Phone
                            </div>
                            <div class="info-value" style="font-size: 15px;">
                                <?php echo htmlspecialchars($transaction['phone'] ?: 'Not provided'); ?>
                            </div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">
                                <i class="ri-user-line"></i>
                                ID
                            </div>
                            <div class="info-value">
                                #<?php echo $transaction['user_id']; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Receipt Card -->
                <?php if(!empty($transaction['receipt_data'])): ?>
                <div class="card" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-header">
                        <h2>
                            <i class="ri-file-paper-line"></i>
                            Receipt
                        </h2>
                    </div>

                    <div class="receipt-card">
                        <div class="receipt-icon">
                            <i class="ri-file-pdf-line"></i>
                        </div>
                        <div class="receipt-info">
                            <div class="receipt-name">
                                <?php echo htmlspecialchars($transaction['receipt_name'] ?? 'receipt.pdf'); ?>
                            </div>
                            <div class="receipt-type">
                                <i class="ri-file-line"></i>
                                <?php echo htmlspecialchars($transaction['receipt_type'] ?? 'PDF Document'); ?>
                            </div>
                        </div>
                        <a href="receipt.php?id=<?php echo $transaction['id']; ?>" class="btn btn-primary"
                            target="_blank" style="width: auto; padding: 10px 16px;">
                            <i class="ri-eye-line"></i>
                            <span class="hide-mobile">View</span>
                        </a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Bank Match Information Card -->
                <?php if($bank_match): ?>
                <div class="card" data-aos="fade-up" data-aos-delay="400">
                    <div class="card-header">
                        <h2>
                            <i class="ri-bank-line"></i>
                            Bank Match
                        </h2>
                        <span class="badge badge-success">
                            <i class="ri-check-line"></i>
                            Matched
                        </span>
                    </div>

                    <div class="bank-match-card">
                        <div class="info-grid" style="grid-template-columns: 1fr 1fr;">
                            <div class="info-item" style="background: transparent; padding: 8px 0;">
                                <div class="info-label">
                                    <i class="ri-calendar-line"></i>
                                    Date
                                </div>
                                <div class="info-value" style="font-size: 15px;">
                                    <?php echo date('d M Y', strtotime($bank_match['transaction_date'])); ?>
                                </div>
                            </div>

                            <div class="info-item" style="background: transparent; padding: 8px 0;">
                                <div class="info-label">
                                    <i class="ri-bank-line"></i>
                                    Amount
                                </div>
                                <div class="info-value" style="font-size: 15px;">
                                    <?php echo number_format($bank_match['amount'], 2); ?> SEK
                                </div>
                            </div>

                            <div class="info-item" style="background: transparent; padding: 8px 0; grid-column: 1/-1;">
                                <div class="info-label">
                                    <i class="ri-file-list-line"></i>
                                    Statement
                                </div>
                                <div class="info-value" style="font-size: 14px;">
                                    <?php echo $bank_match['file_name']; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Admin Notes Card -->
                <?php if($transaction['admin_note']): ?>
                <div class="card" data-aos="fade-up" data-aos-delay="500">
                    <div class="card-header">
                        <h2>
                            <i class="ri-sticky-note-line"></i>
                            Notes
                        </h2>
                    </div>

                    <div
                        style="background: var(--warning-light); padding: 16px; border-radius: var(--radius-md); border-left: 4px solid var(--warning);">
                        <div
                            style="color: var(--gray-700); line-height: 1.6; margin-bottom: 10px; font-size: 14px; word-break: break-word;">
                            <?php echo nl2br(htmlspecialchars($transaction['admin_note'])); ?>
                        </div>
                        <?php if($transaction['approved_by_name']): ?>
                        <div
                            style="display: flex; align-items: center; gap: 6px; color: var(--gray-500); font-size: 12px; border-top: 1px solid rgba(245, 158, 11, 0.2); padding-top: 10px;">
                            <i class="ri-user-line"></i>
                            <?php echo $transaction['approved_by_name']; ?>,
                            <?php echo date('d M H:i', strtotime($transaction['paid_at'] ?: $transaction['updated_at'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right Column - Sidebar -->
            <div>
                <!-- Action Card (for pending transactions) -->
                <?php if($transaction['status'] == 'pending'): ?>
                <div class="card" data-aos="fade-left" style="border: 2px solid var(--warning);">
                    <div class="card-header">
                        <h3>
                            <i class="ri-flashlight-line"></i>
                            Take Action
                        </h3>
                    </div>

                    <!-- Approve Form -->
                    <div class="action-form">
                        <h4 style="color: var(--success);">
                            <i class="ri-checkbox-circle-line"></i>
                            Approve
                        </h4>
                        <form method="POST" onsubmit="return confirmAction('approve')">
                            <input type="hidden" name="action" value="approve">
                            <div class="form-group">
                                <label>
                                    <i class="ri-pencil-line"></i>
                                    Note (Optional)
                                </label>
                                <textarea name="admin_note" class="form-control" rows="2"
                                    placeholder="Add a note..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="ri-check-line"></i>
                                Approve
                            </button>
                        </form>
                    </div>

                    <!-- Reject Form -->
                    <div class="action-form" style="margin-bottom: 0;">
                        <h4 style="color: var(--danger);">
                            <i class="ri-close-circle-line"></i>
                            Reject
                        </h4>
                        <form method="POST" onsubmit="return confirmAction('reject')">
                            <input type="hidden" name="action" value="reject">
                            <div class="form-group">
                                <label>
                                    <i class="ri-error-warning-line"></i>
                                    Reason <span style="color: var(--danger);">*</span>
                                </label>
                                <textarea name="admin_note" class="form-control" rows="2"
                                    placeholder="Reason for rejection..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger">
                                <i class="ri-close-line"></i>
                                Reject
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Timeline Card -->
                <div class="card" data-aos="fade-left" data-aos-delay="100">
                    <div class="card-header">
                        <h3>
                            <i class="ri-timeline-line"></i>
                            Timeline
                        </h3>
                    </div>

                    <div class="timeline">
                        <!-- Created -->
                        <div class="timeline-item completed">
                            <div class="timeline-title">
                                <i class="ri-add-line" style="margin-right: 4px;"></i>
                                Created
                            </div>
                            <div class="timeline-date">
                                <?php echo date('d M H:i', strtotime($transaction['created_at'])); ?>
                            </div>
                        </div>

                        <!-- Paid/Approved -->
                        <?php if($transaction['paid_at']): ?>
                        <div class="timeline-item completed">
                            <div class="timeline-title" style="color: var(--success);">
                                <i class="ri-check-line" style="margin-right: 4px;"></i>
                                Approved
                            </div>
                            <div class="timeline-date">
                                <?php echo date('d M H:i', strtotime($transaction['paid_at'])); ?>
                            </div>
                        </div>
                        <?php elseif($transaction['status'] == 'pending'): ?>
                        <div class="timeline-item active">
                            <div class="timeline-title" style="color: var(--primary);">
                                <i class="ri-time-line" style="margin-right: 4px;"></i>
                                Awaiting Approval
                            </div>
                            <div class="timeline-date">
                                Pending review
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Rejected -->
                        <?php if($transaction['status'] == 'rejected'): ?>
                        <div class="timeline-item rejected">
                            <div class="timeline-title" style="color: var(--danger);">
                                <i class="ri-close-line" style="margin-right: 4px;"></i>
                                Rejected
                            </div>
                            <div class="timeline-date">
                                <?php echo date('d M H:i', strtotime($transaction['updated_at'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions Card -->
                <div class="card" data-aos="fade-left" data-aos-delay="200">
                    <div class="card-header">
                        <h3>
                            <i class="ri-link"></i>
                            Quick Actions
                        </h3>
                    </div>

                    <div class="quick-actions">
                        <a href="user-transactions.php?user_id=<?php echo $transaction['user_id']; ?>"
                            class="quick-action-link">
                            <i class="ri-user-line"></i>
                            <span>User Transactions</span>
                            <i class="ri-arrow-right-line"></i>
                        </a>

                        <a href="mailto:<?php echo $transaction['email']; ?>" class="quick-action-link">
                            <i class="ri-mail-line"></i>
                            <span>Email Customer</span>
                            <i class="ri-arrow-right-line"></i>
                        </a>

                        <?php if(!$bank_match && $transaction['status'] == 'pending'): ?>
                        <a href="reconcile.php?search=<?php echo $transaction['reference_code']; ?>"
                            class="quick-action-link">
                            <i class="ri-bank-line"></i>
                            <span>Find in Bank</span>
                            <i class="ri-arrow-right-line"></i>
                        </a>
                        <?php endif; ?>

                        <a href="transactions.php" class="quick-action-link">
                            <i class="ri-list-check"></i>
                            <span>All Transactions</span>
                            <i class="ri-arrow-right-line"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS with mobile settings
    AOS.init({
        duration: 600,
        once: true,
        offset: 50,
        disable: window.innerWidth < 768 ? true : false // Disable on mobile for performance
    });

    // Confirmation Dialogs
    function confirmAction(action) {
        let title = action === 'approve' ? 'Approve Transaction?' : 'Reject Transaction?';
        let text = action === 'approve' ?
            'Are you sure you want to approve this transaction?' :
            'Are you sure you want to reject this transaction?';
        let icon = action === 'approve' ? 'question' : 'warning';
        let confirmButtonColor = action === 'approve' ? '#10b981' : '#ef4444';

        return new Promise((resolve) => {
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: confirmButtonColor,
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, proceed',
                cancelButtonText: 'Cancel',
                background: '#ffffff',
                padding: '1rem',
                width: window.innerWidth < 768 ? '90%' : '500px',
                customClass: {
                    popup: 'animated fadeInDown',
                    title: 'swal-title',
                    content: 'swal-content'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    resolve(true);
                } else {
                    event.preventDefault();
                    resolve(false);
                }
            });
        });
    }

    // Add confirmation to forms
    document.querySelectorAll('form[onsubmit*="confirmAction"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const action = this.querySelector('input[name="action"]').value;
            confirmAction(action).then(confirmed => {
                if (confirmed) {
                    this.submit();
                }
            });
        });
    });

    // Auto-dismiss alerts
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 4000);

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            window.location.href = 'transactions.php';
        }
    });

    // Touch optimizations
    document.addEventListener('touchstart', function() {}, {
        passive: true
    });

    // Handle orientation change
    window.addEventListener('orientationchange', function() {
        setTimeout(() => {
            window.scrollTo(0, 0);
        }, 100);
    });
    </script>

    <style>
    /* SweetAlert2 mobile optimizations */
    .swal-title {
        font-size: clamp(16px, 4vw, 20px) !important;
    }

    .swal-content {
        font-size: clamp(13px, 3.5vw, 16px) !important;
    }

    .swal2-popup {
        margin: 10px !important;
    }
    </style>
</body>

</html>