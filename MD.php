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

// Fetch Master Data excluding pending
$sql = "SELECT uid, classification, type, fullname, phase, address, phonenumber 
        FROM accounts 
        WHERE status = 'USER' ";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Master Data</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">
  <!-- Sidebar -->
  <aside class="w-55 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
      <br><br><br>
      <h2 class="text-2xl font-bold">AFPOVAI</h2>
    </div>

    <br><h2><strong>MAIN</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="AD.php" class="hover:text-blue-400">Dashboard</a>
      <a href="vp.php" class="hover:text-blue-400">Vehicle Pass</a>
      <a href="vs.php" class="hover:text-blue-400">Vehicle Sticker</a>
      <a href="vl.php" class="hover:text-blue-400">Vehicle Violation</a>
      <a href="ale.php" class="hover:text-blue-400">Vehicle Logbook</a>
      <a href="a.php" class="hover:text-blue-400">Announcements</a>
    </nav>

    <br><br><br>
    <h2><strong>OTHERS</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="accounts.php" class="hover:text-blue-400">Accounts</a>
      <a href="MD.php" class="hover:text-blue-400">Master Data</a>
      <a href="vd.php" class="hover:text-blue-400">Vehicle Data</a>
      <a href="report.php" class="hover:text-blue-400">Reports</a>
    </nav>
  </aside>

  <!-- Main Content -->
  <main class="flex-1 p-8 space-y-12">

    <!-- Search + Profile -->
    <div class="flex justify-between items-center mt-4 px-4 relative">
      <div class="flex items-center space-x-2">
        <input type="text" placeholder="Search..."
          class="border border-gray-300 px-4 py-2 rounded w-96 focus:outline-none focus:ring-2 focus:ring-blue-400"/>
        <button class="bg-black text-white px-4 py-2 rounded hover:bg-gray-800 flex items-center space-x-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.75 3.75a7.5 7.5 0 0012.9 12.9z" />
          </svg>
        </button>
      </div>

      <div class="relative">
        <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-gray-800 font-semibold hover:text-blue-600 focus:outline-none">
          <span>Hi, <?php echo $display_name?> </span>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>

        <div id="dropdownMenu" class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded shadow-md hidden z-50">
          <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Account Settings</a>
          <a href="hp.html" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a>
        </div>
      </div>
    </div>

    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
      <h1 class="text-2xl font-bold text-gray-800">Master Data List</h1>
      <div class="flex items-center space-x-4">
        <select id="classificationFilter" onchange="filterTable()" class="border border-gray-300 px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400">
          <option value="all">All</option>
          <option value="Resident">Resident</option>
          <option value="Non-Resident">Non-Resident</option>
        </select>
        <button onclick="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
          + New Resident/Non-Resident
        </button>
      </div>
    </div>

    <!-- Add Modal -->
    <div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50">
      <div class="bg-white p-6 rounded shadow-md w-full max-w-md">
        <h2 class="text-lg font-bold mb-4">Add Resident/Non-Resident</h2>
        <form id="addForm" class="space-y-4">
          <div>
            <label class="block text-sm">Classification</label>
            <select id="classification" class="w-full border px-2 py-1 rounded">
              <option value="Resident">Resident</option>
              <option value="Non-Resident">Non-Resident</option>
            </select>
          </div>

          <div>
            <label class="block text-sm">Type</label>
            <select id="type" class="w-full border px-2 py-1 rounded">
              <option>---</option>
              <option>Retired</option>
              <option>Active</option>
              <option>Civilian</option>
              <option>Associate</option>
              <option>Affiliate</option>
            </select>
          </div>

          <div>
            <label class="block text-sm">Name</label>
            <input type="text" id="name" class="w-full border px-2 py-1 rounded" required>
          </div>

          <div>
            <label class="block text-sm">Phase</label>
            <input type="text" id="phase" class="w-full border px-2 py-1 rounded" required>
          </div>

          <div>
            <label class="block text-sm">Address</label>
            <input type="text" id="address" class="w-full border px-2 py-1 rounded" required>
          </div>

          <div>
            <label class="block text-sm">Phone No.</label>
            <input type="text" id="phone" class="w-full border px-2 py-1 rounded" required>
          </div>

          <div class="flex justify-end space-x-2">
            <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Add</button>
          </div>
        </form>
      </div>
    </div>

    <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="vehiclestickstable" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Classification</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phase</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Address</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone No.</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
        <?php
        if ($result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {

            $classification = htmlspecialchars($row["classification"]);
            $colorClass = (strtolower($classification) === "resident") ? "text-green-600" : "text-purple-600";

            $prefix = (strtolower($classification) === "resident") ? "AFPOVAI-R-" : "AFPOVAI-NR-";
            $formatted_id = $prefix . str_pad($row["uid"], 6, "0", STR_PAD_LEFT);

            echo "<tr class='hover:bg-gray-100'>";
            echo "<td class='px-6 py-4 font-mono'>" . $formatted_id . "</td>";
            echo "<td class='px-6 py-4 $colorClass font-medium'>" . $classification . "</td>";
            echo "<td class='px-6 py-4'>" . htmlspecialchars($row["type"]) . "</td>";
            echo "<td class='px-6 py-4'>" . htmlspecialchars($row["fullname"]) . "</td>";
            echo "<td class='px-6 py-4'>" . htmlspecialchars($row["phase"]) . "</td>";
            echo "<td class='px-6 py-4'>" . htmlspecialchars($row["address"]) . "</td>";
            echo "<td class='px-6 py-4 font-medium'>" . htmlspecialchars($row["phonenumber"]) . "</td>";
            echo "<td class='px-6 py-4'>
                    <button onclick='editRow(this)' class='text-blue-600 hover:underline'>Edit</button> &nbsp;
                    <button onclick='deleteRow(this)' class='text-red-600 hover:underline'>Delete</button>
                  </td>";
            echo "</tr>";
          }
        } else {
          echo "<tr><td colspan='8' class='px-6 py-4 text-center text-gray-500'>No records found</td></tr>";
        }
        ?>
        </tbody>
      </table>
    </div>

  </main>
