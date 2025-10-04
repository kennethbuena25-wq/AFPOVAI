<?php
session_start();
include("database.php");

// Redirect to login if not logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

// --- Fetch user details from accounts and store in session ---
$user_id = intval($_SESSION['user_id']);
$user_q = $conn->query("SELECT fullname, address, phase, phonenumber, classification, type FROM accounts WHERE uid = $user_id LIMIT 1");
if ($user_q && $user_q->num_rows > 0) {
    $u = $user_q->fetch_assoc();
    $_SESSION['fullname']       = $u['fullname'];
    $_SESSION['address']        = $u['address'];
    $_SESSION['phase']          = $u['phase'];
    $_SESSION['phonenumber']    = $u['phonenumber'];
    $_SESSION['classification'] = $u['classification'];
    $_SESSION['type']           = $u['type'];
}
// Get the classification from session for PHP logic
$classification = $_SESSION['classification'] ?? ''; 
// --- end user detail fetch ---

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // --- Database connection check ---
    if (!isset($conn)) {
        die("Database connection failed.");
    }

    // Generate unique request_no
    $request_no = "REQ-" . strtoupper(uniqid());

    // Applicant info 
    $applicant_name = $_POST['fullName'];
    $address        = $_POST['address'];
    $phase          = $_POST['phase'];
    
    // Use the classification from the session or the submitted radio button (if allowed to change)
    $submitted_classification = $_POST['residency'] ?? $classification; 
    
    // Handle multiple vehicles
    $request_types  = $_POST['requestType'];
    $plate_nos      = $_POST['plateNo'];
    $makes          = $_POST['make'];
    $colors         = $_POST['color'];
    $types          = $_POST['type'];
    $ownerships     = $_POST['ownershipType'];

    // File uploads (ORCR & Other Req)
    $orcr_files     = $_FILES['orFile'];
    $other_files    = $_FILES['otherReqFile'];

    // Ensure upload directories exist
    $orcr_dir   = "uploads/orcr/";
    $other_dir  = "uploads/other/";

    if (!is_dir($orcr_dir)) {
        mkdir($orcr_dir, 0755, true);
    }
    if (!is_dir($other_dir)) {
        mkdir($other_dir, 0755, true);
    }

    for ($i = 0; $i < count($plate_nos); $i++) {
        // Sanitize vehicle data
        $vehicle_plate_no   = $conn->real_escape_string($plate_nos[$i]);
        $vehicle_make       = $conn->real_escape_string($makes[$i]);
        $vehicle_color      = $conn->real_escape_string($colors[$i]);
        $vehicle_type       = $conn->real_escape_string($types[$i]);
        $vehicle_ownership  = $conn->real_escape_string($ownerships[$i]);
        $request_type       = $conn->real_escape_string($request_types[$i]);

        // Upload ORCR
        $orcr_name = '';
        if (isset($orcr_files['tmp_name'][$i]) && !empty($orcr_files['tmp_name'][$i])) {
             $orcr_name = time() . "_" . basename($orcr_files['name'][$i]);
             $orcr_path = $orcr_dir . $orcr_name;
             move_uploaded_file($orcr_files['tmp_name'][$i], $orcr_path);
        }

        // Upload Other Requirements
        $other_name = '';
        if (isset($other_files['tmp_name'][$i]) && !empty($other_files['tmp_name'][$i])) {
            $other_name = time() . "_" . basename($other_files['name'][$i]);
            $other_path = $other_dir . $other_name;
            move_uploaded_file($other_files['tmp_name'][$i], $other_path);
        }
        
        // Prepare the SQL statement
        $sql = "INSERT INTO vehicle_sticker 
                (request_no, status, applicant_name, address, phase, request_type, 
                 vehicle_plate_no, vehicle_make, vehicle_color, vehicle_type, 
                 vehicle_ownership_type, orcr, other_requirements, dateapply, classification) 
                VALUES 
                (?, 'Pending', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, current_timestamp(), ?)";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sssssssssssss", 
                $request_no, 
                $applicant_name, 
                $address, 
                $phase, 
                $request_type,
                $vehicle_plate_no, 
                $vehicle_make, 
                $vehicle_color, 
                $vehicle_type,
                $vehicle_ownership, 
                $orcr_name, 
                $other_name, 
                $submitted_classification
            );
            $stmt->execute();
            $stmt->close();
        } else {
             error_log("SQL Error: " . $conn->error);
        }
    }

    $conn->close();

    // Redirect to success page
    header("Location: success.php?requestId=" . urlencode($request_no));
    exit();
}

