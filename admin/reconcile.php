<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';

// Handle file upload
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['statement_file'])) {
    $upload = uploadFile($_FILES['statement_file'], 'statements');
    
    if($upload['success']) {
        $file_name = $_FILES['statement_file']['name'];
        $file_path = 'assets/uploads/statements/' . $upload['filename'];
        $file_type = strtoupper(pathinfo($file_name, PATHINFO_EXTENSION));
        $file_size = $_FILES['statement_file']['size'];
        
        // Save to database
        $query = "INSERT INTO bank_statements (file_name, file_path, file_type, file_size, uploaded_by) 
                  VALUES (:name, :path, :type, :size, :user)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $file_name);
        $stmt->bindParam(':path', $file_path);
        $stmt->bindParam(':type', $file_type);
        $stmt->bindParam(':size', $file_size);
        $stmt->bindParam(':user', $_SESSION['user_id']);
        
        if($stmt->execute()) {
            $statement_id = $db->lastInsertId();
            $message = 'File uploaded successfully. Processing statement...';
            
            // Process based on file type
            if($file_type == 'CSV') {
                processCSVStatement($statement_id, $file_path);
            } elseif($file_type == 'PDF') {
                // PDF processing would go here
                $message = 'PDF uploaded. Manual processing required.';
            }
        }
    } else {
        $error = $upload['message'];
    }
}

function processCSVStatement($statement_id, $file_path) {
    global $db;
    
    if(($handle = fopen($file_path, "r")) !== FALSE) {
        $row = 0;
        $matched = 0;
        $unmatched = 0;
        
        while(($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $row++;
            if($row == 1) continue; // Skip header
            
            // Assuming CSV columns: Date, Amount, Description, Reference
            if(count($data) >= 4) {
                $date = date('Y-m-d', strtotime($data[0]));
                $amount = floatval($data[1]);
                $description = $data[2];
                $reference = extractReference($data[3] ?? $description);
                
                // Insert bank transaction
                $query = "INSERT INTO bank_transactions (statement_id, transaction_date, amount, description, extracted_reference) 
                          VALUES (:sid, :date, :amount, :desc, :ref)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':sid', $statement_id);
                $stmt->bindParam(':date', $date);
                $stmt->bindParam(':amount', $amount);
                $stmt->bindParam(':desc', $description);
                $stmt->bindParam(':ref', $reference);
                $stmt->execute();
                
                $bank_txn_id = $db->lastInsertId();
                
                // Try to match with transaction
                if(!empty($reference)) {
                    $match = matchTransaction($reference, $amount);
                    if($match) {
                        $update = "UPDATE bank_transactions SET matched_transaction_id = :txn_id, match_confidence = 'auto' WHERE id = :id";
                        $st = $db->prepare($update);
                        $st->bindParam(':txn_id', $match);
                        $st->bindParam(':id', $bank_txn_id);
                        $st->execute();
                        
                        // Update transaction status
                        $upd = "UPDATE transactions SET status = 'paid', paid_at = NOW() WHERE id = :id";
                        $s = $db->prepare($upd);
                        $s->bindParam(':id', $match);
                        $s->execute();
                        
                        $matched++;
                    } else {
                        $unmatched++;
                    }
                }
            }
        }
        fclose($handle);
        
        // Update statement stats
        $update = "UPDATE bank_statements SET processed = TRUE, matched_count = :matched, unmatched_count = :unmatched WHERE id = :id";
        $stmt = $db->prepare($update);
        $stmt->bindParam(':matched', $matched);
        $stmt->bindParam(':unmatched', $unmatched);
        $stmt->bindParam(':id', $statement_id);
        $stmt->execute();
    }
}

function extractReference($text) {
    // Extract reference code pattern: S2T-YYYYMMDD-XXXXXX
    preg_match('/S2T-\d{8}-\d{6}/', $text, $matches);
    return $matches[0] ?? '';
}

function matchTransaction($reference, $amount) {
    global $db;
    
    $query = "SELECT id FROM transactions 
              WHERE reference_code = :ref 
              AND amount_sek = :amount 
              AND status = 'pending'
              LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':ref', $reference);
    $stmt->bindParam(':amount', $amount);
    $stmt->execute();
    
    return $stmt->fetchColumn();
}

// Get recent statements
$query = "SELECT bs.*, u.full_name as uploaded_by_name 
          FROM bank_statements bs 
          LEFT JOIN users u ON bs.uploaded_by = u.id 
          ORDER BY bs.uploaded_at DESC LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$statements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unmatched transactions
