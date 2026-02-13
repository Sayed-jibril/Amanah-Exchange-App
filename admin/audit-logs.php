<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();

// Pagination
$page = $_GET['page'] ?? 1;
$limit = 50;
$offset = ($page - 1) * $limit;

// Filters
$action_filter = $_GET['action'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Build query
$query = "SELECT al.*, u.full_name, u.email 
          FROM audit_logs al 
          LEFT JOIN users u ON al.user_id = u.id 
          WHERE DATE(al.created_at) BETWEEN :date_from AND :date_to";

$count_query = "SELECT COUNT(*) FROM audit_logs al 
                WHERE DATE(al.created_at) BETWEEN :date_from AND :date_to";

$params = [
    ':date_from' => $date_from,
    ':date_to' => $date_to
];

if(!empty($action_filter)) {
    $query .= " AND al.action = :action";
    $count_query .= " AND al.action = :action";
    $params[':action'] = $action_filter;
}

if(!empty($user_filter)) {
    $query .= " AND al.user_id = :user_id";
    $count_query .= " AND al.user_id = :user_id";
    $params[':user_id'] = $user_filter;
}

$query .= " ORDER BY al.created_at DESC LIMIT :limit OFFSET :offset";

// Get total count
$stmt = $db->prepare($count_query);
foreach($params as $key => &$val) {
    $stmt->bindParam($key, $val);
}
$stmt->execute();
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get logs
$stmt = $db->prepare($query);
foreach($params as $key => &$val) {
    $stmt->bindParam($key, $val);
}
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get distinct actions for filter
$query = "SELECT DISTINCT action FROM audit_logs ORDER BY action";
$stmt = $db->prepare($query);
$stmt->execute();
$actions = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Get users for filter
$query = "SELECT id, full_name, email FROM users WHERE role IN ('admin', 'user') ORDER BY full_name";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Audit Logs - Admin Dashboard</title>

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
        justify-content: center;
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

    .btn-sm {
        padding: 8px 16px;
        font-size: 12px;
        border-radius: 20px;
        background: var(--info-light);
        color: var(--info);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-sm:hover {
        background: var(--info);
        color: white;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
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
        color: var(--gray-500);
        margin-top: 4px;
        display: flex;
        gap: 12px;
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

    /* Filter Form */
    .filter-form {
        display: flex;
        gap: 16px;
        align-items: flex-end;
        flex-wrap: wrap;
        background: var(--gray-50);
        padding: 24px;
        border-radius: var(--radius-md);
        margin-bottom: 24px;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-group label {
        display: block;
        margin-bottom: 8px;
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .filter-group label i {
        color: var(--primary);
        font-size: 16px;
    }

    .filter-select,
    .filter-input {
        width: 100%;
        padding: 14px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        color: var(--gray-800);
        background: white;
        transition: all 0.3s ease;
    }

    .filter-select:hover,
    .filter-input:hover {
        border-color: var(--primary-light);
    }

    .filter-select:focus,
    .filter-input:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .filter-actions {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
        border-radius: var(--radius-md);
        margin-bottom: 24px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1200px;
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
    }

    .user-info {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .user-name {
        font-weight: 600;
        color: var(--gray-800);
    }

    .user-email {
        font-size: 11px;
        color: var(--gray-500);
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

    /* Action-specific badge colors */
    .badge[data-action="LOGIN"] {
        background: var(--info-light);
        color: var(--info);
    }

    .badge[data-action="LOGOUT"] {
        background: var(--gray-200);
        color: var(--gray-600);
    }

    .badge[data-action="CREATE"] {
        background: var(--success-light);
        color: var(--success);
    }

    .badge[data-action="UPDATE"] {
        background: var(--warning-light);
        color: var(--warning);
    }

    .badge[data-action="DELETE"] {
        background: var(--danger-light);
        color: var(--danger);
    }

    .badge[data-action="APPROVE"] {
        background: var(--success-light);
        color: var(--success);
    }

    .badge[data-action="REJECT"] {
        background: var(--danger-light);
        color: var(--danger);
    }

    /* Entity ID */
    .entity-id {
        font-family: monospace;
        font-weight: 600;
        color: var(--purple);
        background: var(--purple-light);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        display: inline-block;
    }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        gap: 8px;
        margin-top: 24px;
        flex-wrap: wrap;
    }

    .page-btn {
        padding: 10px 16px;
        border-radius: var(--radius-xs);
        background: white;
        color: var(--gray-700);
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        transition: all 0.3s ease;
        border: 1px solid var(--gray-200);
        min-width: 44px;
        text-align: center;
    }

    .page-btn:hover {
        background: var(--primary-soft);
        color: var(--primary);
        border-color: var(--primary);
        transform: translateY(-2px);
    }

    .page-btn.active {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: white;
        border: none;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        padding: 30px;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-2xl);
        z-index: 1000;
        max-width: 700px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
    }

    .modal.active {
        display: block;
        animation: modalSlideIn 0.3s ease;
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translate(-50%, -40%);
        }

        to {
            opacity: 1;
            transform: translate(-50%, -50%);
        }
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--gray-200);
    }

    .modal-header h3 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-800);
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: var(--gray-500);
        transition: all 0.3s ease;
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
    }

    .modal-close:hover {
        background: var(--gray-100);
        color: var(--danger);
        transform: rotate(90deg);
    }

    .modal-content {
        margin-bottom: 20px;
    }

    .modal-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        z-index: 999;
    }

    .modal-overlay.active {
        display: block;
    }

    /* JSON Preview */
    .json-preview {
        background: var(--gray-50);
        border-radius: var(--radius-md);
        padding: 16px;
        margin-top: 12px;
        border: 1px solid var(--gray-200);
    }

    .json-preview pre {
        font-family: 'Monaco', 'Menlo', monospace;
        font-size: 13px;
        line-height: 1.6;
        color: var(--gray-700);
        overflow-x: auto;
        white-space: pre-wrap;
        word-wrap: break-word;
    }

    .json-label {
        font-weight: 600;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .json-label.old {
        color: var(--danger);
    }

    .json-label.new {
        color: var(--success);
    }

    /* Mobile Bottom Navigation */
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

        .filter-form {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-group {
            width: 100%;
        }

        .filter-actions {
            width: 100%;
        }

        .filter-actions .btn {
            flex: 1;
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

        .card-title i {
            width: 36px;
            height: 36px;
            font-size: 18px;
        }

        .card-title h2 {
            font-size: 18px;
        }

        .mobile-bottom-nav {
            display: block;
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

        .table-responsive {
            margin: 0 -5px;
        }

        td,
        th {
            padding: 12px 8px;
            font-size: 13px;
        }

        .badge {
            padding: 4px 10px;
            font-size: 11px;
        }

        .pagination {
            gap: 4px;
        }

        .page-btn {
            padding: 8px 12px;
            min-width: 36px;
            font-size: 12px;
        }
    }

    @media screen and (max-width: 480px) {
        .container {
            padding: 12px;
            padding-bottom: 80px;
        }

        .page-header h1 {
            font-size: 24px;
        }

        .card {
            padding: 16px;
        }

        .stat-label {
            font-size: 11px;
        }

        .modal {
            padding: 20px;
            width: 95%;
        }
    }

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

    /* Touch-friendly improvements */
    button,
    .btn,
    .page-btn,
    .mobile-nav-item {
        min-height: 44px;
        touch-action: manipulation;
    }

    input,
    select,
    textarea {
        font-size: 16px !important;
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

    /* Print styles */
    @media print {

        .mobile-bottom-nav,
        .bg-animation,
        .btn,
        .header-actions,
        .filter-form,
        .pagination {
            display: none !important;
        }

        .container {
            padding: 0;
        }

        .card {
            break-inside: avoid;
            box-shadow: none;
            border: 1px solid #ddd;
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
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Home</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item">
                <i class="ri-swap-line"></i>
                <span>Trans.</span>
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
                    <i class="ri-history-line" style="margin-right: 12px;"></i>
                    Audit Logs
                </h1>
                <p>
                    <i class="ri-file-list-3-line"></i>
                    Track all system activities and changes
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-outline" onclick="exportToCSV()">
                    <i class="ri-download-line"></i>
                    <span class="hide-mobile">Export Logs</span>
                    <span class="show-mobile">Export</span>
                </button>
                <button class="btn btn-primary" onclick="window.location.reload()">
                    <i class="ri-refresh-line"></i>
                    <span class="hide-mobile">Refresh</span>
                    <span class="show-mobile">Refresh</span>
                </button>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-form" data-aos="fade-up">
            <form method="GET" style="width: 100%; display: flex; flex-wrap: wrap; gap: 16px;">
                <div class="filter-group">
                    <label>
                        <i class="ri-flag-line"></i>
                        Action Type
                    </label>
                    <select name="action" class="filter-select">
                        <option value="">All Actions</option>
                        <?php foreach($actions as $action): ?>
                        <option value="<?php echo $action; ?>"
                            <?php echo $action_filter == $action ? 'selected' : ''; ?>>
                            <?php echo $action; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>
                        <i class="ri-user-line"></i>
                        User
                    </label>
                    <select name="user_id" class="filter-select">
                        <option value="">All Users</option>
                        <?php foreach($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>"
                            <?php echo $user_filter == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo $user['full_name']; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>
                        <i class="ri-calendar-line"></i>
                        From Date
                    </label>
                    <input type="date" name="date_from" class="filter-input" value="<?php echo $date_from; ?>">
                </div>

                <div class="filter-group">
                    <label>
                        <i class="ri-calendar-line"></i>
                        To Date
                    </label>
                    <input type="date" name="date_to" class="filter-input" value="<?php echo $date_to; ?>">
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-filter-3-line"></i>
                        Apply
                    </button>
                    <a href="audit-logs.php" class="btn btn-outline">
                        <i class="ri-restart-line"></i>
                        Clear
                    </a>
                </div>
            </form>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                <div class="stat-icon">
                    <i class="ri-file-list-3-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Total Logs</div>
                    <div class="stat-value"><?php echo number_format($total_records); ?></div>
                    <div class="stat-sub">
                        <i class="ri-calendar-line"></i>
                        Last 7 days
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                <div class="stat-icon">
                    <i class="ri-calendar-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Date Range</div>
                    <div class="stat-value" style="font-size: 18px;"><?php echo date('d M', strtotime($date_from)); ?> -
                        <?php echo date('d M', strtotime($date_to)); ?></div>
                    <div class="stat-sub">
                        <i class="ri-time-line"></i>
                        <?php echo (strtotime($date_to) - strtotime($date_from)) / 86400 + 1; ?> days
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                <div class="stat-icon">
                    <i class="ri-user-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Unique Users</div>
                    <div class="stat-value">
                        <?php 
                            $unique_users = array_unique(array_column($logs, 'user_id'));
                            echo count(array_filter($unique_users));
                        ?>
                    </div>
                    <div class="stat-sub">
                        <i class="ri-group-line"></i>
                        active users
                    </div>
                </div>
            </div>

            <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                <div class="stat-icon">
                    <i class="ri-flashlight-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-label">Actions</div>
                    <div class="stat-value"><?php echo count($actions); ?></div>
                    <div class="stat-sub">
                        <i class="ri-stack-line"></i>
                        unique types
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs Table Card -->
        <div class="card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-file-list-3-line"></i>
                    <h2>System Activity Logs</h2>
                </div>
                <span class="card-badge">
                    <i class="ri-database-2-line"></i>
                    Page <?php echo $page; ?> of <?php echo $total_pages; ?>
                </span>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Entity</th>
                            <th>Entity ID</th>
                            <th>IP Address</th>
                            <th>Changes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($logs)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 60px;">
                                <i class="ri-inbox-line"
                                    style="font-size: 48px; color: var(--gray-400); margin-bottom: 15px; display: block;"></i>
                                <h3 style="color: var(--gray-600); margin-bottom: 5px;">No Logs Found</h3>
                                <p style="color: var(--gray-500);">Try adjusting your filters</p>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($logs as $log): ?>
                        <tr>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($log['created_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if($log['full_name']): ?>
                                <div class="user-info">
                                    <span class="user-name"><?php echo htmlspecialchars($log['full_name']); ?></span>
                                    <span class="user-email"><?php echo $log['email']; ?></span>
                                </div>
                                <?php else: ?>
                                <span class="badge badge-purple">
                                    <i class="ri-computer-line"></i>
                                    System
                                </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                    $action_class = '';
                                    $action_icon = '';
                                    if(strpos($log['action'], 'LOGIN') !== false) {
                                        $action_class = 'badge-info';
                                        $action_icon = 'ri-login-box-line';
                                    } elseif(strpos($log['action'], 'CREATE') !== false) {
                                        $action_class = 'badge-success';
                                        $action_icon = 'ri-add-line';
                                    } elseif(strpos($log['action'], 'UPDATE') !== false || strpos($log['action'], 'EDIT') !== false) {
                                        $action_class = 'badge-warning';
                                        $action_icon = 'ri-pencil-line';
                                    } elseif(strpos($log['action'], 'DELETE') !== false) {
                                        $action_class = 'badge-danger';
                                        $action_icon = 'ri-delete-bin-line';
                                    } elseif(strpos($log['action'], 'APPROVE') !== false) {
                                        $action_class = 'badge-success';
                                        $action_icon = 'ri-check-line';
                                    } elseif(strpos($log['action'], 'REJECT') !== false) {
                                        $action_class = 'badge-danger';
                                        $action_icon = 'ri-close-line';
                                    } else {
                                        $action_class = 'badge-info';
                                        $action_icon = 'ri-information-line';
                                    }
                                ?>
                                <span class="badge <?php echo $action_class; ?>">
                                    <i class="<?php echo $action_icon; ?>"></i>
                                    <?php echo $log['action']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-purple">
                                    <?php echo $log['entity_type']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if($log['entity_id']): ?>
                                <span class="entity-id">#<?php echo $log['entity_id']; ?></span>
                                <?php else: ?>
                                <span style="color: var(--gray-400);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($log['ip_address']): ?>
                                <span style="font-family: monospace;"><?php echo $log['ip_address']; ?></span>
                                <?php else: ?>
                                <span style="color: var(--gray-400);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($log['old_values'] || $log['new_values']): ?>
                                <button onclick="showDetails(<?php echo htmlspecialchars(json_encode($log)); ?>)"
                                    class="btn-sm">
                                    <i class="ri-file-copy-line"></i>
                                    View Changes
                                </button>
                                <?php else: ?>
                                <span style="color: var(--gray-400);">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&action=<?php echo $action_filter; ?>&user_id=<?php echo $user_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                    class="page-btn">
                    <i class="ri-arrow-left-line"></i>
                </a>
                <?php endif; ?>

                <?php 
                $start = max(1, $page - 2);
                $end = min($total_pages, $page + 2);
                for($i = $start; $i <= $end; $i++): 
                ?>
                <a href="?page=<?php echo $i; ?>&action=<?php echo $action_filter; ?>&user_id=<?php echo $user_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                    class="page-btn <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>

                <?php if($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&action=<?php echo $action_filter; ?>&user_id=<?php echo $user_filter; ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>"
                    class="page-btn">
                    <i class="ri-arrow-right-line"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal" id="detailsModal">
        <div class="modal-header">
            <h3>
                <i class="ri-file-copy-line" style="color: var(--primary);"></i>
                Change Details
            </h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-content" id="detailsContent"></div>
        <div style="display: flex; justify-content: flex-end; margin-top: 20px;">
            <button onclick="closeModal()" class="btn btn-primary">Close</button>
        </div>
    </div>

    <div class="modal-overlay" id="modalOverlay" onclick="closeModal()"></div>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100,
        disable: window.innerWidth < 768
    });

    function showDetails(log) {
        const content = document.getElementById('detailsContent');
        let html = '<div style="display: grid; gap: 20px;">';

        if (log.old_values && log.old_values !== 'null') {
            try {
                const oldValues = JSON.parse(log.old_values);
                html += `
                    <div class="json-preview">
                        <div class="json-label old">
                            <i class="ri-history-line"></i>
                            Previous Values:
                        </div>
                        <pre>${JSON.stringify(oldValues, null, 2)}</pre>
                    </div>
                `;
            } catch (e) {
                console.error('Error parsing old values');
            }
        }

        if (log.new_values && log.new_values !== 'null') {
            try {
                const newValues = JSON.parse(log.new_values);
                html += `
                    <div class="json-preview">
                        <div class="json-label new">
                            <i class="ri-file-copy-line"></i>
                            New Values:
                        </div>
                        <pre>${JSON.stringify(newValues, null, 2)}</pre>
                    </div>
                `;
            } catch (e) {
                console.error('Error parsing new values');
            }
        }

        if (!log.old_values && !log.new_values) {
            html += '<p style="color: var(--gray-500); text-align: center;">No detailed changes recorded</p>';
        }

        html += '</div>';
        content.innerHTML = html;

        document.getElementById('detailsModal').classList.add('active');
        document.getElementById('modalOverlay').classList.add('active');
    }

    function closeModal() {
        document.getElementById('detailsModal').classList.remove('active');
        document.getElementById('modalOverlay').classList.remove('active');
    }

    // Export to CSV function
    function exportToCSV() {
        let csv = [];
        let rows = document.querySelectorAll('table tr');

        rows.forEach(row => {
            let rowData = [];
            row.querySelectorAll('th, td').forEach(cell => {
                // Clean the text content
                let text = cell.innerText.replace(/[^\x20-\x7E]/g, '').trim();
                rowData.push('"' + text.replace(/"/g, '""') + '"');
            });
            if (rowData.length > 0 && rowData.join(',').length > 1) {
                csv.push(rowData.join(','));
            }
        });

        if (csv.length > 1) {
            let csvFile = new Blob([csv.join('\n')], {
                type: 'text/csv'
            });
            let downloadLink = document.createElement('a');
            downloadLink.download = 'audit_logs_<?php echo date('Y-m-d'); ?>.csv';
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);

            Swal.fire({
                icon: 'success',
                title: 'Export Complete',
                text: 'Audit logs have been exported successfully.',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
        } else {
            Swal.fire({
                icon: 'info',
                title: 'No Data',
                text: 'No logs to export.',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        }
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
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

    // Keyboard shortcut for refresh (Ctrl+R)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            window.location.reload();
        }
    });
    </script>

    <style>
    /* Additional styles for audit logs */
    .entity-id {
        font-family: 'Monaco', 'Menlo', monospace;
        font-weight: 600;
        color: var(--purple);
        background: var(--purple-light);
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        display: inline-block;
    }

    .json-preview {
        background: var(--gray-50);
        border-radius: var(--radius-md);
        padding: 16px;
        border: 1px solid var(--gray-200);
        transition: all 0.3s ease;
    }

    .json-preview:hover {
        border-color: var(--primary-light);
        box-shadow: var(--shadow-md);
    }

    .json-preview pre {
        font-family: 'Monaco', 'Menlo', monospace;
        font-size: 12px;
        line-height: 1.6;
        color: var(--gray-700);
        overflow-x: auto;
        white-space: pre-wrap;
        word-wrap: break-word;
        margin: 0;
    }

    .json-label {
        font-weight: 600;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
    }

    .json-label.old {
        color: var(--danger);
    }

    .json-label.new {
        color: var(--success);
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
    }
    </style>
</body>

</html>