// Ensure $classification is lowercase for the HTML/JS logic
$classification = strtolower($classification);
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
    <a href="UI.php" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
  </div>
  <nav class="flex space-x-6 text-white text-sm">
    <a href="vsu.php" class="hover:underline">New</a>
    <a href="renewal.php" class="hover:underline">Renewal</a>
    <a href="status.php" class="hover:underline">Status</a>
  </nav>

  <div class="flex items-center gap-6 relative">
    <div class="notification" onclick="alert('No new notifications')">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
      </svg>
      <span class="notification-count">0</span>
    </div>

    <div class="dropdown relative">
      <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none">
        <span><?php echo htmlspecialchars($_SESSION['fullname'] ?? 'Jamie Montenegro'); ?></span>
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

<h2 class="text-center text-xl font-bold mt-8">Vehicle Sticker Application</h2>

<div class="container max-w-3xl mx-auto my-6 p-6 bg-white rounded-lg shadow">
  
  <form method="POST" enctype="multipart/form-data">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-xs text-gray-600 mb-1">Classification <span class="text-red-500">*</span></label>
        <div class="space-x-4">
          <label>
            <input type="radio" name="residency" value="resident" 
                <?php echo ($classification === 'resident') ? 'checked' : ''; ?>
                <?php echo ($classification === 'non-resident') ? 'disabled' : ''; ?>
                >
            Resident
          </label>
          <label>
            <input type="radio" name="residency" value="non-resident" 
              <?php echo ($classification === 'non-resident') ? 'checked' : ''; ?>
              <?php echo ($classification === 'non-resident') ? 'disabled' : ''; ?>
              >
            Non-Resident
          </label>
        </div>
      </div>

      <div>
        <label for="subCategory" class="block text-xs text-gray-600 mb-1">Sub Category <span class="text-red-500">*</span></label>
        <select id="subCategory" name="subCategory" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" disabled required>
          <option value="" disabled selected>Select Subcategory</option>
        </select>
      </div>
    </div>



      <fieldset class="pt-6 mt-6 border-t">
        <legend class="font-semibold text-gray-900 text-sm mb-4">Owner's Information</legend>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <div>
            <label for="type" class="block text-xs text-gray-500 mb-1">Type <span class="text-red-500">*</span></label>
            <select id="type" name="type" class="w-full border border-gray-300 rounded px-2 py-2 text-sm" required>
              <option value="" disabled selected>Select</option>
              <option>Retired</option>
              <option>Active</option>
              <option>Affiliate</option>
              <option>Associate</option>
              <option>Civillian</option>
            </select>
          </div>
          <div>
            <label for="fullName" class="block text-xs text-gray-500 mb-1">Full Name <span class="text-red-500">*</span></label>
            <input type="text" id="fullName" name="fullName" placeholder="Full Name" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required value="<?php echo htmlspecialchars($_SESSION['fullname'] ?? ''); ?>"/>
          </div>
          <div>
            <label for="rank" class="block text-xs text-gray-500 mb-1">Rank (Type 'N/A' if not applicable.) </label>
            <input type="text" id="rank" name="rank" placeholder="Rank" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" />
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
          <div>
            <label for="address" class="block text-xs text-gray-500 mb-1">Address <span class="text-red-500">*</span></label>
            <input type="text" id="address" name="address" placeholder="Address" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required value="<?php echo htmlspecialchars($_SESSION['address'] ?? ''); ?>" />
          </div>
          <div>
            <label for="phase" class="block text-xs text-gray-500 mb-1">Phase <span class="text-red-500">*</span></label>
            <select id="phase" name="phase" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required>
              <option value="" disabled selected>Select Phase</option>
              <option>N/A</option>
              <option>I</option>
              <option>II</option>
              <option>III</option>
              <option>IV</option>
              <option>V</option>
              <option>VI</option>
              <option>678</option>
            </select>
          </div>
        </div>

        <div class="mt-6">
          <label for="contactNumber" class="block text-xs text-gray-500 mb-1">Contact Number <span class="text-red-500">*</span></label>
          <input type="tel" id="contactNumber" name="contactNumber" placeholder="Contact Number" class="w-full border border-gray-300 rounded px-3 py-2 text-sm" required value="<?php echo htmlspecialchars($_SESSION['phonenumber'] ?? ''); ?>" />
        </div>
      </fieldset>