$query = "SELECT bt.*, bs.file_name 
          FROM bank_transactions bt 
          JOIN bank_statements bs ON bt.statement_id = bs.id 
          WHERE bt.matched_transaction_id IS NULL 
          ORDER BY bt.transaction_date DESC 
          LIMIT 20";
$stmt = $db->prepare($query);
$stmt->execute();
$unmatched = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Bank Reconciliation - Admin Dashboard</title>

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
        line-height: 1.6;
        margin: 0;
        padding: 0;
        min-height: 100vh;
    }

    .container {
        max-width: 1600px;
        margin: 0 auto;
        padding: 24px 32px;
    }

    /* Animated Background */
    .bg-animation {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        overflow: hidden;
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

    /* Page Header */
    .page-header {
        margin-bottom: 32px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .page-header h1 {
        font-size: 36px;
        font-weight: 800;
        background: linear-gradient(135deg, var(--gray-900), var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
        letter-spacing: -0.02em;
    }

    .page-header p {
        color: var(--gray-500);
        font-size: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .header-actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
    }

    .btn {
        padding: 12px 24px;
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 14px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        white-space: nowrap;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.3);
    }

    .btn-outline {
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-300);
    }

    .btn-outline:hover {
        background: var(--gray-50);
        border-color: var(--primary);
        color: var(--primary);
        transform: translateY(-2px);
    }

    /* Stats Grid - Enhanced for Reconciliation */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
        margin-bottom: 32px;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius-lg);
        padding: 24px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--purple));
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-2xl);
    }

    .stat-card:hover::before {
        opacity: 1;
    }

    .stat-icon {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 28px;
        transition: all 0.3s ease;
    }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
        background: linear-gradient(135deg, var(--primary), var(--purple));
        color: white;
    }

    .stat-content {
        flex: 1;
    }

    .stat-label {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
    }

    .stat-sub {
        font-size: 12px;
        color: var(--gray-400);
        margin-top: 4px;
        display: flex;
        gap: 12px;
    }

    .stat-sub-item {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .stat-sub-item i {
        font-size: 14px;
    }

    /* Cards */
    .card {
        background: white;
        border-radius: var(--radius-lg);
        padding: 28px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: var(--shadow-2xl);
    }

    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
    }

    .card-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .card-title i {
        width: 44px;
        height: 44px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 22px;
    }

    .card-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
    }

    .card-badge {
        background: var(--primary-soft);
        color: var(--primary);
        padding: 8px 16px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Enhanced Upload Area */
    .upload-area {
        background: linear-gradient(145deg, var(--gray-50), white);
        border: 3px dashed var(--primary-light);
        border-radius: var(--radius-lg);
        padding: 60px 40px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .upload-area:hover {
        border-color: var(--primary);
        background: linear-gradient(145deg, var(--primary-soft), white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    .upload-area::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(37, 99, 235, 0.05);
        transform: translate(-50%, -50%);
        transition: width 0.6s ease, height 0.6s ease;
    }

    .upload-area:hover::before {
        width: 400px;
        height: 400px;
    }

    .upload-icon {
        font-size: 64px;
        color: var(--primary);
        margin-bottom: 20px;
        animation: float 3s ease-in-out infinite;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-10px);
        }
    }

    .upload-text {
        font-size: 20px;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 8px;
    }

    .upload-hint {
        color: var(--gray-500);
        font-size: 14px;
    }

    #file_name {
        margin-top: 20px;
        padding: 12px 20px;
        background: var(--primary-soft);
        border-radius: 30px;
        display: inline-block;
        font-weight: 500;
        color: var(--primary);
        animation: slideUp 0.3s ease;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
        border-radius: var(--radius-md);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1000px;
    }

    th {
        text-align: left;
        padding: 16px 12px;
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
        background: var(--gray-50);
    }

    td {
        padding: 16px 12px;
        border-bottom: 1px solid var(--gray-100);
        color: var(--gray-700);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    tbody tr {
        transition: all 0.3s ease;
    }

    tbody tr:hover {
        background: var(--gray-50);
        transform: scale(1.01);
        box-shadow: var(--shadow-md);
    }

    /* Badges */
    .badge {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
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

    /* Code styling */
    code {
        background: var(--primary-soft);
        padding: 4px 10px;
        border-radius: 20px;
        font-family: 'Inter', monospace;
        font-size: 12px;
        color: var(--primary);
        font-weight: 600;
    }

    /* Action Buttons */
    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-200);
        border-radius: 20px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-sm:hover {
        background: var(--primary-soft);
        color: var(--primary);
        border-color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    /* Alerts */
    .alert {
        padding: 16px 20px;
        border-radius: var(--radius-md);
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: slideIn 0.3s ease-out;
    }

    .alert-success {
        background: var(--success-light);
        border-left: 4px solid var(--success);
        color: var(--success);
    }

    .alert-danger {
        background: var(--danger-light);
        border-left: 4px solid var(--danger);
        color: var(--danger);
    }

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

    /* Mobile Bottom Navigation - Same as transactions.php */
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
        max-width: 400px;
        margin: 0 auto;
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

    /* Responsive Design */
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1200px) {
        .container {
            padding: 20px;
        }
    }

    @media screen and (max-width: 1024px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .header-actions {
            width: 100%;
        }

        .btn {
            flex: 1;
            justify-content: center;
        }
    }

    @media screen and (max-width: 768px) {
        .container {
            padding: 16px;
            padding-bottom: 80px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }

        .page-header h1 {
            font-size: 28px;
        }

        .card {
            padding: 20px;
        }

        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .upload-area {
            padding: 40px 20px;
        }

        .upload-icon {
            font-size: 48px;
        }

        .upload-text {
            font-size: 18px;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .table-responsive {
            margin: 0 -5px;
        }

        td,
        th {
            padding: 12px 8px;
            font-size: 13px;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
            padding-bottom: 80px;
        }

        .stat-card {
            padding: 16px;
        }

        .stat-value {
            font-size: 24px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            font-size: 22px;
        }

        .card-title i {
            width: 36px;
            height: 36px;
            font-size: 18px;
        }

        .card-title h2 {
            font-size: 18px;
        }

        .badge {
            padding: 4px 10px;
            font-size: 11px;
        }

        code {
            font-size: 10px;
            padding: 3px 8px;
        }
    }

    /* Touch-friendly improvements */
    button,
    .btn,
    .btn-sm,
    .mobile-nav-item {
        min-height: 44px;
        touch-action: manipulation;
    }

    input,
    select,
    textarea {
        font-size: 16px !important;
    }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <?php for($i = 0; $i < 20; $i++): ?>
        <span
            style="left: <?php echo rand(0, 100); ?>%; animation-duration: <?php echo rand(15, 30); ?>s; animation-delay: <?php echo rand(0, 10); ?>s;"></span>
        <?php endfor; ?>
    </div>

    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <!-- Mobile Bottom Navigation - Same as transactions.php with active state for reconcile -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item">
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
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div>
                <h1>
                    <i class="ri-bank-line" style="margin-right: 12px;"></i>
                    Bank Reconciliation
                </h1>
                <p>
                    <i class="ri-file-list-3-line"></i>
                    Upload and match bank statements with transactions
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="window.location.href='transactions.php'">
                    <i class="ri-swap-line"></i>
                    <span class="hide-mobile">View Transactions</span>
                    <span class="show-mobile">Transactions</span>
                </button>
                <button class="btn btn-primary" onclick="window.location.href='?show=all'">
                    <i class="ri-history-line"></i>
                    <span class="hide-mobile">Statement History</span>
                    <span class="show-mobile">History</span>
                </button>
            </div>
        </div>

        <!-- Alerts -->
        <?php if($message): ?>
        <div class="alert alert-success" data-aos="fade-right">
            <i class="ri-checkbox-circle-line"></i>
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <?php if($error): ?>
        <div class="alert alert-danger" data-aos="fade-right">
            <i class="ri-error-warning-line"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon">
                    <i class="ri-file-pdf-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Statements</div>
                    <div class="stat-value"><?php echo count($statements); ?></div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-calendar-line"></i>
                            Last 30 days
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon">
                    <i class="ri-checkbox-circle-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Matched</div>
                    <div class="stat-value" style="color: var(--success);">
                        <?php 
                            $matched_total = array_sum(array_column($statements, 'matched_count'));
                            echo number_format($matched_total);
                        ?>
                    </div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-check-line"></i>
                            Auto-matched
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon">
                    <i class="ri-question-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Unmatched</div>
                    <div class="stat-value" style="color: var(--warning);"><?php echo count($unmatched); ?></div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-arrow-right-line"></i>
                            Needs attention
                        </span>
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon">
                    <i class="ri-percent-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Match Rate</div>
                    <div class="stat-value">
                        <?php 
                            $total = $matched_total + count($unmatched);
                            $rate = $total > 0 ? round(($matched_total / $total) * 100) : 0;
                            echo $rate . '%';
                        ?>
                    </div>
                    <div class="stat-sub">
                        <span class="stat-sub-item">
                            <i class="ri-check-line" style="color: var(--success);"></i>
                            <?php echo $matched_total; ?> matches
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upload Section -->
        <div class="card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-upload-cloud-line"></i>
                    <h2>Upload Bank Statement</h2>
                </div>
                <span class="card-badge">
                    <i class="ri-file-info-line"></i>
                    CSV or PDF
                </span>
            </div>

            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="upload-area" onclick="document.getElementById('file_input').click()">
                    <div class="upload-icon">
                        <i class="ri-file-upload-line"></i>
                    </div>
                    <div class="upload-text">Click to upload or drag and drop</div>
                    <div class="upload-hint">CSV or PDF (Max 5MB)</div>
                    <input type="file" id="file_input" name="statement_file" accept=".csv,.pdf" style="display: none;"
                        required>
                    <div id="file_name"></div>
                </div>

                <button type="submit" class="btn btn-primary" style="margin-top: 20px; width: 100%;">
                    <i class="ri-cloud-line"></i>
                    Upload & Process Statement
                </button>
            </form>
        </div>

        <!-- Recent Statements -->
        <div class="card" data-aos="fade-up" data-aos-delay="100">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-file-list-3-line"></i>
                    <h2>Recent Statements</h2>
                </div>
                <span class="card-badge">
                    <i class="ri-database-2-line"></i>
                    <?php echo count($statements); ?> files
                </span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>File Name</th>
                            <th>Type</th>
                            <th>Uploaded By</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Matches</th>
                            <th>Unmatched</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($statements)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px;">
                                <i class="ri-inbox-line"
                                    style="font-size: 40px; color: var(--gray-400); margin-bottom: 10px; display: block;"></i>
                                <p style="color: var(--gray-500);">No statements uploaded yet</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($statements as $s): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="ri-file-<?php echo strtolower($s['file_type']); ?>-line"
                                        style="color: var(--primary);"></i>
                                    <?php echo $s['file_name']; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-purple">
                                    <i class="ri-file-line"></i>
                                    <?php echo $s['file_type']; ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($s['uploaded_by_name']); ?></td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($s['uploaded_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i', strtotime($s['uploaded_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if($s['processed']): ?>
                                <span class="badge badge-success">
                                    <i class="ri-check-line"></i>
                                    Processed
                                </span>
                                <?php else: ?>
                                <span class="badge badge-warning">
                                    <i class="ri-time-line"></i>
                                    Pending
                                </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span
                                    style="color: var(--success); font-weight: 600;"><?php echo $s['matched_count'] ?? 0; ?></span>
                            </td>
                            <td>
                                <span
                                    style="color: var(--warning); font-weight: 600;"><?php echo $s['unmatched_count'] ?? 0; ?></span>
                            </td>
                            <td>
                                <a href="view-statement.php?id=<?php echo $s['id']; ?>" class="btn-sm">
                                    <i class="ri-eye-line"></i>
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Unmatched Transactions -->
        <div class="card" data-aos="fade-up" data-aos-delay="200">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-question-line"></i>
                    <h2>Unmatched Transactions</h2>
                </div>
                <span class="badge badge-warning">
                    <i class="ri-alert-line"></i>
                    <?php echo count($unmatched); ?> pending
                </span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Reference</th>
                            <th>Source File</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($unmatched)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px;">
                                <i class="ri-checkbox-circle-line"
                                    style="font-size: 40px; color: var(--success); margin-bottom: 10px; display: block;"></i>
                                <p style="color: var(--gray-500);">No unmatched transactions found</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($unmatched as $u): ?>
                        <tr>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($u['transaction_date'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 700; color: var(--primary);">
                                    <?php echo number_format($u['amount'], 2); ?> SEK
                                </span>
                            </td>
                            <td>
                                <span title="<?php echo htmlspecialchars($u['description']); ?>">
                                    <?php echo substr($u['description'], 0, 40); ?>...
                                </span>
                            </td>
                            <td>
                                <?php if($u['extracted_reference']): ?>
                                <code><?php echo $u['extracted_reference']; ?></code>
                                <?php else: ?>
                                <span class="badge badge-danger">No ref</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 4px;">
                                    <i class="ri-file-line" style="color: var(--gray-400);"></i>
                                    <?php echo substr($u['file_name'], 0, 15); ?>...
                                </div>
                            </td>
                            <td>
                                <button onclick="manualMatch(<?php echo $u['id']; ?>)" class="btn-sm"
                                    style="background: var(--warning-light); color: var(--warning); border-color: var(--warning);">
                                    <i class="ri-hand"></i>
                                    Match
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100,
        disable: window.innerWidth < 768
    });

    // File input handler
    document.getElementById('file_input').addEventListener('change', function(e) {
        const fileName = e.target.files[0]?.name;
        if (fileName) {
            document.getElementById('file_name').innerHTML = `
                <i class="ri-file-check-line" style="color: var(--success);"></i>
                Selected: ${fileName}
            `;

            // Show success toast
            Swal.fire({
                icon: 'success',
                title: 'File Selected',
                text: `${fileName} is ready to upload`,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        }
    });

    // Form validation
    document.getElementById('uploadForm').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('file_input');
        if (!fileInput.files.length) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'No File Selected',
                text: 'Please select a file to upload',
                confirmButtonColor: '#2563eb'
            });
        } else {
            Swal.fire({
                title: 'Uploading...',
                html: 'Please wait while we process your statement',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }
    });

    // Manual match function
    function manualMatch(bankTxnId) {
        Swal.fire({
            title: 'Manual Match',
            html: `
                <div style="text-align: left;">
                    <p style="margin-bottom: 15px;">Search for a transaction to match with this bank transaction.</p>
                    <input type="text" id="searchRef" class="swal2-input" placeholder="Reference code">
                    <input type="number" id="searchAmount" class="swal2-input" placeholder="Amount (SEK)" step="0.01">
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Search',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#2563eb',
            preConfirm: () => {
                const ref = document.getElementById('searchRef').value;
                const amount = document.getElementById('searchAmount').value;
                if (!ref && !amount) {
                    Swal.showValidationMessage('Please enter reference or amount');
                    return false;
                }
                return {
                    ref,
                    amount
                };
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href =
                    `manual-match.php?txn_id=${bankTxnId}&ref=${result.value.ref}&amount=${result.value.amount}`;
            }
        });
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // Keyboard shortcut (Ctrl+U for upload)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'u') {
            e.preventDefault();
            document.getElementById('file_input').click();
        }
    });

    // Responsive text helper
    function updateMobileVisibility() {
        const hideMobile = document.querySelectorAll('.hide-mobile');
        const showMobile = document.querySelectorAll('.show-mobile');

        if (window.innerWidth <= 768) {
            hideMobile.forEach(el => el.style.display = 'none');
            showMobile.forEach(el => el.style.display = 'inline');
        } else {
            hideMobile.forEach(el => el.style.display = 'inline');
            showMobile.forEach(el => el.style.display = 'none');
        }
    }

    window.addEventListener('load', updateMobileVisibility);
    window.addEventListener('resize', updateMobileVisibility);

    // Drag and drop support
    const uploadArea = document.querySelector('.upload-area');

    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, () => {
            uploadArea.style.background = 'linear-gradient(145deg, var(--primary-soft), white)';
            uploadArea.style.borderColor = 'var(--primary)';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, () => {
            uploadArea.style.background = 'linear-gradient(145deg, var(--gray-50), white)';
            uploadArea.style.borderColor = 'var(--primary-light)';
        }, false);
    });

    uploadArea.addEventListener('drop', handleDrop, false);

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        document.getElementById('file_input').files = files;

        const event = new Event('change', {
            bubbles: true
        });
        document.getElementById('file_input').dispatchEvent(event);
    }
    </script>

    <style>
    .hide-mobile {
        display: inline;
    }

    .show-mobile {
        display: none;
    }

    @media screen and (max-width: 768px) {
        .hide-mobile {
            display: none;
        }

        .show-mobile {
            display: inline;
        }
    }

    /* SweetAlert2 mobile optimization */
    @media screen and (max-width: 768px) {
        .swal2-popup {
            width: 90% !important;
            padding: 15px !important;
        }

        .swal2-title {
            font-size: 18px !important;
        }

        .swal2-html-container {
            font-size: 14px !important;
        }

        .swal2-input {
            font-size: 14px !important;
            padding: 10px !important;
        }
    }
    </style>
</body>

</html>