<?php
session_start(); // Start a PHP session

include ("database.php"); // Include your database connection file

// Check if a QR code value was sent via POST request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['qr_data'])) {
    $qr_data = trim($_POST['qr_data']); // Get the QR data from the POST request

    $owner_name = 'Not Found'; // Default value if owner is not found

    // Prepare a SQL statement to find the owner based on the QR data
    // Assuming the 'qr' column in your 'qr' table stores the exact QR code content
    $stmt = $conn->prepare("SELECT owner FROM qr WHERE qr = ?");
    $stmt->bind_param("s", $qr_data); // Bind the QR data as a string
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $owner_name = htmlspecialchars($row['owner']); // Sanitize the owner name
    }

    $stmt->close();
    $conn->close();

    // Send the owner name back as a JSON response
    header('Content-Type: application/json');
    echo json_encode(['owner' => $owner_name]);
    exit; // Stop script execution after sending JSON response
}

// If not a POST request for QR data, continue to display the HTML page
$conn->close(); // Close connection if not a POST request for QR data
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Security QR Code Scanner</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      font-family: 'Inter', sans-serif; /* Changed to Inter */
      background-color: #f0f4f8;
    }
    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 20px;
      background-color: #003366;
      color: white;
      border-radius: 0 0 8px 8px; /* Rounded bottom corners */
    }
    .logo {
      display: flex;
      align-items: center;
    }
    .header img {
      height: 55px; /* Increased size for consistency */
      margin-right: 12px; /* Adjusted margin */
      border-radius: 4px; /* Rounded logo */
    }
    .logo-text {
      font-size: 35px; /* Increased size for consistency */
      font-weight: bold;
    }
    .dropdown-menu {
      position: absolute;
      top: 60px;
      right: 0;
      background-color: white;
      color: black;
      border: 1px solid #ccc;
      border-radius: 4px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
      display: none;
      z-index: 1000;
      min-width: 160px;
    }
    .dropdown-menu a {
      display: block;
      padding: 10px 15px;
      color: #333;
      text-decoration: none;
    }
    .dropdown-menu a:hover {
      background-color: #f0f0f0;
    }

    .container {
      max-width: 800px;
      margin: 24px auto 0 auto;
      padding: 20px;
      font-family: 'Inter', sans-serif; /* Changed to Inter */
      background-color: #f9f9f9;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .container p1 {
      text-align: center;
    }

    .container ul {
      list-style-type: disc;
      text-align: left;
      margin: 10px auto;
      display: inline-block;
    }
    .container button {
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }
    .add-btn {
      background-color: #003366;
      color: white;
    }
    .gate-btn {
      background-color: #007BFF;
      color: white;
    }

    .announcement {
      background-color: #ffcc00;
      color: #000;
      padding: 10px 20px;
      font-size: 16px;
      margin-bottom: 30px;
      text-align: center;
      font-weight: bold;
    }

    .clickable-section h3 {
      text-align: center;
    }

    .clickable-section {
      display: block;
      width: 50%;
      padding: 16px;
      margin: 12px auto;
      border: 1px solid #ccc;
      text-decoration: none;
      color: black;
      background-color: white;
    }
    .clickable-section:hover {
      background-color: white;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .header img {
            height: 45px;
        }
        .logo-text {
            font-size: 28px;
        }
        .container {
            margin: 15px auto 0 auto;
            padding: 15px;
        }
        .container h2 {
            font-size: 18px;
        }
    }

    @media (max-width: 480px) {
        .header img {
            height: 40px;
        }
        .logo-text {
            font-size: 20px;
        }
        .container {
            margin: 10px auto 0 auto;
            padding: 10px;
        }
        .container h2 {
            font-size: 16px;
        }
        .dropdown-menu {
            min-width: 120px;
        }
        .dropdown-menu a {
            padding: 8px 10px;
            font-size: 13px;
        }
    }
  </style>
</head>
<body class="bg-gray-100">

  <header class="header">
    <div class="logo">
      <img src="https://placehold.co/55x55/003366/FFFFFF?text=Logo" alt="Logo" onerror="this.onerror=null;this.src='https://placehold.co/55x55/003366/FFFFFF?text=Logo';" />
      <a href="sd.html" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
    </div>

    <div class="dropdown relative">
      <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none">
        <span>Jamie Montenegro</span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </button>
      <div id="dropdownMenu" class="dropdown-menu">
        <a href="#">Account Settings</a>
        <a href="hp.html">Logout</a>
      </div>
    </div>
  </header>

<!-- QR Scanner Section -->
<section class="container mt-6 bg-white p-6 rounded shadow">
  <h2 class="text-xl font-bold text-center mb-4">Scan QR Code</h2>

 
  <div id="qr-reader" class="w-full mb-4"></div>

  
  <div id="scanned-info" class="hidden mt-4 text-sm bg-gray-50 p-4 rounded border border-gray-200">
    <h3 class="text-lg font-semibold mb-2">Scanned Details</h3>
    <ul class="list-disc pl-5">
      <li><strong>Owner Name:</strong> <span id="owner-name">-</span></li>
     
    </ul>
  </div>
</section>


<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
  
  async function fetchOwnerName(qrData) {
    try {
      const response = await fetch('sqr.php', { 
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded', 
        },
        body: `qr_data=${encodeURIComponent(qrData)}` 
      });

      const result = await response.json(); 

      if (result && result.owner) {
        document.getElementById('owner-name').textContent = result.owner;
      } else {
        document.getElementById('owner-name').textContent = 'Owner Not Found';
      }
      document.getElementById('scanned-info').classList.remove('hidden'); 
    } catch (error) {
      console.error('Error fetching owner name:', error);
      document.getElementById('owner-name').textContent = 'Error fetching data';
      document.getElementById('scanned-info').classList.remove('hidden');
    }
  }

  function startScanner() {
    const html5QrCode = new Html5Qrcode("qr-reader");

    const qrCodeSuccessCallback = (decodedText, decodedResult) => {
      
      html5QrCode.stop().then(() => {
        
        fetchOwnerName(decodedText);
      }).catch((err) => {
        console.error("Failed to stop scanning.", err);
      });
    };

    const config = { fps: 10, qrbox: 250 };

    Html5Qrcode.getCameras().then(devices => {
      if (devices && devices.length) {
        html5QrCode.start(
          { facingMode: "environment" }, 
          config,
          qrCodeSuccessCallback,
          (errorMessage) => {
            
          }
        );
      } else {
        alert("No camera found. Please ensure a camera is connected and allowed.");
      }
    }).catch(err => {
      console.error("Camera initialization failed:", err);
      alert("Camera initialization failed. Please check camera permissions.");
    });
  }


  function toggleDropdown() {
    const menu = document.getElementById("dropdownMenu");
    menu.style.display = menu.style.display === "block" ? "none" : "block";
  }


  window.onclick = function (event) {
    if (!event.target.matches('.dropdown button')) {
      const dropdowns = document.getElementsByClassName("dropdown-menu");
      for (let i = 0; i < dropdowns.length; i++) {
        const openDropdown = dropdowns[i];
        if (openDropdown.style.display === 'block') {
          openDropdown.style.display = 'none';
        }
      }
    }
  }


  window.addEventListener('load', startScanner);
</script>

</body>
</html>
