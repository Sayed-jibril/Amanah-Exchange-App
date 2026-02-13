<?php
// Run this once to setup the database
echo "Installing Exchange System Database...\n\n";

$servername = "localhost";
$username = "root";
$password = "";

try {
    // Create connection
    $conn = new PDO("mysql:host=$servername", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Read SQL file
    $sql = file_get_contents('sql/database.sql');
    
    // Execute SQL
    $conn->exec($sql);
    
    echo "✅ Database created successfully!\n";
    echo "✅ Tables created successfully!\n";
    echo "✅ Default admin user created!\n";
    echo "✅ Sample data inserted!\n\n";
    
    echo "====================================\n";
    echo "LOGIN CREDENTIALS:\n";
    echo "====================================\n";
    echo "Admin: admin@exchange.com / admin123\n";
    echo "User:  john@example.com / password123\n";
    echo "====================================\n";
    echo "\n🌐 Open http://localhost/exchange-system/\n";
    
} catch(PDOException $e) {
    echo "❌ Installation failed: " . $e->getMessage() . "\n";
}
?>