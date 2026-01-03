<?php

/**
 * Common functions for aBility Manager
 */

// Check if user is logged in
function isLoggedIn()
{
    // Check if session is started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if user_id exists in session
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function sanitizeInput($data)
{
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// **REMOVED: generateQRCode function since vendor library is missing**
// We'll implement a simpler version or skip QR generation for now

/**
 * Get condition badge HTML - UPDATED
 */
function getConditionBadge($condition)
{
    $conditions = [
        'excellent' => ['label' => 'Excellent', 'class' => 'bg-success'],
        'good'      => ['label' => 'Good', 'class' => 'bg-primary'],
        'fair'      => ['label' => 'Fair', 'class' => 'bg-info'],
        'poor'      => ['label' => 'Poor', 'class' => 'bg-warning'],
        'broken'    => ['label' => 'Broken', 'class' => 'bg-danger'],
        'repair'    => ['label' => 'Needs Repair', 'class' => 'bg-dark'],
        'new'       => ['label' => 'New', 'class' => 'bg-success'],
        'damaged'   => ['label' => 'Damaged', 'class' => 'bg-danger']
    ];

    if (isset($conditions[$condition])) {
        $badge = $conditions[$condition];
        return '<span class="badge ' . $badge['class'] . '">' . $badge['label'] . '</span>';
    }

    return '<span class="badge bg-secondary">' . htmlspecialchars(ucfirst($condition)) . '</span>';
}

/**
 * Get status badge HTML - UPDATED
 */
function getStatusBadge($status)
{
    $statuses = [
        'available'     => ['label' => 'Available', 'class' => 'bg-success'],
        'in_use'        => ['label' => 'In Use', 'class' => 'bg-primary'],
        'maintenance'   => ['label' => 'Maintenance', 'class' => 'bg-warning'],
        'reserved'      => ['label' => 'Reserved', 'class' => 'bg-info'],
        'disposed'      => ['label' => 'Disposed', 'class' => 'bg-secondary'],
        'lost'          => ['label' => 'Lost', 'class' => 'bg-danger'],
        'retired'       => ['label' => 'Retired', 'class' => 'bg-dark']
    ];

    if (isset($statuses[$status])) {
        $badge = $statuses[$status];
        return '<span class="badge ' . $badge['class'] . '">' . $badge['label'] . '</span>';
    }

    return '<span class="badge bg-secondary">' . htmlspecialchars(ucfirst($status)) . '</span>';
}

/**
 * Get category badge HTML - UPDATED to match your categories
 */
function getCategoryBadge($category)
{
    $colors = [
        'Audio'         => 'primary',
        'Video'         => 'success',
        'Lighting'      => 'warning',
        'Translation'   => 'info',
        'IT'            => 'danger',
        'Rigging'       => 'secondary',
        'Electrical'    => 'dark',
        'Furniture'     => 'purple',
        'Other'         => 'light'
    ];

    $color = isset($colors[$category]) ? $colors[$category] : 'secondary';
    return '<span class="badge bg-' . $color . '">' . htmlspecialchars($category) . '</span>';
}

function formatDate($date, $format = 'M d, Y H:i')
{
    if (empty($date) || $date == '0000-00-00 00:00:00') {
        return '-';
    }
    return date($format, strtotime($date));
}

function getCategories()
{
    return [
        'Audio'         => 'Audio Equipment',
        'Video'         => 'Video Equipment',
        'Lighting'      => 'Lighting Equipment',
        'Translation'   => 'Translation Equipment',
        'IT'            => 'IT Equipment',
        'Rigging'       => 'Rigging Equipment',
        'Electrical'    => 'Electrical Equipment',
        'Furniture'     => 'Furniture',
        'Other'         => 'Other'
    ];
}

function getDepartments()
{
    return [
        'AUD'         => 'Audio',
        'VID'         => 'Video',
        'LIGT'      => 'Lighting',
        'TRN'   => 'Translation',
        'IT'            => 'IT',
        'RIG'       => 'Rigging',
        'ELECTR'    => 'Electrical',
        'FURNT'     => 'Furniture',
    ];
}

function getLocations()
{
    return [
        'BK Arena'      => 'BK Arena',
        'Ndera'         => 'Ndera',
        'Masoro'        => 'Masoro',
        'KCC'           => 'KCC',
        'Warehouse A'   => 'Warehouse A',
        'Warehouse B'   => 'Warehouse B',
        'On Site'       => 'On Site',
        'In Transit'    => 'In Transit'
    ];
}

function getConditions()
{
    return [
        'new'       => 'New',
        'good'      => 'Good',
        'fair'      => 'Fair',
        'poor'      => 'Poor',
        'damaged'   => 'Damaged',
        'repair'    => 'Needs Repair',
        'excellent' => 'Excellent',
        'broken'    => 'Broken'
    ];
}

function getStatuses()
{
    return [
        'available'     => 'Available',
        'in_use'        => 'In Use',
        'reserved'      => 'Reserved',
        'maintenance'   => 'Maintenance',
        'disposed'      => 'Disposed',
        'lost'          => 'Lost',
        'retired'       => 'Retired'
    ];
}

// Check if user is logged in (for API endpoints)
function requireApiAuthentication()
{
    if (!isLoggedIn()) {
        header('Content-Type: application/json');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Authentication required',
            'redirect' => BASE_URL . 'login.php'
        ]);
        exit();
    }
}

