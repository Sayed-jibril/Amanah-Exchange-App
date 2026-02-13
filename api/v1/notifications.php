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

switch($method) {
    case 'GET':
        // Get notifications
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $offset = ($page - 1) * $limit;
        $unread_only = isset($_GET['unread']) && $_GET['unread'] == 1;
        
        $params = [$_SESSION['user_id']];
        $where = "user_id = ?";
        
        if($unread_only) {
            $where .= " AND is_read = FALSE";
        }
        
        // Get total count
        $count_sql = "SELECT COUNT(*) FROM notifications WHERE $where";
        $stmt = $db->prepare($count_sql);
        $stmt->execute($params);
        $total = $stmt->fetchColumn();
        
        // Get notifications
        $sql = "SELECT * FROM notifications 
                WHERE $where 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get unread count
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([$_SESSION['user_id']]);
        $unread_count = $stmt->fetchColumn();
        
        $response['success'] = true;
        $response['data'] = $notifications;
        $response['unread_count'] = $unread_count;
        $response['meta'] = [
            'page' => (int)$page,
            'limit' => (int)$limit,
            'total' => (int)$total,
            'pages' => ceil($total / $limit)
        ];
        break;
        
    case 'PUT':
        // Mark notification as read
        $input = json_decode(file_get_contents('php://input'), true);
        $notification_id = $input['id'] ?? null;
        
        if($notification_id) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE 
                                 WHERE id = ? AND user_id = ?");
            if($stmt->execute([$notification_id, $_SESSION['user_id']])) {
                $response['success'] = true;
                $response['message'] = 'Notification marked as read';
            }
        } elseif(isset($input['all']) && $input['all'] == true) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = TRUE 
                                 WHERE user_id = ? AND is_read = FALSE");
            if($stmt->execute([$_SESSION['user_id']])) {
                $response['success'] = true;
                $response['message'] = 'All notifications marked as read';
            }
        }
        break;
        
    case 'DELETE':
        // Delete notification
        $notification_id = $_GET['id'] ?? null;
        
        if($notification_id) {
            $stmt = $db->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
            if($stmt->execute([$notification_id, $_SESSION['user_id']])) {
                $response['success'] = true;
                $response['message'] = 'Notification deleted';
            }
        }
        break;
}

echo json_encode($response);
?>