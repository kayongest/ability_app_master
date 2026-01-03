<?php
// qr/display.php - FIXED VERSION

// Use absolute path to bootstrap.php
require_once __DIR__ . '/../bootstrap.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid item ID');
}

$id = intval($_GET['id']);

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Fetch item details
    $sql = "SELECT item_name, serial_number, stock_location, category, status, 
                   brand_model, description, quantity, `condition`, image
            FROM items WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $stmt->close();
    $db->close();

    if (!$item) {
        die('Item not found');
    }
} catch (Exception $e) {
    die('Error loading item');
}

// Set minimal styling for QR display
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipment Information</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }

        .header h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 10px;
        }

        .header .badge {
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-block;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }

        .info-card h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .info-item {
            margin-bottom: 10px;
        }

        .info-item strong {
            color: #555;
            min-width: 100px;
            display: inline-block;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }

        .status-available {
            background: #28a745;
            color: white;
        }

        .status-in_use {
            background: #007bff;
            color: white;
        }

        .status-maintenance {
            background: #ffc107;
            color: black;
        }

        .status-reserved {
            background: #17a2b8;
            color: white;
        }

        .qr-section {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #f0f0f0;
        }

        .qr-section p {
            color: #666;
            margin-top: 10px;
            font-size: 14px;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            color: white;
            font-size: 12px;
        }

        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1><?php echo htmlspecialchars($item['item_name']); ?></h1>
            <span class="badge">Equipment Details</span>
        </div>

        <div class="info-grid">
            <div class="info-card">
                <h3>Basic Information</h3>
                <div class="info-item">
                    <strong>Name:</strong> <?php echo htmlspecialchars($item['item_name']); ?>
                </div>
                <div class="info-item">
                    <strong>Serial Number:</strong>
                    <code><?php echo htmlspecialchars($item['serial_number']); ?></code>
                </div>
                <div class="info-item">
                    <strong>Location:</strong> <?php echo htmlspecialchars($item['stock_location'] ?: 'N/A'); ?>
                </div>
                <div class="info-item">
                    <strong>Category:</strong> <?php echo htmlspecialchars($item['category']); ?>
                </div>
            </div>

            <div class="info-card">
                <h3>Status & Details</h3>
                <div class="info-item">
                    <strong>Status:</strong>
                    <span class="status-badge status-<?php echo $item['status']; ?>">
                        <?php echo ucfirst($item['status']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Quantity:</strong> <?php echo $item['quantity']; ?>
                </div>
                <div class="info-item">
                    <strong>Condition:</strong> <?php echo ucfirst($item['condition']); ?>
                </div>
                <div class="info-item">
                    <strong>Brand/Model:</strong> <?php echo htmlspecialchars($item['brand_model'] ?: 'N/A'); ?>
                </div>
            </div>
        </div>

        <?php if (!empty($item['description'])): ?>
            <div class="info-card">
                <h3>Description</h3>
                <p><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
            </div>
        <?php endif; ?>

        <div class="qr-section">
            <?php
            // Check if phpqrcode exists and generate QR code
            $qrlib_path = __DIR__ . '/../vendor/phpqrcode/qrlib.php';
            $qr_data = json_encode([
                'name' => $item['item_name'],
                'serial' => $item['serial_number'],
                'location' => $item['stock_location'],
                'url' => BASE_URL . 'items/view.php?id=' . $id
            ]);

            if (file_exists($qrlib_path)) {
                require_once $qrlib_path;

                // Generate QR code to a temp file
                $tempFile = tempnam(sys_get_temp_dir(), 'qr_') . '.png';
                QRcode::png($qr_data, $tempFile, QR_ECLEVEL_L, 6, 2);

                // Display the QR code
                echo '<img src="data:image/png;base64,' . base64_encode(file_get_contents($tempFile)) . '" 
                     alt="QR Code" style="max-width: 200px;">';

                // Clean up
                unlink($tempFile);
            } else {
                // Fallback to external QR code service
                $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($qr_data);
                echo '<img src="' . $qr_url . '" alt="QR Code" style="max-width: 200px;">';
            }
            ?>
            <p>Scan this QR code to view this equipment information</p>
        </div>
    </div>

    <div class="footer">
        aBility Equipment Manager • <?php echo date('Y'); ?>
    </div>
</body>

</html>