// Add this to your functions.php if not already there
function redirect($url, $statusCode = 303)
{
    header('Location: ' . $url, true, $statusCode);
    exit();
}

// Generate QR code data for equipment (original function - keep for backward compatibility)
function generateQRData($equipmentId, $itemName)
{
    return json_encode([
        'id' => $equipmentId,
        'name' => $itemName,
        'type' => 'equipment',
        'timestamp' => time(),
        'system' => 'aBility Manager v1.0',
        'url' => BASE_URL . '/items/view.php?id=' . $equipmentId
    ]);
}

/**
 * Generate QR code data for an item that displays info when scanned
 */
function generateQRDataForItem($item_id, $item_name, $serial_number, $stock_location)
{
    // Create a URL that will display the item info
    $url = BASE_URL . '/qr/display.php?id=' . $item_id;

    // Also store item data for quick access
    $item_data = [
        'id' => $item_id,
        'name' => $item_name,
        'serial' => $serial_number,
        'location' => $stock_location,
        'url' => $url,
        'type' => 'equipment',
        'timestamp' => time(),
        'system' => 'aBility Manager'
    ];

    return json_encode($item_data);
}

/**
 * SIMPLIFIED: Generate QR code image with item data - returns path for future use
 * Note: This is a placeholder. Install phpQRCode library later for actual QR generation
 */
function generateQRCodeImage($item_data, $item_id = null)
{
    // Check if vendor directory exists
    $vendorPath = dirname(__DIR__) . '/vendor/phpqrcode/qrlib.php';

    if (!file_exists($vendorPath)) {
        // Create a placeholder QR code path (empty for now)
        error_log("QR code library not found at: $vendorPath");

        // Create qrcodes directory if it doesn't exist
        $qrDir = dirname(__DIR__) . '/qrcodes';
        if (!is_dir($qrDir)) {
            mkdir($qrDir, 0755, true);
        }

        // Return a placeholder path - you can generate actual QR codes later
        $filename = 'qrcodes/qr_placeholder_' . ($item_id ?? md5(json_encode($item_data))) . '.txt';
        $placeholderPath = $qrDir . '/qr_placeholder_' . ($item_id ?? md5(json_encode($item_data))) . '.txt';

        // Create a simple text file with QR data for now
        file_put_contents($placeholderPath, "QR Code Data (Install phpQRCode library to generate actual QR):\n" . json_encode($item_data, JSON_PRETTY_PRINT));

        return $filename;
    }

    // If vendor library exists, use it
    require_once $vendorPath;

    if (!is_dir('qrcodes')) {
        mkdir('qrcodes', 0755, true);
    }

    $filename = 'qrcodes/qr_' . ($item_id ?? md5(json_encode($item_data))) . '.png';

    try {
        // Create QR code with item data
        QRcode::png(json_encode($item_data), $filename, QR_ECLEVEL_L, 10, 2);
        return $filename;
    } catch (Exception $e) {
        error_log("QR code generation error: " . $e->getMessage());
        return false;
    }
}

// Get dashboard statistics
function getDashboardStats($db)
{
    $stats = [
        'total_items'   => 0,
        'available'     => 0,
        'in_use'        => 0,
        'maintenance'   => 0,
        'categories'    => 0,
        'reserved'      => 0,
        'disposed'      => 0,
        'lost'          => 0
    ];

    try {
        // Total items
        $result = $db->query("SELECT COUNT(*) as count FROM items");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['total_items'] = $row['count'] ?? 0;
        }

        // Available items
        $result = $db->query("SELECT COUNT(*) as count FROM items WHERE status = 'available'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['available'] = $row['count'] ?? 0;
        }

        // In use items
        $result = $db->query("SELECT COUNT(*) as count FROM items WHERE status = 'in_use'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['in_use'] = $row['count'] ?? 0;
        }

        // Maintenance items
        $result = $db->query("SELECT COUNT(*) as count FROM items WHERE status = 'maintenance'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['maintenance'] = $row['count'] ?? 0;
        }

        // Distinct categories
        $result = $db->query("SELECT COUNT(DISTINCT category) as count FROM items");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['categories'] = $row['count'] ?? 0;
        }

        // Reserved items
        $result = $db->query("SELECT COUNT(*) as count FROM items WHERE status = 'reserved'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['reserved'] = $row['count'] ?? 0;
        }

        // Disposed items
        $result = $db->query("SELECT COUNT(*) as count FROM items WHERE status = 'disposed'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['disposed'] = $row['count'] ?? 0;
        }

        // Lost items
        $result = $db->query("SELECT COUNT(*) as count FROM items WHERE status = 'lost'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['lost'] = $row['count'] ?? 0;
        }

        return $stats;
    } catch (Exception $e) {
        error_log("Dashboard stats error: " . $e->getMessage());
        return $stats;
    }
}

