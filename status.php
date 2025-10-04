<?php
session_start();
include("database.php");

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


// initialise result vars
$request_no = "";
$request_date = "";
$remarks ="";
$status = "";
$status_color = "";
$hasResult = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['requestId'])) {
    $req = mysqli_real_escape_string($conn, $_POST['requestId']);

    // adjust column names if needed (dateapply vs dataapply)
    $sql = "SELECT request_no, dateapply AS request_date, remarks, status 
        FROM vehicle_sticker 
        WHERE request_no = '$req'";

    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) { 
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // format date
        $row['request_date'] = !empty($row['request_date']) ? date('M d, Y', strtotime($row['request_date'])) : '';

        // pick status color
        $lc = strtolower($row['status']);
        if ($lc === 'pending') $row['status_color'] = 'bg-yellow-500';
        elseif ($lc === 'approved') $row['status_color'] = 'bg-green-500';
        elseif ($lc === 'rejected') $row['status_color'] = 'bg-red-500';
        else $row['status_color'] = 'bg-gray-500';

        $rows[] = $row;
    }
    $hasResult = true;
} else {
    $hasResult = false;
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

<h2 class="text-center text-xl font-bold mt-10">Vehicle Sticker Status</h2>

<div class="form-container flex justify-center mt-10">
  <div class="form-box bg-white shadow-md p-6 rounded-lg w-full max-w-md">
    <form method="post">
      <label for="requestId" class="block text-gray-700 font-semibold mb-2">Enter Request ID</label>
      <div class="flex items-center mb-4">
        <input type="text" name="requestId" id="requestId" value="<?php echo isset($_POST['requestId'])?htmlspecialchars($_POST['requestId']):''; ?>" class="w-full border border-gray-300 px-4 py-2 rounded-r focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Enter ID">
      </div>
      <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">Check Status</button>
    </form>
  </div>
</div>

<?php if ($_SERVER['REQUEST_METHOD'] === 'POST') : ?>
  <?php if ($hasResult): ?>
    <div id="statusResult" class="flex justify-center mt-8">
      <div class="w-full max-w-2xl">
        <table class="w-full bg-white shadow-md rounded-lg overflow-hidden">
          <thead>
            <tr class="bg-gray-200 text-left text-sm font-semibold text-gray-700">
              <th class="px-6 py-3">Request ID</th>
              <th class="px-6 py-3">Request Date</th>
              <th class="px-6 py-3">Remarks</th>
              <th class="px-6 py-3">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
<tr class="border-t text-gray-700 text-sm">
  <td class="px-6 py-3"><?php echo htmlspecialchars($r['request_no']); ?></td>
  <td class="px-6 py-3"><?php echo htmlspecialchars($r['request_date']); ?></td>
  <td class="px-6 py-3"><?php echo htmlspecialchars($r['remarks']); ?></td>
  <td class="px-6 py-3">
    <span class="px-3 py-1 rounded-full text-white text-xs <?php echo $r['status_color']; ?>">
      <?php echo htmlspecialchars($r['status']); ?>
    </span>
  </td>
</tr>
<?php endforeach; ?>

          </tbody>
        </table>
      </div>
    </div>
  <?php else: ?>
    <p class="text-center mt-6 text-red-500">No record found for this Request ID.</p>
  <?php endif; ?>
<?php endif; ?>

</body>
</html>