<br><br>
     <fieldset class="pt-4 border-t border-gray-300">
  <legend class="font-semibold text-gray-900 text-sm mb-4">Vehicle Information</legend>

  <div id="vehicleInfoContainer">
    <div class="vehicle-info border border-gray-300 rounded p-4 mb-4 relative">
      <div class="grid grid-cols-1 sm:grid-cols-6 gap-4">
        <div class="sm:col-span-2">
          <label class="block text-xs text-gray-500 mb-1">Request Type <span class="text-red-500">*</span></label>
          <select name="requestType[]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm text-gray-900" required>
            <option value="New">New</option>
          </select>
        </div>

        <div class="sm:col-span-2">
          <label class="block text-xs text-gray-500 mb-1">Plate No. <span class="text-red-500">*</span></label>
          <input type="text" name="plateNo[]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm text-gray-900" required/>
        </div>

        <div class="sm:col-span-2">
          <label class="block text-xs text-gray-500 mb-1">Vehicle Make <span class="text-red-500">*</span></label>
         <select name="make[]" required class="w-full border border-gray-300 rounded px-3 py-2 text-sm text-gray-900">
      <option value="" disabled selected>Select Make</option>
      <option value="Toyota">Toyota</option>
      <option value="Hyundai">Hyundai</option>
      <option value="Honda">Honda</option>
      <option value="Ford">Ford</option>
      <option value="Tesla">Tesla</option>
      <option value="BMW">BMW</option>
      <option value="Volkswagen">Volkswagen</option>
      <option value="Mitsubishi">Mitsubishi</option>
      <option value="Kia">Kia</option>
      <option value="Mg">Mg</option>
      <option value="Suzuki">Suzuki</option>
      <option value="Byd">BYD</option>

    </select>

        </div>

        <div class="sm:col-span-2">
          <label class="block text-xs text-gray-500 mb-1">Vehicle Color <span class="text-red-500">*</span></label>
          <input type="text" name="color[]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm text-gray-900" required/>
        </div>

        <div class="sm:col-span-2">
  <label class="block text-xs text-gray-500 mb-1">
    Type <span class="text-red-500">*</span>
  </label>
  <select name="type[]" required class="w-full border border-gray-300 rounded px-3 py-2 text-sm text-gray-900">
    <option value="" disabled selected>Select Type</option>
    <option value="Car">Car</option>
    <option value="Motorcycle">Motorcycle</option>
  </select>
</div>


        <div class="sm:col-span-2">
          <label class="block text-xs text-gray-500 mb-1">Vehicle Ownership Type <span class="text-red-500">*</span> </label>
          <select name="ownershipType[]" class="w-full border border-gray-300 rounded px-3 py-2 text-sm text-gray-900" required>
            <option value="" disabled selected>Select Ownership Type </option>
            <option>Registered Owned</option>
            <option>Private Owned (Under Deed of Sale)</option>
            <option>Company Owned - Assigned Vehicle</option>
          </select>
        </div>

        <div class="sm:col-span-3">
          <label class="block text-xs text-gray-500 mb-1">ORCR <span class="text-red-500">*</span></label>
          <input type="file" name="orFile[]" class="w-full border border-gray-300 rounded px-2 py-1 text-xs text-gray-900" required/>
        </div>

        <div class="sm:col-span-3">
  <label class="block text-xs text-gray-500 mb-1">
    Other Requirements <span class="text-red-500">*</span>
    <span class="block text-[11px] text-gray-400 mt-1">
      (For Deed of Sale: Upload notarized contract)<br />
      (For Company Use: Upload company authorization letter)
    </span>
  </label>
  <input type="file" name="otherReqFile[]" class="w-full border border-gray-300 rounded px-2 py-1 text-xs text-gray-900" required/>