// Get recent items
function getRecentItems($db, $limit = 10)
{
    $items = [];

    try {
        $sql = "SELECT * FROM items ORDER BY created_at DESC LIMIT ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $limit);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }

        $stmt->close();
        return $items;
    } catch (Exception $e) {
        error_log("Recent items error: " . $e->getMessage());
        return [];
    }
}

// Function to get total quantity per item name (aggregating all serial numbers)
function getTotalQuantityPerItem($conn, $item_name = null)
{
    if ($item_name) {
        $stmt = $conn->prepare("
            SELECT 
                item_name,
                COUNT(*) as unique_serial_numbers,
                SUM(quantity) as total_units,
                category,
                brand_model,
                GROUP_CONCAT(serial_number SEPARATOR ', ') as serial_numbers
            FROM items 
            WHERE item_name = ?
            GROUP BY item_name, brand_model, category
        ");
        $stmt->bind_param("s", $item_name);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    } else {
        // Get all items grouped by name
        return $conn->query("
            SELECT 
                item_name,
                category,
                brand_model,
                COUNT(*) as unique_serial_numbers,
                SUM(quantity) as total_units,
                MIN(created_at) as first_added,
                MAX(updated_at) as last_updated
            FROM items 
            GROUP BY item_name, brand_model, category
            ORDER BY total_units DESC, item_name
        ")->fetch_all(MYSQLI_ASSOC);
    }
}

// Export equipment data to CSV
function exportToCSV($data, $filename = 'equipment_export.csv')
{
    if (empty($data)) {
        return false;
    }

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // Add UTF-8 BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");

    // Add header
    fputcsv($output, array_keys($data[0]));

    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit();
}

// Calculate depreciation
function calculateDepreciation($purchasePrice, $purchaseDate, $lifespanYears = 5, $depreciationMethod = 'straight')
{
    if (empty($purchaseDate) || $purchasePrice <= 0) {
        return $purchasePrice;
    }

    $purchaseTimestamp = strtotime($purchaseDate);
    $currentTimestamp = time();

    if ($purchaseTimestamp === false || $purchaseTimestamp > $currentTimestamp) {
        return $purchasePrice;
    }

    $secondsInYear = 365 * 24 * 60 * 60;
    $yearsUsed = ($currentTimestamp - $purchaseTimestamp) / $secondsInYear;

    if ($depreciationMethod === 'straight') {
        $annualDepreciation = $purchasePrice / $lifespanYears;
        $totalDepreciation = $annualDepreciation * min($yearsUsed, $lifespanYears);
        $currentValue = $purchasePrice - $totalDepreciation;
    } else {
        // Double declining balance method
        $rate = 2 / $lifespanYears;
        $currentValue = $purchasePrice;
        for ($i = 0; $i < min($yearsUsed, $lifespanYears); $i++) {
            $currentValue -= $currentValue * $rate;
        }
    }

    return max(0, round($currentValue, 2));
}

// Generate next equipment code
function generateNextEquipmentCode($db)
{
    try {
        $sql = "SELECT MAX(id) as max_id FROM items";
        $result = $db->query($sql);

        if ($result) {
            $row = $result->fetch_assoc();
            $nextId = ($row['max_id'] ?? 0) + 1;
            return 'EQ-' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
        }
    } catch (Exception $e) {
        error_log("Equipment code error: " . $e->getMessage());
        return 'EQ-' . date('Ymd') . rand(100, 999);
    }
}

// Get equipment by ID
function getEquipmentById($db, $id)
{
    try {
        $sql = "SELECT * FROM items WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row;
    } catch (Exception $e) {
        error_log("Get equipment error: " . $e->getMessage());
        return null;
    }
}

// Search equipment
function searchEquipment($db, $searchTerm, $category = '', $status = '', $location = '')
{
    $items = [];

    try {
        $sql = "SELECT * FROM items WHERE 1=1";
        $params = [];
        $types = '';

        if (!empty($searchTerm)) {
            $sql .= " AND (item_name LIKE ? OR serial_number LIKE ? OR description LIKE ? OR brand_model LIKE ?)";
            $searchTerm = "%$searchTerm%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= 'ssss';
        }

        if (!empty($category)) {
            $sql .= " AND category = ?";
            $params[] = $category;
            $types .= 's';
        }

        if (!empty($status)) {
            $sql .= " AND status = ?";
            $params[] = $status;
            $types .= 's';
        }

        if (!empty($location)) {
            $sql .= " AND stock_location = ?";
            $params[] = $location;
            $types .= 's';
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }

        $stmt->close();
        return $items;
    } catch (Exception $e) {
        error_log("Search equipment error: " . $e->getMessage());
        return [];
    }
}

// Get equipment count by status
function getEquipmentCountByStatus($db)
{
    $counts = [
        'available'     => 0,
        'in_use'        => 0,
        'maintenance'   => 0,
        'reserved'      => 0,
        'disposed'      => 0,
        'lost'          => 0,
        'retired'       => 0
    ];

    try {
        $sql = "SELECT status, COUNT(*) as count FROM items GROUP BY status";
        $result = $db->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $status = $row['status'];
                if (isset($counts[$status])) {
                    $counts[$status] = $row['count'];
                }
            }
        }

        return $counts;
    } catch (Exception $e) {
        error_log("Count by status error: " . $e->getMessage());
        return $counts;
    }
}

