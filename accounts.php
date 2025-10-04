<?php

include("database.php");
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch logged-in user's info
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


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (isset($_POST['uid']) && isset($_POST['status'])) {
        $uid = $_POST['uid'];
        $status = $_POST['status'];

        
        $allowed_statuses = ['ADMIN', 'USER', 'SECURITY'];
        if (in_array($status, $allowed_statuses)) {
            
            $sql_update = "UPDATE accounts SET status = ? WHERE uid = ?";
            $stmt = $conn->prepare($sql_update);
            
            if ($stmt) {
                
                $stmt->bind_param("ss", $status, $uid);
                
                
                $stmt->execute();
                $stmt->close();
            }
        }
    }
    
    header("Location: accounts.php");
    exit();
}


$filter_status = isset($_GET['filter']) ? $_GET['filter'] : 'all';
// Sanitize filter value by trimming whitespace from 'pending for verification '
$filter_status = trim($filter_status); 

$sql = "SELECT uid, type, fullname, picture, regdate, classification, address, phase, email, phonenumber, status FROM accounts";

// Trim the allowed filters for clean comparison
$allowed_filters = ['pending for verification', 'USER', 'SECURITY'];
$clean_filter_status = $filter_status;

if ($filter_status !== 'all' && in_array($clean_filter_status, $allowed_filters)) {
    // Note: The 'pending for verification' string in the database query
    // must match the string used in the database. I'm using the cleaned
    // version here based on the original code's intention.
    $sql .= " WHERE status = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $clean_filter_status);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
} else {
    $result = $conn->query($sql);
    $clean_filter_status = 'all'; // Ensure the 'all' option is selected in the dropdown
}

if (!$result) {
    die("Query failed: " . $conn->error);
}

$total_accounts = $result->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ACCOUNTS</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800 font-sans">

<div class="flex min-h-screen">
  <aside class="w-55 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2 rounded-full">
      <h2 class="text-2xl font-bold">AFPOVAI</h2>
    </div>
    <br>
    <h2><strong>MAIN</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="AD.php" class="hover:text-blue-400">Dashboard</a>
      <a href="vp.php" class="hover:text-blue-400">Vehicle Pass</a>
      <a href="vs.php" class="hover:text-blue-400">Vehicle Sticker</a>
      <a href="vl.php" class="hover:text-blue-400">Vehicle Violation</a>
      <a href="ale.php" class="hover:text-blue-400">Vehicle Logbook</a>
      <a href="a.php" class="hover:text-blue-400">Announcements</a>
    </nav>
    <br><br><br>
    <h2><strong>OTHERS</strong></h2> <br>
    <nav class="flex flex-col gap-4">
      <a href="accounts.php" class="hover:text-blue-400">Accounts</a>
      <a href="MD.php" class="hover:text-blue-400">Master Data</a> 
      <a href="vd.php" class="hover:text-blue-400">Vehicle Data </a>
      <a href="report.php" class="hover:text-blue-400">Reports</a>
    </nav>
  </aside>

  <main class="flex-1 p-8 space-y-12">
    <div class="flex justify-between items-center mt-4 px-4 relative">
      <div class="flex items-center space-x-2">
        <input type="text" id="searchInput" placeholder="Search..." class="border border-gray-300 px-4 py-2 rounded w-96 focus:outline-none focus:ring-2 focus:ring-blue-400"/>
        <button class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800 flex items-center space-x-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.75 3.75a7.5 7.5 0 0012.9 12.9z"/>
          </svg>
        </button>
      </div>
      <div class="relative">
        <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-gray-800 font-semibold hover:text-blue-600 focus:outline-none">
          <span>Hi, <?php echo $display_name?> </span>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
          </svg>
        </button>
        <div id="dropdownMenu" class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded shadow-md hidden z-50">
          <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Account Settings</a>
          <a href="hp.html" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a>
        </div>
      </div>
    </div>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
  
  <div>
    <h1 class="text-2xl font-bold text-gray-800">ACCOUNTS</h1>
    <div class="text-gray-600 text-sm">Total: <span id="totalItems"><?php echo $total_accounts; ?></span> accounts</div>
  </div>
  
  <div class="flex items-center gap-2">
    <label for="statusFilter" class="font-medium text-gray-700 whitespace-nowrap">Filter by Status:</label>
    <select id="statusFilter" class="px-4 py-2 border border-gray-300 rounded-md font-medium transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-blue-400">
        <option value="all" <?php echo ($clean_filter_status === 'all') ? 'selected' : ''; ?>>Show All</option>
        <option value="pending for verification" <?php echo ($clean_filter_status === 'pending for verification') ? 'selected' : ''; ?>>pending for verification</option>
        <option value="USER" <?php echo ($clean_filter_status === 'USER') ? 'selected' : ''; ?>>USER</option>
        <option value="SECURITY" <?php echo ($clean_filter_status === 'SECURITY') ? 'selected' : ''; ?>>SECURITY</option>
    </select>
  </div>
  
