<?php
// admin/profile.php - Complete Admin Profile Management
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$user = getCurrentUser();
$success = '';
$error = '';

// ============================================
// HANDLE PROFILE UPDATES
// ============================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    // ===== UPDATE PROFILE INFORMATION =====
    if ($action == 'update_profile') {
        $full_name = cleanInput($_POST['full_name']);
        $email = cleanInput($_POST['email']);
        $phone = cleanInput($_POST['phone']);
        $bio = cleanInput($_POST['bio'] ?? '');
        
        $errors = [];
        
        if (empty($full_name)) $errors[] = 'Full name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
        if (empty($phone)) $errors[] = 'Phone number is required';
        
        // Check if email exists for other users
        $check = "SELECT id FROM users WHERE email = :email AND id != :id";
        $stmt = $db->prepare($check);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $errors[] = 'Email already in use by another account';
        }
        
        if (empty($errors)) {
            $old_values = json_encode([
                'name' => $user['full_name'],
                'email' => $user['email'],
                'phone' => $user['phone']
            ]);
            
            $query = "UPDATE users SET 
                      full_name = :name, 
                      email = :email, 
                      phone = :phone,
                      bio = :bio 
                      WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':bio', $bio);
            $stmt->bindParam(':id', $user['id']);
            
            if ($stmt->execute()) {
                $_SESSION['user_name'] = $full_name;
                
                $new_values = json_encode([
                    'name' => $full_name,
                    'email' => $email,
                    'phone' => $phone,
                    'bio' => $bio
                ]);
                
                logActivity($_SESSION['user_id'], 'UPDATE_PROFILE', 'user', $user['id'], $old_values, $new_values);
                addNotification($_SESSION['user_id'], 'Profile Updated', 'Your profile information has been updated successfully.', 'success');
                
                $success = 'Profile updated successfully!';
                
                // Refresh user data
                $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
                $stmt->bindParam(':id', $user['id']);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
    
    // ===== CHANGE PASSWORD =====
    elseif ($action == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        $errors = [];
        
        // Verify current password
        $query = "SELECT password_hash FROM users WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        $current_hash = $stmt->fetchColumn();
        
        if (!password_verify($current_password, $current_hash)) {
            $errors[] = 'Current password is incorrect';
        }
        
        if (strlen($new_password) < 8) {
            $errors[] = 'New password must be at least 8 characters';
        }
        
        if (!preg_match('/[A-Z]/', $new_password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        }
        
        if (!preg_match('/[0-9]/', $new_password)) {
            $errors[] = 'Password must contain at least one number';
        }
        
        if (!preg_match('/[^a-zA-Z0-9]/', $new_password)) {
            $errors[] = 'Password must contain at least one special character';
        }
        
        if ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match';
        }
        
        if (empty($errors)) {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $query = "UPDATE users SET password_hash = :hash WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':hash', $new_hash);
            $stmt->bindParam(':id', $user['id']);
            
            if ($stmt->execute()) {
                logActivity($_SESSION['user_id'], 'CHANGE_PASSWORD', 'user', $user['id']);
                addNotification($_SESSION['user_id'], 'Password Changed', 'Your password has been changed successfully.', 'warning');
                $success = 'Password changed successfully!';
            }
        } else {
            $error = implode('<br>', $errors);
        }
    }
    
    // ===== UPLOAD PROFILE PICTURE =====
    elseif ($action == 'upload_avatar') {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $upload = uploadFile($_FILES['avatar'], 'avatars');
            
            if ($upload['success']) {
                // Delete old avatar if not default
                if ($user['profile_pic'] && $user['profile_pic'] != 'default-avatar.png') {
                    $old_file = __DIR__ . '/../assets/uploads/avatars/' . $user['profile_pic'];
                    if (file_exists($old_file)) {
                        unlink($old_file);
                    }
                }
                
                $query = "UPDATE users SET profile_pic = :pic WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':pic', $upload['filename']);
                $stmt->bindParam(':id', $user['id']);
                
                if ($stmt->execute()) {
                    logActivity($_SESSION['user_id'], 'UPLOAD_AVATAR', 'user', $user['id']);
                    addNotification($_SESSION['user_id'], 'Profile Picture Updated', 'Your profile picture has been updated.', 'success');
                    $success = 'Profile picture updated successfully!';
                    
                    // Refresh user data
                    $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
                    $stmt->bindParam(':id', $user['id']);
                    $stmt->execute();
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);
                }
            } else {
                $error = $upload['message'];
            }
        }
    }
    
    // ===== UPDATE NOTIFICATION SETTINGS =====
    elseif ($action == 'update_notifications') {
        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
        $login_alerts = isset($_POST['login_alerts']) ? 1 : 0;
        $transaction_alerts = isset($_POST['transaction_alerts']) ? 1 : 0;
        $system_alerts = isset($_POST['system_alerts']) ? 1 : 0;
        
        // Check if user_settings table exists, create if not
        try {
            $db->query("SELECT 1 FROM user_settings LIMIT 1");
        } catch (PDOException $e) {
            $db->exec("CREATE TABLE IF NOT EXISTS user_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                setting_key VARCHAR(50) NOT NULL,
                setting_value TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_setting (user_id, setting_key)
            )");
        }
        
        // Save settings
        $settings = [
            'email_notifications' => $email_notifications,
            'login_alerts' => $login_alerts,
            'transaction_alerts' => $transaction_alerts,
            'system_alerts' => $system_alerts
        ];
        
        foreach ($settings as $key => $value) {
            $query = "INSERT INTO user_settings (user_id, setting_key, setting_value) 
                      VALUES (:user_id, :key, :value)
                      ON DUPLICATE KEY UPDATE setting_value = :value";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user['id']);
            $stmt->bindParam(':key', $key);
            $stmt->bindParam(':value', $value);
            $stmt->execute();
        }
        
        logActivity($_SESSION['user_id'], 'UPDATE_NOTIFICATION_SETTINGS', 'user', $user['id']);
        $success = 'Notification settings updated successfully!';
    }
    
    // ===== UPDATE TWO-FACTOR AUTHENTICATION =====
    elseif ($action == 'update_2fa') {
        $enable_2fa = isset($_POST['enable_2fa']) ? 1 : 0;
        
        $query = "UPDATE users SET two_factor_enabled = :enabled WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':enabled', $enable_2fa);
        $stmt->bindParam(':id', $user['id']);
        
        if ($stmt->execute()) {
            logActivity($_SESSION['user_id'], 'UPDATE_2FA', 'user', $user['id']);
            $success = $enable_2fa ? 'Two-factor authentication enabled!' : 'Two-factor authentication disabled.';
        }
    }
}

