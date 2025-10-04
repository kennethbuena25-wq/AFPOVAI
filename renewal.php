<?php
// Start a session to maintain user state
session_start();
include("database.php");

$account_data = null;
$vehicles_data = [];
$show_renewal_section = false;

// --- Handle initial form submission (email lookup) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['inputValue']) && !isset($_POST['submitRenewal'])) {
    $inputValue = trim($_POST['inputValue']);

    // Find the user's account based on their email address
    $sql = "SELECT * FROM accounts WHERE email = ?";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $inputValue);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $account_data = $result->fetch_assoc();
            $show_renewal_section = true;
            
            // CORRECTED: Now, fetch all vehicles associated with this user using the fullname
            $vehicles_sql = "SELECT * FROM vehicle_sticker WHERE applicant_name = ? AND status = 'Approved'";
if ($vehicles_stmt = $conn->prepare($vehicles_sql)) {
    $vehicles_stmt->bind_param("s", $account_data['fullname']);
    $vehicles_stmt->execute();
    $vehicles_result = $vehicles_stmt->get_result();
    while ($row = $vehicles_result->fetch_assoc()) {
        $vehicles_data[] = $row;
    }
    $vehicles_stmt->close();
            }
        } else {
            echo "<script>alert('No account found with the provided email address.');</script>";
        }
        $stmt->close();
    }
}

