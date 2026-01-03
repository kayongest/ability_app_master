<?php
// scan.php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR/Barcode Scanner</title>
    <style>
        body {
            margin: 0;
            padding: 20px;
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }

        #reader {
            width: 100%;
            max-width: 500px;
            margin: 20px auto;
            border: 2px solid #333;
            border-radius: 10px;
            overflow: hidden;
        }

        #result {
            margin: 20px;
            padding: 15px;
            background: #fff;
            border-radius: 5px;
            min-height: 50px;
            border: 1px solid #ddd;
        }

        button {
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px;
        }

        button:hover {
            background: #0056b3;
        }

        select {
            padding: 10px;
            margin: 10px;
            border-radius: 5px;
        }

        .hidden {
            display: none;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>QR/Barcode Scanner</h1>

        <div>
            <label for="camera-select">Select Camera: </label>
            <select id="camera-select"></select>
        </div>

        <div id="reader"></div>

        <div>
            <button id="start-btn">Start Scanner</button>
            <button id="stop-btn" class="hidden">Stop Scanner</button>
            <button id="switch-btn" class="hidden">Switch Camera</button>
        </div>

        <div id="result">
            <p>Scan result will appear here...</p>
        </div>

        <div>
            <button onclick="scanFromImage()">Scan from Image File</button>
            <input type="file" id="image-input" accept="image/*" style="display: none;">
        </div>
    </div>

    <!-- Include jsQR library -->
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

    <script>
        let scannerActive = false;
        let currentStream = null;
        let currentCameraId = null;
        const cameras = [];

        // Get available cameras
        async function getCameras() {
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                const videoDevices = devices.filter(device => device.kind === 'videoinput');

                const select = document.getElementById('camera-select');
                select.innerHTML = '';

                videoDevices.forEach((device, index) => {
                    cameras.push({
                        id: device.deviceId,
                        label: device.label || `Camera ${index + 1}`
                    });

                    const option = document.createElement('option');
                    option.value = device.deviceId;
                    option.text = device.label || `Camera ${index + 1}`;
                    select.appendChild(option);
                });

                if (videoDevices.length > 0) {
                    currentCameraId = videoDevices[0].deviceId;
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
                document.getElementById('start-btn').classList.add('hidden');
                document.getElementById('stop-btn').classList.remove('hidden');
                document.getElementById('switch-btn').classList.remove('hidden');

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
                stopScanner();
            }

            // Continue scanning
            requestAnimationFrame(() => scanFrame(video));
        }

        // Handle scan result
        function handleScanResult(data) {
            const resultDiv = document.getElementById('result');
            resultDiv.innerHTML = `
                <h3 style="color: #078e3bff;">Scan Successful!</h3>
                <p><strong>Data:</strong> ${data}</p>
                <p><strong>Time:</strong> ${new Date().toLocaleTimeString()}</p>
                <button onclick="sendToServer('${data.replace(/'/g, "\\'")}')">Process Result</button>
            `;

            // Optional: Play sound
            playBeep();
        }

        // Stop scanner
        function stopScanner() {
            scannerActive = false;

            if (currentStream) {
                currentStream.getTracks().forEach(track => track.stop());
                currentStream = null;
            }

            document.getElementById('reader').innerHTML = '';
            document.getElementById('start-btn').classList.remove('hidden');
            document.getElementById('stop-btn').classList.add('hidden');
        }

        // Switch camera
        function switchCamera() {
            const select = document.getElementById('camera-select');
            currentCameraId = select.value;
            stopScanner();
            setTimeout(startScanner, 100);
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

        // Send result to server
        function sendToServer(data) {
            fetch('process_scan.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        scanned_data: data
                    })
                })
                .then(response => response.json())
                .then(result => {
                    alert('Server response: ' + JSON.stringify(result));
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Play beep sound
        function playBeep() {
            const audioContext = new(window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.frequency.value = 800;
            oscillator.type = 'sine';
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);

            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.5);
        }

        // Event listeners
        document.getElementById('start-btn').addEventListener('click', startScanner);
        document.getElementById('stop-btn').addEventListener('click', stopScanner);
        document.getElementById('switch-btn').addEventListener('click', switchCamera);
        document.getElementById('camera-select').addEventListener('change', switchCamera);

        // Initialize on load
        window.addEventListener('load', getCameras);
    </script>
</body>

</html>