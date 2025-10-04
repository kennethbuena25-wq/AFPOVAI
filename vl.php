<?php

include("database.php");

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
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


function get_post_data($key) {
    return isset($_POST[$key]) ? $_POST[$key] : '';
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
  
    if (isset($_POST['delete_id'])) {
        $delete_id = $_POST['delete_id'];
        $sql = "DELETE FROM violation_records WHERE id = ?";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("i", $delete_id);
            if ($stmt->execute()) {
                
                header("Location: vl.php?message=Record deleted successfully.&type=success");
                exit();
            } else {
                header("Location: vl.php?message=Error deleting record: " . urlencode($stmt->error) . "&type=error");
                exit();
            }
            $stmt->close();
        }
    }
    
    // Handle record editing.
    if (isset($_POST['edit_id'])) {
        $edit_id = get_post_data('edit_id');
        $offender_name = get_post_data('editOffenderName');
        $plate_no = get_post_data('editPlateNo');
        $violation = get_post_data('editViolation');
        $proof = get_post_data('editProofDescription');
        $reported_by = get_post_data('editReportedBy');
        $fine = get_post_data('editfine');
        $status = get_post_data('editStatus');
        $date_settled = get_post_data('editDateSettled');
        
        // --- FIX START: Simplified logic for setteled_date ---
        if ($status === 'Settled' && empty($date_settled)) {
            // Updated to use 12-hour format with AM/PM
            $date_settled = date('Y-m-d h:i:s A');
        } else if ($status !== 'Settled') {
            $date_settled = NULL;
        }
        // --- FIX END ---

        // Check if a file was uploaded. If so, handle it.
        $target_file = null;
        if (isset($_FILES["editProofFile"]) && $_FILES["editProofFile"]["error"] == 0) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $target_file = $target_dir . basename($_FILES["editProofFile"]["name"]);
            if (move_uploaded_file($_FILES["editProofFile"]["tmp_name"], $target_file)) {
                $proof = $target_file; // Update proof to file path.
            } else {
                header("Location: vl.php?message=Error uploading file.&type=error");
                exit();
            }
        }
        
        // If no new file was uploaded, use the original proof.
        if (empty($proof)) {
            $proof = get_post_data('originalProof');
        }

        // Corrected SQL query to update the necessary fields, excluding 'date'.
        $sql = "UPDATE violation_records SET name_of_offenders=?, plate_no=?, violation=?, violation_proof=?, reported_by=?,fine=?, status=?, setteled_date=? WHERE id=?";
        
        if ($stmt = $conn->prepare($sql)) {
            // Corrected bind_param to reflect the removed 'date' parameter.
            $stmt->bind_param("ssssssssi", $offender_name, $plate_no, $violation, $proof, $reported_by,$fine, $status, $date_settled, $edit_id);
            if ($stmt->execute()) {
                // Update successful, redirect to avoid form resubmission.
                header("Location: vl.php?message=Record updated successfully.&type=success");
                exit();
            } else {
                header("Location: vl.php?message=Error updating record: " . urlencode($stmt->error) . "&type=error");
                exit();
            }
            $stmt->close();
        }
    }
}

// Fetch violation records from the database.
// The `setteled_date` column is now included in the query.
$sql = "SELECT id, name_of_offenders, plate_no, violation, date, violation_proof, reported_by, status, setteled_date FROM violation_records";
$result = $conn->query($sql);

$records = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Violation Records</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Custom styles for the table and status text */
        .settled {
            color: #16a34a; /* Tailwind green-600 */
        }
        .not-settled {
            color: #dc2626; /* Tailwind red-600 */
        }
        .message-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            min-width: 300px;
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800">

<!-- Global Message Display -->
<div id="messageContainer" class="message-container"></div>

