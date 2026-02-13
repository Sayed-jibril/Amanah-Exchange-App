<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$user_id = $_GET['user_id'] ?? 0;

// Get user details
$query = "SELECT * FROM users WHERE id = :id";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$user) {
    header('Location: users.php?error=not_found');
    exit();
}

// Get user transactions
$query = "SELECT * FROM transactions WHERE user_id = :user_id ORDER BY created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate stats
$total_sent = array_sum(array_column($transactions, 'amount_sek'));
$total_received = array_sum(array_column($transactions, 'amount_try'));
$pending_count = count(array_filter($transactions, fn($t) => $t['status'] == 'pending'));
$completed_count = count(array_filter($transactions, fn($t) => $t['status'] == 'paid'));

// Monthly data for chart
$monthly_data = [];
foreach($transactions as $t) {
    $month = date('M Y', strtotime($t['created_at']));
    if(!isset($monthly_data[$month])) {
        $monthly_data[$month] = ['sek' => 0, 'try' => 0, 'count' => 0];
    }
    $monthly_data[$month]['sek'] += $t['amount_sek'];
    $monthly_data[$month]['try'] += $t['amount_try'];
    $monthly_data[$month]['count']++;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>User Transactions - <?php echo htmlspecialchars($user['full_name']); ?></title>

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

    <!-- Chart.js for beautiful charts -->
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

    /* Navigation */
    .back-navigation {
        margin-bottom: 24px;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 12px 24px;
        background: white;
        border-radius: var(--radius-sm);
        color: var(--gray-700);
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--gray-200);
        transition: all 0.3s ease;
    }

    .back-link:hover {
        transform: translateX(-5px);
        background: var(--primary-soft);
        border-color: var(--primary-light);
        color: var(--primary);
    }

    .back-link i {
        font-size: 18px;
    }

    /* Profile Header */
    .profile-header {
        background: white;
        border-radius: var(--radius-lg);
        padding: 32px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-xl);
        border: 1px solid var(--gray-100);
        position: relative;
        overflow: hidden;
        display: flex;
        align-items: center;
        gap: 32px;
        flex-wrap: wrap;
    }

    .profile-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 300px;
        height: 100%;
        background: linear-gradient(135deg, var(--primary-soft), transparent);
        opacity: 0.5;
        pointer-events: none;
    }

    .profile-avatar {
        width: 120px;
        height: 120px;
        background: linear-gradient(145deg, var(--primary), var(--purple));
        border-radius: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 48px;
        font-weight: 600;
        box-shadow: var(--shadow-xl);
        position: relative;
        z-index: 1;
    }

    .profile-info {
        flex: 1;
        position: relative;
        z-index: 1;
    }

    .profile-info h1 {
        font-size: 36px;
        font-weight: 800;
        background: linear-gradient(135deg, var(--gray-900), var(--primary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        margin-bottom: 8px;
        letter-spacing: -0.02em;
    }

    .profile-meta {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }

    .profile-meta-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--gray-600);
        font-size: 14px;
        background: var(--gray-50);
        padding: 6px 16px;
        border-radius: 30px;
    }

    .profile-meta-item i {
        color: var(--primary);
        font-size: 16px;
    }

    .profile-badges {
        display: flex;
        gap: 12px;
        position: relative;
        z-index: 1;
    }

    .badge {
        padding: 8px 20px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        background: white;
        border: 1px solid var(--gray-200);
        box-shadow: var(--shadow-sm);
    }

    .badge i {
        font-size: 16px;
    }

    .badge-success {
        background: var(--success-light);
        color: var(--success);
        border-color: var(--success);
    }

    .badge-warning {
        background: var(--warning-light);
        color: var(--warning);
        border-color: var(--warning);
    }

    .badge-danger {
        background: var(--danger-light);
        color: var(--danger);
        border-color: var(--danger);
    }

    .badge-purple {
        background: var(--purple-light);
        color: var(--purple);
        border-color: var(--purple);
    }

    .badge-pink {
        background: var(--pink-light);
        color: var(--pink);
        border-color: var(--pink);
    }

    .badge-info {
        background: var(--info-light);
        color: var(--info);
        border-color: var(--info);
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
    }

    /* Chart Card */
    .chart-card {
        background: white;
        border-radius: var(--radius-lg);
        padding: 24px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-100);
    }

    .chart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
    }

    .chart-title {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .chart-title i {
        width: 44px;
        height: 44px;
        background: linear-gradient(135deg, var(--primary-soft), white);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 22px;
    }

    .chart-title h2 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
    }

    .chart-legend {
        display: flex;
        gap: 20px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: var(--gray-600);
    }

    .legend-color {
        width: 12px;
        height: 12px;
        border-radius: 4px;
    }

    .legend-color.sek {
        background: linear-gradient(135deg, #2563eb, #60a5fa);
    }

    .legend-color.try {
        background: linear-gradient(135deg, #10b981, #34d399);
    }

    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }

    /* Transactions Card */
    .transactions-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-xl);
        overflow: hidden;
        border: 1px solid var(--gray-100);
    }

    .card-header {
        padding: 24px 28px;
        background: linear-gradient(145deg, white, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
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
        background: var(--warning-light);
        color: var(--warning);
        padding: 8px 16px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Table Styles */
    .table-container {
        overflow-x: auto;
        padding: 0 24px 24px 24px;
    }

    .transactions-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1200px;
    }

    .transactions-table th {
        text-align: left;
        padding: 16px 12px;
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
    }

    .transactions-table td {
        padding: 16px 12px;
        border-bottom: 1px solid var(--gray-100);
        color: var(--gray-700);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .transactions-table tbody tr {
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .transactions-table tbody tr:hover {
        background: var(--gray-50);
        transform: scale(1.01);
        box-shadow: var(--shadow-md);
    }

    .reference-code {
        font-family: 'Inter', monospace;
        font-weight: 600;
        color: var(--primary);
        background: var(--primary-soft);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        display: inline-block;
    }

    .amount-sek {
        font-weight: 600;
        color: var(--primary);
    }

    .amount-try {
        font-weight: 600;
        color: var(--success);
    }

    .status-badge {
        padding: 6px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .status-badge.paid {
        background: var(--success-light);
        color: var(--success);
    }

    .status-badge.pending {
        background: var(--warning-light);
        color: var(--warning);
    }

    .status-badge.failed {
        background: var(--danger-light);
        color: var(--danger);
    }

    .btn-view {
        padding: 8px 16px;
        background: var(--primary-soft);
        color: var(--primary);
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1px solid var(--primary-light);
    }

    .btn-view:hover {
        background: var(--primary);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 80px 24px;
    }

    .empty-icon {
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, var(--gray-100), white);
        border-radius: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
        font-size: 48px;
        color: var(--gray-400);
    }

    .empty-state h3 {
        font-size: 24px;
        font-weight: 700;
        color: var(--gray-700);
        margin-bottom: 8px;
    }

    .empty-state p {
        color: var(--gray-500);
        font-size: 16px;
        margin-bottom: 24px;
    }

    .btn-empty {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        background: var(--primary);
        color: white;
        text-decoration: none;
        border-radius: var(--radius-sm);
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-empty:hover {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    /* Responsive Design */
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media screen and (max-width: 1024px) {
        .container {
            padding: 20px;
        }

        .profile-header {
            flex-direction: column;
            text-align: center;
        }

        .profile-meta {
            justify-content: center;
        }

        .profile-badges {
            justify-content: center;
        }
    }

    @media screen and (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .profile-header h1 {
            font-size: 28px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            font-size: 40px;
        }

        .chart-header {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 16px;
        }

        .profile-meta-item {
            width: 100%;
            justify-content: center;
        }

        .profile-badges {
            flex-direction: column;
            width: 100%;
        }

        .badge {
            justify-content: center;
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

    <div class="container">
        <!-- Back Navigation -->
        <div class="back-navigation" data-aos="fade-right">
            <a href="users.php" class="back-link">
                <i class="ri-arrow-left-line"></i>
                <span>Back to User Management</span>
            </a>
        </div>

        <!-- Profile Header -->
        <div class="profile-header" data-aos="fade-up">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
            </div>
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($user['full_name']); ?></h1>
                <div class="profile-meta">
                    <span class="profile-meta-item">
                        <i class="ri-mail-line"></i>
                        <?php echo $user['email']; ?>
                    </span>
                    <span class="profile-meta-item">
                        <i class="ri-phone-line"></i>
                        <?php echo $user['phone'] ?: 'Not provided'; ?>
                    </span>
                    <span class="profile-meta-item">
                        <i class="ri-calendar-line"></i>
                        Joined <?php echo date('M Y', strtotime($user['created_at'])); ?>
                    </span>
                    <span class="profile-meta-item">
                        <i class="ri-time-line"></i>
                        Last login:
                        <?php echo $user['last_login'] ? date('d M Y', strtotime($user['last_login'])) : 'Never'; ?>
                    </span>
                </div>
            </div>
            <div class="profile-badges">
                <span class="badge <?php 
                    echo $user['status'] == 'active' ? 'badge-success' : 
                        ($user['status'] == 'pending' ? 'badge-warning' : 'badge-danger'); 
                ?>">
                    <i class="ri-shield-user-line"></i>
                    <?php echo ucfirst($user['status']); ?>
                </span>
                <span class="badge <?php echo $user['role'] == 'admin' ? 'badge-purple' : 'badge-info'; ?>">
                    <i class="<?php echo $user['role'] == 'admin' ? 'ri-crown-line' : 'ri-user-line'; ?>"></i>
                    <?php echo ucfirst($user['role']); ?>
                </span>
                <?php if($user['email_verified']): ?>
                <span class="badge badge-success">
                    <i class="ri-verified-badge-line"></i>
                    Verified
                </span>
                <?php else: ?>
                <span class="badge badge-warning">
                    <i class="ri-mail-close-line"></i>
                    Unverified
                </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <!-- Total Sent SEK -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon">
                    <i class="ri-money-euro-circle-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Sent (SEK)</div>
                    <div class="stat-value"><?php echo number_format($total_sent, 2); ?> SEK</div>
                    <div class="stat-sub"><?php echo count($transactions); ?> transactions</div>
                </div>
            </div>

            <!-- Total Received TRY -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon">
                    <i class="ri-money-lira-circle-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Received (TRY)</div>
                    <div class="stat-value"><?php echo number_format($total_received, 2); ?> TRY</div>
                    <div class="stat-sub">At current rates</div>
                </div>
            </div>

            <!-- Transaction Stats -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon">
                    <i class="ri-swap-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Transactions</div>
                    <div class="stat-value"><?php echo count($transactions); ?></div>
                    <div class="stat-sub">
                        <span style="color: var(--success);"><?php echo $completed_count; ?> completed</span>
                        <?php if($pending_count > 0): ?>
                        <span style="color: var(--warning); margin-left: 8px;"><?php echo $pending_count; ?>
                            pending</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Average Amount -->
            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon">
                    <i class="ri-bar-chart-2-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Average Amount</div>
                    <div class="stat-value">
                        <?php echo count($transactions) > 0 ? number_format($total_sent / count($transactions), 2) : 0; ?>
                        SEK</div>
                    <div class="stat-sub">Per transaction</div>
                </div>
            </div>
        </div>

        <!-- Monthly Chart -->
        <?php if(!empty($monthly_data)): ?>
        <div class="chart-card" data-aos="fade-up">
            <div class="chart-header">
                <div class="chart-title">
                    <i class="ri-bar-chart-grouped-line"></i>
                    <h2>Monthly Activity</h2>
                </div>
                <div class="chart-legend">
                    <div class="legend-item">
                        <div class="legend-color sek"></div>
                        <span>Amount (SEK)</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color try"></div>
                        <span>Amount (TRY)</span>
                    </div>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Transactions List -->
        <div class="transactions-card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-file-list-3-line"></i>
                    <h2>Transaction History</h2>
                </div>
                <?php if($pending_count > 0): ?>
                <div class="card-badge">
                    <i class="ri-time-line"></i>
                    <?php echo $pending_count; ?> pending
                    <?php echo $pending_count == 1 ? 'transaction' : 'transactions'; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if(count($transactions) > 0): ?>
            <div class="table-container">
                <table class="transactions-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Date & Time</th>
                            <th>Sender</th>
                            <th>Bank Account</th>
                            <th>Amount (SEK)</th>
                            <th>Amount (TRY)</th>
                            <th>Exchange Rate</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($transactions as $t): ?>
                        <tr onclick="window.location.href='transaction-detail.php?id=<?php echo $t['id']; ?>'">
                            <td>
                                <span class="reference-code"><?php echo $t['reference_code']; ?></span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($t['created_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i', strtotime($t['created_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo htmlspecialchars($t['sender_name']); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo htmlspecialchars($t['bank_name']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span
                                    style="font-family: monospace;"><?php echo htmlspecialchars($t['account_number']); ?></span>
                            </td>
                            <td>
                                <span class="amount-sek"><?php echo number_format($t['amount_sek'], 2); ?> SEK</span>
                            </td>
                            <td>
                                <span class="amount-try"><?php echo number_format($t['amount_try'], 2); ?> TRY</span>
                            </td>
                            <td>
                                <span style="font-weight: 500;">1 SEK =
                                    <?php echo number_format($t['exchange_rate_used'], 4); ?> TRY</span>
                            </td>
                            <td>
                                <?php 
                                    $status_class = '';
                                    $status_icon = '';
                                    switch($t['status']) {
                                        case 'paid':
                                            $status_class = 'paid';
                                            $status_icon = 'ri-checkbox-circle-line';
                                            break;
                                        case 'pending':
                                            $status_class = 'pending';
                                            $status_icon = 'ri-time-line';
                                            break;
                                        default:
                                            $status_class = 'failed';
                                            $status_icon = 'ri-close-circle-line';
                                    }
                                ?>
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <i class="<?php echo $status_icon; ?>"></i>
                                    <?php echo ucfirst($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="transaction-detail.php?id=<?php echo $t['id']; ?>" class="btn-view"
                                    onclick="event.stopPropagation();">
                                    <i class="ri-eye-line"></i>
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="ri-inbox-line"></i>
                </div>
                <h3>No Transactions Yet</h3>
                <p>This user hasn't made any transactions in the system.</p>
                <a href="users.php" class="btn-empty">
                    <i class="ri-arrow-left-line"></i>
                    Back to Users
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });

    <?php if(!empty($monthly_data)): ?>
    // Monthly Chart
    const ctx = document.getElementById('monthlyChart').getContext('2d');
    const months = <?php echo json_encode(array_keys($monthly_data)); ?>;
    const sekData = <?php echo json_encode(array_column($monthly_data, 'sek')); ?>;
    const tryData = <?php echo json_encode(array_column($monthly_data, 'try')); ?>;
    const countData = <?php echo json_encode(array_column($monthly_data, 'count')); ?>;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: months,
            datasets: [{
                    label: 'Amount (SEK)',
                    data: sekData,
                    backgroundColor: 'rgba(37, 99, 235, 0.8)',
                    borderRadius: 8,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                },
                {
                    label: 'Amount (TRY)',
                    data: tryData,
                    backgroundColor: 'rgba(16, 185, 129, 0.8)',
                    borderRadius: 8,
                    barPercentage: 0.6,
                    categoryPercentage: 0.8
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'white',
                    titleColor: '#1f2937',
                    bodyColor: '#4b5563',
                    borderColor: '#e5e7eb',
                    borderWidth: 1,
                    padding: 12,
                    callbacks: {
                        afterBody: function(context) {
                            const index = context[0].dataIndex;
                            return `Transactions: ${countData[index]}`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: '#f3f4f6'
                    },
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString();
                        }
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    <?php endif; ?>
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>