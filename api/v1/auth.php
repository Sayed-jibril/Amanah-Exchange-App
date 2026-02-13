<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => ''];

switch($method) {
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        $action = $_GET['action'] ?? 'login';
        
        if($action == 'login') {
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            
            $result = login($email, $password);
            
            if($result['success']) {
                $response['success'] = true;
                $response['message'] = 'Login successful';
                $response['data'] = [
                    'user_id' => $_SESSION['user_id'],
                    'name' => $_SESSION['user_name'],
                    'role' => $_SESSION['role'],
                    'token' => bin2hex(random_bytes(32)) // Simple API token
                ];
            } else {
                $response['message'] = $result['message'];
            }
        }
        
        elseif($action == 'register') {
            $db = (new Database())->getConnection();
            
            $full_name = $input['full_name'] ?? '';
            $email = $input['email'] ?? '';
            $phone = $input['phone'] ?? '';
            $password = $input['password'] ?? '';
            
            // Validation
            $errors = [];
            if(empty($full_name)) $errors[] = 'Full name required';
            if(empty($email)) $errors[] = 'Email required';
            if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email';
            if(empty($phone)) $errors[] = 'Phone required';
            if(strlen($password) < 6) $errors[] = 'Password must be 6+ characters';
            
            if(empty($errors)) {
                // Check if email exists
                $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                
                if($stmt->rowCount() == 0) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $token = bin2hex(random_bytes(32));
                    
                    $stmt = $db->prepare("INSERT INTO users (full_name, email, phone, password_hash, verification_token) 
                                         VALUES (?, ?, ?, ?, ?)");
                    
                    if($stmt->execute([$full_name, $email, $phone, $password_hash, $token])) {
                        $response['success'] = true;
                        $response['message'] = 'Registration successful';
                        $response['data'] = ['user_id' => $db->lastInsertId()];
                    }
                } else {
                    $response['message'] = 'Email already registered';
                }
            } else {
                $response['message'] = implode(', ', $errors);
            }
        }
        
        elseif($action == 'logout') {
            session_destroy();
            $response['success'] = true;
            $response['message'] = 'Logout successful';
        }
        break;
        
    case 'GET':
        if(isset($_GET['action']) && $_GET['action'] == 'verify') {
            $token = $_GET['token'] ?? '';
            $db = (new Database())->getConnection();
            
            $stmt = $db->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL 
                                 WHERE verification_token = ?");
            
            if($stmt->execute([$token]) && $stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = 'Email verified successfully';
            } else {
                $response['message'] = 'Invalid verification token';
            }
        }
        break;
}

echo json_encode($response);
?>