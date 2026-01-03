<?php
// test_api.php - Test the API with POST
echo '<h2>Testing API with POST</h2>';

// Create form data
$postData = [
    'item_name' => 'Test Item ' . date('H:i:s'),
    'serial_number' => 'TEST-' . time(),
    'category' => 'IT',
    'status' => 'available',
    'condition' => 'good',
    'quantity' => '1'
];

// Initialize cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost/ability_app-master/api/items/create.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, false);

// Execute
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo '<p>HTTP Code: ' . $httpCode . '</p>';
echo '<p>Response: <pre>' . htmlspecialchars($response) . '</pre></p>';

curl_close($ch);
?>