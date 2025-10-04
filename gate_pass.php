<?php
session_start(); 

include ("database.php"); 

$message = ''; 
$message_type = ''; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); 
    exit();
}

$user_id = $_SESSION['user_id'];

$logged_in_user_email = '';
$logged_in_user_fullname = '';
$logged_in_user_address = '';
$logged_in_user_phase = '';

$stmt_user = $conn->prepare("SELECT email, fullname, address, phase FROM accounts WHERE uid = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($user_data = $result_user->fetch_assoc()) {
    $logged_in_user_email = htmlspecialchars($user_data['email']);
    $logged_in_user_fullname = htmlspecialchars($user_data['fullname']);
    $logged_in_user_address = htmlspecialchars($user_data['address']);
    $logged_in_user_phase = htmlspecialchars($user_data['phase']);
}
$stmt_user->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $purpose = htmlspecialchars($_POST['purpose'] ?? '', ENT_QUOTES, 'UTF-8');
    $date_requested = htmlspecialchars($_POST['dateField'] ?? '', ENT_QUOTES, 'UTF-8');
    $plate_no = htmlspecialchars($_POST['plateField'] ?? '', ENT_QUOTES, 'UTF-8');
    $no_of_wheels = htmlspecialchars($_POST['wheelsField'] ?? '', ENT_QUOTES, 'UTF-8');
    $lot_owner_email = htmlspecialchars($_POST['lotOwnerEmailField'] ?? '', ENT_QUOTES, 'UTF-8'); 
    $lot_owner_name = htmlspecialchars($_POST['lotOwnerNameField'] ?? '', ENT_QUOTES, 'UTF-8');
    $name_of_requesting = htmlspecialchars($_POST['requestorField'] ?? '', ENT_QUOTES, 'UTF-8');
    $address = htmlspecialchars($_POST['addressField'] ?? '', ENT_QUOTES, 'UTF-8');
    $delivery_type = htmlspecialchars($_POST['deliveryField'] ?? '', ENT_QUOTES, 'UTF-8');
    $pullout_item = htmlspecialchars($_POST['pulloutField'] ?? '', ENT_QUOTES, 'UTF-8');   
    $custom_message = htmlspecialchars($_POST['messageField'] ?? '', ENT_QUOTES, 'UTF-8'); // NEW FIELD

    $remarks = ''; 
    $file1_path = null;
    $file2_path = null;

    if ($purpose === 'delivery') {
        $remarks = $delivery_type;
    } elseif ($purpose === 'pullout') {
        $remarks = $pullout_item;
    }

    $upload_dir = 'uploads/gate_pass_files/';
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            $message = "Error: Failed to create upload directory.";
            $message_type = 'error';
        }
    }

    if ($message_type !== 'error' && ($purpose === 'movein' || $purpose === 'moveout')) {
        if (isset($_FILES['authFile']) && $_FILES['authFile']['error'] === UPLOAD_ERR_OK) {
            $file_tmp_name = $_FILES['authFile']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['authFile']['name'], PATHINFO_EXTENSION));
            $new_file_name = uniqid('auth_', true) . '.' . $file_ext;
            $file1_path = $upload_dir . $new_file_name;

            if (!move_uploaded_file($file_tmp_name, $file1_path)) {
                $message = "Error uploading authorization file.";
                $message_type = 'error';
            }
        } else {
            if ($purpose === 'movein' || $purpose === 'moveout') {
                $message = "Please upload the Authorization From LotOwner file.";
                $message_type = 'error';
            }
        }

        if ($message_type !== 'error' && isset($_FILES['idFile']) && $_FILES['idFile']['error'] === UPLOAD_ERR_OK) {
            $file_tmp_name = $_FILES['idFile']['tmp_name'];
            $file_ext = strtolower(pathinfo($_FILES['idFile']['name'], PATHINFO_EXTENSION));
            $new_file_name = uniqid('id_', true) . '.' . $file_ext;
            $file2_path = $upload_dir . $new_file_name;

            if (!move_uploaded_file($file_tmp_name, $file2_path)) {
                $message = "Error uploading Valid ID of LotOwner file.";
                $message_type = 'error';
            }
        } else {
            if ($purpose === 'movein' || $purpose === 'moveout') {
                $message = "Please upload the Valid ID of LotOwner file.";
                $message_type = 'error';
            }
        }
    }

    if ($message_type === '') {
        $request_no = 'GP-' . str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $date_approved = null; 
        $actions = 'Pending'; 

        $sql = "INSERT INTO vehicle_pass (request_no, purpose, file1, file2, remarks, plate_no, no_of_wheels, email, lot_owner, name_of_requesting, address, date_requested, date_approved, actions, message)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("sssssssssssssss", 
                $request_no,
                $purpose,
                $file1_path,
                $file2_path,
                $remarks,
                $plate_no,
                $no_of_wheels, 
                $lot_owner_email,
                $lot_owner_name,
                $name_of_requesting,
                $address,
                $date_requested,
                $date_approved, 
                $actions,
                $custom_message // NEW FIELD
            );

            if ($stmt->execute()) {
                $message = "You will be promptly notified via email concerning the status of your request.";
                $message_type = 'success';
            } else {
                $message = "Error submitting request: " . $stmt->error;
                $message_type = 'error';
                error_log("Gate Pass DB Error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $message = "Database error preparing statement: " . $conn->error;
            $message_type = 'error';
            error_log("Gate Pass Prepare Error: " . $conn->error);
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
  <title>Non-Resident Gate Pass</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" />
  <style>
    body { margin: 0; font-family: Arial, sans-serif; }
    .header { display: flex; align-items: center; justify-content: space-between; padding: 10px 20px; background-color: #003366; color: white; }
    .logo { display: flex; align-items: center; }
    .header img { height: 40px; margin-right: 10px; }
    .logo-text { font-size: 24px; font-weight: bold; }
    .modal-bg { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 2000; }
    .modal-content { background: white; padding: 20px 30px; border-radius: 8px; max-width: 400px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.3); font-size: 16px; color: #333; }
    .modal-content button { margin-top: 20px; padding: 8px 16px; background-color: #003366; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; }
    .modal-content button:hover { background-color: #002244; }
  </style>
</head>
<body>
  <header class="header">
    <div class="logo">
      <img src="al.png" alt="Logo" />
      <a href="hp.html" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
    </div>
  </header>

  <main class="max-w-3xl mx-auto p-4">
    <br>
    <h1 class="text-center mb-6 font-bold" style="font-size: 25px;">GATE PASS</h1>

    <form id="gatePassForm" action="gate_pass.php" method="POST" enctype="multipart/form-data" class="border-2 border-black p-6 space-y-6 bg-white rounded">
      <div class="flex flex-col md:flex-row justify-between gap-6">
        <div class="w-full md:w-1/2">
          <label class="block font-normal text-base mb-1">PURPOSE :</label>
          <select id="purposeSelect" class="w-full border border-gray-300 rounded px-2 py-1" name="purpose" onchange="handlePurposeChange()" required>
            <option value="">Select purpose</option>
            <option value="movein">Move in</option>
            <option value="moveout">Move Out</option>
            <option value="delivery">Delivery</option>
            <option value="pullout">Pull Out</option>
          </select>

          <div id="fileUploadSection" class="mt-4 hidden">
            <label class="block font-normal text-base mb-1">Upload File: Authorization From LotOwner</label>
            <input type="file" id="authFile" name="authFile" class="border border-gray-300 rounded px-2 py-1 w-full mb-4" />
            <label class="block font-normal text-base mb-1">Upload File: Valid ID of LotOwner</label>
            <input type="file" id="idFile" name="idFile" class="border border-gray-300 rounded px-2 py-1 w-full" />
          </div>

          <div id="deliveryInput" class="mt-4 hidden">
            <label class="block font-normal text-base mb-1">What kind of delivery?</label>
            <input type="text" id="deliveryField" name="deliveryField" class="border border-gray-300 rounded px-2 py-1 w-full" placeholder="Enter delivery type" />
          </div>

          <div id="pulloutInput" class="mt-4 hidden">
            <label class="block font-normal text-base mb-1">Input what will you be pulling out:</label>
            <input type="text" id="pulloutField" name="pulloutField" class="border border-gray-300 rounded px-2 py-1 w-full" placeholder="Enter item/s to pull out" />
          </div>
        </div>

        <div class="w-full md:w-1/2 space-y-4 text-base">
          <div>
            <label class="block font-normal">DATE :</label>
            <input type="date" id="dateField" name="dateField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" required />
          </div>
          <div class="flex gap-4">
            <div class="w-1/2">
              <label class="block font-normal">Plate Number :</label>
              <input type="text" id="plateField" name="plateField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" placeholder="Enter Plate No." required />
            </div>
            <div class="w-1/2">
              <label class="block font-normal">Number of Wheels :</label>
              <select class="w-full border border-gray-300 rounded px-2 py-1 mt-1" name="wheelsField" id="wheelsField" required>
                <option value="">Select</option>
                <option>2</option>
                <option>4</option>
                <option>6</option>
                <option>10</option>
                <option>12</option>
                <option>Mixer</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <div class="space-y-4 text-base">
        <div>
          <label class="block font-normal">Email</label>
          <input type="text" id="lotOwnerEmailField" name="lotOwnerEmailField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" value="<?php echo $logged_in_user_email; ?>" required />
        </div>

        <div>
          <label class="block font-normal">Lot Owner Name :</label>
          <input type="text" id="lotOwnerNameField" name="lotOwnerNameField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" value="<?php echo $logged_in_user_fullname; ?>" required />
        </div>
        <div>
          <label class="block font-normal">Name of Requesting :</label>
          <input type="text" id="requestorField" name="requestorField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" required />
        </div>
        <div>
          <label class="block font-normal">Address :</label>
          <input type="text" id="addressField" name="addressField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" value="<?php echo $logged_in_user_address . ($logged_in_user_phase && $logged_in_user_phase !== 'N/A' ? ' Phase ' . $logged_in_user_phase : ''); ?>" required />
        </div>
        <div>
          <label class="block font-normal">Message :</label> <!-- NEW FIELD -->
          <textarea id="messageField" name="messageField" class="border border-gray-300 rounded px-2 py-1 w-full mt-1" placeholder="Enter additional message"></textarea>
        </div>
      </div>

      <div class="flex justify-end">
        <button type="submit" class="border-2 border-black px-4 py-1 text-base font-normal hover:bg-black hover:text-white transition">
          SUBMIT
        </button>
      </div>
    </form>
  </main>

  <div id="modal" class="modal-bg">
    <div class="modal-content">
      <p id="modalMessageContent">You will be promptly notified via email concerning the status of your request.</p>
      <button onclick="closeModal()">OK</button>
    </div>
  </div>

  <script>
    function handlePurposeChange() {
      const purpose = document.getElementById('purposeSelect').value;
      document.getElementById('fileUploadSection').classList.add('hidden');
      document.getElementById('deliveryInput').classList.add('hidden');
      document.getElementById('pulloutInput').classList.add('hidden');

      document.getElementById('authFile').value = '';
      document.getElementById('idFile').value = '';
      document.getElementById('deliveryField').value = '';
      document.getElementById('pulloutField').value = '';

      if (purpose === 'movein' || purpose === 'moveout') {
        document.getElementById('fileUploadSection').classList.remove('hidden');
      } else if (purpose === 'delivery') {
        document.getElementById('deliveryInput').classList.remove('hidden');
      } else if (purpose === 'pullout') {
        document.getElementById('pulloutInput').classList.remove('hidden');
      }
    }

    function closeModal() {
      document.getElementById('modal').style.display = 'none';
      <?php if ($message_type === 'success'): ?>
        window.location.href = 'ui.php'; 
      <?php endif; ?>
    }

    window.onload = function() {
      handlePurposeChange(); 
      const phpMessage = "<?php echo $message; ?>";
      const phpMessageType = "<?php echo $message_type; ?>";

      if (phpMessage) {
        const modal = document.getElementById('modal');
        const modalMessageContent = document.getElementById('modalMessageContent');
        modalMessageContent.innerHTML = phpMessage; 
        if (phpMessageType === 'success') {
          modalMessageContent.style.color = '#155724';
          modalMessageContent.closest('.modal-content').style.borderColor = '#c3e6cb';
        } else if (phpMessageType === 'error') {
          modalMessageContent.style.color = '#721c24';
          modalMessageContent.closest('.modal-content').style.borderColor = '#f5c6cb';
        }
        modal.style.display = 'flex';
      }
    };
  </script>
</body>
</html>
