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
$stmt_user = $conn->prepare("SELECT fullname FROM accounts WHERE uid = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows > 0) {
    $user_data = $result_user->fetch_assoc();
    $display_name = htmlspecialchars($user_data['fullname']);
} else {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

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

// === Function to generate claim_no (1–50) ===
function generateClaimNo($conn) {
    $result = $conn->query("SELECT claim_no FROM logbook WHERE id_returned = 0 AND claim_no IS NOT NULL");
    $used = [];
    while ($row = $result->fetch_assoc()) {
        $used[] = (int)$row['claim_no'];
    }
    if (count($used) >= 50) return null;
    for ($i = 1; $i <= 50; $i++) {
        if (!in_array($i, $used)) return $i;
    }
    return null;
}

// This block now only runs when a POST request is made
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === "entry") {
        // ==== ENTRY ====
        $plateNo = htmlspecialchars($_POST['plateNo'] ?? '', ENT_QUOTES, 'UTF-8');
        $full_name = htmlspecialchars($_POST['fullName'] ?? '', ENT_QUOTES, 'UTF-8');
        $purpose = htmlspecialchars($_POST['purpose'] ?? '', ENT_QUOTES, 'UTF-8');
        $gate = htmlspecialchars($_POST['gate'] ?? '', ENT_QUOTES, 'UTF-8');
        $security = htmlspecialchars($_POST['security'] ?? '', ENT_QUOTES, 'UTF-8');
        $dateTime = htmlspecialchars($_POST['dateTime'] ?? '', ENT_QUOTES, 'UTF-8');

        $claim_no = generateClaimNo($conn);

        if ($claim_no === null) {
            $message = "❌ All 50 claim numbers are in use. Cannot accept new entry.";
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO logbook (plate_no, full_name, purpose, gate, security, date_time, claim_no) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            if ($stmt = $conn->prepare($sql)) {
                $stmt->bind_param("ssssssi",
                    $plateNo,
                    $full_name,
                    $purpose,
                    $gate,
                    $security,
                    $dateTime,
                    $claim_no
                );

                if ($stmt->execute()) {
                    header("Location: " . $_SERVER['PHP_SELF'] . "?message=Entry Added&type=success&claim_no=$claim_no");

                    exit();
                } else {
                    $message = "Can't submit entry: " . $stmt->error;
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
    
    elseif ($action === "exit") {
    // ==== EXIT ====
    $claim_no = intval($_POST['claimNo'] ?? 0);
    $exit_time = $_POST['dateTime'] ?? null; // kunin mula sa field
    
    if ($exit_time) {
        $sql = "UPDATE logbook 
                SET id_returned = 1, exit_time = ? 
                WHERE claim_no = ? AND id_returned = 0";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("si", $exit_time, $claim_no);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                header("Location: sd.php?message=Exit Recorded&type=success&claim_no=$claim_no");
                exit();
            } else {
                $message = "❌ Claim number not found or already returned.";
                $message_type = 'error';
            }
            $stmt->close();
        }
    } else {
        $message = "❌ No exit time provided.";
        $message_type = 'error';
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
      <a href="sd.php" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
    </div>

    <!-- New Navigation Links -->
    <nav class="flex space-x-6 text-white text-sm">
      <a href="sle2.php" class="hover:underline">LogBook Entries</a>
    </nav>

    <div class="dropdown relative">
      <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none">
        <span><?php echo $display_name;?></span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </button>
      <div id="dropdownMenu" class="dropdown-menu">
        <a href="#">Account Settings</a>
        <a href="hp.php">Logout</a>
      </div>
    </div>
  </header>
  
  <!-- Main Content -->
  <main class="flex flex-col items-center justify-center w-full min-h-screen p-6">
    <div class="w-full max-w-4xl bg-white rounded-lg shadow-md p-6">
      <header class="mb-8 text-center">
        <h1 class="text-3xl font-semibold text-gray-800">Vehicle Logbook</h1>
      </header>

      <!-- ✅ Notification Box for Claim Number -->
      <?php if (isset($_GET['claim_no'])): ?>
        <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-800 rounded-lg shadow-md">
          <strong>✅ Vehicle Entry Recorded!</strong><br>
          Assigned Claim Number: 
          <span class="font-bold text-xl"><?php echo htmlspecialchars($_GET['claim_no']); ?></span>
        </div>
      <?php endif; ?>

      <!-- Form -->
      <form id="logbookForm" class="space-y-6" method="POST">
        <div>
          <label for="plateNo" class="block text-gray-700 font-medium mb-1">Plate No.</label>
          <input
            type="text"
            id="plateNo"
            name="plateNo"
            required
            placeholder="Enter vehicle plate number"
            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label for="fullName" class="block text-gray-700 font-medium mb-1">Full Name</label>
          <input
            type="text"
            id="fullName"
            name="fullName"
            required
            placeholder="Enter full name"
            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div>
          <label for="purpose" class="block text-gray-700 font-medium mb-1">Purpose</label>
          <input
            type="text"
            id="purpose"
            name="purpose"
            required
            placeholder="Enter purpose of visit"
            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <!-- Gate input, read-only -->
        <div>
          <label for="gate" class="block text-gray-700 font-medium mb-1">Gate</label>
          <input
            type="text"
            id="gate"
            name="gate"
            readonly
            class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"
          />
        </div>

        <!-- Security Personnel input, read-only -->
        <div>
          <label for="security" class="block text-gray-700 font-medium mb-1">Security Personnel</label>
          <input
            type="text"
            id="security"
            name="security"
            readonly
            class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"
          />
        </div>

        <div>
          <label for="dateTime" class="block text-gray-700 font-medium mb-1">Date and Time</label>
          <input
            type="datetime-local"
            id="dateTime"
            name="dateTime"
            readonly
            class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"
          />
        </div>

        <!-- Exit field (Claim No only) -->
        <div>
          <label for="claimNo" class="block text-gray-700 font-medium mb-1">Claim Number (For Exit)</label>
          <input
            type="number"
            id="claimNo"
            name="claimNo"
            placeholder="Enter claim number when exiting"
            class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-red-500"
          />
        </div>

        <!-- Container to show info -->
        <div id="claimInfo" class="mt-4 p-3 border border-gray-300 rounded-md bg-gray-50 text-sm hidden">
          <p><strong>Plate No:</strong> <span id="infoPlate"></span></p>
          <p><strong>Full Name:</strong> <span id="infoName"></span></p>
          <p><strong>Purpose:</strong> <span id="infoPurpose"></span></p>
          <p><strong>Gate:</strong> <span id="infoGate"></span></p>
          <p><strong>Security:</strong> <span id="infoSecurity"></span></p>
         
        </div>

        <!-- Buttons -->
        <div class="flex space-x-4">
          <button
            type="submit"
            name="action"
            value="entry"
            class="w-1/2 bg-green-600 text-white font-semibold py-2 rounded-md hover:bg-green-700 transition-colors"
          >
            Vehicle Entry
          </button>
          <button
            type="submit"
            name="action"
            value="exit"
            class="w-1/2 bg-red-600 text-white font-semibold py-2 rounded-md hover:bg-red-700 transition-colors"
          >
            Vehicle Exit
          </button>
        </div>
      </form>
    </div>
  </main>

  <!-- Script -->
  <script>
    const dateTimeInput = document.getElementById('dateTime');
    const securityInput = document.getElementById('security');
    const gateInput = document.getElementById('gate');
    
    // PHP variables from the server-side to use in JavaScript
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

    window.addEventListener('DOMContentLoaded', () => {
      setCurrentDateTime();
      setInterval(setCurrentDateTime, 60000);
      setSecurityPersonnelAndGate();
    });
    
    // Dropdown Toggle
    function toggleDropdown() {
      const dropdown = document.getElementById('dropdownMenu');
      dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    const claimNoInput = document.getElementById('claimNo');
    const claimInfoDiv = document.getElementById('claimInfo');
    const infoPlate = document.getElementById('infoPlate');
    const infoName = document.getElementById('infoName');
    const infoPurpose = document.getElementById('infoPurpose');
    const infoGate = document.getElementById('infoGate');
    const infoSecurity = document.getElementById('infoSecurity');
    const infoDate = document.getElementById('infoDate');

    claimNoInput.addEventListener('input', () => {
  const claimNo = claimNoInput.value;
  if (claimNo) {
    fetch(`get_claim.php?claim_no=${claimNo}`)
      .then(res => res.json())
      .then(data => {
        if (data && data.plate_no) {
          // Populate form fields automatically
          document.getElementById('plateNo').value = data.plate_no;
          document.getElementById('fullName').value = data.full_name;
          document.getElementById('purpose').value = data.purpose;
          document.getElementById('gate').value = data.gate;
          document.getElementById('security').value = data.security;
         

          // Still show info box (optional)
          infoPlate.textContent = data.plate_no;
          infoName.textContent = data.full_name;
          infoPurpose.textContent = data.purpose;
          infoGate.textContent = data.gate;
          infoSecurity.textContent = data.security;
          infoDate.textContent = data.date_time;
          claimInfoDiv.classList.remove('hidden');
        } else {
          claimInfoDiv.classList.add('hidden');
        }
      })
      .catch(err => {
        console.error("Error fetching claim info:", err);
        claimInfoDiv.classList.add('hidden');
      });
  } else {
    claimInfoDiv.classList.add('hidden');
  }
});


  </script>
</body>
</html>
