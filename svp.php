<?php
session_start();

include("database.php");

$message = '';
$message_type = '';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

$logged_in_user_fullname = '';
$logged_in_user_phase = '';

$stmt_user = $conn->prepare("SELECT fullname, phase FROM accounts WHERE uid = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($user_data = $result_user->fetch_assoc()) {
    $logged_in_user_fullname = htmlspecialchars($user_data['fullname']);
    $logged_in_user_phase = htmlspecialchars($user_data['phase']);
}
$stmt_user->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $lotOwner = htmlspecialchars($_POST['lotOwner'] ?? '', ENT_QUOTES, 'UTF-8');
    $full_name = htmlspecialchars($_POST['nameOfRequesting'] ?? '', ENT_QUOTES, 'UTF-8');
    $plateNo = htmlspecialchars($_POST['plateNo'] ?? '', ENT_QUOTES, 'UTF-8');
    $purpose = htmlspecialchars($_POST['purpose'] ?? '', ENT_QUOTES, 'UTF-8');
    $date_requested = htmlspecialchars($_POST['date_requested'] ?? '', ENT_QUOTES, 'UTF-8');
    $gate = htmlspecialchars($_POST['gate'] ?? '', ENT_QUOTES, 'UTF-8');
    $securityPersonnel = htmlspecialchars($_POST['securityPersonnel'] ?? '', ENT_QUOTES, 'UTF-8');
    $dateTime = htmlspecialchars($_POST['dateTime'] ?? '', ENT_QUOTES, 'UTF-8');

    if (empty($message)) {
        $sql = "INSERT INTO logbook (lot_owner, full_name, plate_no, purpose, date_requested, gate, security, date_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param(
                "ssssssss",
                $lotOwner,
                $full_name,
                $plateNo,
                $purpose,
                $date_requested,
                $gate,
                $securityPersonnel,
                $dateTime
            );

            if ($stmt->execute()) {
                header("Location: sd.php?message=Report Submitted&type=success");
                exit();
            } else {
                $message = "Can't submit report, there must be a problem: " . $stmt->error;
                $message_type = 'error';
                error_log("Violation DB Error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $message = "Database query preparation failed: " . $conn->error;
            $message_type = 'error';
            error_log("Database Prepare Error: " . $conn->error);
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Security Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      margin: 0;
      font-family: Arial, sans-serif;
    }
    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 10px 20px;
      background-color: #003366;
      color: white;
    }
    .logo {
      display: flex;
      align-items: center;
    }
    .header img {
      height: 40px;
      margin-right: 10px;
    }
    .logo-text {
      font-size: 24px;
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
  </style>
</head>
<body class="bg-gray-50 min-h-screen">

  <!-- Header -->
  <header class="header">
    <div class="logo">
      <img src="al.png" alt="Logo" />
      <a href="sd.html" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
    </div>

    <nav class="flex space-x-6 text-white text-sm">
      <a href="sle2.php" class="hover:underline">LogBook Entries</a>
    </nav>

    <div class="dropdown relative">
      <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none">
        <span><?php echo $logged_in_user_fullname; ?></span>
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
 
  <!-- Main Content -->
  <main class="flex flex-col items-center justify-center w-full min-h-screen p-6">
    <div class="w-full max-w-4xl bg-white rounded-lg shadow-md p-6">
      <header class="mb-8 text-center">
        <h1 class="text-3xl font-semibold text-gray-800">Vehicle Logbook</h1>
      </header>

      <h1>QR Code Scanner</h1>

      <!-- ✅ Notification Box -->
      <div id="notification" style="
        display:none;
        padding:10px;
        margin:10px 0;
        border-radius:5px;
        font-weight:bold;
      "></div>

      <!-- QR Code Scanner Section -->
      <div class="mb-6 space-y-4 text-center">
        <div id="reader" class="w-full max-w-sm mx-auto"></div>
        <button
          id="scannerButton"
          class="w-full bg-green-600 text-white font-semibold py-2 rounded-md hover:bg-green-700 transition-colors flex items-center justify-center"
        >
          <span id="scannerText">Start QR Scanner</span>
        </button>
      </div>

      <!-- Form -->
      <form id="logbookForm" class="space-y-6" method="POST">
        <div>
          <label for="lotOwner" class="block text-gray-700 font-medium mb-1">Lot owner name</label>
          <input type="text" id="lotOwner" name="lotOwner" required class="w-full border border-gray-300 rounded-md px-3 py-2"/>
        </div>

        <div>
          <label for="nameOfRequesting" class="block text-gray-700 font-medium mb-1">Name of Requesting</label>
          <input type="text" id="nameOfRequesting" name="nameOfRequesting" required class="w-full border border-gray-300 rounded-md px-3 py-2"/>
        </div>

        <div>
          <label for="plateNo" class="block text-gray-700 font-medium mb-1">Plate No.</label>
          <input type="text" id="plateNo" name="plateNo" required class="w-full border border-gray-300 rounded-md px-3 py-2"/>
        </div>

        <div>
          <label for="purpose" class="block text-gray-700 font-medium mb-1">Purpose</label>
          <input type="text" id="purpose" name="purpose" required class="w-full border border-gray-300 rounded-md px-3 py-2"/>
        </div>

        <div>
          <label for="date_requested" class="block text-gray-700 font-medium mb-1">Date Requested</label>
          <input type="text" id="date_requested" name="date_requested" required class="w-full border border-gray-300 rounded-md px-3 py-2"/>
        </div>

        <div>
          <label for="gate" class="block text-gray-700 font-medium mb-1">Gate</label>
          <input type="text" id="gate" name="gate" readonly class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed">
        </div>

        <div>
          <label for="securityPersonnel" class="block text-gray-700 font-medium mb-1">Security Personnel</label>
          <input type="text" id="securityPersonnel" name="securityPersonnel" readonly class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"/>
        </div>

        <div>
          <label for="dateTime" class="block text-gray-700 font-medium mb-1">Date and Time of Entry</label>
          <input type="text" id="dateTime" name="dateTime"  readonly class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed" readonly/>
        </div>

        <button type="submit" class="w-full bg-blue-600 text-white font-semibold py-2 rounded-md hover:bg-blue-700 transition-colors flex items-center justify-center">
          Add Entry
        </button>
      </form>
    </div>
  </main>

  <!-- Script -->
  <script src="https://unpkg.com/html5-qrcode@2.3.4/html5-qrcode.min.js"></script>
  <script>
    const dateTimeInput = document.getElementById('dateTime');
    const securityInput = document.getElementById('securityPersonnel');
    const gateInput = document.getElementById('gate');
    const qrScannerButton = document.getElementById('scannerButton');
    const qrScannerText = document.getElementById('scannerText');
    const lotOwnerInput = document.getElementById('lotOwner');
    const nameOfRequestingInput = document.getElementById('nameOfRequesting');
    const plateNoInput = document.getElementById('plateNo');
    const purposeInput = document.getElementById('purpose');
    const dateRequestedInput = document.getElementById('date_requested');
    const notifBox = document.getElementById("notification");
    let qrCodeScanner = null;

    // === ADDED: form + validity flag ===
    const form = document.getElementById('logbookForm');
    let isDateValid = true; // will be set false when scanned date doesn't match

    const loggedInUserFullname = "<?php echo $logged_in_user_fullname; ?>";
    const loggedInUserPhase = "<?php echo $logged_in_user_phase; ?>";

    function setCurrentDateTime() {
      const now = new Date();
      const year = now.getFullYear();
      const month = String(now.getMonth() + 1).padStart(2, '0');
      const day = String(now.getDate()).padStart(2, '0');
      const hours = String(now.getHours()).padStart(2, '0');
      const minutes = String(now.getMinutes()).padStart(2, '0');
      dateTimeInput.value = `${year}-${month}-${day} ${hours}:${minutes}`;
    }

    function setSecurityPersonnelAndGate() {
      securityInput.value = loggedInUserFullname;
      gateInput.value = loggedInUserPhase || "Unknown Gate";
    }

    function onScanSuccess(decodedText, decodedResult) {
      console.log(`Scan result: ${decodedText}`, decodedResult);
      stopScanner();

      const lines = decodedText.split('\n');
      let lotOwner = '';
      let nameOfRequesting = '';
      let plateNo = '';
      let purpose = '';
      let date_requested = '';

      lines.forEach(line => {
        if (line.includes('Lot Owner:')) lotOwner = line.split(':')[1].trim();
        else if (line.includes('Name of Requesting:')) nameOfRequesting = line.split(':')[1].trim();
        else if (line.includes('Plate No.:')) plateNo = line.split(':')[1].trim();
        else if (line.includes('Purpose:')) purpose = line.split(':')[1].trim();
        else if (line.toLowerCase().includes('date requested')) {
          // ✅ Regex to capture YYYY-MM-DD only
          const match = line.match(/\d{4}-\d{2}-\d{2}/);
          if (match) {
            date_requested = match[0];
          }
        }
      });

      if (lotOwner && nameOfRequesting && plateNo && purpose && date_requested) {
        // ✅ Local date fix (instead of UTC ISO string)
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const todayDate = `${year}-${month}-${day}`;

        console.log("QR date:", date_requested, "Today date:", todayDate);

        if (date_requested === todayDate) {
          // ✅ Only populate if date matches today
          lotOwnerInput.value = lotOwner;
          nameOfRequestingInput.value = nameOfRequesting;
          plateNoInput.value = plateNo;
          purposeInput.value = purpose;
          dateRequestedInput.value = date_requested;

          isDateValid = true;
          showNotification("","success");
        } else {
          isDateValid = false;
          showNotification("Your QR code does not match the requested date. It may be delayed or too early.", "error");
        }

      } else {
        isDateValid = false;
        showNotification("Invalid QR code format. Please scan a QR code with the correct fields.", "error");
      }
    }

    function showNotification(message, type="error") {
      notifBox.innerText = message;
      notifBox.style.display = "block";
      notifBox.style.background = (type === "error") ? "#f8d7da" : "#d4edda";
      notifBox.style.color = (type === "error") ? "#721c24" : "#155724";
      notifBox.style.border = (type === "error") ? "1px solid #f5c6cb" : "1px solid #c3e6cb";
      if (type === "success") {
    notifBox.style.display = "none";
  }
}
    

    function onScanFailure(error) {
      // ignore scan errors
    }

    function startScanner() {
      if (qrCodeScanner) stopScanner();
      qrCodeScanner = new Html5QrcodeScanner("reader", { fps: 10, qrbox: { width: 250, height: 250 } }, false);
      qrCodeScanner.render(onScanSuccess, onScanFailure);
      qrScannerText.textContent = 'Stop QR Scanner';
      qrScannerButton.classList.replace('bg-green-600', 'bg-red-600');
    }

    function stopScanner() {
      if (qrCodeScanner) {
        qrCodeScanner.clear().then(() => {
          qrCodeScanner = null;
          qrScannerText.textContent = 'Start QR Scanner';
          qrScannerButton.classList.replace('bg-red-600', 'bg-green-600');
        }).catch(err => console.error("Failed to clear scanner", err));
      }
    }

    qrScannerButton.addEventListener('click', () => {
      if (qrCodeScanner) stopScanner(); else startScanner();
    });

    // === ADDED: block submission when date invalid ===
    form.addEventListener('submit', function(e) {
      if (!isDateValid) {
        e.preventDefault();
        showNotification("Cannot add entry: QR code date is invalid.", "error");
      }
    });

    window.addEventListener('DOMContentLoaded', () => {
      setCurrentDateTime();
      setInterval(setCurrentDateTime, 60000);
      setSecurityPersonnelAndGate();
    });

    function toggleDropdown() {
      const dropdown = document.getElementById('dropdownMenu');
      dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }
  </script>
</body>
</html>
