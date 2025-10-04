<?php
session_start(); 
// NOTE: Assuming database.php contains the $conn object.
include("database.php");

// 1. Authentication and Authorization Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id']; 

// Check user status/role to ensure they are 'SECURITY'
$stmt_status = $conn->prepare("SELECT status FROM accounts WHERE uid = ?");
$stmt_status->bind_param("i", $user_id);
$stmt_status->execute();
$result_status = $stmt_status->get_result();
$user_status_data = $result_status->fetch_assoc();
$stmt_status->close();

if (!$user_status_data || strtoupper($user_status_data['status']) !== 'SECURITY') {
    // Redirect non-security users
    header("Location: access_denied.php");
    exit;
}

// 2. Fetch User Data (Full Name and Picture)
$user_data = null; 
$stmt = $conn->prepare("SELECT fullname, picture FROM accounts WHERE uid = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user_data = $result->fetch_assoc(); 
} else {
    // Fallback if user ID is in session but not in DB (should be rare)
    session_unset();
    session_destroy();
    header("Location: login.php?error=user_not_found");
    exit;
}
$stmt->close();

// 3. Fetch Announcements for Security/Everyone
$announcements = [];
$stmt_ann = $conn->prepare("
    SELECT announcement 
    FROM announcements 
    WHERE status = 'POSTED' 
      AND (for_who = 'SECURITY' OR for_who = 'EVERYONE')
");
$stmt_ann->execute();
$result_ann = $stmt_ann->get_result();

while ($row = $result_ann->fetch_assoc()) {
    $announcements[] = $row['announcement'];
}

$stmt_ann->close();
$conn->close(); // Close DB connection

// 4. Prepare Display Variables
$display_name = htmlspecialchars($user_data['fullname'] ?? 'Security Officer');
$profile_picture_path = htmlspecialchars($user_data['picture'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Security Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 20px;
            background-color: #003366;
            color: white;
            border-radius: 0 0 8px 8px;
        }
        .logo {
            display: flex;
            align-items: center;
        }
        .header img {
            height: 55px;
            margin-right: 12px;
            border-radius: 4px;
        }
        .logo-text {
            font-size: 35px;
            font-weight: bold;
        }
        .right-section {
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
        }
        .notification {
            position: relative;
            cursor: pointer;
        }
        .notification svg {
            width: 20px;
            height: 20px;
            color: white;
        }
        .notification-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background: red;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
        }

        .dropdown button {
            display: flex;
            align-items: center;
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            font-size: 14px;
            padding: 8px 12px;
            border-radius: 6px;
            transition: background-color 0.2s ease;
        }
        .dropdown button:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        /* ADDED/MODIFIED: Explicitly set SVG size for dropdown arrow visibility */
        .dropdown button svg { 
            margin-left: 5px;
            width: 20px; 
            height: 20px; 
        }
        .dropdown-menu {
            position: absolute;
            top: 60px;
            right: 20px;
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

        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            font-family: 'Inter', sans-serif; 
            background-color: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .user-profile-section {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px; 
        }

        .user-profile-section img {
            width: 85px;
            height: 85px; 
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ccc;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
        }

        .user-details h2 {
            margin: 5px 0 10px 0;
            font-size: 28px; 
            color: #333;
        }
        
        .user-details p {
            margin: 0;
            font-size: 14px;
            font-weight: bold;
        }

        .announcement {
            background-color: #ffcc00;
            color: #000;
            padding: 15px 20px;
            font-size: 16px;
            margin-bottom: 30px;
            text-align: center;
            font-weight: bold;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
        }

        .clickable-section h3 {
            text-align: center;
            margin: 0;
            font-size: 20px; 
            color: #003366; 
        }

        .clickable-section {
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 80px; 
            width: 90%; 
            padding: 16px;
            margin: 15px auto; 
            border: 1px solid #ccc;
            text-decoration: none;
            color: black;
            background-color: white;
            border-radius: 8px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
            transition: all 0.3s ease; 
        }
        .clickable-section:hover {
            background-color: #e9e9e9; 
            border-color: #003366; 
            transform: translateY(-2px); 
            box-shadow: 0 4px 10px rgba(0,0,0,0.15); 
        }
        
        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }
        .modal-content {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            max-width: 90%;
            min-width: 250px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
        .modal-content h4 {
            margin-top: 0;
            color: #003366;
        }
        .modal-content button {
            margin-top: 15px;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            background: #003366;
            color: #fff;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
           <img src="al.png" alt="Logo" />
           <div class="logo-text">AFPOVAI</div>
        </div>
        <div class="right-section">
            <div class="notification" onclick="showModal('Notification', 'No new notifications at this time.')">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span class="notification-count">0</span>
            </div>
            <div class="dropdown">
                <button onclick="toggleDropdown()">
                    <span><?php echo $display_name; ?></span> 
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div id="dropdownMenu" class="dropdown-menu">
                    <a href="#">Account Settings</a>
                    <a href="hp.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <main class="container">
        <div class="user-profile-section">
            <img 
                id="profilePhoto" 
                src="<?= !empty($profile_picture_path) ? $profile_picture_path : 'https://placehold.co/85x85/888/fff?text=No+Photo' ?>"
                alt="Profile Photo"
                onerror="this.onerror=null;this.src='https://placehold.co/85x85/888/fff?text=No+Photo'; this.style.opacity='0.7'; this.style.filter='grayscale(100%)'; this.style.display='block';"
            />
            
            <div class="user-details">
                <h2><?php echo $display_name; ?></h2>
                <p>
                    Security Personnel <br>
                    AFPOVAI
                </p>
            </div>
        </div>

        <?php if (!empty($announcements)): ?>
            <?php foreach ($announcements as $msg): ?>
                <div class="announcement">
                    🚨 <strong>Announcement:</strong> <?= htmlspecialchars($msg) ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="announcement">
                ✅ No announcements at this time.
            </div>
        <?php endif; ?>

        <a href="vlogbook.php" class="clickable-section">
            <h3>Vehicle Logbook</h3>
        </a>

        <a href="svp.php" class="clickable-section">
            <h3>Gate Pass / Permit</h3>
        </a>

        <a href="svl.php" class="clickable-section">
            <h3>Violations</h3>
        </a>
    </main>

    <div id="messageModal" class="modal">
        <div class="modal-content">
            <h4 id="modalTitle"></h4>
            <p id="modalMessage"></p>
            <button onclick="closeModal()">OK</button>
        </div>
    </div>

    <script>
        function toggleDropdown() {
            var menu = document.getElementById("dropdownMenu");
            menu.style.display = menu.style.display === "block" ? "none" : "block";
        }

        window.addEventListener("click", function(e) {
            const dropdown = document.getElementById("dropdownMenu");
            const button = document.querySelector(".dropdown button");
            if (dropdown && button && !button.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.style.display = "none";
            }
        });

        function showModal(title, message) {
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalMessage').textContent = message;
            document.getElementById('messageModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('messageModal').style.display = 'none';
        }
    </script>
</body>
</html>