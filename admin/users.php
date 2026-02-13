<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$message = '';
$error = '';
$success_alert = false;
$alert_data = [];

// Handle user actions (approve/reject/suspend/delete/edit/add)
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Add new user
    if($action == 'add_user') {
        $full_name = cleanInput($_POST['full_name']);
        $email = cleanInput($_POST['email']);
        $phone = cleanInput($_POST['phone']);
        $password = $_POST['password'];
        $role = cleanInput($_POST['role']);
        $status = cleanInput($_POST['status']);
        
        // Validate email uniqueness
        $check_query = "SELECT id FROM users WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = 'Email already exists';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $verification_token = bin2hex(random_bytes(32));
            
            $query = "INSERT INTO users (full_name, email, phone, password_hash, verification_token, role, status, email_verified, created_at) 
                      VALUES (:full_name, :email, :phone, :password, :token, :role, :status, 1, NOW())";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->bindParam(':token', $verification_token);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':status', $status);
            
            if($stmt->execute()) {
                $new_user_id = $db->lastInsertId();
                logActivity($_SESSION['user_id'], 'ADD_USER', 'user', $new_user_id, null, json_encode(['email' => $email]));
                
                $success_alert = true;
                $alert_data = [
                    'type' => 'add',
                    'title' => 'User Added Successfully!',
                    'message' => "User $full_name has been created.",
                    'user_name' => $full_name,
                    'user_email' => $email,
                    'user_role' => $role,
                    'user_status' => $status
                ];
            } else {
                $error = 'Failed to add user';
            }
        }
    }
    
    // Edit user
    elseif($action == 'edit_user') {
        $user_id = cleanInput($_POST['user_id']);
        $full_name = cleanInput($_POST['full_name']);
        $email = cleanInput($_POST['email']);
        $phone = cleanInput($_POST['phone']);
        $role = cleanInput($_POST['role']);
        $status = cleanInput($_POST['status']);
        
        // Check if email exists for another user
        $check_query = "SELECT id FROM users WHERE email = :email AND id != :id";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->bindParam(':id', $user_id);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = 'Email already exists for another user';
        } else {
            $query = "UPDATE users SET full_name = :full_name, email = :email, phone = :phone, 
                      role = :role, status = :status WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':role', $role);
            $stmt->bindParam(':status', $status);
            $stmt->bindParam(':id', $user_id);
            
            if($stmt->execute()) {
                // If password update requested
                if(!empty($_POST['password'])) {
                    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $pass_query = "UPDATE users SET password_hash = :password WHERE id = :id";
                    $pass_stmt = $db->prepare($pass_query);
                    $pass_stmt->bindParam(':password', $hashed_password);
                    $pass_stmt->bindParam(':id', $user_id);
                    $pass_stmt->execute();
                }
                
                logActivity($_SESSION['user_id'], 'EDIT_USER', 'user', $user_id);
                
                $success_alert = true;
                $alert_data = [
                    'type' => 'edit',
                    'title' => 'User Updated Successfully!',
                    'message' => "User $full_name has been updated.",
                    'user_name' => $full_name,
                    'user_role' => $role,
                    'user_status' => $status
                ];
            } else {
                $error = 'Failed to update user';
            }
        }
    }
    
    // Delete user (soft delete - set status to deleted)
