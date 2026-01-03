<?php
// api/items/stats.php
header('Content-Type: application/json');
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

// checkAuthentication();

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_items FROM equipment");
    $total = $stmt->fetch()['total_items'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as available FROM equipment WHERE status = 'available'");
    $available = $stmt->fetch()['available'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as in_use FROM equipment WHERE status = 'in_use'");
    $in_use = $stmt->fetch()['in_use'];
    
    $stmt = $pdo->query("SELECT COUNT(DISTINCT category) as categories FROM equipment");
    $categories = $stmt->fetch()['categories'];
    
    echo json_encode([
        'success' => true,
        'data' => [
            'total_items' => (int)$total,
            'available' => (int)$available,
            'in_use' => (int)$in_use,
            'categories' => (int)$categories
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching stats: ' . $e->getMessage()
    ]);
}
?>