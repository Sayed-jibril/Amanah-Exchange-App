<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

// Check authentication
if(!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$db = (new Database())->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false, 'message' => ''];

// Get user ID from URL
$path = explode('/', $_SERVER['PATH_INFO'] ?? '');
$user_id = $path[1] ?? null;

switch($method) {
    case 'GET':
        if($user_id) {
            // Get single user
            if(!isAdmin() && $user_id != $_SESSION['user_id']) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit();
            }
            
            $stmt = $db->prepare("SELECT id, full_name, email, phone, role, status, 
                                 email_verified, created_at, last_login 
                                 FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($user) {
                $response['success'] = true;
                $response['data'] = $user;
            } else {
                $response['message'] = 'User not found';
            }
        } else {
            // List users (admin only)
            if(!isAdmin()) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Forbidden']);
                exit();
            }
            
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 20;
            $offset = ($page - 1) * $limit;
            
            $stmt = $db->prepare("SELECT id, full_name, email, phone, role, status, 
                                 email_verified, created_at, last_login 
                                 FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?");
            $stmt->execute([$limit, $offset]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get total count
            $count = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            
            $response['success'] = true;
            $response['data'] = $users;
            $response['meta'] = [
                'page' => (int)$page,
                'limit' => (int)$limit,
                'total' => (int)$count,
                'pages' => ceil($count / $limit)
            ];
        }
        break;
        
    case 'PUT':
        // Update user
        if(!$user_id) {
            $response['message'] = 'User ID required';
            break;
        }
        
        if(!isAdmin() && $user_id != $_SESSION['user_id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit();
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $updates = [];
        $params = [];
        
        $allowed_fields = ['full_name', 'email', 'phone'];
        if(isAdmin()) {
            $allowed_fields = array_merge($allowed_fields, ['role', 'status']);
        }
        
        foreach($allowed_fields as $field) {
            if(isset($input[$field])) {
                $updates[] = "$field = ?";
                $params[] = $input[$field];
            }
        }
        
        if(!empty($updates)) {
            $params[] = $user_id;
            $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            
            if($stmt->execute($params)) {
                $response['success'] = true;
                $response['message'] = 'User updated successfully';
            }
        }
        break;
        
    case 'DELETE':
        // Delete user (admin only)
        if(!isAdmin()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit();
        }
        
        if(!$user_id) {
            $response['message'] = 'User ID required';
            break;
        }
        
        $stmt = $db->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
        if($stmt->execute([$user_id])) {
            $response['success'] = true;
            $response['message'] = 'User suspended successfully';
        }
        break;
}

echo json_encode($response);
?>