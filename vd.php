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

// Handle form actions (add/edit/delete)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $status = $_POST['status'];
        $request_no = "REQ-" . strtoupper(uniqid());
        $owner_name = $_POST['owner_name'];
        $plate_no = $_POST['plate_no'];
        $make = $_POST['make'];
        $color = $_POST['color'];
        $type = $_POST['type'];
        $remarks = $_POST['remarks'];

        $sql = "INSERT INTO vehicle_sticker (status, request_no, applicant_name, vehicle_plate_no, vehicle_make, vehicle_color, vehicle_type, remarks)
                VALUES ('$status', '$request_no', '$owner_name', '$plate_no', '$make', '$color', '$type', '$remarks')";
        $conn->query($sql);
    }

    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id = $_POST['id'];
        $status = $_POST['status'];
        $owner_name = $_POST['owner_name'];
        $plate_no = $_POST['plate_no'];
        $make = $_POST['make'];
        $color = $_POST['color'];
        $type = $_POST['type'];
        $remarks = $_POST['remarks'];

        $sql = "UPDATE vehicle_sticker SET 
                    status='$status',
                    applicant_name='$owner_name',
                    vehicle_plate_no='$plate_no',
                    vehicle_make='$make',
                    vehicle_color='$color',
                    vehicle_type='$type',
                    remarks='$remarks'
                WHERE request_no='$id'";
        $conn->query($sql);
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = $_POST['id'];
        $sql = "DELETE FROM vehicle_sticker WHERE request_no='$id'";
        $conn->query($sql);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Vehicle Data</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">
  <!-- Sidebar -->
  <aside class="w-56 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
      <h2 class="text-2xl font-bold ml-2">AFPOVAI</h2>
    </div>
    <h2><strong>MAIN</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="AD.php" class="hover:text-blue-400">Dashboard</a>
      <a href="vp.php" class="hover:text-blue-400">Vehicle Pass</a>
      <a href="vs.php" class="hover:text-blue-400">Vehicle Sticker</a>
      <a href="vl.php" class="hover:text-blue-400">Vehicle Violation</a>
      <a href="ale.php" class="hover:text-blue-400">Vehicle Logbook</a>
      <a href="a.php" class="hover:text-blue-400">Announcements</a>
    </nav>
    <h2 class="mt-6"><strong>OTHERS</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="accounts.php" class="hover:text-blue-400">Accounts</a>
      <a href="MD.php" class="hover:text-blue-400">Master Data</a> 
      <a href="vd.php" class="hover:text-blue-400">Vehicle Data</a>
      <a href="report.php" class="hover:text-blue-400">Reports</a>
    </nav>
  </aside>

  <!-- Main Content -->
  <main class="flex-1 p-8 space-y-12">
    <div class="flex justify-between items-center mt-4 px-4 relative">
      <!-- Search bar -->
      <div class="flex items-center space-x-2">
        <input type="text" id="searchInput" placeholder="Search..."
          class="border border-gray-300 px-4 py-2 rounded w-96 focus:outline-none focus:ring-2 focus:ring-blue-400"/>
      </div>
      <div class="relative">
        <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-gray-800 font-semibold hover:text-blue-600 focus:outline-none">
          <span>Hi, <?php echo $display_name;?></span>
        </button>
        <div id="dropdownMenu" class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded shadow-md hidden z-50">
          <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Account Settings</a>
          <a href="hp.html" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a>
        </div>
      </div>
    </div>

   

    <!-- Modal -->
    <div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50">
      <div class="bg-white p-6 rounded shadow-md w-full max-w-md">
        <h2 class="text-lg font-bold mb-4" id="modalTitle">Add Vehicle</h2>
        <form id="vehicleForm" method="POST" class="space-y-4">
          <input type="hidden" id="action" name="action" value="add">
          <div><label class="block text-sm">Status</label>
            <select name="status" id="status" class="w-full border px-2 py-1 rounded">
              <option>Approved</option>
              <option>Pending</option>
            </select>
          </div>
          <div><label class="block text-sm">ID No.</label>
            <input type="text" name="id" id="id" class="w-full border px-2 py-1 rounded bg-gray-200" readonly>
          </div>
          <div><label class="block text-sm">Owner Name</label>
            <input type="text" name="owner_name" id="owner_name" class="w-full border px-2 py-1 rounded" required>
          </div>
          <div><label class="block text-sm">Vehicle Plate No.</label>
            <input type="text" name="plate_no" id="plate_no" class="w-full border px-2 py-1 rounded" required>
          </div>
          <div><label class="block text-sm">Vehicle Make</label>
            <input type="text" name="make" id="make" class="w-full border px-2 py-1 rounded" required>
          </div>
          <div><label class="block text-sm">Vehicle Color</label>
            <input type="text" name="color" id="color" class="w-full border px-2 py-1 rounded" required>
          </div>
          <div><label class="block text-sm">Vehicle Type</label>
            <input type="text" name="type" id="type" class="w-full border px-2 py-1 rounded" required>
          </div>
          <div><label class="block text-sm">Remarks</label>
            <input type="text" name="remarks" id="remarks" class="w-full border px-2 py-1 rounded">
          </div>
          <div class="flex justify-end space-x-2">
            <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save</button>
          </div>
        </form>
      </div>
    </div>

    <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">Vehicle Data</h1>
      </div>
    </div>
    <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="vehicletablelist" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
            <th class="px-4 py-2 border-b">Status</th> 
            <th class="px-4 py-2 border-b">ID No.</th>
            <th class="px-4 py-2 border-b">Owner Name</th>
            <th class="px-4 py-2 border-b">Vehicle Plate No.</th>
            <th class="px-4 py-2 border-b">Vehicle Make</th>
            <th class="px-4 py-2 border-b">Vehicle Color</th>
            <th class="px-4 py-2 border-b">Vehicle Type</th>
            <th class="px-4 py-2 border-b">Remarks</th>
            <th class="px-4 py-2 border-b">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $sql = "SELECT status, request_no, applicant_name, vehicle_plate_no, vehicle_make, vehicle_color, vehicle_type, remarks 
                    FROM vehicle_sticker";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
              while($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td class='px-4 py-2 border-b'>".$row['status']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['request_no']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['applicant_name']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['vehicle_plate_no']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['vehicle_make']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['vehicle_color']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['vehicle_type']."</td>";
                echo "<td class='px-4 py-2 border-b'>".$row['remarks']."</td>";
                echo "<td class='px-4 py-2 border-b space-x-2'>
                        <a href='#' onclick='editRow(this)' class='text-blue-500 hover:underline'>Edit</a>
                        <form method='POST' style='display:inline;' onsubmit=\"return confirm('Delete this vehicle?');\">
                          <input type='hidden' name='action' value='delete'>
                          <input type='hidden' name='id' value='".$row['request_no']."'>
                          <button type='submit' class='text-red-500 hover:underline'>Delete</button>
                        </form>
                      </td>";
                echo "</tr>";
              }
            } else {
              echo "<tr><td colspan='9' class='px-4 py-2 text-center'>No data found</td></tr>";
            }
          ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<script>
