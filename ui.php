<?php
session_start(); // Starts a new session or resumes an existing one.

include ("database.php"); // Include your database connection file.

// Check if the user is logged in (i.e., if user_id is set in session)
if (!isset($_SESSION['user_id'])) {
    // If not logged in, redirect to the login page
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id']; // Get the logged-in user's ID from the session.

$user_data = null; // Initialize user data variable

// Fetch user data from the database
// *** UPDATED: Added uid to the SELECT statement ***
$stmt = $conn->prepare("SELECT uid, fullname, type, classification, address, phase, phonenumber, picture FROM accounts WHERE uid = ?");
$stmt->bind_param("i", $user_id); // Bind user_id as an integer.
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user_data = $result->fetch_assoc(); // Fetch the user's data.
} else {
    // User not found in database, even though session ID exists (shouldn't happen normally)
    // Invalidate session and redirect to login
    session_unset();
    session_destroy();
    header("Location: login.php?error=user_not_found");
    exit;
}

$stmt->close(); 

// --- Fetch announcements for this user ---
$announcements = [];
$stmt_ann = $conn->prepare("
    SELECT announcement 
    FROM announcements 
    WHERE status = 'POSTED' 
      AND (for_who = 'USER' OR for_who = 'EVERYONE')
    
");
$stmt_ann->execute();
$result_ann = $stmt_ann->get_result();

while ($row = $result_ann->fetch_assoc()) {
    $announcements[] = $row['announcement'];
}

$stmt_ann->close();
$conn->close(); // Close DB after all queries

// Prepare display variables
$user_id_raw = $user_data['uid'] ?? 0; // Get the raw UID
$display_name = htmlspecialchars($user_data['fullname'] ?? 'User');
$display_type = htmlspecialchars($user_data['type'] ?? '');
$display_classification = htmlspecialchars($user_data['classification'] ?? '');
$display_address = htmlspecialchars($user_data['address'] ?? '');
$display_phase = htmlspecialchars($user_data['phase'] ?? '');
$display_phonenumber = htmlspecialchars($user_data['phonenumber'] ?? '');
$profile_picture_path = htmlspecialchars($user_data['picture'] ?? '');

// --- NEW LOGIC FOR FORMATTED UID ---
$classification_for_prefix = strtolower($display_classification);
$prefix = ($classification_for_prefix === 'resident') ? 'AFPOVAI-R-' : 'AFPOVAI-NR-';
// Format UID with 6 leading zeros
$formatted_uid = $prefix . str_pad($user_id_raw, 6, '0', STR_PAD_LEFT);
// ------------------------------------

// Construct full address string
$full_address = $display_address;
if (!empty($display_phase) && $display_phase !== 'N/A') {
    $full_address .= " Phase " . $display_phase . " AFPOVAI";
} else {
    $full_address .= " AFPOVAI"; // Still include AFPOVAI if phase is N/A or empty
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>User Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif; /* Changed to Inter */
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 20px;
            background-color: #003366;
            color: white;
            border-radius: 0 0 8px 8px; /* Rounded bottom corners for header */
        }
        .logo {
            display: flex;
            align-items: center;
        }
        .header img {
            height: 55px;
            margin-right: 12px;
            border-radius: 4px; /* Slightly rounded logo */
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
        .dropdown svg {
            margin-left: 5px;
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
            margin: 0;
            font-size: 28px; 
            color: #333;
        }
        
        /* New style for UID */
        .user-details .uid-text {
            margin: 2px 0 10px 0; /* Add some margin below the UID */
            font-size: 16px;
            font-weight: bold;
            
        }

        .user-details p {
            margin: 0; /* Add some margin below the UID */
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
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-1 w-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M19 9l-7 7-7-7" />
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
                src="<?php echo $profile_picture_path; ?>" 
                alt="Profile Photo"
                onerror="this.onerror=null;this.src='https://placehold.co/85x85/888/fff?text=No+Photo'; this.style.opacity='0.7'; this.style.filter='grayscale(100%)'; this.style.display='block';"
            />
            
            <div class="user-details">
                <h2><?php echo $display_name; ?></h2>
                <div class="uid-text"><?php echo $formatted_uid; ?></div>
                <p>
                    <?php echo $display_classification; ?> <br>
                    <?php echo $full_address; ?> <br>
                    <?php echo $display_phonenumber; ?>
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

        <a href="vsu.php" class="clickable-section">
            <h3>Vehicle Stickers</h3>
        </a>

        <a href="gate_pass.php" class="clickable-section">
            <h3>Gate Pass / Permit</h3>
        </a>

        <a href="UV.php" class="clickable-section">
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