</div>

    <div id="statusModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50">
      <div class="bg-white p-6 rounded shadow-lg w-full max-w-sm">
        <h2 class="text-lg font-bold mb-4">Update Account Status</h2>
        <form id="statusForm" method="POST" action="accounts.php" class="space-y-4">
          <input type="hidden" name="action" value="update_status">
          <input type="hidden" id="modalUid" name="uid">
          <div>
            <label for="statusSelect" class="block text-sm">New Status</label>
            <select id="statusSelect" name="status" class="w-full border px-2 py-1 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400">
              <option value="pending for verification">pending for verification</option>
              <option value="USER">USER</option>
              <option value="SECURITY">SECURITY</option>
            </select>
          </div>
          <div class="flex justify-end space-x-2">
            <button type="button" onclick="closeStatusModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save</button>
          </div>
        </form>
      </div>
    </div>

    <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="accountstable" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
            <th class="px-4 py-2 border-b">ID</th>
            <th class="px-4 py-2 border-b">Type</th>
            <th class="px-4 py-2 border-b">Fullname</th>
            <th class="px-4 py-2 border-b">Picture</th>
            <th class="px-4 py-2 border-b">Reg Date</th>
            <th class="px-4 py-2 border-b">Classification</th>
            <th class="px-4 py-2 border-b">Address</th>
            <th class="px-4 py-2 border-b">Phase</th>
            <th class="px-4 py-2 border-b">Email</th>
            <th class="px-4 py-2 border-b">Phone Number</th>
            <th class="px-4 py-2 border-b">Status</th>
            <th class="px-4 py-2 border-b">Actions</th>
          </tr>
        </thead>
        <tbody id="accountsTableBody">
          <?php
            if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
    // get classification from row and sanitize it
    $classification = htmlspecialchars($row['classification']);

    // prefix depending on classification
    $prefix = (strtolower($classification) === 'resident') ? 'AFPOVAI-R-' : 'AFPOVAI-NR-';

    // format UID with leading zeros (6 digits)
    $formatted_id = $prefix . str_pad($row['uid'], 6, '0', STR_PAD_LEFT);

    echo "<tr class='hover:bg-gray-100'>";
    echo "<td class='px-4 py-2 border-b'>" . $formatted_id . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['type']) . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['fullname']) . "</td>";
    echo "<td class='px-4 py-2 border-b'><a href='" . htmlspecialchars($row['picture']) . "' target='_blank' class='text-blue-500 hover:underline'>View Picture</a></td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['regdate']) . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . $classification . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['address']) . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['phase']) . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['email']) . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['phonenumber']) . "</td>";
    echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row['status']) . "</td>";
    echo "<td class='px-4 py-2 border-b space-x-2'>";
    echo "<button onclick='openStatusModal(\"" . htmlspecialchars($row['uid']) . "\", \"" . htmlspecialchars($row['status']) . "\")' class='text-blue-500 hover:underline'>Update Status</button>";
    echo "</td>";
    echo "</tr>";
}
} else {
    echo "<tr><td colspan='12' class='px-4 py-2 text-center'>No accounts found.</td></tr>";
}

          ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<script>
  const statusModal = document.getElementById('statusModal');
  const modalUidInput = document.getElementById('modalUid');
  const statusSelect = document.getElementById('statusSelect');

  function openStatusModal(uid, currentStatus) {
    modalUidInput.value = uid;
    // Set the status dropdown in the modal
    // Note: The original 'pending for verification ' had an extra space. 
    // I've removed it here and in the options for consistency with the filter logic.
    const cleanStatus = currentStatus.trim(); 
    const modalOptions = statusSelect.options;
    for (let i = 0; i < modalOptions.length; i++) {
        if (modalOptions[i].value.trim() === cleanStatus) {
            statusSelect.value = modalOptions[i].value;
            break;
        }
    }

    statusModal.classList.remove('hidden');
  }

  function closeStatusModal() {
    statusModal.classList.add('hidden');
  }

  function toggleDropdown() {
    document.getElementById('dropdownMenu').classList.toggle('hidden');
  }

  // Add event listener for the new status filter dropdown
  document.getElementById('statusFilter').addEventListener('change', function() {
      const selectedFilter = this.value;
      let url = 'accounts.php';
      if (selectedFilter !== 'all') {
          // Send the filter value as a query parameter
          url += '?filter=' + encodeURIComponent(selectedFilter);
      }
      // Navigate to the new URL, triggering the PHP filter logic
      window.location.href = url;
  });

  // Existing search functionality
  document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    // Changed ID to match the tbody in the HTML
    let rows = document.querySelectorAll("#accountsTableBody tr"); 

    rows.forEach(row => {
        let text = row.textContent.toLowerCase();
        if (text.includes(filter)) {
            row.style.display = "";
        } else {
            row.style.display = "none";
        }
    });
  });
</script>
</body>
</html>