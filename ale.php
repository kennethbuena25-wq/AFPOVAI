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

// Fetch logbook data
$sql = "SELECT * FROM logbook";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Logbook</title>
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
                <input
                    type="text"
                    id="searchInput"
                    placeholder="Search..."
                    class="border border-gray-300 px-4 py-2 rounded w-96 focus:outline-none focus:ring-2 focus:ring-blue-400"/>
                <button class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800 flex items-center space-x-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.75 3.75a7.5 7.5 0 0012.9 12.9z" />
                    </svg>
                </button>
            </div>
      <div class="relative">
        <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-gray-800 font-semibold hover:text-blue-600 focus:outline-none">
          <span>Hi, <?php echo $display_name;?></span>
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
        <h1 class="text-2xl font-bold text-gray-800">LOGBOOK</h1>
      </div>
    </div>
    
    <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="vehiclestickstable" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
            <th class="px-4 py-2 border-b">ID</th>
            <th class="px-4 py-2 border-b">Plate No</th>
            <th class="px-4 py-2 border-b">Lot Owner</th>
            <th class="px-4 py-2 border-b">Full Name</th>
            <th class="px-4 py-2 border-b">Purpose</th>
            <th class="px-4 py-2 border-b">Date Requested</th>
            <th class="px-4 py-2 border-b">Gate</th>
            <th class="px-4 py-2 border-b">Security</th>
            <th class="px-4 py-2 border-b">Date and Time of Entry</th>
            <th class="px-4 py-2 border-b">Date and Time of Exit</th>
          </tr>
        </thead>
        <tbody>
          <?php
            if ($result->num_rows > 0) {
              while($row = $result->fetch_assoc()) {
                echo "<tr class='hover:bg-gray-100'>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["id"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["plate_no"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["lot_owner"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["full_name"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["purpose"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["date_requested"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["gate"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["security"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["date_time"]) . "</td>";
                echo "<td class='px-4 py-2 border-b'>" . htmlspecialchars($row["exit_time"]) . "</td>";
                echo "</tr>";
              }
            } else {
              echo "<tr><td colspan='9' class='px-4 py-2 text-center'>No logbook entries found.</td></tr>";
            }
          ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<script>
  function toggleDropdown() {
    document.getElementById('dropdownMenu').classList.toggle('hidden');
  }
  document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#logbookTable tbody tr");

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
