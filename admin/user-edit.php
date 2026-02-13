<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$user_id = $_GET['id'] ?? 0;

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

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = cleanInput($_POST['full_name']);
    $email = cleanInput($_POST['email']);
    $phone = cleanInput($_POST['phone']);
    $role = cleanInput($_POST['role']);
    $status = cleanInput($_POST['status']);
    $new_password = $_POST['new_password'] ?? '';
    
    // Validation
    $errors = [];
    
    if(empty($full_name)) $errors[] = 'Full name is required';
    if(empty($email)) $errors[] = 'Email is required';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if(empty($phone)) $errors[] = 'Phone number is required';
    
    // Check if email exists for other users
    $check = "SELECT id FROM users WHERE email = :email AND id != :id";
    $stmt = $db->prepare($check);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    if($stmt->rowCount() > 0) {
        $errors[] = 'Email already in use by another account';
    }
    
    if(empty($errors)) {
        $old_values = json_encode([
            'name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role' => $user['role'],
            'status' => $user['status']
        ]);
        
        $query = "UPDATE users SET full_name = :name, email = :email, phone = :phone, role = :role, status = :status WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $user_id);
        
        if($stmt->execute()) {
            // Update password if provided
            if(!empty($new_password)) {
                if(strlen($new_password) >= 6) {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $update = "UPDATE users SET password_hash = :password WHERE id = :id";
                    $stmt2 = $db->prepare($update);
                    $stmt2->bindParam(':password', $password_hash);
                    $stmt2->bindParam(':id', $user_id);
                    $stmt2->execute();
                }
            }
            
            $new_values = json_encode([
                'name' => $full_name,
                'email' => $email,
                'phone' => $phone,
                'role' => $role,
                'status' => $status
            ]);
            
            logActivity($_SESSION['user_id'], 'EDIT_USER', 'user', $user_id, $old_values, $new_values);
            addNotification($user_id, 'Account Updated', 'Your account information has been updated by an administrator.', 'info');
            
            $success = 'User updated successfully!';
            
            // Refresh user data
            $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
            $stmt->bindParam(':id', $user_id);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - <?php echo $user['full_name']; ?></title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>

<body>
    <?php include __DIR__ . '/../includes/admin-header.php'; ?>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="users.php" style="color: var(--gray); text-decoration: none;">← Back to Users</a>
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Edit User: <?php echo $user['full_name']; ?></h1>
            <div>
                <?php echo getStatusBadge($user['status']); ?>
                <span class="badge badge-info"><?php echo ucfirst($user['role']); ?></span>
            </div>
        </div>

        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
            <!-- Edit Form -->
            <div class="card">
                <form method="POST">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" required
                            value="<?php echo $user['full_name']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" required value="<?php echo $user['email']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number *</label>
                        <input type="tel" id="phone" name="phone" required value="<?php echo $user['phone']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" class="form-control">
                            <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>Active
                            </option>
                            <option value="pending" <?php echo $user['status'] == 'pending' ? 'selected' : ''; ?>>
                                Pending</option>
                            <option value="suspended" <?php echo $user['status'] == 'suspended' ? 'selected' : ''; ?>>
                                Suspended</option>
                        </select>
                    </div>

                    <hr style="margin: 30px 0;">

                    <h3 style="margin-bottom: 20px;">Change Password (Optional)</h3>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password"
                            placeholder="Leave blank to keep current password">
                        <small style="color: var(--gray);">Minimum 6 characters</small>
                    </div>

                    <div style="display: flex; gap: 16px; margin-top: 30px;">
                        <button type="submit" class="btn btn-primary">Update User</button>
                        <a href="user-view.php?id=<?php echo $user_id; ?>" class="btn">View Profile</a>
                    </div>
                </form>
            </div>

            <!-- User Info Sidebar -->
            <div>
                <div class="card">
                    <h3 style="margin-bottom: 20px;">📊 User Statistics</h3>

                    <?php
                    $query = "SELECT 
                                COUNT(*) as total_transactions,
                                SUM(CASE WHEN status = 'paid' THEN amount_sek ELSE 0 END) as total_volume,
                                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending
                             FROM transactions WHERE user_id = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    ?>

                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Member Since</span>
                            <span style="font-weight: 600;"><?php echo formatDate($user['created_at']); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Last Login</span>
                            <span><?php echo $user['last_login'] ? formatDate($user['last_login']) : 'Never'; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Total Transactions</span>
                            <span style="font-weight: 600;"><?php echo $stats['total_transactions'] ?? 0; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Total Volume</span>
                            <span
                                style="font-weight: 600;"><?php echo formatMoney($stats['total_volume'] ?? 0, 'SEK'); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--gray);">Pending</span>
                            <span><?php echo $stats['pending'] ?? 0; ?></span>
                        </div>
                    </div>

                    <hr style="margin: 20px 0;">

                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <a href="user-transactions.php?user_id=<?php echo $user_id; ?>" class="btn btn-block">
                            View All Transactions
                        </a>
                        <a href="mailto:<?php echo $user['email']; ?>" class="btn btn-block">
                            Send Email
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>

</html>