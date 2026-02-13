<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = (new Database())->getConnection();

$email = 'admin@exchange.com';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$query = "UPDATE users SET password_hash = :hash, status = 'active', role = 'admin' WHERE email = :email";
$stmt = $db->prepare($query);
$stmt->bindParam(':hash', $hash);
$stmt->bindParam(':email', $email);

if($stmt->execute()) {
    if($stmt->rowCount() > 0) {
        echo "✅ Admin password reset successfully!\n";
        echo "Email: admin@exchange.com\n";
        echo "Password: admin123\n";
    } else {
        // Insert new admin if doesn't exist
        $insert = "INSERT INTO users (full_name, email, phone, password_hash, role, status, email_verified) 
                   VALUES ('System Admin', :email, '+905551234567', :hash, 'admin', 'active', TRUE)";
        $stmt2 = $db->prepare($insert);
        $stmt2->bindParam(':email', $email);
        $stmt2->bindParam(':hash', $hash);
        
        if($stmt2->execute()) {
            echo "✅ New admin created successfully!\n";
            echo "Email: admin@exchange.com\n";
            echo "Password: admin123\n";
        }
    }
} else {
    echo "❌ Failed to reset password\n";
}
?>