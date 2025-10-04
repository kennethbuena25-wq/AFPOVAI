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

// handle insert
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $status         = $_POST['status'];
        // auto-generate unique numbers
        $request_no     = "REQ-" . strtoupper(uniqid());
        $sticker_no = "STK-" . str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);


        $applicant      = $_POST['name'];
        $address        = $_POST['address'];
        $phase          = $_POST['phase'];
        $request_type   = $_POST['request_type'];
        $sticker_color = $_POST['stickercolor'];
        $vehicle_plate = $_POST['vehiclepn'];
        $remarks       = $_POST['remarks'];

        // --- NEW FILE UPLOAD HANDLING FOR ADD (Simplified as original code was missing it) ---
        $orcr_filename = '';
        if (isset($_FILES['orcr_file']) && $_FILES['orcr_file']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "uploads/orcr/";
            $file_extension = pathinfo($_FILES['orcr_file']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('orcr_', true) . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
            if (move_uploaded_file($_FILES['orcr_file']['tmp_name'], $target_file)) {
                $orcr_filename = $new_filename;
            }
        }
        
        $other_filename = '';
        if (isset($_FILES['other_file']) && $_FILES['other_file']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "uploads/other/";
            $file_extension = pathinfo($_FILES['other_file']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('other_', true) . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
            if (move_uploaded_file($_FILES['other_file']['tmp_name'], $target_file)) {
                $other_filename = $new_filename;
            }
        }
        // --- END FILE UPLOAD HANDLING ---
        
        // if approved, set approver + date
        if ($status === "Approved") {
            $date_issued = "CURDATE()";
            $approved_by = "'" . $conn->real_escape_string($display_name) . "'";
        } else {
            $date_issued = "NULL";
            // set as empty string to avoid NOT NULL DB issues
            $approved_by = "''";
        }

        $sql = "INSERT INTO vehicle_sticker 
                (status, request_no, applicant_name, address, phase, request_type, sticker_color, sticker_no, vehicle_plate_no, remarks, date_issued, approved_by, orcr, other_requirements) 
                VALUES 
                ('$status','$request_no','$applicant','$address','$phase','$request_type','$sticker_color','$sticker_no','$vehicle_plate','$remarks',$date_issued,$approved_by, '$orcr_filename', '$other_filename')";
        $conn->query($sql);
    }

    // handle edit
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $id             = $_POST['id'];
        $status         = $_POST['status'];
        $applicant      = $_POST['name'];
        $address        = $_POST['address'];
        $phase          = $_POST['phase'];
        $request_type   = $_POST['request_type'];
        $sticker_color = $_POST['stickercolor'];
        $sticker_no     = $_POST['stickerno'];
        $vehicle_plate = $_POST['vehiclepn'];
        $remarks       = $_POST['remarks'];

        if ($status === "Approved") {
            // Note: We only set date_issued and approved_by if it's newly approved. 
            // If it's already approved, we don't want to reset the date/name on every edit.
            // Since we don't know the current state without another query, 
            // a simpler way is to check if it has a date_issued already or if we set it now.
            // A more robust solution would be to check if date_issued is NULL before setting it.
            // For now, setting it on every 'Approved' edit.
            $date_update = ", date_issued = CURDATE(), approved_by = '" . $conn->real_escape_string($display_name) . "'";
        } else {
            $date_update = ", date_issued = NULL, approved_by = NULL";
        }
        
        // --- NEW FILE UPLOAD HANDLING FOR EDIT ---
        // Preserve existing filename if no new file is uploaded
        $orcr_filename_to_db = $_POST['current_orcr'] ?? '';
        $other_filename_to_db = $_POST['current_other'] ?? '';

        $orcr_update = "";
        if (isset($_FILES['orcr_file']) && $_FILES['orcr_file']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "uploads/orcr/";
            $file_extension = pathinfo($_FILES['orcr_file']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('orcr_', true) . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

            if (move_uploaded_file($_FILES['orcr_file']['tmp_name'], $target_file)) {
                $orcr_update = ", orcr = '" . $conn->real_escape_string($new_filename) . "'";
            }
        }

        $other_update = "";
        if (isset($_FILES['other_file']) && $_FILES['other_file']['error'] == UPLOAD_ERR_OK) {
            $target_dir = "uploads/other/";
            $file_extension = pathinfo($_FILES['other_file']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('other_', true) . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;

            if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }

            if (move_uploaded_file($_FILES['other_file']['tmp_name'], $target_file)) {
                $other_update = ", other_requirements = '" . $conn->real_escape_string($new_filename) . "'";
            }
        }
        
        // --- END FILE UPLOAD HANDLING ---


        $sql = "UPDATE vehicle_sticker 
                SET status='$status',
                    applicant_name='$applicant',
                    address='$address',
                    phase='$phase',
                    request_type='$request_type',
                    sticker_color='$sticker_color',
                    vehicle_plate_no='$vehicle_plate',
                    remarks='$remarks'
                    $date_update
                    $orcr_update
                    $other_update
                WHERE sticker_no='$sticker_no'";
        $conn->query($sql);
    }

    // handle delete
    if (isset($_POST['action']) && $_POST['action'] === 'delete') {
        $id = $_POST['id'];
        $sql = "DELETE FROM vehicle_sticker WHERE request_no='$id'";
        $conn->query($sql);
    }
    
    // Redirect after POST to prevent form resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// fetch records
$result = $conn->query("SELECT * FROM vehicle_sticker ORDER BY date_issued DESC");

/**
 * Helper to build file URL for ORCR / other_requirements.
 */
function file_url_orcr($filename) {
    if (empty($filename)) return '';
    if (strpos($filename, 'http://') === 0 || strpos($filename, 'https://') === 0) {
        return $filename;
    }
    if (strpos($filename, 'uploads/') === 0) {
        return $filename;
    }
    // Assumes DB stores only filename, prepend folder path
    return 'uploads/orcr/' . $filename; 
}
function file_url_other($filename) {
    if (empty($filename)) return '';
    if (strpos($filename, 'http://') === 0 || strpos($filename, 'https://') === 0) {
        return $filename;
    }
    if (strpos($filename, 'uploads/') === 0) {
        return $filename;
    }
    // Assumes DB stores only filename, prepend folder path
    return 'uploads/other/' . $filename;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Vehicle Sticker</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Custom style for responsive table */
    .table-responsive {
      overflow-x: auto;
      width: 100%;
    }
    .data-table th, .data-table td {
      padding: 0.75rem;
      white-space: nowrap; /* Prevents text from wrapping */
    }
  </style>
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">
  <aside class="w-55 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
      <br><br><br>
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
    <h2><strong>OTHERS</strong></h2><br>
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
          <span>Hi, <?php echo $display_name; ?></span>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 24 24" stroke="currentColor">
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
        <h1 class="text-2xl font-bold text-gray-800">Vehicle Stickers</h1>
        <div class="text-gray-600 text-sm">Total: <span id="totalItems"><?php echo $result->num_rows; ?></span> vehicle stickers</div>
      </div>
      <div class="flex items-center space-x-4">
        <select id="stickercolorFilter" onchange="filterTable()" class="border border-gray-300 px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400">
          <option value="all">All</option>
          <option value="Blue">Blue</option>
          <option value="Red">Red</option>
          <option value="Yellow">Yellow</option>
          <option value="Green">Green</option>
          <option value="Orange">Orange</option>
        </select>
        <button onclick="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">+ Add Vehicle</button>
      </div>
    </div>

    <div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50">
      <div class="bg-white p-6 rounded shadow-md w-full max-w-md">
        <h2 class="text-lg font-bold mb-4" id="modalTitle">Add Vehicle Sticker</h2>
        <form id="addForm" method="POST" class="space-y-4" enctype="multipart/form-data">
          <input type="hidden" id="action" name="action" value="add">
          <input type="hidden" id="current_orcr" name="current_orcr">
          <input type="hidden" id="current_other" name="current_other">
          
          <div><label class="block text-sm">Status</label><select name="status" id="status" class="w-full border px-2 py-1 rounded"><option>Approved</option><option>Pending</option></select></div>
          <div><label class="block text-sm">Request No.</label><input type="text" name="request_no_display" id="id" class="w-full border px-2 py-1 rounded bg-gray-200" readonly></div>
          <div><label class="block text-sm">Applicant Name</label><input type="text" name="name" id="name" class="w-full border px-2 py-1 rounded" required></div>
          <div class="flex gap-4">
            <div class="w-2/3"><label class="block text-sm">Address</label><input type="text" name="address" id="address" class="w-full border px-2 py-1 rounded" required></div>
            <div class="w-1/3">
              <label class="block text-sm">Phase</label>
              <select name="phase" id="phase" class="w-full border px-2 py-1 rounded" required>
                <option value="" disabled selected>Select Phase</option>
                <option>I</option><option>II</option><option>III</option><option>IV</option><option>V</option><option>VI</option><option>678</option></select></div>
          </div>

         <div class="flex gap-4">
            <div class="w-1/3">
            <label class="block text-sm">Request Type</label>
            <select name="request_type" id="request_type" class="w-full border px-2 py-1 rounded" required>
              <option value="" disabled selected> Select Request Type --</option>
              <option value="New">New</option>
              <option value="Renewal">Renewal</option>
            </select>
          </div>

          <div class="w-1/3">
            <label class="block text-sm">Sticker Color</label>
            <select name="stickercolor" id="stickercolor" class="w-full border px-2 py-1 rounded" required>
              <option value="" disabled selected>-- Select Sticker Color --</option>
              <option value="Blue">Blue</option>
              <option value="Green">Green</option>
              <option value="Yellow">Yellow</option>
              <option value="Orange">Orange</option>
            </select>
          </div>

          <div class="w-1/3">
            <label class="block text-sm">Sticker No.</label>
            <input type="text" name="stickerno" id="stickerno"
                  class="w-full border px-2 py-1 rounded bg-gray-200" readonly>
          </div>
        </div>
          
          <div>
              <label class="block text-sm">OR/CR (Image/PDF)</label>
              <p id="orcr_display" class="text-xs text-gray-500 mb-1"></p>
              <input type="file" name="orcr_file" id="orcr_file" 
                     class="w-full border px-2 py-1 rounded" 
                     accept="image/*, application/pdf">
          </div>

          <div>
              <label class="block text-sm">Other Requirements (Image/PDF)</label>
              <p id="other_display" class="text-xs text-gray-500 mb-1"></p>
              <input type="file" name="other_file" id="other_file" 
                     class="w-full border px-2 py-1 rounded" 
                     accept="image/*, application/pdf">
          </div>

          <div><label class="block text-sm">Vehicle Plate No.</label><input type="text" name="vehiclepn" id="vehiclepn" class="w-full border px-2 py-1 rounded" required></div>
          <div><label class="block text-sm">Remarks</label><input type="text" name="remarks" id="remarks" class="w-full border px-2 py-1 rounded" required></div>
          <div class="flex justify-end space-x-2">
            <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Cancel</button>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Save</button>
          </div>
        </form>
      </div>
    </div>

    
    <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="vehiclestickstable" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
              <th class="text-left w-20">Status</th>
              <th class="text-left w-20">Request No.</th>
              <th class="text-left w-24">Applicant Name</th>
              <th class="text-left w-20">Address</th>
              <th class="text-left w-20">Phase</th>
              <th class="text-left w-20">Request Type</th>
              <th class="text-left w-20">Sticker Color</th>
              <th class="text-left w-20">Sticker No.</th>
              <th class="text-left w-20">Vehicle Plate No.</th>
              <th class="text-left w-20">ORCR</th>
              <th class="text-left w-20">Other Requirements</th>
              <th class="text-left w-20">Remarks</th>
              <th class="text-left w-20">Date Apply</th>
              <th class="text-left w-20">Date Issued</th>
              <th class="text-left w-20">Actions</th>
              <th class="text-left w-20">Approved By</th>
        </tr>
      </thead>
    <tbody id="vehicleTableBody" class="divide-y divide-gray-200">
      <?php while($row = $result->fetch_assoc()): ?>
        <?php 
          $colorClass = "";
          if (!empty($row['sticker_color'])) {
              switch (strtolower($row['sticker_color'])) {
                  case 'blue':   $colorClass = "bg-blue-100 hover:bg-blue-200"; break;
                  case 'red':    $colorClass = "bg-red-100 hover:bg-red-200"; break;
                  case 'yellow': $colorClass = "bg-yellow-100 hover:bg-yellow-200"; break;
                  case 'green':  $colorClass = "bg-green-100 hover:bg-green-200"; break;
                  case 'orange': $colorClass = "bg-orange-100 hover:bg-orange-200"; break;
              }
          }
        ?>
        <tr class="<?php echo $colorClass; ?>" 
            data-orcr="<?php echo htmlspecialchars($row['orcr']); ?>" 
            data-other="<?php echo htmlspecialchars($row['other_requirements']); ?>">
          <td class='text-sm w-30'><?php echo htmlspecialchars($row['status']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['request_no']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['applicant_name']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['address']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['phase']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['request_type']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['sticker_color']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['sticker_no']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['vehicle_plate_no']); ?></td>

          <td class="text-sm">
  <?php 
    $orcr_file = file_url_orcr($row['orcr']);
    if (!empty($orcr_file)): 
  ?>
    <button type="button" onclick="openFileModal('<?php echo htmlspecialchars($orcr_file); ?>', 'ORCR')" class="text-blue-600 hover:underline">View ORCR</button>
  <?php else: ?>
    N/A
  <?php endif; ?>
</td>

<td class="text-sm">
  <?php 
    $other_file = file_url_other($row['other_requirements']);
    if (!empty($other_file)): 
  ?>
    <button type="button" onclick="openFileModal('<?php echo htmlspecialchars($other_file); ?>', 'Other Requirements')" class="text-blue-600 hover:underline">View File</button>
  <?php else: ?>
    N/A
  <?php endif; ?>
</td>


          <td class="text-sm"><?php echo htmlspecialchars($row['remarks']); ?></td>
          <td class="text-sm"><?php echo htmlspecialchars($row['dateapply']); ?></td>
          <td class="text-sm"><?php echo $row['date_issued'] ? htmlspecialchars($row['date_issued']) : ""; ?></td>
          <td class="text-sm">
            <a href="#" onclick="editRow(this)" class="text-blue-500 hover:underline">Edit</a>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this?');">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?php echo htmlspecialchars($row['request_no']); ?>">
              <button type="submit" class="text-red-500 hover:underline">Delete</button>
            </form>
          </td>
          <td class="text-sm"><?php echo $row['approved_by'] ? htmlspecialchars($row['approved_by']) : ""; ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>


    <div id="fileModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex justify-center items-center z-50" onclick="closeFileModal()">
        <div class="bg-white p-6 rounded shadow-md w-full max-w-xl max-h-[90vh] overflow-y-auto" onclick="event.stopPropagation()">
            <h2 class="text-xl font-bold mb-4" id="fileModalTitle">View Uploaded File</h2>
            <img id="fileModalImage" src="" alt="Uploaded Document" class="max-h-[80vh] w-auto object-contain mx-auto" style="display: none;" /> 
            <p id="fileModalText" class="text-center text-gray-500 mt-4" style="display: none;">This file is not an image and was opened in a new tab/window.</p>
            <div class="flex justify-end mt-4">
              <button type="button" onclick="closeFileModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Close</button>
            </div>
        </div>
    </div>
  </main>
</div>


<script>
  const modal = document.getElementById('modal');
  const form = document.getElementById('addForm');
  const actionInput = document.getElementById('action');
  // Changed this from 'vehicleTable' to 'vehiclestickstable' to match HTML ID
  const tableBody = document.getElementById('vehicleTableBody').closest('table'); 

  function openModal(isEdit = false, row = null) {
    modal.classList.remove('hidden');
    document.getElementById('modalTitle').textContent = isEdit ? "Edit Vehicle Sticker" : "Add Vehicle Sticker";
    actionInput.value = isEdit ? "edit" : "add";

    // Reset file displays and inputs on open
    document.getElementById('orcr_display').textContent = '';
    document.getElementById('other_display').textContent = '';
    document.getElementById('orcr_file').value = ''; // Clear file input
    document.getElementById('other_file').value = ''; // Clear file input
    document.getElementById('current_orcr').value = '';
    document.getElementById('current_other').value = '';
    
    // Clear the request_no for a clean start in ADD mode
    document.getElementById('id').value = ''; 
    document.getElementById('stickerno').value = '';

    if (isEdit && row) {
      const cells = row.children;
      // Get filenames from the data attributes
      const currentOrdr = row.getAttribute('data-orcr');
      const currentOther = row.getAttribute('data-other');

      document.getElementById('status').value = cells[0].textContent.trim();
      document.getElementById('id').value = cells[1].textContent.trim(); // Request No. (used as ID for deletion)
      document.getElementById('name').value = cells[2].textContent.trim();
      document.getElementById('address').value = cells[3].textContent.trim();
      document.getElementById('phase').value = cells[4].textContent.trim();
      document.getElementById('request_type').value = cells[5].textContent.trim();
      document.getElementById('stickercolor').value = cells[6].textContent.trim();
      document.getElementById('stickerno').value = cells[7].textContent.trim();
      document.getElementById('vehiclepn').value = cells[8].textContent.trim();
      // remarks is cell 11
      document.getElementById('remarks').value = cells[11].textContent.trim();

      // Update file displays for EDIT mode
      if (currentOrdr) {
          document.getElementById('orcr_display').textContent = 'Current File: ' + currentOrdr;
          document.getElementById('current_orcr').value = currentOrdr; // Set value for PHP
      } else {
          document.getElementById('orcr_display').textContent = 'Current File: None';
      }
      if (currentOther) {
          document.getElementById('other_display').textContent = 'Current File: ' + currentOther;
          document.getElementById('current_other').value = currentOther; // Set value for PHP
      } else {
          document.getElementById('other_display').textContent = 'Current File: None';
      }

      // In EDIT mode, the Request No. and Sticker No. should be read-only identifiers
      document.getElementById('id').setAttribute('name', 'id'); // Use 'id' for WHERE clause in PHP
      document.getElementById('stickerno').setAttribute('name', 'stickerno'); // Use 'stickerno' for WHERE clause in PHP


    } else {
      // ADD Mode
      form.reset();
      // Auto-generate unique Request No. and Sticker No. when adding new
      // Note: These will be overwritten by PHP's server-side generation for security/uniqueness
      document.getElementById('id').value =
        "REQ-" + Math.random().toString(36).substring(2, 8).toUpperCase();
      document.getElementById('stickerno').value =
        "STK-" + String(Math.floor(100000 + Math.random() * 900000));
        
      // Ensure the 'id' field is not sent in the 'add' action as the request_no is generated in PHP
      document.getElementById('id').removeAttribute('name'); 
      document.getElementById('stickerno').removeAttribute('name');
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
    document.getElementById('dropdownMenu').classList.toggle('hidden');
  }

  function filterTable() {
    const filter = document.getElementById('stickercolorFilter').value.toLowerCase();
    const rows = document.querySelectorAll("#vehicleTableBody tr");
    
    let visibleCount = 0;
    rows.forEach(row => {
      // Cell index 6 is Sticker Color
      const colorCell = row.cells[6];
      if (colorCell) {
        const color = colorCell.textContent.toLowerCase().trim();
        const display = (filter === "all" || color === filter) ? "" : "none";
        row.style.display = display;
        if (display === "") {
            visibleCount++;
        }
      }
    });
    // Update the total items count display
    document.getElementById('totalItems').textContent = visibleCount;
  }
  
  // Note: The original filter logic used `vehicleTable.rows`, which doesn't exist.
  // The corrected logic should use `vehiclestickstable tbody tr`.
  // The initial logic for `filterTable` was kept but corrected to use `vehicleTableBody`'s rows.
  document.getElementById("stickercolorFilter").addEventListener('change', filterTable);

  document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#vehiclestickstable tbody tr");
    let visibleCount = 0;

    rows.forEach(row => {
      let text = row.textContent.toLowerCase();
      const isVisible = text.includes(filter);
      row.style.display = isVisible ? "" : "none";
      if (isVisible) {
          visibleCount++;
      }
    });
    // Update the total items count display
    document.getElementById('totalItems').textContent = visibleCount;
  });
  
  // Initial count update on load
  document.addEventListener('DOMContentLoaded', () => {
    const initialRows = document.querySelectorAll("#vehiclestickstable tbody tr");
    document.getElementById('totalItems').textContent = initialRows.length;
  });


  /**
   * Opens the file in a modal (for images) or directly in a new tab (for non-images like PDF).
   */
  function openFileModal(filePath, title) {
      const modal = document.getElementById('fileModal');
      const modalImage = document.getElementById('fileModalImage');
      const modalTitle = document.getElementById('fileModalTitle');
      const modalText = document.getElementById('fileModalText'); // Added this for clarity

      modalTitle.textContent = 'View ' + title;
      
      // Check for common image extensions
      const isImage = /\.(jpe?g|png|gif|webp|svg|bmp|tiff?|jfif)$/i.test(filePath.toLowerCase());

      modalImage.style.display = 'none'; // Hide by default
      modalText.style.display = 'none'; // Hide by default


      if (isImage) {
          // If it is an image, display it in the modal
          modalImage.src = filePath;
          modalImage.style.display = 'block'; // Show the image element
          
          // Show the modal
          modal.classList.remove('hidden');
      } else {
          // If it is NOT an image (e.g., PDF, DOCX, TXT), open it directly in a new tab
          
          // Create a temporary link element to force a new tab/download
          const tempLink = document.createElement('a');
          tempLink.href = filePath;
          tempLink.target = '_blank';
          
          // Must append to the DOM for .click() to work reliably in all browsers
          document.body.appendChild(tempLink);
          tempLink.click();
          
          document.body.removeChild(tempLink);

          // Give feedback that it opened in a new tab, but close the viewer modal
          // For simplicity, we just rely on the new tab opening and don't show the modal.
          // modal.classList.remove('hidden'); 
          // modalText.style.display = 'block';
          // A better user experience is to just let the file open.
      }
  }

  /**
   * Closes the file modal and resets its content.
   */
  function closeFileModal() {
      document.getElementById('fileModal').classList.add('hidden');
      document.getElementById('fileModalImage').src = '';
      document.getElementById('fileModalImage').style.display = 'none'; // Hide image on close
      document.getElementById('fileModalText').style.display = 'none'; // Hide text on close
  }

</script>
</body>
</html>