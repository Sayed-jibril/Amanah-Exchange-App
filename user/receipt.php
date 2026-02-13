<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';
requireUser();

$db = (new Database())->getConnection();
$user = getCurrentUser();

$id = $_GET['id'] ?? 0;

// Make sure user owns this transaction
$stmt = $db->prepare("
    SELECT receipt_data, receipt_type, receipt_name 
    FROM transactions 
    WHERE id = :id AND user_id = :user_id
");
$stmt->bindParam(':id', $id);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();

$file = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$file || empty($file['receipt_data'])) {
    die("File not found");
}

// Clear output buffer (VERY IMPORTANT)
if (ob_get_length()) {
    ob_end_clean();
}

header("Content-Type: " . $file['receipt_type']);
header("Content-Length: " . strlen($file['receipt_data']));
if (isset($_GET['download'])) {
    header("Content-Disposition: attachment; filename=\"".$file['receipt_name']."\"");
} else {
    header("Content-Disposition: inline; filename=\"".$file['receipt_name']."\"");
}

echo $file['receipt_data'];
exit;