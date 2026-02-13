<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$db = (new Database())->getConnection();

$id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT receipt_data, receipt_type, receipt_name 
                      FROM transactions 
                      WHERE id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();

$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || empty($row['receipt_data'])) {
    die("Receipt not found.");
}

header("Content-Type: " . $row['receipt_type']);
header("Content-Length: " . strlen($row['receipt_data']));
header("Content-Disposition: inline; filename=\"" . $row['receipt_name'] . "\"");

echo $row['receipt_data'];
exit;