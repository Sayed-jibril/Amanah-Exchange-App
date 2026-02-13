<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$success_alert = false;
$alert_data = [];
$error = '';

// Get current rate
$query = "SELECT * FROM exchange_rates ORDER BY id DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$current_rate = $stmt->fetch(PDO::FETCH_ASSOC);

// Get rate history
$query = "SELECT er.*, u.full_name as updated_by_name 
          FROM exchange_rates er 
          LEFT JOIN users u ON er.updated_by = u.id 
          ORDER BY er.updated_at DESC LIMIT 20";
$stmt = $db->prepare($query);
$stmt->execute();
$rate_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$today_count = count(array_filter($rate_history, function($rate) {
    return date('Y-m-d', strtotime($rate['updated_at'])) == date('Y-m-d');
}));

$week_count = count(array_filter($rate_history, function($rate) {
    return strtotime($rate['updated_at']) > strtotime('-7 days');
}));

// Get min and max rates from history
$rates_array = array_column($rate_history, 'rate');
$min_rate = !empty($rates_array) ? min($rates_array) : $current_rate['rate'];
$max_rate = !empty($rates_array) ? max($rates_array) : $current_rate['rate'];

// Handle rate update
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_rate'])) {
    $new_rate = cleanInput($_POST['new_rate']);
    $from_currency = cleanInput($_POST['from_currency'] ?? 'SEK');
    $to_currency = cleanInput($_POST['to_currency'] ?? 'TRY');
    
    if(is_numeric($new_rate) && $new_rate > 0) {
        $query = "INSERT INTO exchange_rates (from_currency, to_currency, rate, updated_by) 
                  VALUES (:from, :to, :rate, :admin)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':from', $from_currency);
        $stmt->bindParam(':to', $to_currency);
        $stmt->bindParam(':rate', $new_rate);
        $stmt->bindParam(':admin', $_SESSION['user_id']);
        
        if($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'UPDATE_RATE', 'exchange_rate', $db->lastInsertId(), 
                       json_encode(['rate' => $current_rate['rate']]), 
                       json_encode(['rate' => $new_rate]));
            
            $success_alert = true;
            $alert_data = [
                'old_rate' => $current_rate['rate'],
                'new_rate' => $new_rate,
                'from_currency' => $from_currency,
                'to_currency' => $to_currency
            ];
            
            // Refresh current rate
            $stmt = $db->prepare("SELECT * FROM exchange_rates ORDER BY id DESC LIMIT 1");
            $stmt->execute();
            $current_rate = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        $error = 'Please enter a valid rate';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Exchange Rates Management - Admin Dashboard</title>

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

    <!-- Canvas Confetti -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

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
        --purple: #8b5cf6;
        --purple-light: #ede9fe;
        --pink: #ec4899;
        --pink-light: #fce7f3;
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

    /* Admin Header - Add this to your admin-header.php */
    .admin-header {
        background: white;
        box-shadow: var(--shadow-md);
        position: sticky;
        top: 0;
        z-index: 100;
        padding: 0 32px;
    }

    .admin-header-content {
        max-width: 1600px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        height: 80px;
    }

    .admin-logo {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .admin-logo img {
        height: 40px;
    }

    .admin-logo span {
        font-weight: 700;
        font-size: 20px;
        color: var(--gray-800);
    }

    .admin-user {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .admin-user-info {
        text-align: right;
    }

    .admin-user-name {
        font-weight: 600;
        color: var(--gray-800);
    }

    .admin-user-role {
        font-size: 12px;
        color: var(--gray-500);
    }

    .admin-avatar {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-weight: 600;
        font-size: 18px;
        border: 2px solid var(--gray-200);
    }

    /* Mobile Bottom Navigation */
    .mobile-bottom-nav {
        display: none;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        padding: 12px 16px;
        box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.1);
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
        font-size: 12px;
    }

    .mobile-nav-item.active {
        color: var(--primary);
        transform: translateY(-2px);
    }

    .mobile-nav-item i {
        font-size: 22px;
    }

    /* Desktop Navigation */
    .desktop-nav {
        display: flex;
        gap: 8px;
        margin-left: 40px;
    }

    .nav-link {
        padding: 8px 16px;
        border-radius: var(--radius-sm);
        color: var(--gray-600);
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-link:hover {
        background: var(--gray-100);
        color: var(--primary);
    }

    .nav-link.active {
        background: var(--primary-soft);
        color: var(--primary);
        font-weight: 600;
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

    /* Stats Grid */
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
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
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

    .stat-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 24px;
        transition: all 0.3s ease;
    }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
        background: linear-gradient(135deg, var(--primary), var(--purple));
        color: white;
    }

    .stat-title {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
    }

    /* Current Rate Card */
    .rate-card {
        background: linear-gradient(145deg, white, var(--primary-soft));
        border-radius: var(--radius-lg);
        padding: 32px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-200);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 24px;
    }

    .rate-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(37, 99, 235, 0.1) 0%, transparent 70%);
        border-radius: 50%;
        pointer-events: none;
    }

    .rate-info {
        position: relative;
        z-index: 1;
    }

    .rate-label {
        color: var(--gray-600);
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .rate-value {
        font-size: 64px;
        font-weight: 800;
        background: linear-gradient(135deg, var(--primary), var(--purple));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        line-height: 1;
        margin-bottom: 8px;
    }

    .rate-meta {
        color: var(--gray-500);
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .rate-meta-item {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .rate-meta-item i {
        color: var(--primary);
    }

    .rate-chart {
        position: relative;
        z-index: 1;
        width: 200px;
        height: 100px;
    }

    /* Form Card */
    .form-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
        overflow: hidden;
        margin-bottom: 32px;
    }

    .card-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, white, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .card-header i {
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

    .card-header h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .card-body {
        padding: 28px;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr) auto;
        gap: 20px;
        align-items: end;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .form-group label {
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .form-group label i {
        color: var(--primary);
        font-size: 16px;
    }

    .form-control {
        padding: 14px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        color: var(--gray-800);
        background: white;
        transition: all 0.3s ease;
        width: 100%;
    }

    .form-control:hover {
        border-color: var(--primary-light);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .btn-update {
        padding: 14px 32px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        border: none;
        border-radius: var(--radius-sm);
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        height: 52px;
        white-space: nowrap;
    }

    .btn-update:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(37, 99, 235, 0.3);
    }

    .btn-update:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .help-text {
        font-size: 12px;
        color: var(--gray-500);
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .help-text i {
        font-size: 14px;
    }

    /* History Card */
    .history-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
        overflow: hidden;
    }

    .history-header {
        padding: 20px 24px;
        background: linear-gradient(145deg, white, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    .history-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .history-title i {
        width: 40px;
        height: 40px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 20px;
    }

    .history-title h3 {
        font-size: 18px;
        font-weight: 700;
        color: var(--gray-800);
        margin: 0;
    }

    .history-badge {
        background: var(--primary-soft);
        color: var(--primary);
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Table Styles */
    .table-container {
        overflow-x: auto;
        padding: 0 24px 24px 24px;
    }

    .rates-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 800px;
    }

    .rates-table th {
        text-align: left;
        padding: 16px 12px;
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
    }

    .rates-table td {
        padding: 16px 12px;
        border-bottom: 1px solid var(--gray-100);
        color: var(--gray-700);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .rates-table tbody tr {
        transition: all 0.3s ease;
    }

    .rates-table tbody tr:hover {
        background: var(--gray-50);
        transform: scale(1.01);
        box-shadow: var(--shadow-md);
    }

    .rate-badge {
        display: inline-block;
        padding: 6px 14px;
        background: var(--primary-soft);
        color: var(--primary);
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        font-family: monospace;
    }

    .currency-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        background: var(--gray-100);
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .currency-badge i {
        color: var(--primary);
        font-size: 14px;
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
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1200px) {
        .form-grid {
            grid-template-columns: 1fr;
        }

        .btn-update {
            width: 100%;
            justify-content: center;
        }
    }

    @media screen and (max-width: 1024px) {
        .container {
            padding: 20px;
        }

        .desktop-nav {
            display: none;
        }

        .admin-user-info {
            display: none;
        }

        .rate-value {
            font-size: 48px;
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

        .page-header h1 {
            font-size: 28px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .rate-card {
            flex-direction: column;
            text-align: center;
            padding: 24px;
        }

        .rate-value {
            font-size: 36px;
        }

        .rate-meta {
            justify-content: center;
        }

        .rate-chart {
            width: 100%;
            height: 80px;
        }

        .card-header {
            padding: 20px;
        }

        .card-body {
            padding: 20px;
        }

        .history-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .history-badge {
            width: 100%;
            justify-content: center;
        }

        .table-container {
            padding: 0 16px 16px 16px;
        }

        .rates-table td,
        .rates-table th {
            padding: 12px 8px;
            font-size: 13px;
        }
    }

    @media screen and (max-width: 480px) {
        .page-header h1 {
            font-size: 24px;
        }

        .rate-value {
            font-size: 28px;
        }

        .rate-meta {
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .stat-card {
            padding: 16px;
        }

        .stat-value {
            font-size: 24px;
        }

        .form-control {
            padding: 12px 14px;
        }

        .rates-table {
            min-width: 600px;
        }

        .currency-badge {
            padding: 2px 8px;
            font-size: 11px;
        }

        .rate-badge {
            padding: 4px 10px;
            font-size: 12px;
        }
    }

    @media print {

        .mobile-bottom-nav,
        .admin-header,
        .bg-animation,
        .btn-update,
        .form-card {
            display: none;
        }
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

    <!-- Mobile Bottom Navigation -->
    <div class="mobile-bottom-nav">
        <div class="mobile-nav-items">
            <a href="dashboard.php"
                class="mobile-nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php"
                class="mobile-nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>">
                <i class="ri-swap-line"></i>
                <span>Transactions</span>
            </a>
            <a href="users.php"
                class="mobile-nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                <i class="ri-user-settings-line"></i>
                <span>Users</span>
            </a>
            <a href="rates.php" class="mobile-nav-item active">
                <i class="ri-exchange-line"></i>
                <span>Rates</span>
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div>
                <h1>
                    <i class="ri-exchange-line" style="margin-right: 12px;"></i>
                    Exchange Rate Management
                </h1>
                <p>
                    <i class="ri-money-lira-circle-line"></i>
                    Manage and monitor currency exchange rates
                </p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-history-line"></i>
                    </div>
                    <div class="stat-title">Today's Updates</div>
                </div>
                <div class="stat-value"><?php echo $today_count; ?></div>
                <div style="color: var(--gray-500); font-size: 13px; margin-top: 8px;">
                    rate changes today
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-calendar-line"></i>
                    </div>
                    <div class="stat-title">Weekly Updates</div>
                </div>
                <div class="stat-value"><?php echo $week_count; ?></div>
                <div style="color: var(--gray-500); font-size: 13px; margin-top: 8px;">
                    last 7 days
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-arrow-down-line"></i>
                    </div>
                    <div class="stat-title">Min Rate (30d)</div>
                </div>
                <div class="stat-value"><?php echo number_format($min_rate, 4); ?></div>
                <div style="color: var(--gray-500); font-size: 13px; margin-top: 8px;">
                    lowest recorded
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="ri-arrow-up-line"></i>
                    </div>
                    <div class="stat-title">Max Rate (30d)</div>
                </div>
                <div class="stat-value"><?php echo number_format($max_rate, 4); ?></div>
                <div style="color: var(--gray-500); font-size: 13px; margin-top: 8px;">
                    highest recorded
                </div>
            </div>
        </div>

        <!-- Current Rate Card -->
        <div class="rate-card" data-aos="fade-up">
            <div class="rate-info">
                <div class="rate-label">
                    <i class="ri-flashlight-fill" style="color: var(--warning);"></i>
                    Current Exchange Rate
                </div>
                <div class="rate-value">
                    1 <?php echo $current_rate['from_currency']; ?> = <?php echo $current_rate['rate']; ?>
                    <?php echo $current_rate['to_currency']; ?>
                </div>
                <div class="rate-meta">
                    <span class="rate-meta-item">
                        <i class="ri-time-line"></i>
                        Last updated: <?php echo date('d M Y H:i', strtotime($current_rate['updated_at'])); ?>
                    </span>
                    <span class="rate-meta-item">
                        <i class="ri-user-line"></i>
                        By: <?php 
                            $updater = array_filter($rate_history, function($r) use ($current_rate) {
                                return $r['id'] == $current_rate['id'];
                            });
                            $updater = reset($updater);
                            echo $updater['updated_by_name'] ?? 'System';
                        ?>
                    </span>
                </div>
            </div>
            <div class="rate-chart" id="miniChart">
                <canvas id="rateTrend"></canvas>
            </div>
        </div>

        <!-- Update Form -->
        <div class="form-card" data-aos="fade-up">
            <div class="card-header">
                <i class="ri-exchange-funds-line"></i>
                <h2>Update Exchange Rate</h2>
            </div>
            <div class="card-body">
                <form method="POST" id="rateForm" onsubmit="return confirmRateUpdate(event)">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>
                                <i class="ri-arrow-right-circle-line"></i>
                                From Currency
                            </label>
                            <select name="from_currency" class="form-control">
                                <option value="SEK"
                                    <?php echo $current_rate['from_currency'] == 'SEK' ? 'selected' : ''; ?>>🇸🇪 SEK -
                                    Swedish Krona</option>
                                <option value="EUR"
                                    <?php echo $current_rate['from_currency'] == 'EUR' ? 'selected' : ''; ?>>🇪🇺 EUR -
                                    Euro</option>
                                <option value="USD"
                                    <?php echo $current_rate['from_currency'] == 'USD' ? 'selected' : ''; ?>>🇺🇸 USD -
                                    US Dollar</option>
                                <option value="GBP"
                                    <?php echo $current_rate['from_currency'] == 'GBP' ? 'selected' : ''; ?>>🇬🇧 GBP -
                                    British Pound</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                <i class="ri-arrow-left-circle-line"></i>
                                To Currency
                            </label>
                            <select name="to_currency" class="form-control">
                                <option value="TRY"
                                    <?php echo $current_rate['to_currency'] == 'TRY' ? 'selected' : ''; ?>>🇹🇷 TRY -
                                    Turkish Lira</option>
                                <option value="EUR"
                                    <?php echo $current_rate['to_currency'] == 'EUR' ? 'selected' : ''; ?>>🇪🇺 EUR -
                                    Euro</option>
                                <option value="USD"
                                    <?php echo $current_rate['to_currency'] == 'USD' ? 'selected' : ''; ?>>🇺🇸 USD - US
                                    Dollar</option>
                                <option value="GBP"
                                    <?php echo $current_rate['to_currency'] == 'GBP' ? 'selected' : ''; ?>>🇬🇧 GBP -
                                    British Pound</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>
                                <i class="ri-money-lira-circle-line"></i>
                                New Exchange Rate
                            </label>
                            <input type="number" step="0.0001" name="new_rate" class="form-control"
                                placeholder="e.g., 2.7500" required value="<?php echo $current_rate['rate']; ?>">
                        </div>

                        <button type="submit" class="btn-update" id="updateBtn">
                            <i class="ri-save-3-line"></i>
                            Update Rate
                        </button>
                    </div>
                    <div class="help-text">
                        <i class="ri-information-line"></i>
                        Enter the rate (1 <?php echo $current_rate['from_currency']; ?> = ?
                        <?php echo $current_rate['to_currency']; ?>)
                    </div>
                </form>
            </div>
        </div>

        <!-- Error Alert -->
        <?php if($error): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?php echo addslashes($error); ?>',
                confirmButtonColor: '#2563eb'
            });
        });
        </script>
        <?php endif; ?>

        <!-- Success Alert -->
        <?php if($success_alert): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Confetti for rate update
            confetti({
                particleCount: 100,
                spread: 70,
                origin: {
                    y: 0.6
                },
                colors: ['#2563eb', '#10b981', '#f59e0b']
            });

            // Calculate percentage change
            const oldRate = <?php echo $alert_data['old_rate']; ?>;
            const newRate = <?php echo $alert_data['new_rate']; ?>;
            const change = ((newRate - oldRate) / oldRate * 100).toFixed(2);
            const isIncrease = change > 0;

            Swal.fire({
                icon: 'success',
                title: 'Rate Updated Successfully!',
                html: `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                                    padding: 24px;
                                    border-radius: 16px;
                                    margin: 15px 0 20px 0;
                                    color: white;">
                            <i class="ri-exchange-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <div style="font-size: 24px; font-weight: 700; margin-bottom: 8px;">
                                1 <?php echo $alert_data['from_currency']; ?> = ${newRate} <?php echo $alert_data['to_currency']; ?>
                            </div>
                        </div>
                        
                        <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                                <span style="color: #64748b;">Previous Rate:</span>
                                <span style="font-weight: 600;">${oldRate}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                                <span style="color: #64748b;">New Rate:</span>
                                <span style="font-weight: 600; color: #2563eb;">${newRate}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding-top: 8px; border-top: 1px dashed #cbd5e1;">
                                <span style="color: #64748b;">Change:</span>
                                <span style="font-weight: 600; color: ${isIncrease ? '#10b981' : '#ef4444'};">
                                    ${isIncrease ? '+' : ''}${change}%
                                </span>
                            </div>
                        </div>

                        <div style="background: #dbeafe; border-radius: 12px; padding: 15px; text-align: left;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <i class="ri-notification-3-line" style="color: #1e40af; font-size: 20px;"></i>
                                <span style="color: #1e3a8a; font-size: 13px;">
                                    All users will see this new rate for new transactions.
                                </span>
                            </div>
                        </div>
                    </div>
                `,
                confirmButtonText: 'Continue',
                confirmButtonColor: '#2563eb',
                timer: 5000,
                timerProgressBar: true
            });
        });
        </script>
        <?php endif; ?>

        <!-- Rate History -->
        <div class="history-card" data-aos="fade-up">
            <div class="history-header">
                <div class="history-title">
                    <i class="ri-history-line"></i>
                    <h3>Rate History (Last 20 Updates)</h3>
                </div>
                <div class="history-badge">
                    <i class="ri-time-line"></i>
                    Real-time updates
                </div>
            </div>

            <?php if(count($rate_history) > 0): ?>
            <div class="table-container">
                <table class="rates-table">
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Rate</th>
                            <th>Updated By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($rate_history as $index => $rate): ?>
                        <tr>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($rate['updated_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i:s', strtotime($rate['updated_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="currency-badge">
                                    <i class="ri-arrow-right-circle-line" style="color: var(--primary);"></i>
                                    <?php echo $rate['from_currency']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="currency-badge">
                                    <i class="ri-arrow-left-circle-line" style="color: var(--success);"></i>
                                    <?php echo $rate['to_currency']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="rate-badge">
                                    <?php echo number_format($rate['rate'], 4); ?>
                                </span>
                            </td>
                            <td>
                                <span style="display: flex; align-items: center; gap: 6px;">
                                    <i class="ri-user-line" style="color: var(--gray-400);"></i>
                                    <?php echo $rate['updated_by_name'] ?? 'System'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="text-align: center; padding: 60px 24px;">
                <div style="font-size: 64px; margin-bottom: 20px; color: var(--gray-300);">
                    <i class="ri-history-line"></i>
                </div>
                <h3 style="margin-bottom: 10px; color: var(--gray-600);">No History Available</h3>
                <p style="color: var(--gray-500);">Rate update history will appear here.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });

    // Rate update confirmation
    function confirmRateUpdate(event) {
        event.preventDefault();

        const form = document.getElementById('rateForm');
        const newRate = form.querySelector('input[name="new_rate"]').value;
        const fromCurrency = form.querySelector('select[name="from_currency"]').value;
        const toCurrency = form.querySelector('select[name="to_currency"]').value;
        const currentRate = <?php echo $current_rate['rate']; ?>;

        if (!newRate || newRate <= 0) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid Rate',
                text: 'Please enter a valid exchange rate.',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        const change = ((newRate - currentRate) / currentRate * 100).toFixed(2);
        const isIncrease = change > 0;

        Swal.fire({
            title: 'Update Exchange Rate?',
            html: `
                <div style="text-align: left; margin: 15px 0;">
                    <div style="background: #f8fafc; border-radius: 12px; padding: 16px;">
                        <p style="margin: 8px 0;"><strong>Current Rate:</strong> 1 ${fromCurrency} = ${currentRate} ${toCurrency}</p>
                        <p style="margin: 8px 0;"><strong>New Rate:</strong> 1 ${fromCurrency} = ${newRate} ${toCurrency}</p>
                        <p style="margin: 8px 0; padding-top: 8px; border-top: 1px dashed #cbd5e1;">
                            <strong>Change:</strong> 
                            <span style="color: ${isIncrease ? '#10b981' : '#ef4444'}; font-weight: 600;">
                                ${isIncrease ? '+' : ''}${change}%
                            </span>
                        </p>
                    </div>
                    <div style="background: #fff7ed; border-radius: 12px; padding: 12px; margin-top: 15px;">
                        <p style="color: #9a3412; margin: 0;">
                            <i class="ri-information-line" style="margin-right: 8px;"></i>
                            This change will affect all new transactions immediately.
                        </p>
                    </div>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, update rate',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            preConfirm: () => {
                return new Promise((resolve) => {
                    Swal.showLoading();
                    setTimeout(() => {
                        resolve();
                    }, 500);
                });
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Show processing state
                const updateBtn = document.getElementById('updateBtn');
                updateBtn.disabled = true;
                updateBtn.innerHTML = '<i class="ri-loader-4-line ri-spin"></i> Updating...';

                // Submit form
                form.submit();
            }
        });

        return false;
    }

    // Mini trend chart
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('rateTrend')?.getContext('2d');
        if (ctx) {
            const rates =
                <?php echo json_encode(array_reverse(array_slice(array_column($rate_history, 'rate'), 0, 10))); ?>;
            const labels = rates.map((_, i) => '');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        data: rates,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        borderWidth: 2,
                        pointRadius: 0,
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            enabled: false
                        }
                    },
                    scales: {
                        x: {
                            display: false
                        },
                        y: {
                            display: false
                        }
                    },
                    elements: {
                        line: {
                            borderJoinStyle: 'round'
                        }
                    }
                }
            });
        }

        // Set active mobile nav based on current page
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });
    });

    // Keyboard shortcut (Ctrl+Shift+R) to focus rate input
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.shiftKey && e.key === 'R') {
            e.preventDefault();
            document.querySelector('input[name="new_rate"]').focus();
        }
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>