</div>

      </div>
    </div>
  </div>

  <div class="flex justify-end mt-4">
    <button type="button" onclick="addVehicleInfo()" class="bg-[#0d9dbf] text-white text-sm px-4 py-2 rounded-md hover:bg-[#0b8ca9]">
      Add Vehicle
    </button>
  </div>
</fieldset>


<h2 class="text-2xl font-semibold mb-4">Rules and Regulations</h2>

    <div class="border border-gray-400 rounded p-4 max-h-48 overflow-y-auto mb-4 text-sm leading-relaxed">
      <ol class="list-decimal pl-5 space-y-2">
        <li>
          Gate 2 is for the exclusive use with
          <strong>AFPOVAI VALID</strong> stickers. Non-residents and all commercial vehicles
          <strong>are NOT ALLOWED</strong> to use this gate.
        </li>
        <li>
          Observe the following traffic &amp; parking rules:
          <ol class="list-none pl-5 mt-1 space-y-1 text-sm">
            <li>a. Use only the appropriate lanes at the entrance and exit gates. Overtaking in line is strictly prohibited.</li>
            <li>b. Observe maximum speed of 40kph.</li>
            <li>c. Avoid blowing of horn loudly and unnecessarily. Modified Mufflers are strictly prohibited.</li>
            <li>d. Double parking is not allowed. No counter-directional parking.</li>
            <li>e. No Parking for Service and Public Utility Vehicles along the streets. They should be parked  at designated parking areas approved by AFPOVAI.</li>
          </ol>
        </li>
      </ol>
    </div>

    <label for="certifyCheckbox" class="inline-flex items-start space-x-2 font-semibold text-sm cursor-pointer">
      <input type="checkbox" id="certifyCheckbox" class="mt-1" />
      <span>
        I hereby certify that I have read all the Rules and Regulations above; and I abide to follow them
      </span>
    </label>

    <section id="undertakingSection" class="mt-10 border border-gray-400 rounded p-6 hidden">
      <h3 class="text-xl font-bold mb-4">Applicant's Undertaking</h3>
      <p class="mb-4 text-sm leading-relaxed">
        I hereby declare that I am the registered owner or authorized representative of the vehicle/s being applied for a sticker. I certify that I have read and understood all the Rules and Regulations stated above and agree to abide by them. I understand that failure to comply may result in penalties or revocation of gate access privileges.<br><br>
    Furthermore, I consent to the collection and processing of my personal data in accordance with Republic Act No. 10173, also known as the Data Privacy Act of 2012. I understand that the information provided in this application will be used solely for purposes related to the issuance and management of vehicle stickers within AFPOVAI and will be protected in accordance with applicable data privacy laws.
      </p>
      <div class="mb-6">
        <label for="signature" class="block font-semibold mb-1">Signature:</label>
        <input type="text" id="signature" placeholder="Type your full name here as signature"
          class="w-full border border-gray-400 rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"/>
      </div>
      <button id="submitBtn" type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 font-semibold disabled:opacity-50" disabled>
        Submit
      </button>
    </section>
  </form>
  </div>

  <script>
