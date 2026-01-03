<?php
// scan.php
// You can optionally add PHP to fetch item details from database
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR/Barcode Scanner</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .scanner-container {
            max-width: 800px;
            margin: 0 auto 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 25px;
        }

        #reader {
            width: 100%;
            max-width: 500px;
            margin: 20px auto;
            border: 3px solid #4a6baf;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        #results-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .scan-history {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .scanned-item-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .scanned-item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .item-image {
            height: 200px;
            object-fit: cover;
            border-radius: 8px 0 0 8px;
        }

        .card-title {
            color: #2c3e50;
            font-weight: 600;
        }

        .item-price {
            font-size: 1.4rem;
            font-weight: bold;
            color: #27ae60;
        }

        .item-category {
            display: inline-block;
            padding: 4px 12px;
            background: #e8f4fc;
            color: #3498db;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-available {
            color: #27ae60;
            font-weight: 600;
        }

        .status-unavailable {
            color: #e74c3c;
            font-weight: 600;
        }

        .last-scanned {
            background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 10px 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Scanner Section -->
        <div class="scanner-container">
            <h1 class="text-center mb-4" style="color: #2c3e50;">
                <i class="bi bi-upc-scan"></i> QR/Barcode Scanner
            </h1>

            <div class="text-center mb-4">
                <div class="btn-group" role="group">
                    <button id="start-btn" class="btn btn-primary">
                        <i class="bi bi-camera-video"></i> Start Scanner
                    </button>
                    <button id="stop-btn" class="btn btn-danger" style="display: none;">
                        <i class="bi bi-stop-circle"></i> Stop Scanner
                    </button>
                    <button id="switch-btn" class="btn btn-secondary" style="display: none;">
                        <i class="bi bi-arrow-left-right"></i> Switch Camera
                    </button>
                </div>

                <select id="camera-select" class="form-select mt-3" style="max-width: 300px; margin: 0 auto; display: none;">
                    <option>Select Camera...</option>
                </select>
            </div>

            <div id="reader"></div>

            <div class="text-center mt-4">
                <button onclick="scanFromImage()" class="btn btn-outline-primary">
                    <i class="bi bi-image"></i> Scan from Image
                </button>
                <input type="file" id="image-input" accept="image/*" style="display: none;">
            </div>
        </div>

        <!-- Results Display Section -->
        <div id="results-container">
            <div id="last-scanned" class="last-scanned" style="display: none;">
                <div>
                    <h5 class="mb-0">Last Scanned Item</h5>
                    <small id="scan-time"></small>
                </div>
                <div id="last-scanned-data"></div>
            </div>

            <!-- This will be populated with scanned items -->
            <div id="scanned-items"></div>

            <!-- Scan History Section -->
            <div class="scan-history">
                <h3 class="mb-4">Scan History</h3>
                <div id="scan-history-items"></div>
            </div>
        </div>
    </div>

    <!-- Include Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <!-- Include jsQR library -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

    <script>
        // Sample product database (in real app, this would come from PHP/API)
        const productDatabase = {
            '123456789012': {
                name: 'Wireless Bluetooth Headphones',
                description: 'Premium noise-cancelling headphones with 30hr battery life and crystal clear audio quality.',
                price: '$89.99',
                category: 'Electronics',
                image: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                stock: 15,
                lastUpdated: 'Just now'
            },
            '987654321098': {
                name: 'Organic Green Tea',
                description: 'Premium organic green tea leaves sourced from Japan. Rich in antioxidants.',
                price: '$24.99',
                category: 'Food & Beverage',
                image: 'https://images.unsplash.com/photo-1561047029-3000c68339ca?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                stock: 0,
                lastUpdated: '2 hours ago'
            },
            '456789123456': {
                name: 'Yoga Mat Pro',
                description: 'Eco-friendly yoga mat with non-slip surface. Perfect for all yoga practices.',
                price: '$34.99',
                category: 'Fitness',
                image: 'https://images.unsplash.com/photo-1599901860904-17e6ed7083a0?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                stock: 8,
                lastUpdated: 'Yesterday'
            },
            '789123456789': {
                name: 'Smart Watch Series 5',
                description: 'Advanced smartwatch with health monitoring, GPS, and water resistance up to 50m.',
                price: '$249.99',
                category: 'Wearables',
                image: 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                stock: 25,
                lastUpdated: '3 days ago'
            }
        };

        let scannerActive = false;
        let currentStream = null;
        let currentCameraId = null;
        const scanHistory = [];

        // Get product info from database or API
        function getProductInfo(barcode) {
            if (productDatabase[barcode]) {
                return productDatabase[barcode];
            }

            // Fallback for unknown items
            return {
                name: `Product #${barcode}`,
                description: 'Item details will be loaded from database.',
                price: 'Price not available',
                category: 'Unknown',
                image: 'https://images.unsplash.com/photo-1486312338219-ce68d2c6f44d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80',
                stock: 'N/A',
                lastUpdated: 'Just now'
            };
        }

        // Create card HTML for scanned item
        function createItemCard(itemData, isLastScanned = false) {
            const stockStatus = itemData.stock > 0 ? 'status-available' : 'status-unavailable';
            const stockText = itemData.stock > 0 ? `In Stock (${itemData.stock})` : 'Out of Stock';

            return `
                <div class="card mb-3 scanned-item-card ${isLastScanned ? 'border-primary border-2' : ''}" style="max-width: 540px;">
                    <div class="row g-0">
                        <div class="col-md-4">
                            <img src="${itemData.image}" class="img-fluid rounded-start item-image" alt="${itemData.name}" style="height: 100%; width: 100%; object-fit: cover;">
                        </div>
                        <div class="col-md-8">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start">
                                    <h5 class="card-title">${itemData.name}</h5>
                                    <span class="item-category">${itemData.category}</span>
                                </div>
                                <p class="card-text">${itemData.description}</p>
                                
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <p class="card-text"><strong>Price:</strong> <span class="item-price">${itemData.price}</span></p>
                                    </div>
                                    <div class="col-6">
                                        <p class="card-text"><strong>Status:</strong> <span class="${stockStatus}">${stockText}</span></p>
                                    </div>
                                </div>
                                
                                <div class="mt-3">
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <i class="bi bi-upc"></i> Barcode: ${itemData.barcode || 'Unknown'}
                                        </small>
                                    </p>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <i class="bi bi-clock"></i> Last updated: ${itemData.lastUpdated}
                                        </small>
                                    </p>
                                </div>
                                
                                <div class="mt-3">
                                    <button onclick="viewDetails('${itemData.barcode || ''}')" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-info-circle"></i> View Details
                                    </button>
                                    <button onclick="addToCart('${itemData.barcode || ''}')" class="btn btn-sm btn-success ms-2" ${itemData.stock === 0 ? 'disabled' : ''}>
                                        <i class="bi bi-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // Display scanned item
        function displayScannedItem(barcode) {
            const itemData = getProductInfo(barcode);
            itemData.barcode = barcode;

            // Add to scan history
            scanHistory.unshift({
                ...itemData,
                scanTime: new Date().toLocaleString()
            });

            // Update last scanned section
            document.getElementById('last-scanned').style.display = 'flex';
            document.getElementById('scan-time').textContent = `Scanned at: ${new Date().toLocaleTimeString()}`;
            document.getElementById('last-scanned-data').innerHTML = `
                <span class="badge bg-light text-dark">${barcode}</span>
            `;

            // Add to scanned items (prepend)
            const scannedItemsDiv = document.getElementById('scanned-items');
            const newItemHTML = createItemCard(itemData, true);
            scannedItemsDiv.innerHTML = newItemHTML + scannedItemsDiv.innerHTML;

            // Update scan history
            updateScanHistory();

            // Send to server
            sendToServer(barcode, itemData);
        }

        // Update scan history display
        function updateScanHistory() {
            const historyDiv = document.getElementById('scan-history-items');
            let historyHTML = '';

            scanHistory.slice(0, 5).forEach((item, index) => {
                historyHTML += `
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <strong>${item.name}</strong>
                            <br>
                            <small class="text-muted">${item.barcode} • ${item.scanTime}</small>
                        </div>
                        <div>
                            <span class="badge ${item.stock > 0 ? 'bg-success' : 'bg-danger'}">
                                ${item.stock > 0 ? 'In Stock' : 'Out of Stock'}
                            </span>
                        </div>
                    </div>
                `;
            });

            historyDiv.innerHTML = historyHTML || '<p class="text-muted">No scan history yet.</p>';
        }

        // Handle scan result
        function handleScanResult(data) {
            displayScannedItem(data);
            playSuccessSound();

            // Optional: Stop scanner after successful scan
            // stopScanner();
        }

        // Send result to server
        function sendToServer(barcode, itemData) {
            fetch('process_scan.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        barcode: barcode,
                        item_data: itemData,
                        timestamp: new Date().toISOString()
                    })
                })
                .then(response => response.json())
                .then(result => {
                    console.log('Server response:', result);

                    // Update item from server response if needed
                    if (result.updated_data) {
                        // You could update the displayed card here
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Action buttons functions
        function viewDetails(barcode) {
            alert(`Viewing details for product: ${barcode}\n\nThis would typically open a detailed product page.`);
        }

        function addToCart(barcode) {
            const item = productDatabase[barcode] || {};
            alert(`Added to cart: ${item.name}\nPrice: ${item.price}`);

            // In a real app, you would update cart state here
        }

        // Play success sound
        function playSuccessSound() {
            const audioContext = new(window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.frequency.value = 1000;
            oscillator.type = 'sine';
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        }

        // ==================== Scanner Functions ====================

        // Get available cameras
        async function getCameras() {
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                const videoDevices = devices.filter(device => device.kind === 'videoinput');

                const select = document.getElementById('camera-select');
                select.innerHTML = '<option value="">Select Camera...</option>';

                videoDevices.forEach((device, index) => {
                    const option = document.createElement('option');
                    option.value = device.deviceId;
                    option.text = device.label || `Camera ${index + 1}`;
                    select.appendChild(option);
                });

                if (videoDevices.length > 0) {
                    currentCameraId = videoDevices[0].deviceId;
                    select.style.display = 'block';
                }
            } catch (err) {
                console.error('Error getting cameras:', err);
            }
        }

        // Start camera scanner
        async function startScanner() {
            try {
                const constraints = {
                    video: {
                        deviceId: currentCameraId ? {
                            exact: currentCameraId
                        } : undefined,
                        facingMode: 'environment',
                        width: {
                            ideal: 1280
                        },
                        height: {
                            ideal: 720
                        }
                    }
                };

                const stream = await navigator.mediaDevices.getUserMedia(constraints);
                currentStream = stream;

                const video = document.createElement('video');
                const readerDiv = document.getElementById('reader');
                readerDiv.innerHTML = '';
                readerDiv.appendChild(video);

                video.srcObject = stream;
                video.setAttribute('playsinline', true);
                video.style.width = '100%';
                video.style.height = 'auto';

                await video.play();

                // Start scanning loop
                scannerActive = true;
                scanFrame(video);

                // Update UI
                document.getElementById('start-btn').style.display = 'none';
                document.getElementById('stop-btn').style.display = 'inline-block';
                document.getElementById('switch-btn').style.display = 'inline-block';

            } catch (err) {
                console.error('Error starting scanner:', err);
                alert('Error accessing camera: ' + err.message);
            }
        }

        // Scan frames for QR/barcodes
        function scanFrame(video) {
            if (!scannerActive) return;

            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);

            const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, imageData.width, imageData.height);

            if (code) {
                handleScanResult(code.data);
            }

            // Continue scanning
            requestAnimationFrame(() => scanFrame(video));
        }

        // Stop scanner
        function stopScanner() {
            scannerActive = false;

            if (currentStream) {
                currentStream.getTracks().forEach(track => track.stop());
                currentStream = null;
            }

            document.getElementById('reader').innerHTML = '<p class="text-center text-muted">Scanner stopped</p>';
            document.getElementById('start-btn').style.display = 'inline-block';
            document.getElementById('stop-btn').style.display = 'none';
        }

        // Switch camera
        function switchCamera() {
            const select = document.getElementById('camera-select');
            currentCameraId = select.value;
            if (currentCameraId) {
                stopScanner();
                setTimeout(startScanner, 100);
            }
        }

        // Scan from image file
        function scanFromImage() {
            document.getElementById('image-input').click();
        }

        document.getElementById('image-input').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const img = new Image();
            img.onload = function() {
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');
                canvas.width = img.width;
                canvas.height = img.height;
                context.drawImage(img, 0, 0);

                const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(imageData.data, canvas.width, canvas.height);

                if (code) {
                    handleScanResult(code.data);
                } else {
                    alert('No QR/barcode found in the image.');
                }
            };
            img.src = URL.createObjectURL(file);
        });

        // Event listeners
        document.getElementById('start-btn').addEventListener('click', startScanner);
        document.getElementById('stop-btn').addEventListener('click', stopScanner);
        document.getElementById('switch-btn').addEventListener('click', switchCamera);
        document.getElementById('camera-select').addEventListener('change', switchCamera);

        // Initialize on load
        window.addEventListener('load', getCameras);

        // Demo: Add some initial items
        window.addEventListener('load', function() {
            // You can pre-populate with demo items
            // displayScannedItem('123456789012');
            // displayScannedItem('987654321098');
        });
    </script>
</body>

</html>