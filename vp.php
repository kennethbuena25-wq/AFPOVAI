<?php
session_start();
// Include the PHPMailer library
include('smtp/PHPMailerAutoload.php');

// PHP SCRIPTING FOR SAVING QR CODES
include("database.php");




// Check if user is logged in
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

$stmt_user->close();
// Function to send an email with an embedded QR code from a string
function smtp_mailer_string($to, $subject, $msg, $base64_qr_code) {
    $mail = new PHPMailer();
    $mail->IsSMTP();
    $mail->SMTPAuth = true;
    $mail->SMTPSecure = 'tls';
    $mail->Host = "smtp.gmail.com";
    $mail->Port = 587;
    $mail->IsHTML(true);
    $mail->CharSet = 'UTF-8';
    //$mail->SMTPDebug = 2; // Uncomment for detailed debugging
    $mail->Username = "kennethbuena25@gmail.com"; //write sender email address
    $mail->Password = "pusn ljvu vlhr sxqc"; //write app password of sender email
    $mail->SetFrom("kennethbuena25@gmail.com"); //write sender email address
    $mail->Subject = $subject;

    // Decode the base64 string to binary data
    $base64_parts = explode(',', $base64_qr_code);
    $base64_data = end($base64_parts);
    $binary_data = base64_decode($base64_data);

    // Embed the QR code image from the string
    $mail->AddStringEmbeddedImage($binary_data, 'qr_image', 'qr_code.png', 'base64', 'image/png');

    // Create the email body with the embedded image
    $msg_with_image = '
        <div style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
            <h2 style="color: #4CAF50;">Vehicle Pass QR Code</h2>
            <p>Dear Valued Client,</p>
            <p>Here is your official QR code for the vehicle pass request.</p>
            <p>Please present this QR code to the gate guard upon entry.</p>
            <div style="text-align: center; margin: 20px 0;">
                <img src="cid:qr_image" alt="Vehicle Pass QR Code" style="border: 1px solid #ddd; padding: 5px; max-width: 300px;">
            </div>
            <p>Thank you for your cooperation!</p>
            <p>Best regards,</p>
            <p>AFPOVAI Administration</p>
        </div>
    ';

    $mail->Body = $msg_with_image;
    $mail->AddAddress($to);
    $mail->SMTPOptions=array('ssl'=>array(
        'verify_peer'=>false,
        'verify_peer_name'=>false,
        'allow_self_signed'=>false
    ));

    if (!$mail->Send()) {
        return ['status' => 'error', 'message' => $mail->ErrorInfo];
    } else {
        return ['status' => 'success', 'message' => "QR code sent to: " . $to];
    }
}

// Check if a POST request was made to save the QR code
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['qr_code_data']) && isset($_POST['request_no'])) {
    $qr_code_data = $_POST['qr_code_data'];
    $request_no = $_POST['request_no'];
    $approved_by = $_POST['approved_by'];

    // SQL query to update the vehicle_pass table with the QR code data and the current date (no time)
    // NOTE: Using prepared statement here is good security practice.
    $sql_update_qr = "UPDATE vehicle_pass SET qr_code_data = ?, date_approved = CURDATE(), approved_by = ? WHERE request_no = ?";

    $stmt = $conn->prepare($sql_update_qr);
    $stmt->bind_param("sss", $qr_code_data, $approved_by, $request_no);

    if ($stmt->execute()) {
        // Get the current date from the server to send back to the client
        $currentDate = date('Y-m-d');
        echo json_encode(['status' => 'success', 'message' => 'QR Code saved successfully!', 'date_approved' => $currentDate]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save QR Code to the database.']);
    }

    $stmt->close();
    // Do NOT close the connection here if the script needs to continue for the main page load.
    // However, since it calls exit, closing here is acceptable for an AJAX response.
    $conn->close(); 
    exit;
}

// Check if a POST request was made to send the QR code via email
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'send_email') {
    $qr_code_data = $_POST['qr_code_data'];
    $email = $_POST['email'];

    if (empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Email address is missing.']);
        exit;
    }

    // Call the new function that embeds from a string
    $subject = "Your Vehicle Pass QR Code";
    $result = smtp_mailer_string($email, $subject, "", $qr_code_data);

    echo json_encode($result);
    exit;
}