// Get equipment count by category
function getEquipmentCountByCategory($db)
{
    $counts = [];

    try {
        $sql = "SELECT category, COUNT(*) as count FROM items GROUP BY category ORDER BY count DESC";
        $result = $db->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $counts[$row['category']] = $row['count'];
            }
        }

        return $counts;
    } catch (Exception $e) {
        error_log("Count by category error: " . $e->getMessage());
        return $counts;
    }
}

// Get equipment count by location
function getEquipmentCountByLocation($db)
{
    $counts = [];

    try {
        $sql = "SELECT stock_location, COUNT(*) as count FROM items GROUP BY stock_location ORDER BY count DESC";
        $result = $db->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $counts[$row['stock_location']] = $row['count'];
            }
        }

        return $counts;
    } catch (Exception $e) {
        error_log("Count by location error: " . $e->getMessage());
        return $counts;
    }
}

// Get all items with all fields
function getAllItems($db, $limit = null, $offset = 0)
{
    $items = [];

    try {
        $sql = "SELECT 
                    id, item_name, serial_number, category, department, 
                    description, brand_model, `condition`, stock_location, 
                    notes, quantity, status, image, qr_code,
                    DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as created_at,
                    DATE_FORMAT(updated_at, '%Y-%m-d %H:%i:%s') as updated_at
                FROM items 
                ORDER BY created_at DESC";

        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param('ii', $limit, $offset);
        } else {
            $stmt = $db->prepare($sql);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }

        $stmt->close();
        return $items;
    } catch (Exception $e) {
        error_log("Get all items error: " . $e->getMessage());
        return [];
    }
}

// Get item details for view page
function getItemDetails($db, $id)
{
    try {
        $sql = "SELECT 
                    id, item_name, serial_number, category, department, 
                    description, brand_model, `condition`, stock_location, 
                    notes, quantity, status, image, qr_code,
                    DATE_FORMAT(created_at, '%Y-%m-d %H:%i:%s') as created_at,
                    DATE_FORMAT(updated_at, '%Y-%m-d %H:%i:%s') as updated_at
                FROM items 
                WHERE id = ?";

        $stmt = $db->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $item = $result->fetch_assoc();
        $stmt->close();

        return $item;
    } catch (Exception $e) {
        error_log("Get item details error: " . $e->getMessage());
        return null;
    }
}

// Generate unique serial number
function generateUniqueSerial($db, $prefix = 'EQ')
{
    try {
        // Try to get the next ID
        $sql = "SELECT MAX(id) as max_id FROM items";
        $result = $db->query($sql);

        if ($result) {
            $row = $result->fetch_assoc();
            $nextId = ($row['max_id'] ?? 0) + 1;

            // Generate serial with prefix and timestamp
            $timestamp = time();
            $serial = $prefix . '-' . date('Ymd') . '-' . str_pad($nextId, 4, '0', STR_PAD_LEFT);

            // Check if serial exists
            $checkStmt = $db->prepare("SELECT id FROM items WHERE serial_number = ?");
            $checkStmt->bind_param('s', $serial);
            $checkStmt->execute();
            $checkStmt->store_result();

            if ($checkStmt->num_rows > 0) {
                // If exists, add random number
                $serial = $serial . '-' . rand(100, 999);
            }

            $checkStmt->close();
            return $serial;
        }
    } catch (Exception $e) {
        error_log("Generate serial error: " . $e->getMessage());
    }

    // Fallback
    return $prefix . '-' . date('YmdHis') . '-' . rand(1000, 9999);
}