// Restore user (set back to active)
elseif($action == 'restore_user') {
    $user_id = cleanInput($_POST['user_id']);
    
    // Get user details for notification
    $user_query = "SELECT full_name, email FROM users WHERE id = :id";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->bindParam(':id', $user_id);
    $user_stmt->execute();
    $restored_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    $query = "UPDATE users SET status = 'active' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $user_id);
    
    if($stmt->execute()) {
        logActivity($_SESSION['user_id'], 'RESTORE_USER', 'user', $user_id);
        
        $success_alert = true;
        $alert_data = [
            'type' => 'restore',
            'title' => 'User Restored',
            'message' => "User {$restored_user['full_name']} has been restored successfully.",
            'user_name' => $restored_user['full_name']
        ];
    } else {
        $error = 'Failed to restore user';
    }
}

    // Restore user
    elseif($action == 'restore_user') {
        $user_id = cleanInput($_POST['user_id']);
        
        // Get user details for notification
        $user_query = "SELECT full_name, email FROM users WHERE id = :id";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(':id', $user_id);
        $user_stmt->execute();
        $restored_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        $query = "UPDATE users SET status = 'active', deleted_at = NULL WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user_id);
        
        if($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'RESTORE_USER', 'user', $user_id);
            
            $success_alert = true;
            $alert_data = [
                'type' => 'restore',
                'title' => 'User Restored',
                'message' => "User {$restored_user['full_name']} has been restored successfully.",
                'user_name' => $restored_user['full_name']
            ];
        } else {
            $error = 'Failed to restore user';
        }
    }
    
    // Permanent delete (only for deleted users)
    // elseif($action == 'permanent_delete') {
    //     $user_id = cleanInput($_POST['user_id']);
        
    //     // Get user details for notification
    //     $user_query = "SELECT full_name, email FROM users WHERE id = :id";
    //     $user_stmt = $db->prepare($user_query);
    //     $user_stmt->bindParam(':id', $user_id);
    //     $user_stmt->execute();
    //     $deleted_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
    //     if($user_id == $_SESSION['user_id']) {
    //         $error = 'You cannot delete your own account';
    //     } else {
    //         $query = "DELETE FROM users WHERE id = :id AND status = 'deleted'";
    //         $stmt = $db->prepare($query);
    //         $stmt->bindParam(':id', $user_id);
            
    //         if($stmt->execute()) {
    //             logActivity($_SESSION['user_id'], 'PERMANENT_DELETE_USER', 'user', $user_id);
                
    //             $success_alert = true;
    //             $alert_data = [
    //                 'type' => 'permanent_delete',
    //                 'title' => 'User Permanently Deleted',
    //                 'message' => "User {$deleted_user['full_name']} has been permanently removed from the system.",
    //                 'user_name' => $deleted_user['full_name']
    //             ];
    //         } else {
    //             $error = 'Failed to permanently delete user';
    //         }
    //     }
    // }
    
    // Toggle user status
    elseif(in_array($action, ['approve', 'suspend', 'activate'])) {
        $user_id = cleanInput($_POST['user_id']);
        
        // Get user details for notification
        $user_query = "SELECT full_name, email FROM users WHERE id = :id";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(':id', $user_id);
        $user_stmt->execute();
        $target_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        $new_status = $action == 'approve' || $action == 'activate' ? 'active' : 'suspended';
        $notification_type = $new_status == 'active' ? 'success' : 'danger';
        $notification_title = $new_status == 'active' ? 'Account Activated' : 'Account Suspended';
        $notification_message = $new_status == 'active' ? 
            'Your account has been activated.' : 
            'Your account has been suspended. Please contact admin.';
        
        $query = "UPDATE users SET status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $new_status);
        $stmt->bindParam(':id', $user_id);
        
        if($stmt->execute()) {
            addNotification($user_id, $notification_title, $notification_message, $notification_type);
            logActivity($_SESSION['user_id'], strtoupper($action) . '_USER', 'user', $user_id);
            
            $action_text = $action == 'approve' ? 'Approved' : ($action == 'suspend' ? 'Suspended' : 'Activated');
            $success_alert = true;
            $alert_data = [
                'type' => 'status_change',
                'title' => "User {$action_text}",
                'message' => "User {$target_user['full_name']} has been {$action_text} successfully.",
                'user_name' => $target_user['full_name'],
                'new_status' => $new_status
            ];
        }
    }
    
    // Make admin / Remove admin
    elseif($action == 'make_admin' || $action == 'remove_admin') {
        $user_id = cleanInput($_POST['user_id']);
        
        // Get user details for notification
        $user_query = "SELECT full_name, email FROM users WHERE id = :id";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->bindParam(':id', $user_id);
        $user_stmt->execute();
        $target_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        $new_role = $action == 'make_admin' ? 'admin' : 'user';
        
        $query = "UPDATE users SET role = :role WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':role', $new_role);
        $stmt->bindParam(':id', $user_id);
        
        if($stmt->execute()) {
            $notification_title = $new_role == 'admin' ? 'Admin Privileges Granted' : 'Admin Privileges Removed';
            $notification_message = $new_role == 'admin' ? 
                'You have been granted admin access.' : 
                'Your admin privileges have been removed.';
            addNotification($user_id, $notification_title, $notification_message, 'info');
            logActivity($_SESSION['user_id'], strtoupper($action), 'user', $user_id);
            
            $action_text = $action == 'make_admin' ? 'granted admin privileges' : 'removed admin privileges';
            $success_alert = true;
            $alert_data = [
                'type' => 'role_change',
                'title' => 'User Role Updated',
                'message' => "User {$target_user['full_name']} has been {$action_text}.",
                'user_name' => $target_user['full_name'],
                'new_role' => $new_role
            ];
        }
    }
}

// Get user details for editing
$edit_user = null;
if(isset($_GET['edit'])) {
    $edit_id = cleanInput($_GET['edit']);
    $edit_query = "SELECT * FROM users WHERE id = :id";
    $edit_stmt = $db->prepare($edit_query);
    $edit_stmt->bindParam(':id', $edit_id);
    $edit_stmt->execute();
    $edit_user = $edit_stmt->fetch(PDO::FETCH_ASSOC);
}

// Get single user view
$view_user = null;
if(isset($_GET['view'])) {
    $view_id = cleanInput($_GET['view']);
    $view_query = "SELECT * FROM users WHERE id = :id";
    $view_stmt = $db->prepare($view_query);
    $view_stmt->bindParam(':id', $view_id);
    $view_stmt->execute();
    $view_user = $view_stmt->fetch(PDO::FETCH_ASSOC);
}

// Get filter
$status_filter = $_GET['status'] ?? 'all';
$role_filter = $_GET['role'] ?? 'all';
$search_query = $_GET['search'] ?? '';
$deleted_filter = isset($_GET['deleted']) ? $_GET['deleted'] : 'exclude';

// Get user statistics
$stats_query = "SELECT 
    COUNT(*) as total_users,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
    COUNT(CASE WHEN status = 'active' THEN 1 END) as active_count,
    COUNT(CASE WHEN status = 'suspended' THEN 1 END) as suspended_count,
    COUNT(CASE WHEN status = 'deleted' THEN 1 END) as deleted_count,
    COUNT(CASE WHEN role = 'admin' THEN 1 END) as admin_count,
    COUNT(CASE WHEN email_verified = 0 THEN 1 END) as unverified_count
    FROM users";
$stats_stmt = $db->prepare($stats_query);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if($deleted_filter == 'exclude') {
    $query .= " AND status != 'deleted'";
} elseif($deleted_filter == 'only') {
    $query .= " AND status = 'deleted'";
}

if($status_filter != 'all' && $status_filter != 'deleted') {
    $query .= " AND status = :status";
    $params[':status'] = $status_filter;
}

if($role_filter != 'all') {
    $query .= " AND role = :role";
    $params[':role'] = $role_filter;
}