// 4. Fetch data from the vehicle_pass table for page display with LIMIT and OFFSET
$sql = "SELECT * FROM vehicle_pass ORDER BY date_requested DESC"; 
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Vehicle Pass</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/qr-code-styling/lib/qr-code-styling.js"></script>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
    <style>
        /* Modal styles */
        .modal-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background-color: rgba(0,0,0,0.8);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
        }
        .modal-content {
            background: white;
            padding: 20px 30px;
            border-radius: 8px;
            max-width: 90%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        .modal-content img {
            max-width: 100%;
            max-height: 100%;
        }
        /* Custom Table Styles for better display */
        .table-responsive {
            overflow-x: auto;
            border-radius: 0.5rem; /* rounded-lg */
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); /* shadow */
        }
        .data-table {
            /* Ensures minimum size for better readability of the many columns */
            min-width: 1400px; 
            table-layout: fixed;
        }
        .data-table th, .data-table td {
            /* Reduced padding for tight table */
            padding-left: 1rem;
            padding-right: 1rem;
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom-width: 1px;
            border-color: #e5e7eb; /* gray-200 */
            white-space: nowrap; /* Prevent line breaks in cells */
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .data-table th {
            /* Ensure header text is smaller and medium weight */
            font-size: 0.75rem; /* text-xs */
            font-weight: 500; /* font-medium */
            text-transform: uppercase;
            letter-spacing: 0.05em; /* tracking-wider */
            background-color: #f9fafb; /* gray-50 */
        }
        .data-table tbody tr:hover {
            background-color: #f3f4f6; /* hover:bg-gray-100 */
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">

    <aside class="w-55 bg-black text-white shadow-md p-6">
        <div class="flex items-center mb-8">
            <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
            <br>
            <br>
            <br>
            <h2 class="text-2xl font-bold">AFPOVAI</h2>
        </div>
        <br>
        <br>
        <h2><strong>MAIN</strong></h2> <br>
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
        <br>

        <h2><strong>OTHERS</strong></h2> <br>
        <nav class="flex flex-col gap-4">
            <a href="accounts.php" class="hover:text-blue-400">Accounts</a>
            <a href="MD.php" class="hover:text-blue-400">Master Data</a>
            <a href="vd.php" class="hover:text-blue-400">Vehicle Data </a>
            <a href="report.php" class="hover:text-blue-400">Reports</a>
        </nav>
    </aside>

    <main class="flex-1 p-8 space-y-8">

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
                    <span>Hi, <?php echo $display_name; ?></span>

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

        <h1 class="text-2xl font-bold text-gray-800">Vehicle Pass Requests</h1>

        <div class="overflow-x-auto rounded-lg shadow-md">
      <div class="max-h-[500px] overflow-auto"> <!-- ADDED WRAPPER -->
        <table id="vehiclestickstable" class="min-w-full divide-y divide-gray-200 bg-white">
          <thead class="sticky top-0 bg-gray-200 z-10"> <!-- STICKY HEADER -->
              <tr class="text-left text-sm font-medium text-gray-700">
                        <th class="text-left w-20">Req. No.</th>
                        <th class="text-left w-24">Req. Name</th>
                        <th class="text-left w-20">Plate No.</th>
                        <th class="text-left w-24">Lot Owner</th>
                        <th class="text-left w-16">Wheels</th>
                        <th class="text-left w-20">Purpose</th>
                        <th class="text-left w-16">Remarks</th>
                        <th class="text-left w-20">Req. Date</th>
                        <th class="text-left w-20">App. Date</th>
                        <th class="text-left w-24">Approved By</th>
                        <th class="text-left w-32">Email</th>
                        <th class="text-center w-24">File 1</th>
                        <th class="text-center w-24">File 2</th>
                        <th class="text-center w-28">QR Actions</th>
                        <th class="text-center w-20">View QR</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            // Trim Request No for display
                            $display_req_no = str_replace('REQ-', '', $row["request_no"]);
                            echo "<tr class='hover:bg-gray-50'>";
                            // Req. No. (Shortened for display)
                            echo "<td class='text-xs font-mono w-20'>" . $display_req_no . "</td>"; 
                            // Name of Requesting
                            echo "<td class='text-sm w-24'>" . htmlspecialchars($row["name_of_requesting"]) . "</td>";
                            // Plate No.
                            echo "<td class='text-sm w-20'>" . htmlspecialchars($row["plate_no"]) . "</td>";
                            // Lot Owner
                            echo "<td class='text-sm w-24'>" . htmlspecialchars($row["lot_owner"]) . "</td>";
                            // No. of Wheels
                            echo "<td class='text-center w-16'>" . htmlspecialchars($row["no_of_wheels"]) . "</td>";
                            // Purpose
                            echo "<td class='text-sm w-20'>" . htmlspecialchars($row["purpose"]) . "</td>";
                            // Remarks
                            echo "<td class='text-sm w-16'>" . htmlspecialchars($row["remarks"]) . "</td>";
                            // Date Requested
                            echo "<td class='text-xs w-20'>" . htmlspecialchars($row["date_requested"]) . "</td>";
                            // Date Approved
                            echo "<td class='text-xs date-approved-cell w-20'>" . (htmlspecialchars($row["date_approved"]) ?? 'Pending') . "</td>";
                            // Approved By
                            echo "<td class='text-sm w-24'>" . (htmlspecialchars($row["approved_by"]) ?? 'N/A') . "</td>";
                            // Email
                            echo "<td class='text-xs w-32'>" . (htmlspecialchars($row["email"]) ?? 'N/A') . "</td>";
                            
                            // File 1 Link
                            echo "<td class='text-center w-24'>";
                            if (!empty($row["file1"])) {
                                echo "<button onclick=\"openImageModal('" . htmlspecialchars($row["file1"]) . "')\" class=\"text-blue-500 hover:text-blue-700 text-xs font-semibold\">View File</button>";
                            } else {
                                echo "<span class='text-gray-400'>N/A</span>";
                            }
                            echo "</td>";
                            
                            // File 2 Link
                            echo "<td class='text-center w-24'>";
                            if (!empty($row["file2"])) {
                                echo "<button onclick=\"openImageModal('" . htmlspecialchars($row["file2"]) . "')\" class=\"text-blue-500 hover:text-blue-700 text-xs font-semibold\">View File</button>";
                            } else {
                                echo "<span class='text-gray-400'>N/A</span>";
                            }
                            echo "</td>";

                            // QR Actions Button
                            echo "<td class='text-center w-28'>";
                            $button_text = empty($row["qr_code_data"]) ? "Create QR" : "Created";
                            $button_class = empty($row["qr_code_data"]) ? "bg-blue-600 hover:bg-blue-700" : "bg-green-600 cursor-not-allowed";
                            $button_status = empty($row["qr_code_data"]) ? "pending" : "created";
                            $onclick_function = empty($row["qr_code_data"]) ? "generateAndSaveQRCode(this)" : "void(0)";

                            echo "<button class='{$button_class} text-white text-xs font-bold py-1.5 px-3 rounded-md transition-colors duration-200 shadow-md'
                                data-request-no='" . htmlspecialchars($row["request_no"]) . "'
                                data-lot-owner='" . htmlspecialchars($row["lot_owner"]) . "'
                                data-name-requesting='" . htmlspecialchars($row["name_of_requesting"]) . "'
                                data-plate-no='" . htmlspecialchars($row["plate_no"]) . "'
                                data-purpose='" . htmlspecialchars($row["purpose"]) . "'
                                data-date-requested='" . htmlspecialchars($row["date_requested"]) . "'
                                data-email='" . htmlspecialchars($row["email"] ?? '') . "'
                                data-status='{$button_status}'
                                onclick='{$onclick_function}'>";
                            echo "{$button_text}";
                            echo "</button>";
                            echo "</td>";
                            
                            // View QR
                            echo "<td class='text-center w-20'>";
                            if (!empty($row["qr_code_data"])) {
                                // Pass both the QR code data and the email to the view modal
                                echo "<button onclick=\"openQRCodeModal('" . htmlspecialchars($row["qr_code_data"]) . "', '" . htmlspecialchars($row["email"] ?? '') . "')\" class=\"text-green-600 hover:text-green-700 text-sm font-semibold\">View QR</button>";
                            } else {
                                echo "<span class='text-gray-400'>N/A</span>";
                            }
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='15' class='px-6 py-4 text-center text-gray-500'>No vehicle pass requests found on this page.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
            <?php
            // Close the database connection after fetching all required data
            $conn->close();
            ?>
        </div>

        

        <div id="qrCodeModal" class="modal-bg" onclick="closeModal()">
            <div class="modal-content" onclick="event.stopPropagation()">
                <div id="qrCodeContainer" class="p-4 bg-white rounded-lg shadow-xl"></div>
                <button onclick="closeModal()" class="mt-4 px-6 py-2 bg-red-500 text-white rounded-full font-bold hover:bg-red-600 transition-colors duration-300">Close</button>
            </div>
        </div>

        <div id="imageModal" class="modal-bg" onclick="closeImageModal()">
            <div class="modal-content" onclick="event.stopPropagation()">
                <img id="modalImage" src="" alt="Uploaded File" class="max-h-96 w-auto object-contain rounded" />
                <button onclick="closeImageModal()" class="mt-4 px-6 py-2 bg-red-500 text-white rounded-full font-bold hover:bg-red-600 transition-colors duration-300">Close</button>
            </div>
        </div>

        <div id="viewQrModal" class="modal-bg" onclick="closeViewQrModal()">
            <div class="modal-content" onclick="event.stopPropagation()">
                <img id="viewQrImage" src="" alt="Saved QR Code" class="max-h-96 w-auto object-contain rounded" />
                <button
                    id="sendQrButton"
                    class="mt-4 px-6 py-2 bg-blue-500 text-white rounded-full font-bold hover:bg-blue-600 transition-colors duration-300">
                    Send
                </button>
            </div>
        </div>

        <div id="confirmModal" class="modal-bg" onclick="closeConfirmModal()">
            <div class="modal-content text-center" onclick="event.stopPropagation()">
                <h3 class="text-lg font-semibold">Are you sure you want to re-create the QR Code?</h3>
                <p class="text-sm text-gray-600">This will overwrite the existing QR code for this request.</p>
                <div class="flex space-x-4 mt-4">
                    <button id="confirmYes" class="px-6 py-2 bg-red-500 text-white rounded-full font-bold hover:bg-red-600 transition-colors duration-300">Yes, Re-create</button>
                    <button id="confirmNo" onclick="closeConfirmModal()" class="px-6 py-2 bg-gray-300 text-gray-800 rounded-full font-bold hover:bg-gray-400 transition-colors duration-300">Cancel</button>
                </div>
            </div>
        </div>

        <div id="toast" class="fixed bottom-4 right-4 bg-green-500 text-white px-4 py-3 rounded shadow-lg hidden z-50 transition-all duration-300">
            <span id="toastMessage"></span>
        </div>

    </main>
</div>

    <script>
        // ... (Your JavaScript functions remain the same for modals and QR functionality)
        let currentButton; 

        function promptRecreate(button) {
            currentButton = button;
            document.getElementById('confirmModal').style.display = 'flex';
        }

        document.getElementById('confirmYes').addEventListener('click', function() {
            closeConfirmModal();
            generateAndSaveQRCode(currentButton);
        });

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
        }

        async function generateAndSaveQRCode(button) {
            if (button.dataset.status === 'created') return;

            const requestNo = button.dataset.requestNo;
            const lotOwner = button.dataset.lotOwner;
            const nameRequesting = button.dataset.nameRequesting;
            const plateNo = button.dataset.plateNo;
            const purpose = button.dataset.purpose;
            const date_requested = button.dataset.dateRequested;
            
            const approvedBy = "<?php echo $display_name; ?>";

            const qrData = `Request No: ${requestNo}
    Lot Owner: ${lotOwner}
    Name of Requesting: ${nameRequesting}
    Plate No.: ${plateNo}
    Purpose: ${purpose}
    Date Requested: ${date_requested}`;


            const tempDiv = document.createElement('div');
            tempDiv.style.display = 'none'; 
            document.body.appendChild(tempDiv);

            const qrCodeStyling = new QRCodeStyling({
            width: 500,
            height: 500,
            type: "canvas",
            data: qrData, 
            image: "al.png",
            dotsOptions: {
                color: "#000000", 
                type: "square"
            },
            backgroundOptions: {
                color: "#ffffff"
            },
            imageOptions: {
                crossOrigin: "anonymous",
                margin: 10, 
                imageSize: 0.3
            }
        });
        qrCodeStyling.append(tempDiv);
            

            setTimeout(async () => {
                const tempCanvas = tempDiv.querySelector('canvas');
                if (!tempCanvas) {
                    console.error('QR code canvas not generated');
                    document.body.removeChild(tempDiv);
                    return;
                }

                const qrCodeDataUrl = tempCanvas.toDataURL("image/png");
                document.body.removeChild(tempDiv);

                const formData = new FormData();
                formData.append('qr_code_data', qrCodeDataUrl);
                formData.append('request_no', requestNo);
                formData.append('approved_by', approvedBy);

                try {
                    const response = await fetch('vp.php', { 
                        method: 'POST', 
                        body: formData 
                    });
                    const result = await response.json();

                    if (result.status === 'success') {
                        // Update the button's appearance and data attributes
                        button.textContent = "Created";
                        button.classList.remove("bg-blue-600", "hover:bg-blue-700");
                        button.classList.add("bg-green-600", "cursor-not-allowed");
                        button.dataset.status = 'created';
                        button.setAttribute('onclick', 'void(0)');
                        
                        // Update the date-approved cell in the same row
                        const dateCell = button.closest('tr').querySelector('.date-approved-cell');
                        if (dateCell) {
                            dateCell.textContent = result.date_approved;
                        }
                        // Find the approved by cell (10th cell, if counting from 1)
                        const approvedByCell = button.closest('tr').querySelector('td:nth-child(10)');
                        if (approvedByCell) {
                        approvedByCell.textContent = "<?php echo $display_name; ?>";
                        }
                        
                        // Update the "View QR" button
                        const viewQrCell = button.closest('tr').querySelector('td:last-child');
                        if (viewQrCell) {
                            viewQrCell.innerHTML = `<button onclick="openQRCodeModal('${qrCodeDataUrl}', '${button.dataset.email}')" class="text-green-600 hover:text-green-700 text-sm font-semibold">View QR</button>`;
                        }

                        showToast(result.message);

                    } else {
                        showToast(result.message || "Failed to save QR code");
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showToast("An error occurred. Please try again.");
                }
            }, 300);
        }

        function closeModal() {
            document.getElementById('qrCodeModal').style.display = 'none';
        }

        function openImageModal(imagePath) {
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');

            modalImage.src = imagePath;
            modal.style.display = 'flex';
        }

        function closeImageModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        function openQRCodeModal(base64Data, email) {
            const modal = document.getElementById('viewQrModal');
            const image = document.getElementById('viewQrImage');
            const sendBtn = document.getElementById('sendQrButton');

            image.src = base64Data;
            sendBtn.dataset.email = email;
            sendBtn.dataset.qrcode = base64Data;

            modal.style.display = 'flex';
        }

        function closeViewQrModal() {
            document.getElementById('viewQrModal').style.display = 'none';
        }

        document.getElementById('sendQrButton').addEventListener('click', async function() {
            const email = this.dataset.email;
            const qrCodeData = this.dataset.qrcode;

            if (!email || email === 'N/A') {
                showToast("No email address found for this request. Please update the record.");
                return;
            }

            closeViewQrModal();
            showToast("Sending email...");

            const formData = new FormData();
            formData.append('action', 'send_email');
            formData.append('email', email);
            formData.append('qr_code_data', qrCodeData);

            try {
                const response = await fetch('vp.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                showToast(result.message);
            } catch (error) {
                console.error('Error:', error);
                showToast("An error occurred while sending the email. Please try again.");
            }
        });

        function showToast(message) {
            const toast = document.getElementById('toast');
            const toastMsg = document.getElementById('toastMessage');

            toastMsg.textContent = message;
            toast.classList.remove('hidden', 'bg-red-500', 'bg-green-500');
            toast.classList.add(message.includes("error") || message.includes("Failed") ? 'bg-red-500' : 'bg-green-500');
            
            toast.style.display = 'block';

            setTimeout(() => {
                toast.style.display = 'none';
            }, 3000);
        }

        function toggleDropdown() {
            const menu = document.getElementById('dropdownMenu');
            menu.classList.toggle('hidden');
        }

        document.addEventListener('click', function (event) {
            const dropdown = document.getElementById('dropdownMenu');
            const button = event.target.closest('button');
            if (!button || !button.contains(event.target)) {
                if (!event.target.closest('#dropdownMenu')) {
                    dropdown.classList.add('hidden');
                }
            }
        });
        document.getElementById("searchInput").addEventListener("keyup", function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll("#vehicleTable tbody tr");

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