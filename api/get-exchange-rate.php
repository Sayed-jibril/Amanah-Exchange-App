<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/functions.php';

$db = (new Database())->getConnection();

// Get current rate
$query = "SELECT * FROM exchange_rates ORDER BY id DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$rate = $stmt->fetch(PDO::FETCH_ASSOC);

// Get historical data for chart
$history_query = "SELECT DATE(updated_at) as date, AVG(rate) as avg_rate 
                  FROM exchange_rates 
                  WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                  GROUP BY DATE(updated_at)
                  ORDER BY date ASC";
$stmt = $db->prepare($history_query);
$stmt->execute();
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_query = "SELECT 
                    MIN(rate) as min_30d,
                    MAX(rate) as max_30d,
                    AVG(rate) as avg_30d
                FROM exchange_rates 
                WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $db->prepare($stats_query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'success' => true,
    'current' => [
        'rate' => $rate['rate'],
        'from_currency' => $rate['from_currency'],
        'to_currency' => $rate['to_currency'],
        'updated_at' => $rate['updated_at']
    ],
    'history' => $history,
    'statistics' => [
        'min' => $stats['min_30d'],
        'max' => $stats['max_30d'],
        'avg' => $stats['avg_30d']
    ]
]);
?>