if(!empty($search_query)) {
    $query .= " AND (full_name LIKE :search OR email LIKE :search OR phone LIKE :search OR id LIKE :search)";
    $params[':search'] = "%$search_query%";
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach($params as $key => &$val) {
    $stmt->bindParam($key, $val);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>User Management - Admin Dashboard</title>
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

    <!-- Canvas Confetti -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1"></script>

    <style>
    /* Copy all the styles from the previous version */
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

    /* Action Buttons */
    .header-actions {
        display: flex;
        gap: 12px;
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
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    .btn-primary:hover {
        background: var(--primary-dark);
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

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 20px;
        margin-bottom: 32px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        transition: all 0.3s ease;
        border: 1px solid var(--gray-100);
        position: relative;
        overflow: hidden;
        cursor: pointer;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-2xl);
    }

    .stat-card .stat-icon {
        width: 48px;
        height: 48px;
        background: var(--primary-soft);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 22px;
        margin-bottom: 16px;
        transition: all 0.3s ease;
    }

    .stat-card:hover .stat-icon {
        transform: scale(1.1) rotate(5deg);
        background: var(--primary);
        color: white;
    }

    .stat-card .stat-label {
        color: var(--gray-500);
        font-size: 13px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .stat-card .stat-value {
        font-size: 28px;
        font-weight: 800;
        color: var(--gray-900);
        line-height: 1.2;
    }

    /* Filter Section */
    .filter-section {
        background: white;
        border-radius: var(--radius-lg);
        padding: 24px;
        margin-bottom: 32px;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-100);
    }

    .filter-grid {
        display: grid;
        grid-template-columns: 1fr 1fr 2fr auto auto;
        gap: 16px;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .filter-group label {
        font-size: 13px;
        font-weight: 600;
        color: var(--gray-600);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .filter-select,
    .filter-input {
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

    .filter-input {
        padding-left: 44px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%239ca3af'%3E%3Cpath d='M18.031 16.6168L22.3137 20.8995L20.8995 22.3137L16.6168 18.031C15.0769 19.263 13.124 20 11 20C6.032 20 2 15.968 2 11C2 6.032 6.032 2 11 2C15.968 2 20 6.032 20 11C20 13.124 19.263 15.0769 18.031 16.6168ZM16.0247 15.8748C17.2475 14.6146 18 12.8956 18 11C18 7.1325 14.8675 4 11 4C7.1325 4 4 7.1325 4 11C4 14.8675 7.1325 18 11 18C12.8956 18 14.6146 17.2475 15.8748 16.0247L16.0247 15.8748Z'%3E%3C/path%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: 16px center;
        background-size: 18px;
    }

    .btn-reset {
        padding: 14px 24px;
        background: var(--gray-100);
        border: none;
        border-radius: var(--radius-sm);
        color: var(--gray-700);
        font-weight: 600;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        height: 52px;
    }

    .btn-reset:hover {
        background: var(--gray-200);
        transform: translateY(-2px);
    }

    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }

    .modal.active {
        display: flex;
    }

    .modal-content {
        background: white;
        border-radius: var(--radius-lg);
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: var(--shadow-2xl);
        animation: modalSlideIn 0.3s ease;
    }

    @keyframes modalSlideIn {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .modal-header {
        padding: 24px;
        border-bottom: 1px solid var(--gray-200);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(145deg, white, var(--gray-50));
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
    }

    .modal-close:hover {
        color: var(--danger);
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 24px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        font-size: 14px;
        color: var(--gray-700);
    }

    .form-group label i {
        color: var(--primary);
        margin-right: 6px;
    }

    .form-control {
        width: 100%;
        padding: 14px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 4px var(--primary-soft);
    }

    .form-select {
        width: 100%;
        padding: 14px 16px;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-sm);
        font-size: 14px;
        font-family: 'Inter', sans-serif;
        background: white;
        cursor: pointer;
    }

    .modal-footer {
        padding: 20px 24px;
        border-top: 1px solid var(--gray-200);
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        background: var(--gray-50);
    }

    /* Users Card */
    .users-card {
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
        font-size: 22px;
        font-weight: 700;
        color: var(--gray-800);
    }

    .card-title span {
        background: var(--primary-soft);
        color: var(--primary);
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        margin-left: 12px;
    }

    /* Table Styles */
    .table-container {
        overflow-x: auto;
    }

    .users-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 1400px;
    }

    .users-table th {
        text-align: left;
        padding: 20px 24px;
        background: var(--gray-50);
        color: var(--gray-600);
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--gray-200);
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .users-table td {
        padding: 20px 24px;
        border-bottom: 1px solid var(--gray-100);
        color: var(--gray-700);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .users-table tbody tr {
        transition: all 0.3s ease;
    }

    .users-table tbody tr:hover {
        background: var(--gray-50);
        transform: scale(1.01);
        box-shadow: var(--shadow-md);
        position: relative;
        z-index: 5;
    }

    .users-table tbody tr.deleted-row {
        background: var(--gray-100);
        opacity: 0.7;
    }

    /* User Info */
    .user-info {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .user-avatar {
        width: 48px;
        height: 48px;
        background: linear-gradient(145deg, var(--primary-soft), white);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary);
        font-size: 20px;
        font-weight: 600;
        box-shadow: var(--shadow-md);
        transition: all 0.3s ease;
    }

    tr:hover .user-avatar {
        transform: scale(1.1) rotate(5deg);
        background: linear-gradient(145deg, var(--primary), var(--primary-dark));
        color: white;
    }

    .user-details {
        display: flex;
        flex-direction: column;
    }

    .user-name {
        font-weight: 700;
        color: var(--gray-800);
        margin-bottom: 4px;
    }

    .user-email {
        color: var(--gray-500);
        font-size: 13px;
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

    .badge-gray {
        background: var(--gray-200);
        color: var(--gray-600);
    }

    /* Action Buttons */
    .action-buttons {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .btn-icon {
        padding: 8px 12px;
        border-radius: var(--radius-xs);
        font-size: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: white;
        color: var(--gray-700);
        border: 1px solid var(--gray-200);
    }

    .btn-icon:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-icon.view:hover {
        background: var(--info-light);
        color: var(--info);
        border-color: var(--info);
    }

    .btn-icon.edit:hover {
        background: var(--primary-soft);
        color: var(--primary);
        border-color: var(--primary);
    }

    .btn-icon.delete:hover {
        background: var(--danger-light);
        color: var(--danger);
        border-color: var(--danger);
    }

    .btn-icon.restore:hover {
        background: var(--success-light);
        color: var(--success);
        border-color: var(--success);
    }

    .btn-icon.success {
        background: var(--success-light);
        color: var(--success);
        border-color: var(--success);
    }

    .btn-icon.warning {
        background: var(--warning-light);
        color: var(--warning);
        border-color: var(--warning);
    }

    .btn-icon.purple {
        background: var(--purple-light);
        color: var(--purple);
        border-color: var(--purple);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 60px 24px;
    }

    .empty-state i {
        font-size: 64px;
        color: var(--gray-300);
        margin-bottom: 20px;
    }

    .empty-state h3 {
        font-size: 20px;
        font-weight: 700;
        color: var(--gray-700);
        margin-bottom: 8px;
    }

    .empty-state p {
        color: var(--gray-500);
        font-size: 14px;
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

    /* User View Modal */
    .user-view-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .user-view-item {
        padding: 16px;
        background: var(--gray-50);
        border-radius: var(--radius-sm);
    }

    .user-view-label {
        font-size: 12px;
        color: var(--gray-500);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }

    .user-view-value {
        font-size: 16px;
        font-weight: 600;
        color: var(--gray-800);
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

    /* Animations */
    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(-30px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    /* Responsive Design */
    @media screen and (max-width: 1400px) {
        .stats-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }

    @media screen and (max-width: 1200px) {
        .filter-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .stats-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media screen and (max-width: 1024px) {
        .container {
            padding: 20px;
        }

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
            grid-template-columns: repeat(2, 1fr);
        }

        .filter-grid {
            grid-template-columns: 1fr;
        }

        .mobile-bottom-nav {
            display: block;
        }

        .action-buttons {
            flex-direction: column;
        }

        .btn-icon {
            width: 100%;
            justify-content: center;
        }

        .user-view-grid {
            grid-template-columns: 1fr;
        }
    }

    @media screen and (max-width: 480px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }

        .page-header h1 {
            font-size: 28px;
        }

        .card-header {
            flex-direction: column;
            align-items: flex-start;
        }

        .btn-export {
            width: 100%;
            justify-content: center;
        }
    }

    .deleted-row td {
        background: var(--gray-100);
        color: var(--gray-500);
    }

    .deleted-row .user-name,
    .deleted-row .user-email {
        color: var(--gray-500);
    }

    @media print {

        .mobile-bottom-nav,
        .filter-section,
        .header-actions,
        .action-buttons,
        .bg-animation,
        .modal {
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
            <a href="dashboard.php" class="mobile-nav-item">
                <i class="ri-dashboard-line"></i>
                <span>Dashboard</span>
            </a>
            <a href="transactions.php" class="mobile-nav-item">
                <i class="ri-swap-line"></i>
                <span>Transactions</span>
            </a>
            <a href="users.php" class="mobile-nav-item active">
                <i class="ri-user-settings-line"></i>
                <span>Users</span>
            </a>
            <a href="rates.php" class="mobile-nav-item">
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
                    <i class="ri-shield-user-line" style="margin-right: 12px;"></i>
                    User Management
                </h1>
                <p>
                    <i class="ri-group-line"></i>
                    Manage and monitor all users in the system
                </p>
            </div>
            <div class="header-actions">
                <button class="btn btn-primary" onclick="openAddModal()">
                    <i class="ri-user-add-line"></i>
                    Add New User
                </button>
                <button class="btn btn-outline" onclick="exportTableToCSV()">
                    <i class="ri-download-line"></i>
                    Export CSV
                </button>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card" onclick="filterByStatus('all')">
                <div class="stat-icon">
                    <i class="ri-group-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                </div>
            </div>

            <div class="stat-card" onclick="filterByStatus('active')">
                <div class="stat-icon">
                    <i class="ri-user-star-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Active</div>
                    <div class="stat-value"><?php echo number_format($stats['active_count']); ?></div>
                </div>
            </div>

            <div class="stat-card" onclick="filterByStatus('pending')">
                <div class="stat-icon">
                    <i class="ri-time-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value"><?php echo number_format($stats['pending_count']); ?></div>
                </div>
            </div>

            <div class="stat-card" onclick="filterByStatus('suspended')">
                <div class="stat-icon">
                    <i class="ri-user-unfollow-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Suspended</div>
                    <div class="stat-value"><?php echo number_format($stats['suspended_count']); ?></div>
                </div>
            </div>

            <div class="stat-card" onclick="filterByStatus('deleted')">
                <div class="stat-icon">
                    <i class="ri-delete-bin-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Deleted</div>
                    <div class="stat-value"><?php echo number_format($stats['deleted_count']); ?></div>
                </div>
            </div>

            <div class="stat-card" onclick="filterByRole('admin')">
                <div class="stat-icon">
                    <i class="ri-shield-user-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Admins</div>
                    <div class="stat-value"><?php echo number_format($stats['admin_count']); ?></div>
                </div>
            </div>

            <div class="stat-card" onclick="filterByStatus('unverified')">
                <div class="stat-icon">
                    <i class="ri-mail-unread-line"></i>
                </div>
                <div class="stat-info">
                    <div class="stat-label">Unverified</div>
                    <div class="stat-value"><?php echo number_format($stats['unverified_count']); ?></div>
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section" data-aos="fade-up">
            <form method="GET" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label>
                            <i class="ri-flag-line"></i>
                            Status
                        </label>
                        <select name="status" class="filter-select" onchange="this.form.submit()">
                            <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status
                            </option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending
                            </option>
                            <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active
                            </option>
                            <option value="suspended" <?php echo $status_filter == 'suspended' ? 'selected' : ''; ?>>
                                Suspended</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>
                            <i class="ri-user-settings-line"></i>
                            Role
                        </label>
                        <select name="role" class="filter-select" onchange="this.form.submit()">
                            <option value="all" <?php echo $role_filter == 'all' ? 'selected' : ''; ?>>All Roles
                            </option>
                            <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>Users</option>
                            <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admins
                            </option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>
                            <i class="ri-search-line"></i>
                            Search
                        </label>
                        <input type="text" name="search" class="filter-input"
                            placeholder="Search by name, email, phone or ID..."
                            value="<?php echo htmlspecialchars($search_query); ?>">
                    </div>

                    <div class="filter-group">
                        <label>
                            <i class="ri-delete-bin-line"></i>
                            Deleted Users
                        </label>
                        <select name="deleted" class="filter-select" onchange="this.form.submit()">
                            <option value="exclude" <?php echo $deleted_filter == 'exclude' ? 'selected' : ''; ?>>
                                Exclude Deleted</option>
                            <option value="include" <?php echo $deleted_filter == 'include' ? 'selected' : ''; ?>>
                                Include Deleted</option>
                            <option value="only" <?php echo $deleted_filter == 'only' ? 'selected' : ''; ?>>Only Deleted
                            </option>
                        </select>
                    </div>

                    <button type="button" class="btn-reset" onclick="window.location.href='users.php'">
                        <i class="ri-restart-line"></i>
                        Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- Error Messages (only shown for errors) -->
        <?php if($error): ?>
        <div class="alert alert-danger" data-aos="fade-right">
            <i class="ri-error-warning-line"></i>
            <?php echo $error; ?>
        </div>
        <?php endif; ?>

        <!-- Users Card -->
        <div class="users-card" data-aos="fade-up">
            <div class="card-header">
                <div class="card-title">
                    <i class="ri-group-line"></i>
                    <h2>System Users</h2>
                    <span><?php echo count($users); ?> users</span>
                </div>
            </div>

            <div class="table-container">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Verification</th>
                            <th>Joined</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($users)): ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="ri-user-search-line"></i>
                                    <h3>No users found</h3>
                                    <p>Try adjusting your filters or search criteria</p>
                                </div>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach($users as $index => $user): ?>
                        <tr class="<?php echo $user['status'] == 'deleted' ? 'deleted-row' : ''; ?>">
                            <td>
                                <div class="user-info">
                                    <div class="user-avatar">
                                        <?php echo strtoupper(substr($user['full_name'], 0, 2)); ?>
                                    </div>
                                    <div class="user-details">
                                        <span
                                            class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                                        <span class="user-email">ID: #<?php echo $user['id']; ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    <span>
                                        <i class="ri-mail-line" style="color: var(--gray-400); margin-right: 6px;"></i>
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </span>
                                    <span>
                                        <i class="ri-phone-line" style="color: var(--gray-400); margin-right: 6px;"></i>
                                        <?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?>
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="badge <?php echo $user['role'] == 'admin' ? 'badge-purple' : 'badge-info'; ?>">
                                    <i
                                        class="<?php echo $user['role'] == 'admin' ? 'ri-crown-line' : 'ri-user-line'; ?>"></i>
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $status_badge = '';
                                    $status_icon = '';
                                    switch($user['status']) {
                                        case 'active':
                                            $status_badge = 'badge-success';
                                            $status_icon = 'ri-checkbox-circle-line';
                                            break;
                                        case 'pending':
                                            $status_badge = 'badge-warning';
                                            $status_icon = 'ri-time-line';
                                            break;
                                        case 'suspended':
                                            $status_badge = 'badge-danger';
                                            $status_icon = 'ri-shield-cross-line';
                                            break;
                                        case 'deleted':
                                            $status_badge = 'badge-gray';
                                            $status_icon = 'ri-delete-bin-line';
                                            break;
                                        default:
                                            $status_badge = 'badge-info';
                                            $status_icon = 'ri-information-line';
                                    }
                                ?>
                                <span class="badge <?php echo $status_badge; ?>">
                                    <i class="<?php echo $status_icon; ?>"></i>
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td>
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
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i', strtotime($user['created_at'])); ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if($user['last_login']): ?>
                                <div style="display: flex; flex-direction: column;">
                                    <span
                                        style="font-weight: 500;"><?php echo date('d M Y', strtotime($user['last_login'])); ?></span>
                                    <span
                                        style="font-size: 11px; color: var(--gray-500);"><?php echo date('H:i', strtotime($user['last_login'])); ?></span>
                                </div>
                                <?php else: ?>
                                <span class="badge badge-warning">Never</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <!-- View Button -->
                                    <button class="btn-icon view" onclick="viewUser(<?php echo $user['id']; ?>)"
                                        title="View Details">
                                        <i class="ri-eye-line"></i>
                                    </button>

                                    <?php if($user['status'] != 'deleted'): ?>
                                    <!-- Edit Button -->
                                    <button class="btn-icon edit" onclick="editUser(<?php echo $user['id']; ?>)"
                                        title="Edit User">
                                        <i class="ri-edit-line"></i>
                                    </button>

                                    <!-- Status Toggle Buttons -->
                                    <?php if($user['status'] == 'pending'): ?>
                                    <button class="btn-icon success"
                                        onclick="confirmApprove(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Approve User">
                                        <i class="ri-check-line"></i>
                                    </button>
                                    <?php endif; ?>

                                    <?php if($user['status'] == 'active'): ?>
                                    <button class="btn-icon warning"
                                        onclick="confirmSuspend(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Suspend User">
                                        <i class="ri-pause-line"></i>
                                    </button>
                                    <?php endif; ?>

                                    <?php if($user['status'] == 'suspended'): ?>
                                    <button class="btn-icon success"
                                        onclick="confirmActivate(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Activate User">
                                        <i class="ri-play-line"></i>
                                    </button>
                                    <?php endif; ?>

                                    <!-- Role Toggle -->
                                    <?php if($user['role'] == 'user'): ?>
                                    <button class="btn-icon purple"
                                        onclick="confirmMakeAdmin(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Make Admin">
                                        <i class="ri-shield-user-line"></i>
                                    </button>
                                    <?php else: ?>
                                    <?php if($user['id'] != $_SESSION['user_id']): ?>
                                    <button class="btn-icon warning"
                                        onclick="confirmRemoveAdmin(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Remove Admin">
                                        <i class="ri-user-line"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php endif; ?>

                                    <!-- Delete Button -->
                                    <?php if($user['id'] != $_SESSION['user_id']): ?>
                                    <button class="btn-icon delete"
                                        onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Delete User">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                    <?php endif; ?>

                                    <?php else: ?>
                                    <!-- Restore Deleted User -->
                                    <button class="btn-icon restore"
                                        onclick="confirmRestore(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Restore User">
                                        <i class="ri-restart-line"></i>
                                    </button>

                                    <!-- Permanent Delete -->
                                    <button class="btn-icon delete"
                                        onclick="confirmPermanentDelete(<?php echo $user['id']; ?>, '<?php echo addslashes($user['full_name']); ?>')"
                                        title="Permanently Delete">
                                        <i class="ri-delete-bin-2-line"></i>
                                    </button>
                                    <?php endif; ?>

                                    <!-- View Transactions Link -->
                                    <a href="user-transactions.php?user_id=<?php echo $user['id']; ?>"
                                        class="btn-icon view" title="View Transactions">
                                        <i class="ri-swap-line"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>
                    <i class="ri-user-add-line" style="color: var(--primary);"></i>
                    Add New User
                </h3>
                <button class="modal-close" onclick="closeModal('addUserModal')">&times;</button>
            </div>
            <form method="POST" onsubmit="return validateAndSubmitForm(this, 'add')">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add_user">

                    <div class="form-group">
                        <label>
                            <i class="ri-user-line"></i>
                            Full Name *
                        </label>
                        <input type="text" name="full_name" class="form-control" required placeholder="Enter full name">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-mail-line"></i>
                            Email Address *
                        </label>
                        <input type="email" name="email" class="form-control" required
                            placeholder="Enter email address">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-phone-line"></i>
                            Phone Number
                        </label>
                        <input type="tel" name="phone" class="form-control" placeholder="Enter phone number">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-lock-line"></i>
                            Password *
                        </label>
                        <input type="password" name="password" class="form-control" required
                            placeholder="Enter password" minlength="6">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-shield-user-line"></i>
                            Role
                        </label>
                        <select name="role" class="form-select">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-flag-line"></i>
                            Status
                        </label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('addUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-save-line"></i>
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>
                    <i class="ri-edit-line" style="color: var(--primary);"></i>
                    Edit User
                </h3>
                <button class="modal-close" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <form method="POST" id="editUserForm" onsubmit="return validateAndSubmitForm(this, 'edit')">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit_user">
                    <input type="hidden" name="user_id" id="edit_user_id">

                    <div class="form-group">
                        <label>
                            <i class="ri-user-line"></i>
                            Full Name *
                        </label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-mail-line"></i>
                            Email Address *
                        </label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-phone-line"></i>
                            Phone Number
                        </label>
                        <input type="tel" name="phone" id="edit_phone" class="form-control">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-lock-line"></i>
                            New Password (leave blank to keep current)
                        </label>
                        <input type="password" name="password" class="form-control" placeholder="Enter new password"
                            minlength="6">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-shield-user-line"></i>
                            Role
                        </label>
                        <select name="role" id="edit_role" class="form-select">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="ri-flag-line"></i>
                            Status
                        </label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-save-line"></i>
                        Update User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View User Modal -->
    <div id="viewUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>
                    <i class="ri-user-line" style="color: var(--primary);"></i>
                    User Details
                </h3>
                <button class="modal-close" onclick="closeModal('viewUserModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="user-view-grid" id="userViewContent">
                    <!-- Content will be loaded dynamically -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('viewUserModal')">Close</button>
            </div>
        </div>
    </div>

    <?php if($success_alert): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Trigger confetti for positive actions
        <?php if(in_array($alert_data['type'], ['add', 'restore', 'status_change'])): ?>
        confetti({
            particleCount: 100,
            spread: 70,
            origin: {
                y: 0.6
            },
            colors: ['#2563eb', '#10b981', '#f59e0b']
        });
        <?php endif; ?>

        // Customize message based on action type
        let html = '';
        let icon = 'success';

        switch ('<?php echo $alert_data['type']; ?>') {
            case 'add':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-user-add-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">New User Created</h3>
                        </div>
                        <div style="background: #f8fafc; border-radius: 16px; padding: 20px; margin: 20px 0; border: 1px solid #e2e8f0;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                                <span style="color: #64748b;">Name:</span>
                                <span style="font-weight: 600; color: #1e293b;"><?php echo $alert_data['user_name']; ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                                <span style="color: #64748b;">Email:</span>
                                <span style="font-weight: 600; color: #1e293b;"><?php echo $alert_data['user_email']; ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #64748b;">Role:</span>
                                <span class="badge <?php echo $alert_data['user_role'] == 'admin' ? 'badge-purple' : 'badge-info'; ?>">
                                    <?php echo ucfirst($alert_data['user_role']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                `;
                break;

            case 'edit':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-edit-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">User Updated</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;"><?php echo $alert_data['message']; ?></p>
                    </div>
                `;
                break;

            case 'delete':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-delete-bin-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">User Deleted</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;"><?php echo $alert_data['message']; ?></p>
                        <div style="background: #fff7ed; border-radius: 8px; padding: 12px; text-align: left;">
                            <p style="color: #9a3412; margin: 0;">
                                <i class="ri-information-line" style="margin-right: 8px;"></i>
                                User can be restored from the "Deleted Users" section.
                            </p>
                        </div>
                    </div>
                `;
                break;

            case 'permanent_delete':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #dc2626 0%, #7f1d1d 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-delete-bin-2-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">User Permanently Deleted</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;"><?php echo $alert_data['message']; ?></p>
                        <div style="background: #fef2f2; border-radius: 8px; padding: 12px; text-align: left;">
                            <p style="color: #991b1b; margin: 0;">
                                <i class="ri-alert-line" style="margin-right: 8px;"></i>
                                This action cannot be undone.
                            </p>
                        </div>
                    </div>
                `;
                break;

            case 'restore':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="ri-restart-line" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">User Restored</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;"><?php echo $alert_data['message']; ?></p>
                    </div>
                `;
                break;

            case 'status_change':
                let statusColor = '<?php echo $alert_data['new_status']; ?>' === 'active' ? '#10b981' :
                    '#ef4444';
                html = `
                    <div style="text-align: center;">
                        <div style="background: ${statusColor}; opacity: 0.9;
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="<?php echo $alert_data['new_status'] == 'active' ? 'ri-checkbox-circle-line' : 'ri-pause-circle-line'; ?>" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;"><?php echo $alert_data['title']; ?></h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;"><?php echo $alert_data['message']; ?></p>
                        <span class="badge <?php echo $alert_data['new_status'] == 'active' ? 'badge-success' : 'badge-danger'; ?>">
                            Status: <?php echo ucfirst($alert_data['new_status']); ?>
                        </span>
                    </div>
                `;
                break;

            case 'role_change':
                html = `
                    <div style="text-align: center;">
                        <div style="background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
                                    padding: 20px;
                                    border-radius: 16px;
                                    margin: 15px 0;
                                    color: white;">
                            <i class="<?php echo $alert_data['new_role'] == 'admin' ? 'ri-crown-line' : 'ri-user-line'; ?>" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                            <h3 style="margin: 0; font-size: 20px;">Role Updated</h3>
                        </div>
                        <p style="color: #4b5563; margin: 15px 0;"><?php echo $alert_data['message']; ?></p>
                        <span class="badge <?php echo $alert_data['new_role'] == 'admin' ? 'badge-purple' : 'badge-info'; ?>">
                            New Role: <?php echo ucfirst($alert_data['new_role']); ?>
                        </span>
                    </div>
                `;
                break;
        }

        Swal.fire({
            icon: icon,
            title: '<?php echo $alert_data['title']; ?>',
            html: html,
            showConfirmButton: true,
            confirmButtonText: 'Continue',
            confirmButtonColor: '#2563eb',
            background: '#ffffff',
            width: 550,
            padding: '1.5rem',
            timer: 5000,
            timerProgressBar: true,
            customClass: {
                popup: 'animated fadeInDown'
            }
        });
    });
    </script>
    <?php endif; ?>

    <!-- Scripts -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });

    // Modal Functions
    function openAddModal() {
        document.getElementById('addUserModal').classList.add('active');
    }

    function closeModal(modalId) {
        document.getElementById(modalId).classList.remove('active');
    }

    // Form Validation and Submission
    function validateAndSubmitForm(form, actionType) {
        const password = form.querySelector('input[name="password"]');
        if (password && password.value && password.value.length < 6) {
            Swal.fire('Error', 'Password must be at least 6 characters long', 'error');
            return false;
        }

        const email = form.querySelector('input[name="email"]');
        if (email && !isValidEmail(email.value)) {
            Swal.fire('Error', 'Please enter a valid email address', 'error');
            return false;
        }

        // Show confirmation dialog
        let title = actionType === 'add' ? 'Add New User?' : 'Update User?';
        let text = actionType === 'add' ? 'Are you sure you want to create this user?' :
            'Are you sure you want to update this user?';

        Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, proceed',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });

        return false;
    }

    // Edit User Function
    function editUser(userId) {
        fetch(`get-user.php?id=${userId}`)
            .then(response => response.json())
            .then(user => {
                document.getElementById('edit_user_id').value = user.id;
                document.getElementById('edit_full_name').value = user.full_name;
                document.getElementById('edit_email').value = user.email;
                document.getElementById('edit_phone').value = user.phone || '';
                document.getElementById('edit_role').value = user.role;
                document.getElementById('edit_status').value = user.status;

                document.getElementById('editUserModal').classList.add('active');
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load user data', 'error');
            });
    }

    // View User Function
    function viewUser(userId) {
        fetch(`get-user.php?id=${userId}`)
            .then(response => response.json())
            .then(user => {
                const content = `
                    <div class="user-view-item">
                        <div class="user-view-label">User ID</div>
                        <div class="user-view-value">#${user.id}</div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Full Name</div>
                        <div class="user-view-value">${user.full_name}</div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Email</div>
                        <div class="user-view-value">${user.email}</div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Phone</div>
                        <div class="user-view-value">${user.phone || 'Not provided'}</div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Role</div>
                        <div class="user-view-value">
                            <span class="badge ${user.role == 'admin' ? 'badge-purple' : 'badge-info'}">
                                ${user.role}
                            </span>
                        </div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Status</div>
                        <div class="user-view-value">
                            <span class="badge ${user.status == 'active' ? 'badge-success' : user.status == 'pending' ? 'badge-warning' : 'badge-danger'}">
                                ${user.status}
                            </span>
                        </div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Email Verified</div>
                        <div class="user-view-value">
                            ${user.email_verified ? 
                                '<span class="badge badge-success"><i class="ri-verified-badge-line"></i> Verified</span>' : 
                                '<span class="badge badge-warning"><i class="ri-mail-close-line"></i> Unverified</span>'}
                        </div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Joined Date</div>
                        <div class="user-view-value">${new Date(user.created_at).toLocaleString()}</div>
                    </div>
                    <div class="user-view-item">
                        <div class="user-view-label">Last Login</div>
                        <div class="user-view-value">${user.last_login ? new Date(user.last_login).toLocaleString() : 'Never'}</div>
                    </div>
                `;
                document.getElementById('userViewContent').innerHTML = content;
                document.getElementById('viewUserModal').classList.add('active');
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Failed to load user data', 'error');
            });
    }

    // Delete Confirmation
    function confirmDelete(userId, userName) {
        Swal.fire({
            title: 'Delete User?',
            html: `
                <div style="text-align: left;">
                    <p><strong>User:</strong> ${userName}</p>
                    <p style="color: #6b7280; font-size: 14px;">This user will be deactivated and moved to deleted users. They can be restored later.</p>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete user',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Permanent Delete Confirmation
    function confirmPermanentDelete(userId, userName) {
        Swal.fire({
            title: 'Permanently Delete User?',
            html: `
                <div style="text-align: left;">
                    <p><strong>User:</strong> ${userName}</p>
                    <div style="background: #fef2f2; border-radius: 8px; padding: 12px; margin-top: 15px;">
                        <p style="color: #991b1b; margin: 0;">
                            <i class="ri-alert-line" style="margin-right: 8px;"></i>
                            This action cannot be undone! All user data will be permanently removed.
                        </p>
                    </div>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, permanently delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="permanent_delete">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Restore Confirmation
    function confirmRestore(userId, userName) {
        Swal.fire({
            title: 'Restore User?',
            html: `<p>Are you sure you want to restore <strong>${userName}</strong>?</p>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, restore user',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="restore_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Approve Confirmation
    function confirmApprove(userId, userName) {
        Swal.fire({
            title: 'Approve User?',
            html: `<p>Approve <strong>${userName}</strong>? They will gain access to the system.</p>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, approve',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="approve">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Suspend Confirmation
    function confirmSuspend(userId, userName) {
        Swal.fire({
            title: 'Suspend User?',
            html: `<p>Suspend <strong>${userName}</strong>? They will lose access to the system.</p>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, suspend',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="suspend">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Activate Confirmation
    function confirmActivate(userId, userName) {
        Swal.fire({
            title: 'Activate User?',
            html: `<p>Activate <strong>${userName}</strong>? They will regain access to the system.</p>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, activate',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="activate">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Make Admin Confirmation
    function confirmMakeAdmin(userId, userName) {
        Swal.fire({
            title: 'Make Admin?',
            html: `<p>Grant admin privileges to <strong>${userName}</strong>?</p>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#8b5cf6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, make admin',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="make_admin">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Remove Admin Confirmation
    function confirmRemoveAdmin(userId, userName) {
        Swal.fire({
            title: 'Remove Admin?',
            html: `<p>Remove admin privileges from <strong>${userName}</strong>?</p>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, remove',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="remove_admin">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    // Filter Functions
    function filterByStatus(status) {
        const url = new URL(window.location.href);
        url.searchParams.set('status', status);
        if (status === 'deleted') {
            url.searchParams.set('deleted', 'only');
        } else {
            url.searchParams.set('deleted', 'exclude');
        }
        window.location.href = url.toString();
    }

    function filterByRole(role) {
        const url = new URL(window.location.href);
        url.searchParams.set('role', role);
        window.location.href = url.toString();
    }

    // Export to CSV
    function exportTableToCSV() {
        const rows = document.querySelectorAll('.users-table tbody tr');
        const csv = [];

        // Headers
        csv.push(['ID', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Verified', 'Joined', 'Last Login'].join(','));

        // Data
        rows.forEach(row => {
            if (row.querySelector('.empty-state')) return;

            const id = row.querySelector('.user-email')?.textContent?.replace('ID: #', '') || '';
            const name = row.querySelector('.user-name')?.textContent || '';
            const email = row.querySelector('.ri-mail-line')?.parentElement?.textContent?.trim() || '';
            const phone = row.querySelector('.ri-phone-line')?.parentElement?.textContent?.trim() || '';
            const role = row.querySelector('.badge-purple, .badge-info')?.textContent?.trim() || '';
            const status = row.querySelector('.badge-success, .badge-warning, .badge-danger, .badge-gray')
                ?.textContent?.trim() || '';
            const verified = row.querySelector('.badge-success i.ri-verified-badge-line') ? 'Yes' : 'No';
            const joined = row.querySelector('td:nth-child(6)')?.textContent?.trim() || '';
            const lastLogin = row.querySelector('td:nth-child(7)')?.textContent?.trim() || '';

            csv.push([id, name, email, phone, role, status, verified, joined, lastLogin].join(','));
        });

        // Download
        const blob = new Blob([csv.join('\n')], {
            type: 'text/csv'
        });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'users_export_' + new Date().toISOString().slice(0, 10) + '.csv';
        a.click();
    }

    // Auto-submit search on enter
    document.querySelector('.filter-input')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('filterForm').submit();
        }
    });

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.classList.remove('active');
        }
    }

    // Keyboard shortcut for adding user (Ctrl+Shift+A)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.shiftKey && e.key === 'A') {
            e.preventDefault();
            openAddModal();
        }
    });
    </script>
</body>

</html>