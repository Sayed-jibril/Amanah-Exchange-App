<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = (new Database())->getConnection();
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = cleanInput($_POST['full_name']);
    $email = cleanInput($_POST['email']);
    $phone = cleanInput($_POST['phone']);
    $password = $_POST['password'];
    $role = cleanInput($_POST['role'] ?? 'user');
    $status = cleanInput($_POST['status'] ?? 'active');
    
    // Validation
    $errors = [];
    
    if(empty($full_name)) $errors[] = 'Full name is required';
    if(empty($email)) $errors[] = 'Email is required';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if(empty($phone)) $errors[] = 'Phone number is required';
    if(strlen($password) < 6) $errors[] = 'Password must be at least 6 characters';
    
    // Check if email exists
    $check = "SELECT id FROM users WHERE email = :email";
    $stmt = $db->prepare($check);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    if($stmt->rowCount() > 0) {
        $errors[] = 'Email already registered';
    }
    
    if(empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $verification_token = bin2hex(random_bytes(32));
        
        $query = "INSERT INTO users (full_name, email, phone, password_hash, role, status, verification_token, email_verified) 
                  VALUES (:name, :email, :phone, :password, :role, :status, :token, TRUE)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':password', $password_hash);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':token', $verification_token);
        
        if($stmt->execute()) {
            $user_id = $db->lastInsertId();
            logActivity($_SESSION['user_id'], 'CREATE_USER', 'user', $user_id, 
                       null, json_encode(['name' => $full_name, 'email' => $email, 'role' => $role]));
            $success = 'User created successfully!';
            
            // Send welcome email
            addNotification($user_id, 'Welcome', 'Your account has been created by an administrator.', 'info');
            
            // Clear form
            $_POST = [];
        } else {
            $error = 'Failed to create user. Please try again.';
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
    <title>Create User - Admin</title>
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
            <h1>Create New User</h1>
        </div>

        <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="card" style="max-width: 600px;">
            <form method="POST">
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required
                        value="<?php echo $_POST['full_name'] ?? ''; ?>" placeholder="Enter full name">
                </div>

                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required value="<?php echo $_POST['email'] ?? ''; ?>"
                        placeholder="user@example.com">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" required value="<?php echo $_POST['phone'] ?? ''; ?>"
                        placeholder="+905551234567">
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required placeholder="Minimum 6 characters">
                </div>

                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" class="form-control">
                        <option value="user" selected>User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" selected>Active</option>
                        <option value="pending">Pending</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>

                <div style="display: flex; gap: 16px; margin-top: 30px;">
                    <button type="submit" class="btn btn-primary">Create User</button>
                    <a href="users.php" class="btn">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>

</html>