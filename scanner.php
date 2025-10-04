<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Scanner</title>
    <!-- Load Tailwind CSS for modern styling -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            max-width: 500px;
            width: 90%;
            background-color: white;
            padding: 2rem;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
        }
        #reader {
            width: 100%;
            border-radius: 1rem;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-gray-100 p-4">
    <div class="container text-center">
        <h1 class="text-3xl font-bold text-gray-800 mb-4">Scan a QR Code</h1>
        <p class="text-gray-500 mb-6">Point your camera at a QR code to get started.</p>

        <!-- The main container for the scanner -->
        <div id="reader" class="rounded-lg shadow-inner"></div>

        <!-- Result and Message display area -->
        <div class="mt-8">
            <h2 class="text-xl font-semibold text-gray-700 mb-2">Scanned Result:</h2>
            <div id="result" class="p-4 bg-gray-200 rounded-lg text-gray-800 break-all transition-all duration-300 transform scale-95 opacity-0">
                <span id="scanned-data" class="font-mono"></span>
            </div>
            <div id="message" class="mt-4 text-gray-600 font-medium">Initializing camera...</div>
        </div>
    </div>

    <!-- HTML5-QRCode library for scanning -->
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const resultDiv = document.getElementById('result');
            const scannedDataSpan = document.getElementById('scanned-data');
            const messageDiv = document.getElementById('message');

            const html5QrCode = new Html5Qrcode("reader");

            const qrCodeSuccessCallback = (decodedText, decodedResult) => {
                console.log(`Scan successful: ${decodedText}`);
                
                // Stop the scanner and display the result
                html5QrCode.stop().then(() => {
                    scannedDataSpan.textContent = decodedText;
                    resultDiv.classList.add('scale-100', 'opacity-100');
                    resultDiv.classList.remove('scale-95', 'opacity-0');
                    showMessage('Scan complete! Refresh the page to scan again.');
                }).catch(error => {
                    console.error("Failed to stop scanner: ", error);
                });
            };

            const config = { fps: 10, qrbox: { width: 250, height: 250 } };

            // Start scanning from the first camera available
            html5QrCode.start({ facingMode: "environment" }, config, qrCodeSuccessCallback)
            .then(() => {
                showMessage('Scanning...');
            })
            .catch(err => {
                console.error("Unable to start scanning: ", err);
                showMessage('Error: Unable to start the camera. Please check your browser permissions.');
            });

            // Function to show a message to the user
            function showMessage(text) {
                messageDiv.textContent = text;
            }
        });
    </script>
</body>
</html>