const checkbox = document.getElementById('certifyCheckbox');
    const undertakingSection = document.getElementById('undertakingSection');
    const signatureInput = document.getElementById('signature');
    const submitBtn = document.getElementById('submitBtn');

    checkbox.addEventListener('change', () => {
      if (checkbox.checked) {
        undertakingSection.classList.remove('hidden');
        signatureInput.value = '';
        submitBtn.disabled = true;
        signatureInput.focus();
        // Scroll to the undertaking section smoothly
        undertakingSection.scrollIntoView({ behavior: 'smooth' });
      } else {
        undertakingSection.classList.add('hidden');
        signatureInput.value = '';
        submitBtn.disabled = true;
      }
    });

    // Only enable submit when signature has content
    signatureInput.addEventListener('input', () => {
      submitBtn.disabled = signatureInput.value.trim() === '';
    });

    function addVehicleInfo() {
  const container = document.getElementById("vehicleInfoContainer");

  // Clone the first vehicle-info block
  const firstBlock = container.querySelector(".vehicle-info");
  const newBlock = firstBlock.cloneNode(true);

  // Clear input values in the cloned block
  newBlock.querySelectorAll("input").forEach(input => {
    if (input.type === "text" || input.type === "file") {
      input.value = "";
    }
  });
  newBlock.querySelectorAll("select").forEach(select => {
    select.selectedIndex = 0;
  });

  // Add a ❌ remove button for cloned blocks
  const removeBtn = document.createElement("button");
  removeBtn.type = "button";
  removeBtn.textContent = "✖";
  removeBtn.className = "absolute top-2 right-2 px-2 py-1 bg-red-500 text-white rounded text-xs hover:bg-red-600";
  removeBtn.onclick = () => newBlock.remove();
  
  // Append remove button to the new block
  newBlock.appendChild(removeBtn);
  
  // Ensure we remove any existing remove button if cloning the first one
  const existingRemoveBtn = newBlock.querySelector('.vehicle-info > button');
  if (existingRemoveBtn) {
    existingRemoveBtn.remove();
  }


  // Append new block to the container
  container.appendChild(newBlock);
}

/**
 * UPDATED FUNCTION: Now populates all subcategories universally.
 */
function updateCategoryOptions() {
  const subCategory = document.getElementById("subCategory");
  
  // Remove existing options
  subCategory.innerHTML = '<option value="" disabled selected>Select Subcategory</option>';

  // Insert all options from the image
  const options = [
    "Homeowner",
    "Family Member",
    "Resident Relative",
    "Tenant",
    "Caretaker",
    "Household helper",
    "Driver",
    "Passing Thru",
    "Relative Visiting",
    "Employee inside AFPOVAI"
  ];
  
  options.forEach(optionText => {
    const option = document.createElement('option');
    option.value = optionText; 
    option.textContent = optionText;
    subCategory.appendChild(option);
  });
  
  // Enable the dropdown since options are now loaded
  subCategory.disabled = false;
}

document.addEventListener('DOMContentLoaded', function(){
  
  try {
    // Phase
    var sessionPhase = <?php echo json_encode($_SESSION['phase'] ?? ''); ?>;
    if(sessionPhase){
      var phaseEl = document.getElementById('phase');
      if(phaseEl) phaseEl.value = sessionPhase;
    }

    // Phone
    var sessionPhone = <?php echo json_encode($_SESSION['phonenumber'] ?? ''); ?>;
    if(sessionPhone){
      var phoneEl = document.getElementById('contactNumber');
      if(phoneEl) phoneEl.value = sessionPhone;
    }

    // Classification (resident / non-resident)
    var sessionClass = <?php echo json_encode(strtolower($_SESSION['classification'] ?? '')); ?>;
    if(sessionClass){
      var radios = document.getElementsByName('residency');
      var matched = false;
      for(var i=0;i<radios.length;i++){
        if(radios[i].value === sessionClass){
          radios[i].checked = true;
          matched = true;
        }
      }
      
      // Load the universal subcategory options once, regardless of class
      if(matched){
        updateCategoryOptions();

        // Auto-select Homeowner if the user is a resident
        const subCategory = document.getElementById("subCategory");
        if (subCategory.options.length > 1 && sessionClass === 'resident') {
            // Find 'Homeowner' option and select it
            for (let i = 0; i < subCategory.options.length; i++) {
                if (subCategory.options[i].value === 'Homeowner') {
                    subCategory.selectedIndex = i;
                    break;
                }
            }
        }
      }
    }

    // Owner Type (Retired, Active, etc.)
    var sessionType = <?php echo json_encode($_SESSION['type'] ?? ''); ?>;
    if(sessionType){
      var ownerTypeEl = document.getElementById('type');
      if(ownerTypeEl){
        ownerTypeEl.value = sessionType;
      }
    }

  } catch(e){ console.error("Error in DOMContentLoaded:", e); }
});

// Removed the redundant listener for residency change since the list is universal now
</script>


</body>
</html>