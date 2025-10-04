<?php
session_start();

include("database.php");

$message = '';
$message_type = '';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$logged_in_user_fullname = '';
$logged_in_user_phase = '';

$stmt_user = $conn->prepare("SELECT fullname, phase FROM accounts WHERE uid = ?");
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
if ($user_data = $result_user->fetch_assoc()) {
    $logged_in_user_fullname = htmlspecialchars($user_data['fullname']);
    $logged_in_user_phase = htmlspecialchars($user_data['phase']);
}
$stmt_user->close();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $plateno = htmlspecialchars($_POST['plateNo'] ?? '', ENT_QUOTES, 'UTF-8');
    $userid = htmlspecialchars($_POST['userId'] ?? '', ENT_QUOTES, 'UTF-8');
    $fullname = htmlspecialchars($_POST['fullName'] ?? '', ENT_QUOTES, 'UTF-8');
    $violation = htmlspecialchars($_POST['violation'] ?? '', ENT_QUOTES, 'UTF-8');
    $gate = htmlspecialchars($_POST['gate'] ?? '', ENT_QUOTES, 'UTF-8');
    $securitypersonel = htmlspecialchars($_POST['securityPersonnel'] ?? '', ENT_QUOTES, 'UTF-8');
    $dateandtime = htmlspecialchars($_POST['dateTime'] ?? '', ENT_QUOTES, 'UTF-8');
    $status = "pending";
    $violation_proof_path = null;

    // Process the captured base64 image
    if (!empty($_POST['capturedImage'])) {
        $imageData = $_POST['capturedImage'];
        list($type, $imageData) = explode(';', $imageData);
        list(, $imageData) = explode(',', $imageData);
        $imageData = base64_decode($imageData);

        if ($imageData === false) {
            $message = 'Base64 decode failed.';
            $message_type = 'error';
        } else {
            $upload_dir = 'uploads/violation_proofs/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    $message = "Failed to create directory: " . $upload_dir;
                    $message_type = 'error';
                }
            }
            
            if (empty($message)) {
                $filename = uniqid() . '.png';
                $filepath = $upload_dir . $filename;

                if (file_put_contents($filepath, $imageData) === false) {
                    $message = "File could not be saved to server.";
                    $message_type = 'error';
                } else {
                    $violation_proof_path = $filepath;
                }
            }
        }
    }

    // Insert record into the database, including the image path
    if (empty($message)) {
        $sql = "INSERT INTO violation_records (plate_no, name_of_offenders, violation, gate, reported_by, date, status, violation_proof, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("ssssssssi",
                $plateno,
                $fullname,
                $violation,
                $gate,
                $securitypersonel,
                $dateandtime,
                $status,
                $violation_proof_path,
                $userid
            );

            if ($stmt->execute()) {
                header("Location: sd.php?message=Report Submitted&type=success");
                exit();
            } else {
                $message = "Can't submit report, there must be a problem: " . $stmt->error;
                $message_type = 'error';
                error_log("Violation DB Error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $message = "Database query preparation failed: " . $conn->error;
            $message_type = 'error';
            error_log("Database Prepare Error: " . $conn->error);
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
    <title>Violation Report</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
        }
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
        video, canvas {
            width: 100%;
            height: auto;
            max-width: 300px;
            border-radius: 8px;
            border: 1px solid #ccc;
            background: black;
            display: block;
            margin: 10px auto;
        }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">

<div id="notification-container" class="fixed bottom-4 right-4 z-50"></div>

<!-- Header -->
<header class="header">
    <div class="logo">
        <img src="al.png" alt="Logo" />
        <a href="sd.php" class="logo-text" style="color: white; text-decoration: none;">AFPOVAI</a>
    </div>

    <!-- New Navigation Links -->
    <nav class="flex space-x-6 text-white text-sm">
        <a href="sle.php" class="hover:underline">Violation Entries</a>
    </nav>

    <div class="dropdown relative">
        <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none">
            <span><?php echo $logged_in_user_fullname; ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>
        <div id="dropdownMenu" class="dropdown-menu">
            <a href="#">Account Settings</a>
            <a href="hp.php">Logout</a>
        </div>
    </div>
</header>

<main class="flex flex-col items-center justify-center w-full min-h-screen p-6">
    <div class="w-full max-w-4xl bg-white rounded-lg shadow-md p-6">
        <header class="mb-8 text-center">
            <h1 class="text-3xl font-semibold text-gray-800">Violation Logbook</h1>
        </header>

        <!-- Form -->
        <form id="violationform" action="svl.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            <div>
                <label for="plateNo" class="block text-gray-700 font-medium mb-1">Plate No.</label>
                <input
                    type="text"
                    id="plateNo"
                    name="plateNo"
                    required
                    placeholder="Enter vehicle plate number"
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>

            <div>
                <label for="userId" class="block text-gray-700 font-medium mb-1">User ID</label>
                <input
                    type="text"
                    id="userId"
                    name="userId"
                    
                    placeholder="Enter user ID "
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>


            <div>
                <label for="fullName" class="block text-gray-700 font-medium mb-1">Full Name</label>
                <input
                    type="text"
                    id="fullName"
                    name="fullName"
                    required
                    placeholder="Enter full name"
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>

            <div>
                <label for="violation" class="block text-gray-700 font-medium mb-1">Violation</label>
                <input
                    type="text"
                    id="violation"
                    name="violation"
                    required
                    placeholder="Enter the violation"
                    class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
            </div>

            <!-- Gate input, read-only -->
            <div>
                <label for="gate" class="block text-gray-700 font-medium mb-1">Gate</label>
                <input
                    type="text"
                    id="gate"
                    name="gate"
                    value="<?php echo 'Gate ' . $logged_in_user_phase; ?>"
                    readonly
                    class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"
                />
            </div>

            <!-- Security Personnel input, read-only -->
            <div>
                <label for="securityPersonnel" class="block text-gray-700 font-medium mb-1">Security Personnel</label>
                <input
                    type="text"
                    id="securityPersonnel"
                    name="securityPersonnel"
                    value="<?php echo $logged_in_user_fullname; ?>"
                    readonly
                    class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"
                />
            </div>

            <div>
                <label for="dateTime" class="block text-gray-700 font-medium mb-1">Date and Time of Entry</label>
                <input
                    type="text"
                    id="dateTime"
                    name="dateTime"
                    required
                    readonly
                    class="w-full border border-gray-300 rounded-md px-3 py-2 bg-gray-100 cursor-not-allowed"
                />
            </div>

            <div class="space-y-4 text-center">
                <label class="block text-gray-700 font-medium">Violation Photo</label>
                <video id="video" autoplay playsinline></video>
                <canvas id="canvas" style="display:none;"></canvas>
                <img id="image-preview" class="w-full max-w-sm rounded-lg border-2 border-gray-300 object-cover hidden mx-auto" alt="Captured Violation Image">

                <button type="button" id="capture-btn" class="bg-purple-600 text-white font-semibold py-2 px-4 rounded-md hover:bg-purple-700 transition-colors flex items-center justify-center mx-auto">
                    <i class="fas fa-camera mr-2"></i> Capture Photo
                </button>
                <button type="button" id="retake-btn" class="bg-gray-400 text-white font-semibold py-2 px-4 rounded-md hover:bg-gray-500 transition-colors hidden mx-auto">
                    <i class="fas fa-redo mr-2"></i> Retake Photo
                </button>

                <!-- Hidden input to store captured image as base64 -->
                <input type="hidden" id="capturedImage" name="capturedImage" />
            </div>

            <button
                type="submit"
                class="w-full bg-blue-600 text-white font-semibold py-2 rounded-md hover:bg-blue-700 transition-colors flex items-center justify-center"
            >
                <i class="fas fa-plus mr-2"></i> Add Entry
            </button>
        </form>
    </div>
</main>

<!-- Script -->
<script>
    function showNotification(message, type) {
        if (!message || !type) return;

        const container = document.getElementById('notification-container');
        let bgColor = '';
        if (type === 'success') {
            bgColor = 'bg-green-500';
        } else if (type === 'error') {
            bgColor = 'bg-red-500';
        }

        const notification = document.createElement('div');
        notification.className = `${bgColor} text-white px-4 py-2 rounded-lg shadow-md mb-2 transition-all duration-300 transform translate-x-full`;
        notification.textContent = message;

        container.appendChild(notification);

        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);

        setTimeout(() => {
            notification.style.transform = 'translateX(120%)';
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 5000);
    }

    function setDateTime() {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        
        let hours = now.getHours();
        const minutes = String(now.getMinutes()).padStart(2, '0');
        
        const ampm = hours >= 12 ? 'PM' : 'AM';
        
        hours = hours % 12;
        hours = hours ? hours : 12;
        
        const formattedHours = String(hours).padStart(2, '0');
        
        const formattedDateTime = `${year}-${month}-${day} ${formattedHours}:${minutes} ${ampm}`;

        document.getElementById('dateTime').value = formattedDateTime;
    }

    function toggleDropdown() {
        const dropdown = document.getElementById('dropdownMenu');
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const captureBtn = document.getElementById('capture-btn');
    const retakeBtn = document.getElementById('retake-btn');
    const capturedImageInput = document.getElementById('capturedImage');
    const imagePreview = document.getElementById('image-preview');

    async function startCamera() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "user" }, audio: false });
            video.srcObject = stream;
        } catch (err) {
            console.error("Error accessing camera:", err);
            video.style.display = 'none';
            captureBtn.style.display = 'none';
            showNotification(`Camera access denied. Please allow camera access in your browser settings.`, 'error');
        }
    }

    captureBtn.addEventListener('click', () => {
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, canvas.width, canvas.height);

        video.srcObject.getTracks().forEach(track => track.stop());
        video.style.display = 'none';

        const imageDataURL = canvas.toDataURL('image/png');
        capturedImageInput.value = imageDataURL;
        imagePreview.src = imageDataURL;
        imagePreview.classList.remove('hidden');

        retakeBtn.style.display = 'block';
        captureBtn.style.display = 'none';
    });

    retakeBtn.addEventListener('click', () => {
        imagePreview.classList.add('hidden');
        imagePreview.src = '';
        capturedImageInput.value = '';

        video.style.display = 'block';
        startCamera();
        
        captureBtn.style.display = 'block';
        retakeBtn.style.display = 'none';
    });

    window.onload = function() {
        setDateTime();
        startCamera();

        const urlParams = new URLSearchParams(window.location.search);
        const message = urlParams.get('message');
        const messageType = urlParams.get('type');
        showNotification(message, messageType);
    };
    document.getElementById('userId').addEventListener('blur', function() {
    const uid = this.value.trim();
    if (!uid) return;

    fetch('get_user.php?uid=' + encodeURIComponent(uid))
        .then(response => response.json())
        .then(data => {
            console.log('Fetched:', data); // 👈 debugging log
            if (data.success) {
                document.getElementById('fullName').value = data.fullname;
            } else {
                document.getElementById('fullName').value = "";
            }
        })
        .catch(err => console.error("Error fetching user:", err));
});



</script>
</body>
</html>
