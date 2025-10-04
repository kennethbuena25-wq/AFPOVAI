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

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Logbook Entries</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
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

    <!-- New Navigation Links -->
    <nav class="flex space-x-6 text-white text-sm">
      <a href="svl.php" class="hover:underline">Violation LogBook</a>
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
        <a href="hp.html">Logout</a>
      </div>
    </div>
  </header>

  <!-- Logbook Content -->
  <div class="max-w-4xl mx-auto bg-white p-6 mt-6 rounded shadow">
    <h1 class="text-2xl font-bold mb-4">Logbook Entries</h1>
    <table class="min-w-full border border-gray-300 divide-y divide-gray-200">
      <thead class="bg-blue-50">
        <tr>
          <th class="px-4 py-2 text-left text-gray-700">Plate No.</th>
          <th class="px-4 py-2 text-left text-gray-700">Full Name</th>
          <th class="px-4 py-2 text-left text-gray-700">Violation</th>
          <th class="px-4 py-2 text-left text-gray-700">Gate</th> <!-- Added Gate header -->
          <th class="px-4 py-2 text-left text-gray-700">Date and Time</th>
        </tr>
      </thead>
      <tbody id="entriesBody" class="bg-white divide-y divide-gray-100">
       <?php
       $sql = "SELECT plate_no, name_of_offenders, violation, gate, date
                FROM violation_records";
                $result = $conn->query($sql);
                if ($result-> num_rows > 0) {
                  while($row = $result->fetch_assoc()){
                      echo "<tr class='hover:bg-gray-50'>";
                      echo "<td class='px-4 py-2 border-b'>".$row['plate_no']."</td>";
                      echo "<td class='px-4 py-2 border-b'>".$row['name_of_offenders']."</td>";
                      echo "<td class='px-4 py-2 border-b'>".$row['violation']."</td>";
                      echo "<td class='px-4 py-2 border-b'>".$row['gate']."</td>";
                      echo "<td class='px-4 py-2 border-b'>".$row['date']."</td>";
                  }
                  } else {
              echo "<tr><td colspan='9' class='px-4 py-2 text-center'>No data found</td></tr>";
            }
          
                
       ?>
      </tbody>
    </table>
  </div>

  <script>
    function toggleDropdown() {
      const menu = document.getElementById('dropdownMenu');
      menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    }

    const entriesBody = document.getElementById('entriesBody');
    const entries = JSON.parse(localStorage.getItem('logbookEntries')) || [];

    entries.forEach(entry => {
      const date = new Date(entry.dateTime);
      const formatted = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;

      const row = document.createElement('tr');
      row.innerHTML = `
        <td class="px-4 py-2 text-gray-800">${entry.plateNo}</td>
        <td class="px-4 py-2 text-gray-800">${entry.fullName}</td>
        <td class="px-4 py-2 text-gray-800">${entry.purpose}</td>
        <td class="px-4 py-2 text-gray-800">${entry.gate || ''}</td> <!-- Display gate -->
        <td class="px-4 py-2 text-gray-800">${formatted}</td>
      `;
      entriesBody.appendChild(row);
    });
  </script>
</body>
</html>
