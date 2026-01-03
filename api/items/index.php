<?php
header('Content-Type: application/json');
require_once '../../includes/db_connect.php';
require_once '../../includes/functions.php';

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Get query parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : null;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
    $category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : null;
    $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : null;
    $location = isset($_GET['location']) ? sanitizeInput($_GET['location']) : null;

    // Build query
    $sql = "SELECT * FROM items WHERE 1=1";
    $params = [];
    $types = "";

    if ($category) {
        $sql .= " AND category = ?";
        $params[] = $category;
        $types .= "s";
    }

    if ($status) {
        $sql .= " AND status = ?";
        $params[] = $status;
        $types .= "s";
    }

    if ($location) {
        $sql .= " AND stock_location = ?";
        $params[] = $location;
        $types .= "s";
    }

    $sql .= " ORDER BY created_at DESC";

    if ($limit !== null) {
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        $types .= "ii";
    }

    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $items = [];
    while ($row = $result->fetch_assoc()) {
        // Convert nulls to empty strings
        foreach ($row as $key => $value) {
            if ($value === null) {
                $row[$key] = '';
            }
        }
        $items[] = $row;
    }

    echo json_encode($items);

    $stmt->close();
    $db->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

try {
    $sql = "SELECT e.*, c.name as category_name 
            FROM equipment e 
            LEFT JOIN categories c ON e.category_id = c.id 
            ORDER BY e.created_at DESC 
            LIMIT 10";

    $stmt = $pdo->query($sql);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format the data
    foreach ($items as &$item) {
        $item['category'] = $item['category_name'];
        unset($item['category_name']);
    }

    echo json_encode($items);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch items']);
}
