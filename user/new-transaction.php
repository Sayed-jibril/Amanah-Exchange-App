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

// Check if user is approved
if($user['status'] != 'active') {
    header('Location: dashboard.php?error=pending');
    exit();
}

// Get current rate
$current_rate = getCurrentExchangeRate();

// Get min/max amounts from settings
$min_amount = getSetting('min_transaction_amount', 100);
$max_amount = getSetting('max_transaction_amount', 50000);

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sender_name = cleanInput($_POST['sender_name']);
    $bank_name = cleanInput($_POST['bank_name']);
    $account_number = cleanInput($_POST['account_number']);
    $amount_sek = floatval($_POST['amount_sek']);
    
    // Validation
    $errors = [];
    
    if(empty($sender_name)) $errors[] = 'Sender name is required';
    if(empty($bank_name)) $errors[] = 'Bank name is required';
    if(empty($account_number)) $errors[] = 'Account number is required';
    if($amount_sek < $min_amount) $errors[] = "Minimum amount is $min_amount SEK";
    if($amount_sek > $max_amount) $errors[] = "Maximum amount is $max_amount SEK";
    
    if(empty($errors)) {
        $amount_try = $amount_sek * $current_rate;
        $reference_code = generateReferenceCode();
        
        // Handle receipt upload if provided
        $receipt_data = null;
        $receipt_type = null;
        $receipt_name = null;

        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] == 0) {
            
            // Validate size (5MB max)
            if ($_FILES['receipt']['size'] > 5 * 1024 * 1024) {
                $errors[] = "File size must be less than 5MB";
            } else {
                $receipt_data = file_get_contents($_FILES['receipt']['tmp_name']);
                $receipt_type = $_FILES['receipt']['type'];
                $receipt_name = $_FILES['receipt']['name'];
            }
        }
        
        // Insert transaction
        $query = "INSERT INTO transactions 
                  (user_id, sender_name, bank_name, account_number,
                   amount_sek, exchange_rate_used, amount_try, reference_code,
                   receipt_data, receipt_type, receipt_name)
                  VALUES 
                  (:user_id, :sender, :bank, :account,
                   :sek, :rate, :try, :ref,
                   :receipt_data, :receipt_type, :receipt_name)";

        $stmt = $db->prepare($query);

        $stmt->bindParam(':user_id', $user['id']);
        $stmt->bindParam(':sender', $sender_name);
        $stmt->bindParam(':bank', $bank_name);
        $stmt->bindParam(':account', $account_number);
        $stmt->bindParam(':sek', $amount_sek);
        $stmt->bindParam(':rate', $current_rate);
        $stmt->bindParam(':try', $amount_try);
        $stmt->bindParam(':ref', $reference_code);
        $stmt->bindParam(':receipt_data', $receipt_data, PDO::PARAM_LOB);
        $stmt->bindParam(':receipt_type', $receipt_type);
        $stmt->bindParam(':receipt_name', $receipt_name);
        
        if($stmt->execute()) {
            $transaction_id = $db->lastInsertId();
            addNotification($user['id'], 'Transaction Created', 
                          "Your transaction #$reference_code has been created and is pending approval.", 'info');
            
            $success = true;
            
            // Store transaction details for SweetAlert
            $transaction_details = [
                'reference_code' => $reference_code,
                'amount_sek' => $amount_sek,
                'amount_try' => $amount_try,
                'current_rate' => $current_rate
            ];
            
            // Clear POST data
            $_POST = [];
        } else {
            $error = 'Failed to create transaction. Please try again.';
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Get user's recent banks for quick select
$query = "SELECT DISTINCT bank_name, account_number FROM transactions 
          WHERE user_id = :user_id 
          ORDER BY created_at DESC LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$recent_banks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>New Transaction - Exchange System</title>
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

    <!-- Canvas Confetti for celebration effect -->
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
        align-items: center;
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

    .rate-indicator {
        background: linear-gradient(145deg, var(--primary-soft), white);
        padding: 12px 24px;
        border-radius: 40px;
        display: flex;
        align-items: center;
        gap: 12px;
        border: 1px solid var(--gray-200);
        box-shadow: var(--shadow-md);
    }

    .rate-indicator i {
        font-size: 24px;
        color: var(--primary);
    }

    .rate-info {
        display: flex;
        flex-direction: column;
    }

    .rate-label {
        font-size: 12px;
        color: var(--gray-500);
        font-weight: 500;
    }

    .rate-value {
        font-weight: 700;
        color: var(--gray-800);
    }

    /* Alert Messages */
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

    /* Specific style for the Recipient Gets field */
    #amount_try_input {
        padding-left: 12px;
        /* space from left border */
        padding-right: 12px;
        /* reduce right padding so text is not shifted */
        text-align: left;
        /* force left alignment */
    }

    /* Keep the suffix at the right */
    #amount_try .input-suffix {
        right: 12px;
        /* position suffix closer to the right border */
    }


    .alert-danger {
        background: linear-gradient(145deg, var(--danger-light), #ffffff);
        border-left-color: var(--danger);
        color: var(--danger);
    }

    .alert-success {
        background: linear-gradient(145deg, var(--success-light), #ffffff);
        border-left-color: var(--success);
        color: var(--success);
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
    .transaction-layout {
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
        overflow: hidden;
        border: 1px solid var(--gray-200);
    }

    .card-header {
        padding: 28px 32px;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .card-header i {
        font-size: 28px;
        color: var(--primary);
    }

    .card-header h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .card-body {
        padding: 32px;
    }

    .form-section {
        margin-bottom: 32px;
    }

    .form-section:last-child {
        margin-bottom: 0;
    }

    .section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 20px;
    }

    .section-title i {
        font-size: 20px;
        color: var(--primary);
    }

    .section-title h3 {
        font-size: 18px;
        font-weight: 600;
        color: var(--gray-800);
        margin: 0;
    }

    .form-group {
        margin-bottom: 20px;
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

    /* Special styling for Amount (SEK) field - keeps icon and text on same line */
    #amount_sek.form-control {
        flex: 1;
        padding: 14px 16px 14px 12px;
    }

    /* ORIGINAL STYLING FOR RECIPIENT GETS (TRY) FIELD - KEPT EXACTLY AS IT WAS */
    .form-control.readonly {
        width: 100%;
        padding: 14px 16px 14px 48px;
        border: 1px solid var(--gray-300);
        border-radius: var(--radius-sm);
        font-size: 15px;
        background: var(--gray-50);
        border-color: var(--gray-200);
        color: var(--success);
        font-weight: 700;
        padding-right: 70px;
    }

    .input-suffix {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray-500);
        font-size: 14px;
        font-weight: 500;
    }

    /* Override for TRY field container - keep original positioning */
    #amount_try.input-wrapper {
        position: relative;
        display: block;
        border: 1px solid var(--gray-300);
        border-radius: var(--radius-sm);
        background: white;
        transition: all 0.3s ease;
        width: 100%;
    }

    #amount_try.input-wrapper .input-icon {
        position: absolute;
        left: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray-400);
        font-size: 18px;
        padding: 0;
    }

    .help-text {
        font-size: 12px;
        color: var(--gray-500);
        margin-top: 6px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .help-text i {
        font-size: 14px;
    }

    /* Amount Grid */
    .amount-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    /* Upload Area */
    .upload-area {
        border: 2px dashed var(--gray-300);
        border-radius: var(--radius-md);
        padding: 32px;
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
        font-size: 32px;
        color: var(--primary);
        margin-bottom: 12px;
    }

    .upload-text {
        font-weight: 600;
        color: var(--gray-700);
        margin-bottom: 4px;
    }

    .upload-hint {
        font-size: 12px;
        color: var(--gray-500);
    }

    .file-info {
        margin-top: 16px;
        padding: 12px;
        background: var(--primary-soft);
        border-radius: var(--radius-sm);
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        color: var(--gray-700);
    }

    /* Terms Checkbox - EXACTLY like profile page */
    .terms-checkbox {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin: 24px 0;
        padding: 20px;
        background: var(--gray-50);
        border-radius: var(--radius-sm);
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .terms-checkbox:hover {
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

    .terms-text {
        flex: 1;
        font-size: 14px;
        color: var(--gray-600);
    }

    .terms-text a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 600;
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
        width: 100%;
        padding: 16px;
        font-size: 16px;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(37, 99, 235, 0.3);
    }

    .btn-block {
        width: 100%;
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

    .rate-card {
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
    }

    .rate-card-content {
        padding: 28px;
        text-align: center;
    }

    .rate-card-icon {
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

    .rate-card-title {
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
        opacity: 0.9;
        margin-bottom: 8px;
    }

    .rate-card-value {
        font-size: 36px;
        font-weight: 800;
        margin-bottom: 8px;
    }

    .rate-card-update {
        font-size: 12px;
        opacity: 0.8;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .info-card {
        padding: 24px;
    }

    .info-card h4 {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 20px;
    }

    .info-list {
        list-style: none;
    }

    .info-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid var(--gray-100);
    }

    .info-item:last-child {
        border-bottom: none;
    }

    .info-item i {
        width: 24px;
        height: 24px;
        background: var(--primary-soft);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 14px;
    }

    .info-item span {
        color: var(--gray-600);
        font-size: 14px;
    }

    .support-card {
        background: linear-gradient(145deg, var(--gray-900), var(--gray-800));
        color: white;
    }

    .support-content {
        padding: 28px;
        text-align: center;
    }

    .support-icon {
        font-size: 48px;
        margin-bottom: 16px;
    }

    .support-title {
        font-size: 20px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .support-text {
        font-size: 14px;
        opacity: 0.9;
        margin-bottom: 20px;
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

    /* Datalist styling */
    datalist {
        display: none;
    }

    /* SweetAlert2 Custom Styles */
    .swal2-popup {
        border-radius: 24px !important;
        padding: 2em !important;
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
    }

    @media screen and (max-width: 1024px) {
        .transaction-layout {
            grid-template-columns: 1fr 300px;
            gap: 24px;
        }

        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .rate-indicator {
            width: 100%;
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 90px;
        }

        .transaction-layout {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .page-header {
            margin-bottom: 24px;
        }

        .header-title h1 {
            font-size: 28px;
        }

        .card-body {
            padding: 24px;
        }

        .card-header {
            padding: 24px;
        }

        .amount-grid {
            grid-template-columns: 1fr;
            gap: 16px;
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

        /* Keep TRY field styling consistent on mobile */
        .form-control.readonly {
            padding: 12px 16px 12px 40px;
            padding-right: 70px;
        }

        #amount_try.input-wrapper .input-icon {
            left: 14px;
            font-size: 16px;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
        }

        .header-title h1 {
            font-size: 24px;
        }

        .card-body {
            padding: 20px;
        }

        .card-header {
            padding: 20px;
        }

        .rate-card-value {
            font-size: 28px;
        }

        .rate-card-icon {
            width: 60px;
            height: 60px;
            font-size: 26px;
        }

        .upload-area {
            padding: 24px;
        }

        .terms-checkbox {
            flex-direction: column;
            align-items: flex-start;
        }

        .back-link {
            padding: 8px 12px;
        }

        .form-control {
            padding: 12px 14px 12px 8px;
        }

        .input-icon {
            padding-left: 12px;
        }

        /* Keep TRY field styling consistent on small mobile */
        .form-control.readonly {
            padding: 12px 14px 12px 36px;
            padding-right: 70px;
        }

        #amount_try.input-wrapper .input-icon {
            left: 12px;
            font-size: 15px;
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
            <a href="new-transaction.php" class="mobile-nav-item active">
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
        <!-- Back Navigation -->
        <div class="back-navigation">
            <a href="dashboard.php" class="back-link">
                <i class="ri-arrow-left-line"></i>
                Dashboard
            </a>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <div class="header-title">
                <h1>New Transfer</h1>
                <div class="header-subtitle">
                    <i class="ri-exchange-line"></i>
                    Send money from SEK to TRY
                </div>
            </div>
            <div class="rate-indicator">
                <i class="ri-money-lira-circle-line"></i>
                <div class="rate-info">
                    <span class="rate-label">Current Rate</span>
                    <span class="rate-value">1 SEK = <?php echo number_format($current_rate, 4); ?> TRY</span>
                </div>
            </div>
        </div>

        <!-- Alert Messages (only for errors now) -->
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

        <!-- Main Transaction Layout -->
        <div class="transaction-layout">
            <!-- Main Form -->
            <div class="form-card">
                <div class="card-header">
                    <i class="ri-send-plane-fill"></i>
                    <h2>Transfer Details</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data" id="transactionForm">
                        <!-- Sender Information -->
                        <div class="form-section">
                            <div class="section-title">
                                <i class="ri-user-line"></i>
                                <h3>Sender Information</h3>
                            </div>

                            <div class="form-group">
                                <label for="sender_name">Full Name</label>
                                <div class="input-wrapper">
                                    <i class="ri-user-3-line input-icon"></i>
                                    <input type="text" id="sender_name" name="sender_name" required
                                        value="<?php echo $_POST['sender_name'] ?? $user['full_name']; ?>"
                                        placeholder="Enter sender's full name" class="form-control">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="bank_name">Bank Name</label>
                                <div class="input-wrapper">
                                    <i class="ri-bank-line input-icon"></i>
                                    <input type="text" id="bank_name" name="bank_name" required
                                        value="<?php echo $_POST['bank_name'] ?? ''; ?>"
                                        placeholder="e.g., Swedbank, SEB" class="form-control" list="recent_banks">
                                    <datalist id="recent_banks">
                                        <?php foreach($recent_banks as $bank): ?>
                                        <option value="<?php echo htmlspecialchars($bank['bank_name']); ?>">
                                            <?php endforeach; ?>
                                    </datalist>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="account_number">Account Number</label>
                                <div class="input-wrapper">
                                    <i class="ri-bank-card-line input-icon"></i>
                                    <input type="text" id="account_number" name="account_number" required
                                        value="<?php echo $_POST['account_number'] ?? ''; ?>"
                                        placeholder="Enter account number" class="form-control">
                                </div>
                            </div>
                        </div>

                        <!-- Amount Information -->
                        <div class="form-section">
                            <div class="section-title">
                                <i class="ri-money-dollar-circle-line"></i>
                                <h3>Amount Information</h3>
                            </div>

                            <div class="amount-grid">
                                <div class="form-group">
                                    <label for="amount_sek">Amount (SEK)</label>
                                    <div class="input-wrapper">
                                        <i class="ri-money-euro-circle-line input-icon"></i>
                                        <input type="number" id="amount_sek" name="amount_sek" required step="0.01"
                                            min="<?php echo $min_amount; ?>" max="<?php echo $max_amount; ?>"
                                            value="<?php echo $_POST['amount_sek'] ?? ''; ?>" placeholder="0.00"
                                            class="form-control" oninput="calculateTRY()">
                                    </div>
                                    <div class="help-text">
                                        <i class="ri-information-line"></i>
                                        Min: <?php echo number_format($min_amount, 0); ?> SEK,
                                        Max: <?php echo number_format($max_amount, 0); ?> SEK
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="amount_try_input">Recipient Gets (TRY)</label>

                                    <div class="input-wrapper result-field">
                                        <input type="text" id="amount_try_input" name="amount_try" readonly
                                            placeholder="0.00" class="form-control readonly"
                                            data-rate="<?php echo $current_rate; ?>">

                                    </div>

                                    <div class="help-text">
                                        <i class="ri-exchange-line"></i>
                                        Rate: 1 SEK = <?php echo $current_rate; ?> TRY
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Receipt Upload -->
                        <div class="form-section">
                            <div class="section-title">
                                <i class="ri-file-upload-line"></i>
                                <h3>Payment Receipt</h3>
                            </div>

                            <div class="form-group">
                                <label>Upload Receipt</label>
                                <div class="upload-area" onclick="document.getElementById('receipt').click()">
                                    <div class="upload-icon">
                                        <i class="ri-upload-cloud-2-line"></i>
                                    </div>
                                    <div class="upload-text">Click to upload payment receipt</div>
                                    <div class="upload-hint">PDF, JPG, PNG (Max 5MB)</div>
                                    <input type="file" id="receipt" name="receipt" accept=".pdf,.jpg,.jpeg,.png"
                                        style="display: none;">
                                </div>
                                <div id="fileInfo" class="file-info" style="display: none;">
                                    <i class="ri-file-pdf-line"></i>
                                    <span id="fileName"></span>
                                    <i class="ri-close-line" style="margin-left: auto; cursor: pointer;"
                                        onclick="clearFile()"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Terms and Submit -->
                        <div class="terms-checkbox" onclick="toggleCheckbox()">
                            <div class="checkbox-custom" id="checkboxCustom">
                                <i class="ri-check-line"></i>
                            </div>
                            <input type="checkbox" id="terms" required style="display: none;" checked>
                            <div class="terms-text">
                                I confirm that the information provided is correct and I agree to the
                                <a href="#" onclick="event.stopPropagation()">terms and conditions</a>.
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                            <i class="ri-send-plane-line"></i>
                            Create Transaction
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <!-- Exchange Rate Card -->
                <div class="sidebar-card rate-card">
                    <div class="rate-card-content">
                        <div class="rate-card-icon">
                            <i class="ri-exchange-cny-fill"></i>
                        </div>
                        <div class="rate-card-title">Exchange Rate</div>
                        <div class="rate-card-value">1 SEK = <?php echo number_format($current_rate, 4); ?> TRY</div>
                        <div class="rate-card-update">
                            <i class="ri-time-line"></i>
                            Updated: <?php echo date('d/m/Y H:i'); ?>
                        </div>
                    </div>
                </div>

                <!-- How It Works Card -->
                <div class="sidebar-card">
                    <div class="info-card">
                        <h4>
                            <i class="ri-information-line" style="color: var(--primary);"></i>
                            How It Works
                        </h4>
                        <ul class="info-list">
                            <li class="info-item">
                                <i class="ri-user-line"></i>
                                <span>Fill in sender details</span>
                            </li>
                            <li class="info-item">
                                <i class="ri-money-dollar-circle-line"></i>
                                <span>Enter amount in SEK</span>
                            </li>
                            <li class="info-item">
                                <i class="ri-file-upload-line"></i>
                                <span>Upload payment receipt (optional)</span>
                            </li>
                            <li class="info-item">
                                <i class="ri-time-line"></i>
                                <span>Wait for confirmation</span>
                            </li>
                            <li class="info-item">
                                <i class="ri-checkbox-circle-line"></i>
                                <span>Money sent to TRY account</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Support Card -->
                <div class="sidebar-card support-card">
                    <div class="support-content">
                        <div class="support-icon">
                            <i class="ri-customer-service-2-fill"></i>
                        </div>
                        <div class="support-title">Need Help?</div>
                        <div class="support-text">Our support team is available 24/7 to assist you</div>
                        <a href="support.php" class="btn btn-support">
                            <i class="ri-headphone-line"></i>
                            Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if(isset($success) && $success === true && isset($transaction_details)): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Trigger confetti celebration
        confetti({
            particleCount: 150,
            spread: 70,
            origin: {
                y: 0.6
            },
            colors: ['#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6']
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
                colors: ['#f59e0b', '#ef4444']
            });
        }, 200);

        // Show SweetAlert
        Swal.fire({
            icon: 'success',
            title: 'Transaction Created Successfully!',
            html: `
                <div style="text-align: center;">
                    <!-- Premium Reference Code Card -->
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                                padding: 20px;
                                border-radius: 16px;
                                margin: 15px 0 20px 0;
                                box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);">
                        <div style="font-size: 12px; color: #e0e7ff; margin-bottom: 5px; letter-spacing: 1px; text-transform: uppercase;">
                            Reference Code
                        </div>
                        <div style="font-size: 28px; font-weight: 700; color: white; letter-spacing: 3px; font-family: monospace; word-break: break-all;">
                            <?php echo $transaction_details['reference_code']; ?>
                        </div>
                    </div>

                    <!-- Transaction Summary Card -->
                    <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px dashed #cbd5e1;">
                            <span style="color: #64748b; font-size: 14px;">Amount Sent:</span>
                            <span style="font-weight: 700; color: #1e293b; font-size: 16px;">
                                <?php echo number_format($transaction_details['amount_sek'], 2); ?> SEK
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px dashed #cbd5e1;">
                            <span style="color: #64748b; font-size: 14px;">Exchange Rate:</span>
                            <span style="font-weight: 600; color: #2563eb; font-size: 16px;">
                                1 SEK = <?php echo number_format($transaction_details['current_rate'], 4); ?> TRY
                            </span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 4px;">
                            <span style="color: #64748b; font-size: 14px;">Recipient Gets:</span>
                            <span style="font-weight: 800; color: #059669; font-size: 22px;">
                                <?php echo number_format($transaction_details['amount_try'], 2); ?> TRY
                            </span>
                        </div>
                    </div>

                    <!-- Verification Status Card -->
                    <div style="background: #fff7ed; border-radius: 12px; padding: 15px; margin: 20px 0; border-left: 4px solid #f97316; text-align: left;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="ri-time-line" style="color: #c2410c; font-size: 20px;"></i>
                            <div>
                                <span style="color: #7b341e; font-weight: 600; font-size: 14px; display: block; margin-bottom: 4px;">
                                    Pending Verification
                                </span>
                                <span style="color: #9a3412; font-size: 13px;">
                                    Your transaction has been submitted and is awaiting approval. You will receive a notification once verified.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <button onclick="copyReferenceCode('<?php echo $transaction_details['reference_code']; ?>')" 
                                style="flex: 1; background: #f1f5f9; border: none; border-radius: 10px; padding: 10px; font-size: 13px; color: #475569; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px;">
                            <i class="ri-file-copy-line"></i>
                            Copy Code
                        </button>
                        <button onclick="window.open('history.php', '_blank')" 
                                style="flex: 1; background: #f1f5f9; border: none; border-radius: 10px; padding: 10px; font-size: 13px; color: #475569; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px;">
                            <i class="ri-history-line"></i>
                            View All
                        </button>
                    </div>
                </div>
            `,
            showConfirmButton: true,
            confirmButtonText: 'View Transaction History',
            confirmButtonColor: '#2563eb',
            showCancelButton: true,
            cancelButtonText: 'Create Another Transfer',
            cancelButtonColor: '#6b7280',
            reverseButtons: true,
            background: '#ffffff',
            width: 550,
            padding: '1.5rem',
            backdrop: `
                rgba(37, 99, 235, 0.2)
                url("data:image/svg+xml,%3Csvg width='100' height='100' viewBox='0 0 100 100' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M11 18c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm48 25c3.866 0 7-3.134 7-7s-3.134-7-7-7-7 3.134-7 7 3.134 7 7 7zm-43-7c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm63 31c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM34 90c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zm56-76c1.657 0 3-1.343 3-3s-1.343-3-3-3-3 1.343-3 3 1.343 3 3 3zM12 86c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm28-65c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm23-11c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm-6 60c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm29 22c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zM32 63c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm57-13c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5z' fill='%232563eb' fill-opacity='0.1' fill-rule='evenodd'/%3E%3C/svg%3E")
                left top
                repeat
            `,
            customClass: {
                popup: 'animated fadeInDown',
                title: 'swal2-title',
                confirmButton: 'swal2-confirm',
                cancelButton: 'swal2-cancel'
            },
            timer: 8000,
            timerProgressBar: true,
            didOpen: () => {
                // Add loading effect
                Swal.showLoading();
                setTimeout(() => {
                    Swal.hideLoading();
                }, 500);

                // Customize timer progress bar
                const timer = Swal.getTimerProgressBar();
                if (timer) {
                    timer.style.backgroundColor = '#2563eb';
                    timer.style.height = '4px';
                }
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
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'history.php';
            } else {
                // Reset form for new transaction
                document.getElementById('transactionForm').reset();
                document.getElementById('amount_try_input').value = '';
                document.getElementById('fileInfo').style.display = 'none';

                // Reset custom checkbox
                const checkbox = document.getElementById('terms');
                const customCheckbox = document.getElementById('checkboxCustom');
                checkbox.checked = true;
                customCheckbox.classList.add('checked');

                // Scroll to top smoothly
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });

                // Focus on first field
                document.getElementById('sender_name').focus();
            }
        });
    });

    // Function to copy reference code to clipboard
    function copyReferenceCode(code) {
        navigator.clipboard.writeText(code).then(() => {
            // Show mini success notification
            Swal.fire({
                icon: 'success',
                title: 'Copied!',
                text: 'Reference code copied to clipboard',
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
            // Fallback for older browsers
            alert('Reference code: ' + code);
        });
    }
    </script>
    <?php endif; ?>

    <script>
    // Calculate TRY amount
    function calculateTRY() {
        const sek = document.getElementById('amount_sek').value;
        const rate = <?php echo $current_rate; ?>;
        const tryAmount = document.getElementById('amount_try_input');

        if (sek && !isNaN(sek) && parseFloat(sek) > 0) {
            const result = (parseFloat(sek) * rate).toFixed(2);
            tryAmount.value = result;
        } else {
            tryAmount.value = '';
        }
    }

    // File upload handling
    document.getElementById('receipt').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');

        if (file) {
            fileName.textContent = file.name;
            fileInfo.style.display = 'flex';

            // Update icon based on file type
            const icon = fileInfo.querySelector('i:first-child');
            if (file.type.includes('pdf')) {
                icon.className = 'ri-file-pdf-line';
                icon.style.color = '#ef4444';
            } else if (file.type.includes('image')) {
                icon.className = 'ri-file-image-line';
                icon.style.color = '#10b981';
            } else {
                icon.className = 'ri-file-line';
                icon.style.color = '#6b7280';
            }
        }
    });

    function clearFile() {
        document.getElementById('receipt').value = '';
        document.getElementById('fileInfo').style.display = 'none';
    }

    // Custom checkbox - EXACTLY like profile page
    function toggleCheckbox() {
        const checkbox = document.getElementById('terms');
        const customCheckbox = document.getElementById('checkboxCustom');

        checkbox.checked = !checkbox.checked;
        if (checkbox.checked) {
            customCheckbox.classList.add('checked');
        } else {
            customCheckbox.classList.remove('checked');
        }
    }

    // Initialize checkbox state
    document.addEventListener('DOMContentLoaded', function() {
        const checkbox = document.getElementById('terms');
        const customCheckbox = document.getElementById('checkboxCustom');

        if (checkbox.checked) {
            customCheckbox.classList.add('checked');
        }

        // Active mobile nav
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });

        // Form submission loading state
        const form = document.getElementById('transactionForm');
        const submitBtn = document.getElementById('submitBtn');

        form.addEventListener('submit', function() {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Processing...';
        });
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>