// --- Handle the final renewal submission with file upload ---
// --- Handle the final renewal submission with file upload ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submitRenewal'])) {
    if (isset($_FILES['valid-id']) && $_FILES['valid-id']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        $unique_filename = uniqid() . '-' . basename($_FILES["valid-id"]["name"]);
        $target_file = $target_dir . $unique_filename;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // Check if file is an image or PDF
        $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'];
        if (in_array($imageFileType, $allowed_types)) {
            if (move_uploaded_file($_FILES["valid-id"]["tmp_name"], $target_file)) {
                // File successfully uploaded. Now, process the vehicle renewals.
                $renewed_vehicles = isset($_POST['renewed_vehicles']) ? $_POST['renewed_vehicles'] : [];

                // Generate a new request number for this renewal batch
                $request_no = "REQ-" . strtoupper(uniqid());

                // Update the status + request_no of each selected vehicle
                foreach ($renewed_vehicles as $vehicle_id) {
                    $update_sql = "UPDATE vehicle_sticker SET status = 'For Renewal', request_no = ? WHERE sticker_no = ?";
                    if ($stmt = $conn->prepare($update_sql)) {
                        $stmt->bind_param("ss", $request_no, $vehicle_id);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
                
                // Redirect to a success page using the real request_no
                header("Location: success.php?requestId=" . urlencode($request_no));
                exit();

            } else {
                echo "<script>alert('Sorry, there was an error uploading your file.');</script>";
            }
        } else {
            echo "<script>alert('Sorry, only JPG, JPEG, PNG & PDF files are allowed.');</script>";
        }
    } else {
        echo "<script>alert('Please upload a valid ID with address before submitting.');</script>";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Vehicle Sticker Application</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { margin: 0; font-family: Arial, sans-serif; }
        .header { display: flex; align-items: center; justify-content: space-between; padding: 10px 20px; background-color: #003366; color: white; }
        .logo { display: flex; align-items: center; }
        .header img { height: 40px; margin-right: 10px; }
        .logo-text { font-size: 24px; font-weight: bold; }
        .notification { position: relative; cursor: pointer; }
        .notification-count { position: absolute; top: -5px; right: -5px; background: red; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; }
        .dropdown-menu { position: absolute; top: 60px; right: 0; background-color: white; color: black; border: 1px solid #ccc; border-radius: 4px; box-shadow: 0 2px 5px rgba(0,0,0,0.2); display: none; z-index: 1000; min-width: 160px; }
        .dropdown-menu a { display: block; padding: 10px 15px; color: #333; text-decoration: none; }
        .dropdown-menu a:hover { background-color: #f0f0f0; }
    </style>
</head>
<body class="bg-gray-100">

<header class="header">
    <div class="logo">
        <img src="al.png" alt="Logo" />
        <a href="UI.html" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
    </div>

    <nav class="flex space-x-6 text-white text-sm">
        <a href="vsu.php" class="hover:underline">New</a>
        <a href="renewal.php" class="hover:underline">Renewal</a>
        <a href="status.php" class="hover:underline">Status</a>
    </nav>

    <div class="flex items-center gap-6 relative">
        <div class="notification" onclick="alert('No new notifications')" title="Notifications">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
            <span class="notification-count">0</span>
        </div>

        <div class="dropdown relative">
            <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none" id="dropdownButton">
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
    </div>
</header>

<h2 class="text-center text-xl font-bold mt-10">Vehicle Sticker Application Renewal</h2>

<div class="max-w-5xl mx-auto mt-8 rounded-md shadow-md bg-white overflow-hidden">
    <div class="p-6">
        <p class="text-center text-red-700 font-semibold mb-6 text-sm sm:text-base">
            For AFPOVAI HOA Members Only: Vehicle registration renewals are exclusively available to residents who are homeowners or property owners, with the vehicle registered under the owner's name.
        </p>

        <form id="lookupForm" method="POST" action="renewal.php" class="flex flex-wrap justify-center items-center gap-4 mb-8 text-gray-800 text-sm sm:text-base">
            <label class="mr-2" for="identifier">Select Identifier</label>
            <select class="border border-gray-300 rounded px-3 py-2 text-gray-700" id="identifier" name="identifier">
                <option value="Email">Email</option>
            </select>
            <label class="mr-2" for="inputValue">Enter Here</label>
            <input class="border border-gray-300 rounded px-3 py-2 text-gray-700 w-60 sm:w-72" id="inputValue" name="inputValue" type="text" />
            <button id="submitBtn" class="bg-[#0D3F8E] text-white px-4 py-2 rounded hover:bg-[#0b3570] transition-colors" type="submit">
                Submit
            </button>
        </form>

        <?php if ($show_renewal_section && $account_data): ?>
        <form id="renewalForm" method="POST" action="renewal.php" enctype="multipart/form-data">
            <div id="renewalSection" class="mt-8 p-6 bg-gray-100 border rounded shadow">
                <h2 class="font-semibold text-lg mb-6">Account Information</h2>
                <div class="mb-6">
                    <label class="font-semibold block mb-2" for="account-type">Account Type</label>
                    <input id="account-type" type="text" readonly value="<?php echo htmlspecialchars($account_data['type']); ?>" class="bg-gray-300 rounded-md px-3 py-2 w-40 cursor-default text-gray-900"/>
                </div>
                <div class="flex flex-wrap gap-6 mb-6">
                    <div class="flex-1 min-w-[180px]">
                        <label class="font-semibold block mb-2" for="account-id">Account ID</label>
                        <input id="account-id" type="text" readonly value="<?php echo htmlspecialchars($account_data['uid']); ?>" class="bg-gray-300 rounded-md px-3 py-2 w-full cursor-default text-gray-900"/>
                    </div>
                    <div class="flex-1 min-w-[220px]">
                        <label class="font-semibold block mb-2" for="email">Email</label>
                        <input id="email" type="text" readonly value="<?php echo htmlspecialchars($account_data['email']); ?>" class="bg-gray-300 rounded-md px-3 py-2 w-full cursor-default text-gray-900"/>
                    </div>
                </div>
                <div class="mb-8">
                    <label class="font-semibold text-lg mb-2 block" for="address-select">Select Only 1 Address</label>
                    <select id="address-select" class="w-full border border-gray-300 rounded-md px-3 py-2 cursor-pointer">
                        <option><?php echo htmlspecialchars($account_data['address'] . ' Phase ' . $account_data['phase']); ?></option>
                    </select>
                </div>

                <div class="p-4 overflow-x-auto">
                    <h3 class="text-lg font-semibold mb-2">For Renewal</h3>
                    <p class="text-sm text-gray-600 mb-4">Note: Check the box if you want to renew the vehicle.</p>
                    <table class="min-w-full border border-gray-300 text-sm text-left">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-2 border">Renew</th>
                                <th class="p-2 border">Plate Number</th>
                                <th class="p-2 border">Vehicle Ownership Type</th>
                                <th class="p-2 border">Vehicle Make</th>
                                <th class="p-2 border">Category</th>
                                <th class="p-2 border">Sub Category</th>
                                <th class="p-2 border">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($vehicles_data)): ?>
                                <?php foreach ($vehicles_data as $vehicle): ?>
                                <tr class="border-b">
                                    <td class="p-2 text-center">
                                        <!-- ✅ FIXED: use sticker_no instead of request_no -->
                                        <input type="checkbox" name="renewed_vehicles[]" value="<?php echo htmlspecialchars($vehicle['sticker_no']); ?>" checked>
                                    </td>
                                    <td class="p-2 text-blue-600 underline cursor-pointer"><?php echo htmlspecialchars($vehicle['vehicle_plate_no']); ?></td>
                                    <td class="p-2">
                                        <select class="border rounded px-2 py-1 w-full" name="ownership_type_<?php echo htmlspecialchars($vehicle['sticker_no']); ?>">
                                            <option <?php echo ($vehicle['vehicle_ownership_type'] == 'REGISTERED OWNER') ? 'selected' : ''; ?>>REGISTERED OWNER</option>
                                            <option <?php echo ($vehicle['vehicle_ownership_type'] == 'Private Owned (Under Deed of Sale)') ? 'selected' : ''; ?>>Private Owned (Under Deed of Sale)</option>
                                            <option <?php echo ($vehicle['vehicle_ownership_type'] == 'Company Owned - Assigned Vehicle') ? 'selected' : ''; ?>>Company Owned - Assigned Vehicle</option>
                                        </select>
                                    </td>
                                    <td class="p-2"><?php echo htmlspecialchars($vehicle['vehicle_make']); ?></td>
                                    <td class="p-2"><?php echo htmlspecialchars($vehicle['classification']); ?></td>
                                    <td class="p-2"><?php echo htmlspecialchars($vehicle['request_type']); ?></td>
                                    <td class="p-2 whitespace-nowrap">
                                        <div class="flex gap-2">
                                            <button type="button" class="bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700">👁 View</button>
                                            <button type="button" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700">Don't Renew</button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="p-4 text-center text-gray-500">No vehicles found for this account.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    <label for="valid-id" class="block font-semibold text-sm mb-2">
                        Upload Valid ID with Address
                    </label>
                    <input type="file" id="valid-id" name="valid-id" accept="image/*,application/pdf" class="mb-4 block w-full text-sm text-gray-700 border border-gray-300 rounded px-3 py-2 bg-white cursor-pointer" required/>
                    <div class="flex justify-center">
                        <button type="submit" name="submitRenewal" class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700 transition-colors">
                            Submit Renewal
                        </button>
                    </div>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
    function toggleDropdown() {
        const dropdown = document.getElementById('dropdownMenu');
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    document.addEventListener('click', function (event) {
        const dropdown = document.getElementById('dropdownMenu');
        const button = document.getElementById('dropdownButton');
        if (dropdown && button && !dropdown.contains(event.target) && !button.contains(event.target)) {
            dropdown.style.display = 'none';
        }
    });
</script>

</body>
</html>