const modal = document.getElementById('modal');
const form = document.getElementById('vehicleForm');
const actionInput = document.getElementById('action');

function openModal(isEdit = false, row = null) {
  modal.classList.remove('hidden');
  document.getElementById('modalTitle').textContent = isEdit ? "Edit Vehicle" : "Add Vehicle";
  actionInput.value = isEdit ? "edit" : "add";

  if (isEdit && row) {
    const cells = row.children;
    document.getElementById('status').value = cells[0].textContent;
    document.getElementById('id').value = cells[1].textContent.trim();
    document.getElementById('owner_name').value = cells[2].textContent;
    document.getElementById('plate_no').value = cells[3].textContent;
    document.getElementById('make').value = cells[4].textContent;
    document.getElementById('color').value = cells[5].textContent;
    document.getElementById('type').value = cells[6].textContent;
    document.getElementById('remarks').value = cells[7].textContent;
  } else {
    form.reset();
    document.getElementById('id').value =
      "REQ-" + Math.random().toString(36).substring(2, 8).toUpperCase();
  }
}

function closeModal() {
  modal.classList.add('hidden');
  form.reset();
  actionInput.value = "add";
}

function editRow(link) {
  const row = link.closest('tr');
  openModal(true, row);
}

function toggleDropdown() {
  document.getElementById("dropdownMenu").classList.toggle("hidden");
}

document.getElementById("searchInput").addEventListener("keyup", function() {
  let filter = this.value.toLowerCase();
  let rows = document.querySelectorAll("#vehicletablelist tbody tr");

  rows.forEach(row => {
    let text = row.textContent.toLowerCase();
    row.style.display = text.includes(filter) ? "" : "none";
  });
});
</script>

</body>
</html>