<!-- Sidebar and Main Content Container -->
<div class="flex min-h-screen">
    <aside class="w-64 bg-black text-white shadow-md p-6">
        <div class="flex items-center mb-8">
            <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
            <h2 class="text-2xl font-bold">AFPOVAI</h2>
        </div>
        <br>
        <h2 class="text-lg font-semibold uppercase">Main</h2>
        <br>
        
        <nav class="flex flex-col gap-4">
            <a href="AD.php" class="hover:text-blue-400">Dashboard</a>
            <a href="vp.php" class="hover:text-blue-400">Vehicle Pass</a>
            <a href="vs.php" class="hover:text-blue-400">Vehicle Sticker</a>
            <a href="vl.php" class="hover:text-blue-400">Vehicle Violation</a>
            <a href="ale.php" class="hover:text-blue-400">Vehicle Logbook</a>
            <a href="a.php" class="hover:text-blue-400">Announcements</a>
        </nav>
        <br>
        <br>

        <h2 class="text-lg font-semibold uppercase">Others</h2> <br>
        <nav class="flex flex-col gap-4">
            <a href="accounts.php" class="hover:text-blue-400">Accounts</a>
            <a href="MD.php" class="hover:text-blue-400">Master Data</a> 
            <a href="vd.php" class="hover:text-blue-400">Vehicle Data</a>
            <a href="report.php" class="hover:text-blue-400">Reports</a>
        </nav>
    </aside>

    <main class="flex-1 p-8 space-y-12">
    <!-- Top bar -->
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

            <h2 class="text-2xl font-semibold mb-4">Violation Records Table</h2>
            
            <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="vehiclestickstable" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
          <th class="p-4">Name of Offender</th>
          <th class="p-4">Plate No.</th>
          <th class="p-4">Violation</th>
          <th class="p-4">Date</th>
          <th class="p-4">Date Settled</th>
          <th class="p-4">Proof of Violation</th>
          <th class="p-4">Reported By</th>
          <th class="p-4">Status</th>
          <th class="p-4">Actions</th>
        </tr>
      </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (!empty($records)): ?>
                            <?php foreach ($records as $record): ?>
                                <tr data-record-id="<?= htmlspecialchars($record['id']) ?>"
                                    data-offender-name="<?= htmlspecialchars($record['name_of_offenders']) ?>"
                                    data-plate-no="<?= htmlspecialchars($record['plate_no']) ?>"
                                    data-violation="<?= htmlspecialchars($record['violation']) ?>"
                                    data-date="<?= htmlspecialchars($record['date']) ?>"
                                    data-proof="<?= htmlspecialchars($record['violation_proof']) ?>"
                                    data-reported-by="<?= htmlspecialchars($record['reported_by']) ?>"
                                    data-status="<?= htmlspecialchars($record['status']) ?>"
                                    data-date-settled="<?= htmlspecialchars($record['setteled_date']) ?>">
                                    <td class="p-4 whitespace-nowrap"><?= htmlspecialchars($record['name_of_offenders']) ?></td>
                                    <td class="p-4 whitespace-nowrap"><?= htmlspecialchars($record['plate_no']) ?></td>
                                    <td class="p-4 whitespace-nowrap"><?= htmlspecialchars($record['violation']) ?></td>
                                    <td class="p-4 whitespace-nowrap"><?= htmlspecialchars($record['date']) ?></td>
                                    
                                    <td class="p-4 whitespace-nowrap">
                                        <?php 
                                            // Only display the date if it's not a default empty value
                                            if ($record['setteled_date'] && $record['setteled_date'] !== '0000-00-00 00:00:00'):
                                        ?>
                                            <?= htmlspecialchars($record['setteled_date']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4">
                                        <?php if (strpos($record['violation_proof'], 'uploads/') !== false): ?>
                                            <a href="<?= htmlspecialchars($record['violation_proof']) ?>" target="_blank" class="text-blue-500 hover:underline">View Proof</a>
                                        <?php else: ?>
                                            <?= htmlspecialchars($record['violation_proof']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 whitespace-nowrap"><?= htmlspecialchars($record['reported_by']) ?></td>
                                    <td class="p-4 whitespace-nowrap <?= strtolower(str_replace(' ', '-', htmlspecialchars($record['status']))) ?>">
                                        <?= htmlspecialchars($record['status']) ?>
                                    </td>
                                    <td class="p-4 space-x-2 whitespace-nowrap">
                                        <button class="text-blue-500 hover:underline edit-btn" onclick="openEditModal(this)">Edit</button>
                                        <button class="text-red-500 hover:underline delete-btn" onclick="openDeleteModal(this)">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="p-4 text-center text-gray-500">No violation records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
     
    </main>
</div>

<!-- Modal for Editing -->
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex justify-center items-center p-4">
    <div class="bg-white p-6 rounded-lg w-full max-w-lg shadow-xl">
        <h3 class="text-2xl font-semibold mb-4 text-gray-800">Edit Violation Record</h3>
        <form id="editForm" action="vl.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" id="editId" name="edit_id">
            <input type="hidden" id="originalProof" name="originalProof">
            <input type="hidden" id="originalStatus" name="originalStatus">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="col-span-1">
                    <label for="editOffenderName" class="block text-gray-700 font-medium mb-1">Name of Offender</label>
                    <input type="text" id="editOffenderName" name="editOffenderName" class="w-full p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="col-span-1">
                    <label for="editPlateNo" class="block text-gray-700 font-medium mb-1">Plate No.</label>
                    <input type="text" id="editPlateNo" name="editPlateNo" class="w-full p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="col-span-1">
                    <label for="editViolation" class="block text-gray-700 font-medium mb-1">Violation</label>
                    <input type="text" id="editViolation" name="editViolation" class="w-full p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="col-span-1">
                    <label for="editReportedBy" class="block text-gray-700 font-medium mb-1">Reported By</label>
                    <input type="text" id="editReportedBy" name="editReportedBy" class="w-full p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <div class="col-span-1">
                    <label for="editStatus" class="block text-gray-700 font-medium mb-1">Status</label>
                    <select id="editStatus" name="editStatus" class="w-full p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="Settled">Settled</option>
                        <option value="Not Settled">Not Settled</option>
                    </select>

                </div><div class="col-span-1">
                    <label for="editfine" class="block text-gray-700 font-medium mb-1">Fine</label>
                    <input type="text" id="editfine" name="editfine" class="w-full p-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                </div>
                <!-- New Date Settled Field -->
                <div class="col-span-2">
                    <label for="editDateSettled" class="block text-gray-700 font-medium mb-1">Date Settled</label>
                    <input type="text" id="editDateSettled" name="editDateSettled" class="w-full p-2 border border-gray-300 rounded-md bg-gray-200 cursor-not-allowed" readonly>
                </div>
                <div class="col-span-2">
                    <label for="editProofFile" class="block text-gray-700 font-medium mb-1">Upload New Proof (Optional)</label>
                    <input type="file" id="editProofFile" name="editProofFile" class="w-full p-2 border border-gray-300 rounded-md">
                    <p class="text-sm text-gray-500 mt-1">Leave blank to keep the existing proof.</p>
                </div>
            </div>
            <div class="flex justify-end space-x-4 mt-6">
                <button type="button" onclick="closeEditModal()" class="bg-gray-500 text-white px-6 py-2 rounded-md hover:bg-gray-600 transition-colors duration-200">Cancel</button>
                <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition-colors duration-200">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal for Deletion Confirmation -->
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex justify-center items-center p-4">
    <div class="bg-white p-6 rounded-lg w-full max-w-sm shadow-xl">
        <h3 class="text-xl font-semibold mb-4 text-gray-800">Confirm Deletion</h3>
        <p class="text-gray-700 mb-6">Are you sure you want to delete this record? This action cannot be undone.</p>
        <form id="deleteForm" action="vl.php" method="POST" class="flex justify-end space-x-4">
            <input type="hidden" id="deleteId" name="delete_id">
            <button type="button" onclick="closeDeleteModal()" class="bg-gray-500 text-white px-6 py-2 rounded-md hover:bg-gray-600 transition-colors duration-200">Cancel</button>
            <button type="submit" class="bg-red-500 text-white px-6 py-2 rounded-md hover:bg-red-600 transition-colors duration-200">Delete</button>
        </form>
    </div>
</div>

<script>
    // Get modal and form elements
    const editModal = document.getElementById('editModal');
    const deleteModal = document.getElementById('deleteModal');
    const recordsTable = document.getElementById('recordsTable');
    const messageContainer = document.getElementById('messageContainer');
    const editDateSettled = document.getElementById('editDateSettled');
    const editStatus = document.getElementById('editStatus');
    
    // Function to open the edit modal and populate it with data from the row's data attributes
    function openEditModal(button) {
        const row = button.closest('tr');
        
        document.getElementById('editId').value = row.dataset.recordId;
        document.getElementById('editOffenderName').value = row.dataset.offenderName;
        document.getElementById('editPlateNo').value = row.dataset.plateNo;
        document.getElementById('editViolation').value = row.dataset.violation;
        document.getElementById('editReportedBy').value = row.dataset.reportedBy;
        document.getElementById('editStatus').value = row.dataset.status.trim();
        document.getElementById('editfine').value = row.dataset.fine;
        document.getElementById('originalProof').value = row.dataset.proof;
        document.getElementById('originalStatus').value = row.dataset.status;

        // Set the value for the new 'Date Settled' field
        if (row.dataset.status.trim() === 'Settled') {
            editDateSettled.value = row.dataset.dateSettled;
            // The field is already readonly, so no need to set it here
        } else {
            // Clear the field if status is not 'Settled'
            editDateSettled.value = '';
        }

        // Show the modal
        editModal.classList.remove('hidden');
    }

    // Function to close the edit modal
    function closeEditModal() {
        editModal.classList.add('hidden');
    }
    
    // Function to open the delete confirmation modal
    function openDeleteModal(button) {
        const row = button.closest('tr');
        const recordId = row.dataset.recordId;
        
        document.getElementById('deleteId').value = recordId;

        // Show the modal
        deleteModal.classList.remove('hidden');
    }

    // Function to close the delete confirmation modal
    function closeDeleteModal() {
        deleteModal.classList.add('hidden');
    }

    // Function to display a temporary message
    function showMessage(type, message) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `p-4 rounded-md shadow-lg mb-2 ${type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'}`;
        messageDiv.textContent = message;
        messageContainer.appendChild(messageDiv);
        setTimeout(() => {
            messageDiv.remove();
        }, 5000); // Message disappears after 5 seconds
    }

    // Check for URL parameters on page load to display a message
    window.onload = function() {
        const urlParams = new URLSearchParams(window.location.search);
        const message = urlParams.get('message');
        const type = urlParams.get('type');

        if (message && type) {
            showMessage(type, decodeURIComponent(message));
        }
    };

    // Add event listener to the status dropdown in the edit modal
    editStatus.addEventListener('change', (event) => {
        if (event.target.value === 'Settled') {
            // Get the current date and time
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            
            let hours = now.getHours();
            const minutes = String(now.getMinutes()).padStart(2, '0');
            
            
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12;
            hours = hours ? hours : 12; // The hour '0' should be '12'
            const formattedHours = String(hours).padStart(2, '0');

            // Format the date and time as YYYY-MM-DD hh:mm:ss AM/PM
            const formattedDate = `${year}-${month}-${day} ${formattedHours}:${minutes} ${ampm}`;
            editDateSettled.value = formattedDate;
        } else {
            editDateSettled.value = '';
        }
    });
     function toggleDropdown() {
    document.getElementById('dropdownMenu').classList.toggle('hidden');
  }
  document.getElementById("searchInput").addEventListener("keyup", function() {
    let filter = this.value.toLowerCase();
    let rows = document.querySelectorAll("#violationtable tbody tr");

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
