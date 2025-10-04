<?php
session_start();
include("database.php");
$requestId = $_GET['requestId'] ?? '';
$fullname  = $_SESSION['fullname'] ?? 'Applicant';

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Application Submitted</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body {
      font-family: Arial, sans-serif;
      background-color: #f9fafb;
      margin: 0;
      padding: 0;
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

    .notification {
      position: relative;
      cursor: pointer;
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

    main {
      display: flex;
      justify-content: center;
      padding: 2rem 1rem;
    }

    .message-box {
      background: #d1fae5; /* light green */
      padding: 2rem 3rem;
      border-radius: 0.5rem;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      max-width: 480px;
      width: 100%;
      color: #047857;
    }

    h1 {
      text-align: center;
      font-weight: bold;
      font-size: 1.5rem;
      margin-bottom: 1rem;
    }

    #messageText {
      text-align: left;
      margin-bottom: 1rem;
    }

    a {
      color: #047857;
      text-decoration: underline;
    }

    a:hover {
      color: #065f46;
    }
  </style>
</head>

<body>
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
      <div class="notification" onclick="alert('No new notifications')" title="Notifications">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>
        <span class="notification-count">0</span>
      </div>

      <div class="dropdown relative">
        <button onclick="toggleDropdown()" class="flex items-center text-white text-sm focus:outline-none" id="dropdownButton">
          <span><?php echo $display_name; ?></span>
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

<br> <br>


  <main>
    <div class="message-box">
      <h1 class="text-2xl font-bold mb-4"><strong>Application Successfully Submitted!</strong></h1>
      <p><strong>Request No:</strong> <?php echo htmlspecialchars($requestId); ?></p>
<p><strong>Applicant:</strong> <?php echo htmlspecialchars($fullname); ?></p>
<a href="status.php?requestId=<?php echo urlencode($requestId); ?>">Check Status</a>
      <p class="mb-4" id="messageText">
        Loading your submission details...
      </p>
     
    </div>
  </main>

  <script>
    function toggleDropdown() {
      const menu = document.getElementById('dropdownMenu');
      menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
    }

    // Parse requestId from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const requestId = urlParams.get('requestId');

    const messageEl = document.getElementById('messageText');

    if (requestId) {
      messageEl.innerHTML = `
        
        Once your request is approved, you will receive an appointment booking link from our admin agent.<br/>
        You can check the status of your request ID <a href="status.php?requestId=${requestId}" target="_blank">here</a>.
      `;
    } else {
      messageEl.textContent = 'Request ID not found. Please contact support.';
    }
  </script>
</body>
</html>
