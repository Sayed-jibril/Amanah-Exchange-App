<?php
require_once '../includes/user-header.php';
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();
$message = '';
$error = '';
$success_alert = false;
$alert_data = [];

// Handle profile update
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if($action == 'update_profile') {
        $full_name = cleanInput($_POST['full_name']);
        $phone = cleanInput($_POST['phone']);
        $email = cleanInput($_POST['email']);
        
        // Check if email already exists for other users
        $check = "SELECT id FROM users WHERE email = :email AND id != :id";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $error = 'Email already in use by another account';
        } else {
            $query = "UPDATE users SET full_name = :name, phone = :phone, email = :email WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $full_name);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':id', $user['id']);
            
            if($stmt->execute()) {
                $_SESSION['user_name'] = $full_name;
                $success_alert = true;
                $alert_data = [
                    'type' => 'profile',
                    'title' => 'Profile Updated!',
                    'message' => 'Your personal information has been successfully updated.',
                    'icon' => 'success'
                ];
                $user = getCurrentUser(); // Refresh user data
                logActivity($user['id'], 'UPDATE_PROFILE', 'user', $user['id']);
            }
        }
    }
    
    elseif($action == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        $query = "SELECT password_hash FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        $current_hash = $stmt->fetchColumn();
        
        if(!password_verify($current_password, $current_hash)) {
            $error = 'Current password is incorrect';
        } elseif(strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters';
        } elseif($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } else {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update = "UPDATE users SET password_hash = :hash WHERE id = :id";
            $stmt = $db->prepare($update);
            $stmt->bindParam(':hash', $new_hash);
            $stmt->bindParam(':id', $user['id']);
            
            if($stmt->execute()) {
                $success_alert = true;
                $alert_data = [
                    'type' => 'password',
                    'title' => 'Password Changed!',
                    'message' => 'Your password has been updated successfully.',
                    'icon' => 'success'
                ];
                logActivity($user['id'], 'CHANGE_PASSWORD', 'user', $user['id']);
            }
        }
    }
    
    elseif($action == 'upload_avatar') {
        if(isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $upload = uploadFile($_FILES['avatar'], 'avatars');
            if($upload['success']) {
                $query = "UPDATE users SET profile_pic = :pic WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':pic', $upload['filename']);
                $stmt->bindParam(':id', $user['id']);
                
                if($stmt->execute()) {
                    $success_alert = true;
                    $alert_data = [
                        'type' => 'avatar',
                        'title' => 'Profile Picture Updated!',
                        'message' => 'Your profile picture has been changed successfully.',
                        'icon' => 'success'
                    ];
                    $user = getCurrentUser();
                }
            } else {
                $error = $upload['message'];
            }
        }
    }
    
    elseif($action == 'save_notifications') {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
        $push_notifications = isset($_POST['push_notifications']) ? 1 : 0;
        
        // Update user preferences
        $query = "UPDATE users SET 
                  email_notifications = :email,
                  sms_notifications = :sms,
                  push_notifications = :push 
                  WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':email', $email_notifications);
        $stmt->bindParam(':sms', $sms_notifications);
        $stmt->bindParam(':push', $push_notifications);
        $stmt->bindParam(':id', $user['id']);
        
        if($stmt->execute()) {
            $success_alert = true;
            $alert_data = [
                'type' => 'notifications',
                'title' => 'Preferences Saved!',
                'message' => 'Your notification preferences have been updated.',
                'icon' => 'success'
            ];
            $user = getCurrentUser();
        }
    }
}