</div>

<script>
// Dropdown
function toggleDropdown() {
  document.getElementById('dropdownMenu').classList.toggle('hidden');
}
document.addEventListener('click', function (e) {
  const dropdown = document.getElementById('dropdownMenu');
  if (!e.target.closest('button') && !e.target.closest('#dropdownMenu')) {
    dropdown.classList.add('hidden');
  }
});

// Edit Row
function editRow(button) {
  const row = button.closest('tr');
  const cells = row.querySelectorAll('td');
  const editableIndices = [1,2,3,4,5,6];

  editableIndices.forEach(index => {
    const cell = cells[index];
    const value = cell.innerText.trim();

    if (index === 1) {
      cell.innerHTML = `
        <select class="border px-2 py-1 rounded w-full">
          <option value="Resident" ${value === "Resident" ? "selected" : ""}>Resident</option>
          <option value="Non-Resident" ${value === "Non-Resident" ? "selected" : ""}>Non-Resident</option>
        </select>
      `;
    } else {
      cell.innerHTML = `<input type="text" value="${value}" class="border px-2 py-1 rounded w-full">`;
    }
  });

  button.innerText = 'Save';
  button.onclick = () => saveRow(button);
}

function saveRow(button) {
  const row = button.closest('tr');
  const cells = row.querySelectorAll('td');
  const editableIndices = [1,2,3,4,5,6];

  editableIndices.forEach(index => {
    const cell = cells[index];
    const input = cell.querySelector('input, select');
    const newValue = input.value.trim();

    if (index === 1) {
      const colorClass = newValue === 'Resident' ? 'text-green-600' : 'text-purple-600';
      cell.innerHTML = `<span class="${colorClass} font-medium">${newValue}</span>`;
    } else {
      cell.textContent = newValue;
    }
  });

  button.innerText = 'Edit';
  button.onclick = () => editRow(button);
}

function deleteRow(button) {
  if (confirm("Are you sure you want to delete this?")) {
    button.closest('tr').remove();
  }
}

// Modal
const modal = document.getElementById('modal');
function openModal() { modal.classList.remove('hidden'); }
function closeModal() { modal.classList.add('hidden'); document.getElementById('addForm').reset(); }

document.getElementById('addForm').addEventListener('submit', function(e) {
  e.preventDefault();

  const classification = document.getElementById('classification').value;
  const type = document.getElementById('type').value;
  const name = document.getElementById('name').value;
  const phase = document.getElementById('phase').value;
  const address = document.getElementById('address').value;
  const phone = document.getElementById('phone').value;

  const id = generateID(classification);
  const colorClass = classification === 'Resident' ? 'text-green-600' : 'text-purple-600';

  const row = document.createElement('tr');
  row.innerHTML = `
    <td class="px-6 py-4 font-mono">${id}</td>
    <td class="px-6 py-4 ${colorClass} font-medium">${classification}</td>
    <td class="px-6 py-4">${type}</td>
    <td class="px-6 py-4">${name}</td>
    <td class="px-6 py-4">${phase}</td>
    <td class="px-6 py-4">${address}</td>
    <td class="px-6 py-4 font-medium">${phone}</td>
    <td class="px-6 py-4">
      <button onclick="editRow(this)" class="text-blue-600 hover:underline">Edit</button>
      &nbsp;
      <button onclick="deleteRow(this)" class="text-red-600 hover:underline">Delete</button>
    </td>
  `;
  document.querySelector('tbody').appendChild(row);
  closeModal();
});

// Filter
function filterTable() {
  const filter = document.getElementById('classificationFilter').value;
  const rows = document.querySelectorAll('tbody tr');

  rows.forEach(row => {
    const classification = row.querySelector('td:nth-child(2)')?.innerText.trim();
    row.style.display = (filter === 'all' || classification === filter) ? '' : 'none';
  });
}

// ID Generator
let residentCounter = 3;
let nonResidentCounter = 3;
function generateID(classification) {
  if (classification === 'Resident') {
    residentCounter++;
    return `AFPOVAI-R-${residentCounter.toString().padStart(6, '0')}`;
  } else {
    nonResidentCounter++;
    return `AFPOVAI-NR-${nonResidentCounter.toString().padStart(6, '0')}`;
  }
}
</script>

</body>
</html>
