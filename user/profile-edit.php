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

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = cleanInput($_POST['full_name']);
    $phone = cleanInput($_POST['phone']);
    $email = cleanInput($_POST['email']);
    
    // Validation
    $errors = [];
    
    if(empty($full_name)) $errors[] = 'Full name is required';
    if(empty($email)) $errors[] = 'Email is required';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if(empty($phone)) $errors[] = 'Phone number is required';
    
    // Check if email already exists for other users
    $check = "SELECT id FROM users WHERE email = :email AND id != :id";
    $stmt = $db->prepare($check);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':id', $user['id']);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        $errors[] = 'Email already in use by another account';
    }
    
    if(empty($errors)) {
        $old_values = json_encode([
            'name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone']
        ]);
        
        $query = "UPDATE users SET full_name = :name, email = :email, phone = :phone WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $full_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':id', $user['id']);
        
        if($stmt->execute()) {
            $_SESSION['user_name'] = $full_name;
            
            $new_values = json_encode([
                'name' => $full_name,
                'email' => $email,
                'phone' => $phone
            ]);
            
            logActivity($user['id'], 'EDIT_PROFILE', 'user', $user['id'], $old_values, $new_values);
            
            $success = 'Profile updated successfully!';
            
            // Refresh user data
            $query = "SELECT * FROM users WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $user['id']);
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Edit Profile - Exchange System</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/exchange-system/image.png">
    <link rel="shortcut icon" type="image/png" href="/exchange-system/image.png">
    <link rel="apple-touch-icon" href="/exchange-system/image.png">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <!-- Mobile Navigation -->
    <div class="mobile-nav">
        <ul>
            <li><a href="dashboard.php"><span class="icon">🏠</span><span>Home</span></a></li>
            <li><a href="new-transaction.php"><span class="icon">💰</span><span>Send</span></a></li>
            <li><a href="history.php"><span class="icon">📋</span><span>History</span></a></li>
            <li><a href="profile.php" class="active"><span class="icon">👤</span><span>Profile</span></a></li>
        </ul>
    </div>

    <div class="container">
        <div style="margin-bottom: 20px;">
            <a href="profile.php" style="color: var(--gray); text-decoration: none;">← Back to Profile</a>
        </div>

        <div style="max-width: 600px; margin: 0 auto;">
            <div class="card">
                <div style="text-align: center; margin-bottom: 30px;">
                    <div
                        style="width: 80px; height: 80px; background: linear-gradient(145deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: white; font-size: 32px;">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <h1>Edit Profile</h1>
                    <p style="color: var(--gray);">Update your personal information</p>
                </div>

                <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" required
                            value="<?php echo $_POST['full_name'] ?? $user['full_name']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" required
                            value="<?php echo $_POST['email'] ?? $user['email']; ?>">
                        <small style="color: var(--gray);">Changing email will require re-verification</small>
                    </div>

                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required
                            value="<?php echo $_POST['phone'] ?? $user['phone']; ?>">
                    </div>

                    <div style="display: flex; gap: 16px; margin-top: 30px;">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                        <a href="profile.php" class="btn">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/validation.js"></script>
</body>

</html>