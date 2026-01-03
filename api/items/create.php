<?php
// api/items/create.php
header('Content-Type: application/json');

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Define the root directory
$rootDir = dirname(dirname(__DIR__));

// Try to include files with error handling
try {
    require_once $rootDir . '/bootstrap.php';
    require_once $rootDir . '/includes/db_connect.php';
    require_once $rootDir . '/includes/functions.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server configuration error',
        'error' => $e->getMessage()
    ]);
    exit();
}

// Check if user is logged in
if (!function_exists('isLoggedIn') || !isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$response = [
    'success' => false,
    'message' => '',
    'errors' => [],
    'item_id' => null
];

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Basic validation
    $required = ['item_name', 'serial_number', 'category'];
    $errors = [];

    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $errors[$field] = 'This field is required';
        }
    }

    // Process serial number
    $serial_number = isset($_POST['serial_number']) ? trim($_POST['serial_number']) : '';

    if (!empty($serial_number)) {
        // Check if serial number exists
        $checkStmt = $conn->prepare("SELECT id FROM items WHERE serial_number = ?");
        if ($checkStmt) {
            $checkStmt->bind_param('s', $serial_number);
            $checkStmt->execute();
            $checkStmt->store_result();

            if ($checkStmt->num_rows > 0) {
                // If exists, append timestamp to make it unique
                $serial_number = $serial_number . '-' . time();
            }
            $checkStmt->close();
        }
    }

    // If there are errors, return them
    if (!empty($errors)) {
        $response['errors'] = $errors;
        $response['message'] = 'Please fix the errors below';
        echo json_encode($response);
        exit();
    }

    // Prepare data - use simple sanitization
    $item_name = htmlspecialchars($_POST['item_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $category = htmlspecialchars($_POST['category'] ?? '', ENT_QUOTES, 'UTF-8');
    $department = htmlspecialchars($_POST['department'] ?? '', ENT_QUOTES, 'UTF-8');
    $description = htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8');
    $brand_model = htmlspecialchars($_POST['brand_model'] ?? '', ENT_QUOTES, 'UTF-8');
    $condition = htmlspecialchars($_POST['condition'] ?? 'good', ENT_QUOTES, 'UTF-8');
    $stock_location = htmlspecialchars($_POST['stock_location'] ?? '', ENT_QUOTES, 'UTF-8');
    $notes = htmlspecialchars($_POST['notes'] ?? '', ENT_QUOTES, 'UTF-8');
    $quantity = intval($_POST['quantity'] ?? 1);
    $status = htmlspecialchars($_POST['status'] ?? 'available', ENT_QUOTES, 'UTF-8');

    // Handle image upload
    $image_path = '';
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION));
        $max_size = 5 * 1024 * 1024; // 5MB

        if (in_array($ext, $allowed) && $_FILES['item_image']['size'] <= $max_size) {
            $uploadsDir = $rootDir . '/uploads/items';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            $filename = 'item_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = $uploadsDir . '/' . $filename;

            if (move_uploaded_file($_FILES['item_image']['tmp_name'], $upload_path)) {
                $image_path = 'uploads/items/' . $filename;
            }
        }
    }

    // Insert into database WITHOUT QR CODE for now
    $sql = "INSERT INTO items (
                item_name, serial_number, category, department, description, 
                brand_model, `condition`, stock_location, notes, quantity, 
                status, image
            ) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $conn->error);
    }

    $stmt->bind_param(
        'sssssssssiss',
        $item_name,
        $serial_number,
        $category,
        $department,
        $description,
        $brand_model,
        $condition,
        $stock_location,
        $notes,
        $quantity,
        $status,
        $image_path
    );

    if ($stmt->execute()) {
        $item_id = $conn->insert_id;

        // Create qrcodes directory if it doesn't exist (for future use)
        $qrcodeDir = $rootDir . '/qrcodes';
        if (!is_dir($qrcodeDir)) {
            mkdir($qrcodeDir, 0755, true);
        }

        // Generate QR data (store as text for now - you can generate images later)
        $qr_data = generateQRDataForItem($item_id, $item_name, $serial_number, $stock_location);

        // Save QR data as text file for now
        $qr_text_file = 'qrcodes/qr_data_' . $item_id . '.txt';
        file_put_contents($rootDir . '/' . $qr_text_file, $qr_data);

        // Update item with QR text file path
        $update_sql = "UPDATE items SET qr_code = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        if ($update_stmt) {
            $update_stmt->bind_param('si', $qr_text_file, $item_id);
            $update_stmt->execute();
            $update_stmt->close();
        }

        $response['success'] = true;
        $response['message'] = 'Equipment added successfully!';
        $response['item_id'] = $item_id;
        $response['redirect'] = 'items/view.php?id=' . $item_id;
        $response['note'] = 'QR code stored as text file. Install phpQRCode library to generate images.';

        $stmt->close();
    } else {
        $response['message'] = 'Failed to save equipment: ' . $conn->error;
    }

    $db->close();
} catch (Exception $e) {
    $response['message'] = 'Server error: ' . $e->getMessage();
    error_log('Create item error: ' . $e->getMessage());
    http_response_code(500);
}

// Ensure only JSON is output
echo json_encode($response);
exit();