// ============================================
// GET USER STATISTICS
// ============================================
$stats_query = "SELECT 
                    COUNT(*) as total_transactions,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN amount_sek END), 0) as total_volume,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                    COUNT(CASE WHEN status = 'paid' THEN 1 END) as completed,
                    MAX(created_at) as last_transaction
                FROM transactions 
                WHERE user_id = :user_id";
$stmt = $db->prepare($stats_query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// GET USER SETTINGS
// ============================================
$settings = [];
try {
    $query = "SELECT setting_key, setting_value FROM user_settings WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    // Table doesn't exist yet, use defaults
}

// Default settings
$email_notifications = $settings['email_notifications'] ?? 1;
$login_alerts = $settings['login_alerts'] ?? 1;
$transaction_alerts = $settings['transaction_alerts'] ?? 1;
$system_alerts = $settings['system_alerts'] ?? 1;
$two_factor_enabled = $user['two_factor_enabled'] ?? 0;

// ============================================
// GET RECENT ACTIVITY
// ============================================
$activity_query = "SELECT * FROM audit_logs 
                   WHERE user_id = :user_id 
                   ORDER BY created_at DESC 
                   LIMIT 10";
$stmt = $db->prepare($activity_query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// GET LOGIN HISTORY
// ============================================
$login_query = "SELECT * FROM audit_logs 
                WHERE user_id = :user_id AND action = 'LOGIN'
                ORDER BY created_at DESC 
                LIMIT 5";
$stmt = $db->prepare($login_query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$logins = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'My Profile';
include __DIR__ . '/../includes/admin-header.php';
?>

<!-- ===== MAIN CONTENT ===== -->
<div class="admin-main">
    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <div>
            <h1
                style="font-size: 28px; font-weight: 700; margin-bottom: 8px; display: flex; align-items: center; gap: 12px;">
                <i class="fas fa-user-circle" style="color: var(--primary);"></i>
                My Profile
            </h1>
            <p style="color: var(--gray); font-size: 16px;">
                Manage your account settings and preferences
            </p>
        </div>
        <div style="display: flex; gap: 12px;">
            <span class="badge" style="background: #e6f7e6; color: #0f5132;">
                <i class="fas fa-shield-alt"></i> Administrator
            </span>
            <span class="badge" style="background: #e6f7e6; color: #0f5132;">
                <i class="fas fa-circle" style="font-size: 10px; color: #10b981;"></i> Active
            </span>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if ($success): ?>
    <div class="alert alert-success" style="margin-bottom: 24px; animation: slideIn 0.3s ease;">
        <i class="fas fa-check-circle"></i>
        <?php echo $success; ?>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-danger" style="margin-bottom: 24px; animation: slideIn 0.3s ease;">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Profile Grid -->
    <div style="display: grid; grid-template-columns: 380px 1fr; gap: 30px;">
        <!-- ===== LEFT COLUMN - PROFILE CARD ===== -->
        <div>
            <!-- Profile Card -->
            <div
                style="background: white; border-radius: 24px; padding: 32px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); border: 1px solid var(--border); margin-bottom: 24px;">
                <!-- Avatar Section -->
                <div style="text-align: center; margin-bottom: 24px;">
                    <div style="position: relative; display: inline-block;">
                        <div
                            style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(145deg, var(--primary), var(--primary-dark)); display: flex; align-items: center; justify-content: center; overflow: hidden; border: 4px solid white; box-shadow: 0 8px 20px rgba(37,99,235,0.2); margin-bottom: 16px;">
                            <?php if ($user['profile_pic'] && $user['profile_pic'] != 'default-avatar.png'): ?>
                            <img src="/exchange-system/assets/uploads/avatars/<?php echo $user['profile_pic']; ?>"
                                style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                            <span style="font-size: 48px; color: white;">
                                <?php echo strtoupper(substr($user['full_name'] ?? 'A', 0, 1)); ?>
                            </span>
                            <?php endif; ?>
                        </div>

                        <!-- Upload Button -->
                        <form method="POST" enctype="multipart/form-data" id="avatarForm"
                            style="position: absolute; bottom: 10px; right: 0;">
                            <input type="hidden" name="action" value="upload_avatar">
                            <label for="avatarUpload"
                                style="width: 36px; height: 36px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 2px solid var(--primary); color: var(--primary); transition: all 0.2s; box-shadow: 0 4px 6px -2px rgba(0,0,0,0.1);">
                                <i class="fas fa-camera"></i>
                            </label>
                            <input type="file" id="avatarUpload" name="avatar" accept="image/*" style="display: none;"
                                onchange="document.getElementById('avatarForm').submit();">
                        </form>
                    </div>

                    <h2 style="font-size: 24px; font-weight: 700; margin-bottom: 4px;">
                        <?php echo htmlspecialchars($user['full_name']); ?>
                    </h2>
                    <p style="color: var(--gray); margin-bottom: 16px;">
                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                    </p>

                    <!-- Quick Stats -->
                    <div
                        style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 16px; padding-top: 20px; border-top: 1px solid var(--border);">
                        <div style="background: #f8fafc; padding: 16px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 24px; font-weight: 700; color: var(--primary);">
                                <?php echo number_format($stats['total_transactions'] ?? 0); ?>
                            </div>
                            <div style="font-size: 13px; color: var(--gray);">Transactions</div>
                        </div>
                        <div style="background: #f8fafc; padding: 16px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 24px; font-weight: 700; color: var(--success);">
                                <?php echo number_format($stats['total_volume'] ?? 0, 0); ?> SEK
                            </div>
                            <div style="font-size: 13px; color: var(--gray);">Volume</div>
                        </div>
                    </div>
                </div>

                <!-- Account Information -->
                <div style="background: #f8fafc; padding: 20px; border-radius: 16px; margin-top: 16px;">
                    <h3
                        style="font-size: 16px; font-weight: 600; margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-info-circle" style="color: var(--primary);"></i>
                        Account Information
                    </h3>

                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Member Since</span>
                            <span
                                style="font-weight: 500;"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Last Login</span>
                            <span
                                style="font-weight: 500;"><?php echo $user['last_login'] ? time_elapsed_string($user['last_login']) : 'Never'; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">User ID</span>
                            <span style="font-weight: 500; font-family: monospace;">#<?php echo $user['id']; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Email Verified</span>
                            <span style="font-weight: 500; color: var(--success);">
                                <?php if ($user['email_verified']): ?>
                                <i class="fas fa-check-circle"></i> Yes
                                <?php else: ?>
                                <i class="fas fa-times-circle"></i> No
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Login History Card -->
            <div
                style="background: white; border-radius: 24px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.03); border: 1px solid var(--border);">
                <h3
                    style="font-size: 18px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-history" style="color: var(--primary);"></i>
                    Recent Login Activity
                </h3>

                <?php if (count($logins) > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <?php foreach ($logins as $login): ?>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div
                            style="width: 32px; height: 32px; background: #eff6ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                            <i class="fas fa-sign-in-alt"></i>
                        </div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600;">Login Successful</div>
                            <div style="font-size: 13px; color: var(--gray);">
                                <?php echo time_elapsed_string($login['created_at']); ?> •
                                IP: <?php echo $login['ip_address'] ?? 'Unknown'; ?>
                            </div>
                        </div>
                        <div style="font-size: 12px; color: var(--gray);">
                            <?php echo date('H:i', strtotime($login['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div style="text-align: center; padding: 32px 20px;">
                    <i class="fas fa-shield-alt"
                        style="font-size: 48px; color: var(--gray); opacity: 0.3; margin-bottom: 16px;"></i>
                    <p style="color: var(--gray);">No login history available</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== RIGHT COLUMN - SETTINGS TABS ===== -->
        <div>
            <!-- Tab Navigation -->
            <div style="background: white; border-radius: 24px; overflow: hidden; border: 1px solid var(--border);">
                <div style="display: flex; border-bottom: 1px solid var(--border); background: #f8fafc;">
                    <button class="tab-btn active" onclick="openTab(event, 'profile')" id="defaultTab"
                        style="flex: 1; padding: 16px; background: none; border: none; border-bottom: 3px solid var(--primary); font-weight: 600; color: var(--primary); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-user-edit"></i> Edit Profile
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'security')"
                        style="flex: 1; padding: 16px; background: none; border: none; color: var(--gray); font-weight: 500; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-lock"></i> Security
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'notifications')"
                        style="flex: 1; padding: 16px; background: none; border: none; color: var(--gray); font-weight: 500; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-bell"></i> Notifications
                    </button>
                    <button class="tab-btn" onclick="openTab(event, 'activity')"
                        style="flex: 1; padding: 16px; background: none; border: none; color: var(--gray); font-weight: 500; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-chart-line"></i> Activity
                    </button>
                </div>

                <!-- ===== TAB 1: EDIT PROFILE ===== -->
                <div id="profile" class="tab-content" style="display: block; padding: 32px;">
                    <h3
                        style="font-size: 20px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-user-edit" style="color: var(--primary);"></i>
                        Personal Information
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label for="full_name"
                                    style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                    <i class="fas fa-user"></i> Full Name
                                </label>
                                <input type="text" id="full_name" name="full_name"
                                    value="<?php echo htmlspecialchars($user['full_name']); ?>" class="form-control"
                                    required
                                    style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px;">
                            </div>

                            <div class="form-group">
                                <label for="email"
                                    style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                    <i class="fas fa-envelope"></i> Email Address
                                </label>
                                <input type="email" id="email" name="email"
                                    value="<?php echo htmlspecialchars($user['email']); ?>" class="form-control"
                                    required
                                    style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label for="phone"
                                    style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                    <i class="fas fa-phone"></i> Phone Number
                                </label>
                                <input type="tel" id="phone" name="phone"
                                    value="<?php echo htmlspecialchars($user['phone']); ?>" class="form-control"
                                    required
                                    style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px;">
                            </div>

                            <div class="form-group">
                                <label for="role"
                                    style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                    <i class="fas fa-shield-alt"></i> Role
                                </label>
                                <input type="text" id="role" value="Administrator" class="form-control" readonly
                                    style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px; background: #f8fafc;">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 24px;">
                            <label for="bio"
                                style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                <i class="fas fa-align-left"></i> Bio / About
                            </label>
                            <textarea id="bio" name="bio" rows="4"
                                style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px; resize: vertical;"
                                placeholder="Tell us a little about yourself..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 14px 28px; font-size: 16px;">
                            <i class="fas fa-save"></i> Save Changes
                        </button>
                    </form>
                </div>

                <!-- ===== TAB 2: SECURITY ===== -->
                <div id="security" class="tab-content" style="display: none; padding: 32px;">
                    <h3
                        style="font-size: 20px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-lock" style="color: var(--primary);"></i>
                        Change Password
                    </h3>

                    <form method="POST" id="passwordForm">
                        <input type="hidden" name="action" value="change_password">

                        <div class="form-group" style="margin-bottom: 20px;">
                            <label for="current_password"
                                style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                <i class="fas fa-lock"></i> Current Password
                            </label>
                            <input type="password" id="current_password" name="current_password" class="form-control"
                                required
                                style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px;">
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="form-group">
                                <label for="new_password"
                                    style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                    <i class="fas fa-key"></i> New Password
                                </label>
                                <input type="password" id="new_password" name="new_password" class="form-control"
                                    required
                                    style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px;">
                            </div>

                            <div class="form-group">
                                <label for="confirm_password"
                                    style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                                    <i class="fas fa-check-circle"></i> Confirm Password
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password"
                                    class="form-control" required
                                    style="width: 100%; padding: 12px 16px; border: 2px solid var(--border); border-radius: 12px; font-size: 15px;">
                            </div>
                        </div>

                        <!-- Password Strength Meter -->
                        <div style="background: #f8fafc; padding: 16px; border-radius: 12px; margin-bottom: 24px;">
                            <div
                                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <span style="font-weight: 600; color: var(--dark);">Password Strength</span>
                                <span id="strengthText"
                                    style="font-weight: 700; padding: 4px 12px; border-radius: 20px;"></span>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <div id="strength1"
                                    style="height: 8px; flex: 1; background: #e5e7eb; border-radius: 4px;"></div>
                                <div id="strength2"
                                    style="height: 8px; flex: 1; background: #e5e7eb; border-radius: 4px;"></div>
                                <div id="strength3"
                                    style="height: 8px; flex: 1; background: #e5e7eb; border-radius: 4px;"></div>
                                <div id="strength4"
                                    style="height: 8px; flex: 1; background: #e5e7eb; border-radius: 4px;"></div>
                            </div>
                            <ul
                                style="display: flex; flex-wrap: wrap; gap: 16px; margin-top: 16px; font-size: 12px; color: var(--gray);">
                                <li id="lengthCheck"
                                    style="list-style: none; display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-times-circle" style="color: var(--danger);"></i> 8+ characters
                                </li>
                                <li id="uppercaseCheck"
                                    style="list-style: none; display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-times-circle" style="color: var(--danger);"></i> Uppercase
                                </li>
                                <li id="numberCheck"
                                    style="list-style: none; display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-times-circle" style="color: var(--danger);"></i> Number
                                </li>
                                <li id="specialCheck"
                                    style="list-style: none; display: flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-times-circle" style="color: var(--danger);"></i> Special character
                                </li>
                            </ul>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 14px 28px; font-size: 16px;">
                            <i class="fas fa-sync-alt"></i> Update Password
                        </button>
                    </form>

                    <hr style="margin: 40px 0; border: none; border-top: 1px solid var(--border);">

                    <!-- Two-Factor Authentication -->
                    <h3
                        style="font-size: 20px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-shield-alt" style="color: var(--primary);"></i>
                        Two-Factor Authentication
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="action" value="update_2fa">

                        <div style="background: #f8fafc; padding: 24px; border-radius: 16px; margin-bottom: 24px;">
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 16px;">
                                    <div
                                        style="width: 48px; height: 48px; background: #eff6ff; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-shield-alt"
                                            style="font-size: 24px; color: var(--primary);"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-weight: 600; margin-bottom: 4px;">Two-Factor Authentication</h4>
                                        <p style="color: var(--gray); font-size: 14px;">
                                            Add an extra layer of security to your account
                                        </p>
                                    </div>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="enable_2fa" value="1"
                                        <?php echo $two_factor_enabled ? 'checked' : ''; ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 14px 28px; font-size: 16px;">
                            <i class="fas fa-shield-alt"></i> Save 2FA Settings
                        </button>
                    </form>
                </div>

                <!-- ===== TAB 3: NOTIFICATIONS ===== -->
                <div id="notifications" class="tab-content" style="display: none; padding: 32px;">
                    <h3
                        style="font-size: 20px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-bell" style="color: var(--primary);"></i>
                        Notification Preferences
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="action" value="update_notifications">

                        <div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 32px;">
                            <div
                                style="display: flex; align-items: center; justify-content: space-between; padding: 16px; background: #f8fafc; border-radius: 12px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div
                                        style="width: 40px; height: 40px; background: #dbeafe; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-envelope" style="color: var(--primary);"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-weight: 600; margin-bottom: 2px;">Email Notifications</h4>
                                        <p style="font-size: 13px; color: var(--gray);">Receive updates via email</p>
                                    </div>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="email_notifications" value="1"
                                        <?php echo $email_notifications ? 'checked' : ''; ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>

                            <div
                                style="display: flex; align-items: center; justify-content: space-between; padding: 16px; background: #f8fafc; border-radius: 12px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div
                                        style="width: 40px; height: 40px; background: #dbeafe; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-sign-in-alt" style="color: var(--primary);"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-weight: 600; margin-bottom: 2px;">Login Alerts</h4>
                                        <p style="font-size: 13px; color: var(--gray);">Get notified on new logins</p>
                                    </div>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="login_alerts" value="1"
                                        <?php echo $login_alerts ? 'checked' : ''; ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>

                            <div
                                style="display: flex; align-items: center; justify-content: space-between; padding: 16px; background: #f8fafc; border-radius: 12px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div
                                        style="width: 40px; height: 40px; background: #dbeafe; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-exchange-alt" style="color: var(--primary);"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-weight: 600; margin-bottom: 2px;">Transaction Alerts</h4>
                                        <p style="font-size: 13px; color: var(--gray);">Transaction confirmations</p>
                                    </div>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="transaction_alerts" value="1"
                                        <?php echo $transaction_alerts ? 'checked' : ''; ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>

                            <div
                                style="display: flex; align-items: center; justify-content: space-between; padding: 16px; background: #f8fafc; border-radius: 12px;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div
                                        style="width: 40px; height: 40px; background: #dbeafe; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-cog" style="color: var(--primary);"></i>
                                    </div>
                                    <div>
                                        <h4 style="font-weight: 600; margin-bottom: 2px;">System Alerts</h4>
                                        <p style="font-size: 13px; color: var(--gray);">System updates and maintenance
                                        </p>
                                    </div>
                                </div>
                                <label class="switch">
                                    <input type="checkbox" name="system_alerts" value="1"
                                        <?php echo $system_alerts ? 'checked' : ''; ?>>
                                    <span class="slider round"></span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary" style="padding: 14px 28px; font-size: 16px;">
                            <i class="fas fa-save"></i> Save Preferences
                        </button>
                    </form>
                </div>

                <!-- ===== TAB 4: ACTIVITY ===== -->
                <div id="activity" class="tab-content" style="display: none; padding: 32px;">
                    <h3
                        style="font-size: 20px; font-weight: 600; margin-bottom: 24px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-history" style="color: var(--primary);"></i>
                        Recent Activity Log
                    </h3>

                    <?php if (count($activities) > 0): ?>
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($activities as $activity): ?>
                        <div
                            style="display: flex; align-items: start; gap: 16px; padding: 16px; background: #f8fafc; border-radius: 12px;">
                            <div
                                style="width: 40px; height: 40px; background: <?php
                                        switch ($activity['action']) {
                                            case 'LOGIN': echo '#dbeafe'; break;
                                            case 'UPDATE_PROFILE': echo '#d1fae5'; break;
                                            case 'CHANGE_PASSWORD': echo '#ffedd5'; break;
                                            default: echo '#f3f4f6';
                                        }
                                    ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="fas <?php
                                            switch ($activity['action']) {
                                                case 'LOGIN': echo 'fa-sign-in-alt'; break;
                                                case 'UPDATE_PROFILE': echo 'fa-user-edit'; break;
                                                case 'CHANGE_PASSWORD': echo 'fa-key'; break;
                                                default: echo 'fa-history';
                                            }
                                        ?>" style="color: <?php
                                            switch ($activity['action']) {
                                                case 'LOGIN': echo 'var(--primary)'; break;
                                                case 'UPDATE_PROFILE': echo 'var(--success)'; break;
                                                case 'CHANGE_PASSWORD': echo 'var(--warning)'; break;
                                                default: echo 'var(--gray)';
                                            }
                                        ?>;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div
                                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                    <span
                                        style="font-weight: 600;"><?php echo ucwords(str_replace('_', ' ', strtolower($activity['action']))); ?></span>
                                    <span style="font-size: 12px; color: var(--gray);">
                                        <?php echo time_elapsed_string($activity['created_at']); ?>
                                    </span>
                                </div>
                                <div style="display: flex; gap: 16px; font-size: 13px; color: var(--gray);">
                                    <span><i class="fas fa-globe"></i> IP:
                                        <?php echo $activity['ip_address'] ?? 'Unknown'; ?></span>
                                    <span><i class="fas fa-tag"></i> <?php echo $activity['entity_type']; ?></span>
                                </div>
                                <?php if ($activity['new_values']): ?>
                                <div
                                    style="margin-top: 8px; padding: 8px 12px; background: white; border-radius: 8px; font-size: 12px;">
                                    <i class="fas fa-info-circle"></i> Changes made
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="text-align: center; margin-top: 24px;">
                        <a href="/exchange-system/admin/audit-logs.php?user_id=<?php echo $user['id']; ?>" class="btn"
                            style="padding: 12px 24px;">
                            <i class="fas fa-history"></i> View Full Audit Log
                        </a>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 48px 20px;">
                        <i class="fas fa-history"
                            style="font-size: 64px; color: var(--gray); opacity: 0.3; margin-bottom: 16px;"></i>
                        <h4 style="font-weight: 600; margin-bottom: 8px;">No Activity Yet</h4>
                        <p style="color: var(--gray);">Your recent activity will appear here</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Toggle Switch Styles */
.switch {
    position: relative;
    display: inline-block;
    width: 52px;
    height: 26px;
    margin: 0;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #e5e7eb;
    transition: .3s;
}

.slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .3s;
}

input:checked+.slider {
    background-color: var(--primary);
}

input:focus+.slider {
    box-shadow: 0 0 1px var(--primary);
}

input:checked+.slider:before {
    transform: translateX(26px);
}

.slider.round {
    border-radius: 34px;
}

.slider.round:before {
    border-radius: 50%;
}

/* Tab Styles */
.tab-btn {
    transition: all 0.2s;
}

.tab-btn:hover {
    background: #f1f5f9;
    color: var(--primary);
}

.tab-btn.active {
    border-bottom: 3px solid var(--primary);
    color: var(--primary);
    font-weight: 600;
    background: white;
}

/* Form Styles */
.form-control:focus {
    border-color: var(--primary);
    outline: none;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

/* Animation */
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

<script>
// Tab Switching
function openTab(evt, tabName) {
    // Hide all tab content
    const tabContents = document.getElementsByClassName('tab-content');
    for (let i = 0; i < tabContents.length; i++) {
        tabContents[i].style.display = 'none';
    }

    // Remove active class from all tab buttons
    const tabBtns = document.getElementsByClassName('tab-btn');
    for (let i = 0; i < tabBtns.length; i++) {
        tabBtns[i].classList.remove('active');
        tabBtns[i].style.color = 'var(--gray)';
        tabBtns[i].style.borderBottom = 'none';
    }

    // Show current tab and add active class
    document.getElementById(tabName).style.display = 'block';
    evt.currentTarget.classList.add('active');
    evt.currentTarget.style.color = 'var(--primary)';
    evt.currentTarget.style.borderBottom = '3px solid var(--primary)';
}

// Password Strength Checker
document.addEventListener('DOMContentLoaded', function() {
    const newPassword = document.getElementById('new_password');

    if (newPassword) {
        newPassword.addEventListener('input', function() {
            const password = this.value;

            // Length check
            const lengthCheck = document.getElementById('lengthCheck');
            if (password.length >= 8) {
                lengthCheck.innerHTML =
                    '<i class="fas fa-check-circle" style="color: #10b981;"></i> 8+ characters';
                lengthCheck.style.color = '#10b981';
            } else {
                lengthCheck.innerHTML =
                    '<i class="fas fa-times-circle" style="color: #ef4444;"></i> 8+ characters';
                lengthCheck.style.color = '#ef4444';
            }

            // Uppercase check
            const uppercaseCheck = document.getElementById('uppercaseCheck');
            if (/[A-Z]/.test(password)) {
                uppercaseCheck.innerHTML =
                    '<i class="fas fa-check-circle" style="color: #10b981;"></i> Uppercase';
                uppercaseCheck.style.color = '#10b981';
            } else {
                uppercaseCheck.innerHTML =
                    '<i class="fas fa-times-circle" style="color: #ef4444;"></i> Uppercase';
                uppercaseCheck.style.color = '#ef4444';
            }

            // Number check
            const numberCheck = document.getElementById('numberCheck');
            if (/[0-9]/.test(password)) {
                numberCheck.innerHTML =
                    '<i class="fas fa-check-circle" style="color: #10b981;"></i> Number';
                numberCheck.style.color = '#10b981';
            } else {
                numberCheck.innerHTML =
                    '<i class="fas fa-times-circle" style="color: #ef4444;"></i> Number';
                numberCheck.style.color = '#ef4444';
            }

            // Special character check
            const specialCheck = document.getElementById('specialCheck');
            if (/[^a-zA-Z0-9]/.test(password)) {
                specialCheck.innerHTML =
                    '<i class="fas fa-check-circle" style="color: #10b981;"></i> Special character';
                specialCheck.style.color = '#10b981';
            } else {
                specialCheck.innerHTML =
                    '<i class="fas fa-times-circle" style="color: #ef4444;"></i> Special character';
                specialCheck.style.color = '#ef4444';
            }

            // Strength meter
            let strength = 0;
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;

            const bars = ['strength1', 'strength2', 'strength3', 'strength4'];
            const strengthText = document.getElementById('strengthText');

            bars.forEach((bar, index) => {
                const element = document.getElementById(bar);
                if (index < strength) {
                    element.style.background = index === 0 ? '#ef4444' :
                        index === 1 ? '#f59e0b' :
                        index === 2 ? '#3b82f6' : '#10b981';
                } else {
                    element.style.background = '#e5e7eb';
                }
            });

            const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            const colors = ['#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#10b981'];
            strengthText.textContent = strengthLevels[strength];
            strengthText.style.color = colors[strength];
            strengthText.style.background = strength === 0 ? '#fee2e2' :
                strength === 1 ? '#ffedd5' :
                strength === 2 ? '#dbeafe' : '#d1fae5';
        });
    }

    // Open default tab
    document.getElementById('defaultTab').click();
});

// Confirm before password change
document.getElementById('passwordForm')?.addEventListener('submit', function(e) {
    const newPass = document.getElementById('new_password').value;
    const confirmPass = document.getElementById('confirm_password').value;

    if (newPass !== confirmPass) {
        e.preventDefault();
        alert('New passwords do not match!');
    }
});

// Avatar preview
document.getElementById('avatarUpload')?.addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Show preview (optional)
            console.log('Avatar selected');
        };
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>