// Get user statistics
$query = "SELECT 
    COUNT(*) as total_transactions,
    COUNT(CASE WHEN status = 'paid' THEN 1 END) as successful,
    COALESCE(SUM(amount_sek), 0) as total_volume,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending
    FROM transactions WHERE user_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>My Profile - Exchange System</title>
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
        --danger-soft: #fef2f2;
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

    /* Page Header */
    .page-header {
        margin-bottom: 32px;
    }

    .page-title {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .page-title h1 {
        font-size: 32px;
        font-weight: 800;
        color: var(--gray-900);
        letter-spacing: -0.02em;
    }

    .page-subtitle {
        color: var(--gray-500);
        font-size: 15px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Alert Messages - Kept for errors only */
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

    /* Profile Layout */
    .profile-layout {
        display: grid;
        grid-template-columns: 360px 1fr;
        gap: 32px;
        align-items: start;
    }

    /* Profile Sidebar - STICKY */
    .profile-sidebar {
        position: sticky;
        top: 24px;
        display: flex;
        flex-direction: column;
        gap: 24px;
        max-height: calc(100vh - 48px);
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--gray-300) var(--gray-100);
    }

    .profile-sidebar::-webkit-scrollbar {
        width: 4px;
    }

    .profile-sidebar::-webkit-scrollbar-track {
        background: var(--gray-100);
        border-radius: 10px;
    }

    .profile-sidebar::-webkit-scrollbar-thumb {
        background: var(--gray-300);
        border-radius: 10px;
    }

    .profile-sidebar::-webkit-scrollbar-thumb:hover {
        background: var(--gray-400);
    }

    .profile-card {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .profile-header {
        padding: 32px;
        text-align: center;
        background: linear-gradient(145deg, #ffffff, var(--gray-50));
        border-bottom: 1px solid var(--gray-200);
    }

    .avatar-wrapper {
        position: relative;
        width: 140px;
        height: 140px;
        margin: 0 auto 24px;
    }

    .avatar {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: linear-gradient(145deg, var(--gray-200), var(--gray-100));
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        border: 4px solid white;
        box-shadow: var(--shadow-xl);
    }

    .avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
        font-size: 48px;
        font-weight: 600;
    }

    .avatar-upload-btn {
        position: absolute;
        bottom: 5px;
        right: 5px;
        width: 40px;
        height: 40px;
        background: white;
        border: 2px solid var(--gray-200);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 18px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-md);
    }

    .avatar-upload-btn:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
        transform: scale(1.1);
    }

    .profile-name {
        font-weight: 500;
        color: var(--gray-900);
        margin-bottom: 0px;
    }

    .profile-role {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 16px;
        background: var(--primary-soft);
        color: var(--primary);
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 12px;
    }

    .profile-member-since {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        color: var(--gray-500);
        font-size: 13px;
    }

    .status-indicator {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 16px 24px;
        background: var(--gray-50);
        border-radius: var(--radius-md);
        margin: 16px 24px 24px;
    }

    .status-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--success);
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

    .status-dot.inactive {
        background: var(--gray-400);
    }

    .status-dot.inactive::after {
        background: rgba(156, 163, 175, 0.2);
    }

    .status-info {
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .status-label {
        font-size: 12px;
        color: var(--gray-500);
    }

    .status-value {
        font-weight: 600;
        color: var(--gray-800);
    }

    /* Stats Card */
    .stats-card {
        padding: 24px;
        background: white;
    }

    .stats-title {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 16px;
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 20px;
    }

    .stats-title i {
        color: var(--primary);
        font-size: 20px;
    }

    .stats-list {
        list-style: none;
    }

    .stats-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid var(--gray-100);
    }

    .stats-item:last-child {
        border-bottom: none;
    }

    .stats-label {
        color: var(--gray-600);
        font-size: 14px;
    }

    .stats-value {
        font-weight: 700;
        color: var(--gray-900);
    }

    .stats-value.success {
        color: var(--success);
    }

    /* Main Content */
    .profile-content {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    .content-card {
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

    /* FIXED: Icon and text on same line */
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

    .form-control:read-only {
        background: var(--gray-50);
        border-color: var(--gray-200);
        color: var(--gray-600);
    }

    /* Password field specific fixes */
    .password-input-wrapper {
        position: relative;
        width: 100%;
    }

    .password-input-wrapper .input-wrapper {
        display: flex;
        align-items: center;
        width: 100%;
    }

    .password-toggle {
        position: absolute;
        right: 16px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--gray-400);
        cursor: pointer;
        font-size: 18px;
        z-index: 2;
        order: 3;
        background: white;
        padding: 4px;
        border-radius: 4px;
    }

    .password-toggle:hover {
        color: var(--primary);
    }

    /* Checkbox Styles */
    .checkbox-group {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .checkbox-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        background: var(--gray-50);
        border-radius: var(--radius-sm);
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .checkbox-item:hover {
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
        color: var(--gray-700);
    }

    .checkbox-desc {
        font-size: 12px;
        color: var(--gray-500);
        margin-top: 2px;
    }

    /* Danger Zone */
    .danger-zone {
        border: 1px solid var(--danger);
        background: linear-gradient(145deg, #ffffff, var(--danger-soft));
    }

    .danger-header {
        background: linear-gradient(145deg, #ffffff, var(--danger-soft));
        border-bottom-color: var(--danger-light);
    }

    .danger-header i {
        color: var(--danger);
    }

    .danger-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }

    .danger-info h4 {
        font-size: 16px;
        font-weight: 700;
        color: var(--danger);
        margin-bottom: 6px;
    }

    .danger-info p {
        color: var(--gray-600);
        font-size: 14px;
    }

    .btn {
        padding: 12px 28px;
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
        box-shadow: 0 8px 16px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px rgba(37, 99, 235, 0.3);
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

    .btn-danger {
        background: white;
        color: var(--danger);
        border: 1px solid var(--danger);
    }

    .btn-danger:hover {
        background: var(--danger);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(239, 68, 68, 0.2);
    }

    .btn-sm {
        padding: 8px 20px;
        font-size: 13px;
    }

    .btn-block {
        width: 100%;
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

        .profile-layout {
            grid-template-columns: 320px 1fr;
            gap: 24px;
        }
    }

    @media screen and (max-width: 1024px) {
        .profile-layout {
            grid-template-columns: 1fr;
            gap: 24px;
        }

        .profile-sidebar {
            position: static;
            max-height: none;
            overflow-y: visible;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .profile-card {
            margin-bottom: 0;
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

        .page-title h1 {
            font-size: 28px;
        }

        .profile-sidebar {
            grid-template-columns: 1fr;
        }

        .card-body {
            padding: 24px;
        }

        .card-header {
            padding: 20px 24px;
        }

        .card-header h2 {
            font-size: 18px;
        }

        .danger-content {
            flex-direction: column;
            align-items: flex-start;
        }

        .btn-danger {
            width: 100%;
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

        .page-title h1 {
            font-size: 24px;
        }

        .avatar-wrapper {
            width: 120px;
            height: 120px;
        }

        .profile-name {
            font-size: 20px;
        }

        .card-body {
            padding: 20px;
        }

        .card-header {
            padding: 16px 20px;
        }

        .checkbox-item {
            flex-direction: column;
            align-items: flex-start;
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
            <a href="profile.php" class="mobile-nav-item active">
                <i class="ri-user-line"></i>
                <span>Profile</span>
            </a>
        </div>
    </div>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="page-title">
                <h1>My Profile</h1>
            </div>
            <div class="page-subtitle">
                <i class="ri-user-settings-line"></i>
                <span>Manage your account settings and preferences</span>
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

        <!-- Profile Layout -->
        <div class="profile-layout">
            <!-- Left Sidebar - STICKY -->
            <div class="profile-sidebar">
                <!-- Profile Card -->
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="avatar-wrapper">
                            <div class="avatar">
                                <?php if(!empty($user['profile_pic']) && $user['profile_pic'] != 'default-avatar.png'): ?>
                                <img src="/assets/uploads/avatars/<?php echo $user['profile_pic']; ?>"
                                    alt="<?php echo $user['full_name']; ?>">
                                <?php else: ?>
                                <div class="avatar-placeholder">
                                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <form method="POST" enctype="multipart/form-data" id="avatarForm">
                                <input type="hidden" name="action" value="upload_avatar">
                                <input type="file" name="avatar" id="avatarUpload" accept="image/*"
                                    style="display: none;">
                                <button type="button" class="avatar-upload-btn"
                                    onclick="document.getElementById('avatarUpload').click()">
                                    <i class="ri-camera-line"></i>
                                </button>
                            </form>
                        </div>

                        <h3 class="profile-name"><?php echo htmlspecialchars($user['full_name']); ?></h3>

                        <span class="profile-role">
                            <i class="ri-shield-user-line"></i>
                            <?php echo ucfirst($user['role']); ?>
                        </span>

                        <div class="profile-member-since">
                            <i class="ri-calendar-line"></i>
                            Member since <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </div>

                        <div class="status-indicator">
                            <div class="status-dot <?php echo $user['status'] != 'active' ? 'inactive' : ''; ?>"></div>
                            <div class="status-info">
                                <span class="status-label">Account Status</span>
                                <span class="status-value">
                                    <?php 
                                    $status = $user['status'];
                                    $status_color = $status == 'active' ? 'success' : ($status == 'pending' ? 'warning' : 'danger');
                                    ?>
                                    <span style="color: var(--<?php echo $status_color; ?>);">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="stats-card">
                        <div class="stats-title">
                            <i class="ri-bar-chart-2-line"></i>
                            Account Statistics
                        </div>
                        <ul class="stats-list">
                            <li class="stats-item">
                                <span class="stats-label">
                                    <i class="ri-swap-line" style="margin-right: 8px;"></i>
                                    Total Transactions
                                </span>
                                <span
                                    class="stats-value"><?php echo number_format($stats['total_transactions'] ?? 0); ?></span>
                            </li>
                            <li class="stats-item">
                                <span class="stats-label">
                                    <i class="ri-checkbox-circle-line" style="margin-right: 8px;"></i>
                                    Successful
                                </span>
                                <span
                                    class="stats-value success"><?php echo number_format($stats['successful'] ?? 0); ?></span>
                            </li>
                            <li class="stats-item">
                                <span class="stats-label">
                                    <i class="ri-time-line" style="margin-right: 8px;"></i>
                                    Pending
                                </span>
                                <span class="stats-value"><?php echo number_format($stats['pending'] ?? 0); ?></span>
                            </li>
                            <li class="stats-item">
                                <span class="stats-label">
                                    <i class="ri-money-euro-circle-line" style="margin-right: 8px;"></i>
                                    Total Volume
                                </span>
                                <span class="stats-value"><?php echo number_format($stats['total_volume'] ?? 0, 0); ?>
                                    SEK</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="profile-content">
                <!-- Personal Information -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-user-3-line"></i>
                        <h2>Personal Information</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="profileForm">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="form-group">
                                <label for="full_name">Full Name</label>
                                <div class="input-wrapper">
                                    <i class="ri-user-line input-icon"></i>
                                    <input type="text" id="full_name" name="full_name" class="form-control" required
                                        placeholder="Enter your full name"
                                        value="<?php echo htmlspecialchars($user['full_name']); ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <div class="input-wrapper">
                                    <i class="ri-mail-line input-icon"></i>
                                    <input type="email" id="email" name="email" class="form-control" required
                                        placeholder="Enter your email address"
                                        value="<?php echo htmlspecialchars($user['email']); ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="phone">Phone Number</label>
                                <div class="input-wrapper">
                                    <i class="ri-phone-line input-icon"></i>
                                    <input type="tel" id="phone" name="phone" class="form-control" required
                                        placeholder="Enter your phone number"
                                        value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" onclick="return confirmProfileUpdate(event)">
                                <i class="ri-save-line"></i>
                                Update Profile
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-lock-password-line"></i>
                        <h2>Change Password</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="passwordForm">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <div class="password-input-wrapper">
                                    <div class="input-wrapper">
                                        <i class="ri-lock-line input-icon"></i>
                                        <input type="password" id="current_password" name="current_password"
                                            class="form-control" required placeholder="Enter current password">
                                        <i class="ri-eye-line password-toggle"
                                            onclick="togglePassword('current_password', this)"></i>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <div class="password-input-wrapper">
                                    <div class="input-wrapper">
                                        <i class="ri-lock-password-line input-icon"></i>
                                        <input type="password" id="new_password" name="new_password"
                                            class="form-control" required placeholder="Minimum 6 characters">
                                        <i class="ri-eye-line password-toggle"
                                            onclick="togglePassword('new_password', this)"></i>
                                    </div>
                                </div>
                                <div style="font-size: 12px; color: var(--gray-500); margin-top: 6px;">
                                    <i class="ri-information-line"></i>
                                    Password must be at least 6 characters
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <div class="password-input-wrapper">
                                    <div class="input-wrapper">
                                        <i class="ri-lock-password-line input-icon"></i>
                                        <input type="password" id="confirm_password" name="confirm_password"
                                            class="form-control" required placeholder="Re-enter new password">
                                        <i class="ri-eye-line password-toggle"
                                            onclick="togglePassword('confirm_password', this)"></i>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" onclick="return confirmPasswordChange(event)">
                                <i class="ri-shield-keyhole-line"></i>
                                Change Password
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Notification Preferences -->
                <div class="content-card">
                    <div class="card-header">
                        <i class="ri-notification-4-line"></i>
                        <h2>Notification Preferences</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="notificationsForm">
                            <input type="hidden" name="action" value="save_notifications">

                            <div class="checkbox-group">
                                <label class="checkbox-item">
                                    <span class="checkbox-custom" onclick="toggleCheckbox(this)">
                                        <i class="ri-check-line"></i>
                                    </span>
                                    <input type="checkbox" name="email_notifications" style="display: none;"
                                        <?php echo ($user['email_notifications'] ?? 1) ? 'checked' : ''; ?>>
                                    <div class="checkbox-label">
                                        <strong>Email Notifications</strong>
                                        <div class="checkbox-desc">Receive transaction updates via email</div>
                                    </div>
                                </label>

                                <label class="checkbox-item">
                                    <span class="checkbox-custom" onclick="toggleCheckbox(this)">
                                        <i class="ri-check-line"></i>
                                    </span>
                                    <input type="checkbox" name="sms_notifications" style="display: none;"
                                        <?php echo ($user['sms_notifications'] ?? 1) ? 'checked' : ''; ?>>
                                    <div class="checkbox-label">
                                        <strong>SMS Alerts</strong>
                                        <div class="checkbox-desc">Get payment confirmations via SMS</div>
                                    </div>
                                </label>

                                <label class="checkbox-item">
                                    <span class="checkbox-custom" onclick="toggleCheckbox(this)">
                                        <i class="ri-check-line"></i>
                                    </span>
                                    <input type="checkbox" name="push_notifications" style="display: none;"
                                        <?php echo ($user['push_notifications'] ?? 0) ? 'checked' : ''; ?>>
                                    <div class="checkbox-label">
                                        <strong>Push Notifications</strong>
                                        <div class="checkbox-desc">Receive instant alerts in your browser</div>
                                    </div>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary" style="margin-top: 24px;"
                                onclick="return confirmNotificationsSave(event)">
                                <i class="ri-save-3-line"></i>
                                Save Preferences
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Danger Zone -->
                <div class="content-card danger-zone">
                    <div class="card-header danger-header">
                        <i class="ri-alert-line"></i>
                        <h2 style="color: var(--danger);">Danger Zone</h2>
                    </div>
                    <div class="card-body">
                        <div class="danger-content">
                            <div class="danger-info">
                                <h4>Deactivate Account</h4>
                                <p>This will suspend your account and you won't be able to create new transactions.</p>
                            </div>
                            <button class="btn btn-danger" onclick="confirmDeactivate()">
                                <i class="ri-shield-user-line"></i>
                                Deactivate Account
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if($success_alert): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Trigger confetti for special occasions
        if ('<?php echo $alert_data['type']; ?>' === 'profile' || '<?php echo $alert_data['type']; ?>' ===
            'avatar') {
            confetti({
                particleCount: 100,
                spread: 70,
                origin: {
                    y: 0.6
                },
                colors: ['#2563eb', '#10b981', '#f59e0b']
            });
        }

        // Customize message based on action type
        let html = '';
        switch ('<?php echo $alert_data['type']; ?>') {
            case 'profile':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-user-star-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">Profile Updated!</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;">${'<?php echo $alert_data['message']; ?>'}</p>
                        <div style="background: #f3f4f6; border-radius: 10px; padding: 12px; text-align: left;">
                            <p style="margin: 5px 0; color: #374151;">
                                <i class="ri-check-line" style="color: #10b981; margin-right: 8px;"></i>
                                Your changes have been saved successfully
                            </p>
                        </div>
                    </div>
                `;
                break;
            case 'password':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-shield-keyhole-fill" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">Password Changed!</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;">${'<?php echo $alert_data['message']; ?>'}</p>
                        <div style="background: #f3f4f6; border-radius: 10px; padding: 12px; text-align: left;">
                            <p style="margin: 5px 0; color: #374151;">
                                <i class="ri-shield-check-line" style="color: #2563eb; margin-right: 8px;"></i>
                                Your account security has been enhanced
                            </p>
                        </div>
                    </div>
                `;
                break;
            case 'avatar':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-camera-fill" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">Profile Picture Updated!</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;">${'<?php echo $alert_data['message']; ?>'}</p>
                    </div>
                `;
                break;
            case 'notifications':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-notification-3-fill" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">Preferences Saved!</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;">${'<?php echo $alert_data['message']; ?>'}</p>
                    </div>
                `;
                break;
        }

        Swal.fire({
            icon: '<?php echo $alert_data['icon']; ?>',
            title: '<?php echo $alert_data['title']; ?>',
            html: html,
            showConfirmButton: true,
            confirmButtonText: 'Continue',
            confirmButtonColor: '#2563eb',
            background: '#ffffff',
            width: 500,
            padding: '1.5rem',
            timer: 4000,
            timerProgressBar: true,
            customClass: {
                popup: 'animated fadeInDown'
            }
        });
    });
    </script>
    <?php endif; ?>

    <script>
    // Toggle password visibility
    function togglePassword(inputId, element) {
        const input = document.getElementById(inputId);
        if (input.type === 'password') {
            input.type = 'text';
            element.classList.remove('ri-eye-line');
            element.classList.add('ri-eye-off-line');
        } else {
            input.type = 'password';
            element.classList.remove('ri-eye-off-line');
            element.classList.add('ri-eye-line');
        }
    }

    // Custom checkbox toggle
    function toggleCheckbox(element) {
        const checkbox = element.closest('.checkbox-item').querySelector('input[type="checkbox"]');
        const customCheckbox = element;

        checkbox.checked = !checkbox.checked;
        if (checkbox.checked) {
            customCheckbox.classList.add('checked');
        } else {
            customCheckbox.classList.remove('checked');
        }
    }

    // Confirm profile update
    function confirmProfileUpdate(event) {
        event.preventDefault();

        Swal.fire({
            title: 'Update Profile?',
            text: 'Are you sure you want to update your personal information?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Update',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            background: '#ffffff',
            customClass: {
                popup: 'animated fadeInDown'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('profileForm').submit();
            }
        });

        return false;
    }

    // Confirm password change
    function confirmPasswordChange(event) {
        event.preventDefault();

        // Basic validation
        const newPass = document.getElementById('new_password').value;
        const confirmPass = document.getElementById('confirm_password').value;

        if (newPass !== confirmPass) {
            Swal.fire({
                icon: 'error',
                title: 'Passwords Do Not Match',
                text: 'Please make sure your new passwords match.',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        if (newPass.length < 6) {
            Swal.fire({
                icon: 'error',
                title: 'Password Too Short',
                text: 'Password must be at least 6 characters long.',
                confirmButtonColor: '#2563eb'
            });
            return false;
        }

        Swal.fire({
            title: 'Change Password?',
            text: 'Are you sure you want to change your password?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Change',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            background: '#ffffff',
            customClass: {
                popup: 'animated fadeInDown'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('passwordForm').submit();
            }
        });

        return false;
    }

    // Confirm notification preferences save
    function confirmNotificationsSave(event) {
        event.preventDefault();

        Swal.fire({
            title: 'Save Preferences?',
            text: 'Are you sure you want to update your notification settings?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Save',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            background: '#ffffff',
            customClass: {
                popup: 'animated fadeInDown'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('notificationsForm').submit();
            }
        });

        return false;
    }

    // Confirm account deactivation
    function confirmDeactivate() {
        Swal.fire({
            title: 'Deactivate Account?',
            text: 'This will suspend your account. You will not be able to create new transactions until reactivated.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, Deactivate',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            background: '#ffffff',
            customClass: {
                popup: 'animated fadeInDown'
            },
            html: `
                <div style="text-align: left; margin: 15px 0; padding: 10px; background: #fef2f2; border-radius: 8px;">
                    <p style="color: #991b1b; margin: 5px 0;">
                        <i class="ri-alert-line" style="margin-right: 8px;"></i>
                        This action can be reversed by contacting admin.
                    </p>
                </div>
            `
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'deactivate-account.php';
            }
        });
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize custom checkboxes
        document.querySelectorAll('.checkbox-item input[type="checkbox"]').forEach(checkbox => {
            const customCheckbox = checkbox.closest('.checkbox-item').querySelector('.checkbox-custom');
            if (checkbox.checked) {
                customCheckbox.classList.add('checked');
            }
        });

        // Avatar upload auto-submit with confirmation
        const avatarUpload = document.getElementById('avatarUpload');
        if (avatarUpload) {
            avatarUpload.addEventListener('change', function() {
                if (this.files.length > 0) {
                    Swal.fire({
                        title: 'Change Profile Picture?',
                        text: 'Are you sure you want to upload this image?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#2563eb',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes, Upload',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            document.getElementById('avatarForm').submit();
                        }
                    });
                }
            });
        }

        // Active mobile nav
        const currentPage = window.location.pathname.split('/').pop();
        const mobileNavItems = document.querySelectorAll('.mobile-nav-item');

        mobileNavItems.forEach(item => {
            if (item.getAttribute('href') === currentPage) {
                item.classList.add('active');
            }
        });
    });
    </script>

    <script src="/assets/js/app.js"></script>
</body>

</html>