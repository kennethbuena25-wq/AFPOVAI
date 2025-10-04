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


// Comp
$sql_complete = "SELECT COUNT(*) AS sticks_completed 
              FROM vehicle_sticker 
              WHERE status = 'Approved'"; 
$result_complete = $conn->query($sql_complete);
$sticks_completed = 0;

if ($result_complete && $result_complete->num_rows > 0) {
    $row_today = $result_complete->fetch_assoc();
    $sticks_completed = $row_today['sticks_completed'];
}

// Count today's new applications
$sql_today = "SELECT COUNT(*) AS today_applications 
              FROM vehicle_sticker 
              WHERE DATE(dateapply) = CURDATE()"; 
$result_today = $conn->query($sql_today);
$today_applications = 0;

if ($result_today && $result_today->num_rows > 0) {
    $row_today = $result_today->fetch_assoc();
    $today_applications = $row_today['today_applications'];
}
// gp app
$sql_today_gp = "SELECT COUNT(*) AS today_applications_gp 
              FROM vehicle_pass 
              WHERE DATE(date_approved) = CURDATE()"; 
$result_today_gp = $conn->query($sql_today_gp);
$today_applications_gp = 0;

if ($result_today_gp && $result_today_gp->num_rows > 0) {
    $row_today = $result_today_gp->fetch_assoc();
    $today_applications_gp = $row_today['today_applications_gp'];
}

//user

$sqp_pendingaccs = "SELECT COUNT(*) AS pending_accs 
              FROM accounts 
              WHERE status = 'pending for verification'"; 
$result_pending_accs = $conn->query($sqp_pendingaccs);
$pending_accs = 0;

if ($result_pending_accs && $result_pending_accs->num_rows > 0) {
    $row_today = $result_pending_accs->fetch_assoc();
    $pending_accs = $row_today['pending_accs'];
}

//sticker ap pend

$sql_pending_sticks = "SELECT COUNT(*) AS pending_sticks 
              FROM vehicle_sticker 
              WHERE status = 'Pending'"; 
$result_pending_sticks = $conn->query($sql_pending_sticks);
$pending_sticks = 0;

if ($result_pending_sticks && $result_pending_sticks->num_rows > 0) {
    $row_today = $result_pending_sticks->fetch_assoc();
    $pending_sticks = $row_today['pending_sticks'];
}
// Get counts of applications grouped by phase
$sql_phase_counts = "SELECT phase, COUNT(*) as total FROM vehicle_sticker GROUP BY phase";
$result_phase_counts = $conn->query($sql_phase_counts);

// Prepare arrays for labels and data
$phases = [];
$phase_counts = [];

if ($result_phase_counts && $result_phase_counts->num_rows > 0) {
    while ($row = $result_phase_counts->fetch_assoc()) {
        $phases[] = $row['phase'];
        $phase_counts[] = $row['total'];
    }
}

// Convert PHP arrays to JSON for JavaScript
$phases_json = json_encode($phases);
$phase_counts_json = json_encode($phase_counts);

?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">

<!-- Sidebar -->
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



    <!-- Main Content -->
    <main class="flex-1 p-8 space-y-12">

<div class="flex justify-end items-center mt-4 px-4 relative">
    <div class="relative">
      <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-gray-800 font-semibold hover:text-blue-600 focus:outline-none">
        <span>Hi, <?php echo $display_name; ?></span>
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </button>

      <div id="dropdownMenu" class="absolute right-0 mt-2 w-48 bg-white border border-gray-200 rounded shadow-md hidden z-50">
        <a href="#" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Account Settings</a>
        <a href="hp.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Logout</a>
      </div>
    </div>
</div>


  <!-- Notifications Section -->
  <section id="notifications">
    <h3 class="text-xl font-semibold mb-4">Recent Notifications</h3>
    <div class="bg-white shadow p-4 rounded space-y-2">

    <!-- blue -->
      <div class="flex items-start bg-blue-50 border-l-4 border-blue-400 p-4 rounded">
  <svg class="h-5 w-5 text-blue-500 mt-1 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
    stroke="currentColor">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
      d="M13 16h-1v-4h-1m1-4h.01M12 20.5a8.5 8.5 0 100-17 8.5 8.5 0 000 17z" />
  </svg>
  <p class="text-sm text-gray-700">
    <?php if ($today_applications > 0): ?>
      <?= $today_applications ?> new application<?= $today_applications > 1 ? 's' : '' ?> received today.
    <?php else: ?>
      No new applications received today.
    <?php endif; ?>

  </p>
</div>

<!-- green -->
      <div class="flex items-start bg-green-50 border-l-4 border-green-400 p-4 rounded">
        <svg class="h-5 w-5 text-green-500 mt-1 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
          stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M5 13l4 4L19 7" />
        </svg>
        <p class="text-sm text-gray-700">
          <?php if ($today_applications > 0): ?>
          <?= $today_applications_gp ?> Gate Pass/es<?= $today_applications_gp > 1? '' : '' ?> approved successfully today.
      <?php else: ?>
      No gatepass approved yet.
    <?php endif; ?>

  </p>
</div>

<!-- yellow -->
 
      <div class="flex items-start bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
        <svg class="h-5 w-5 text-yellow-500 mt-1 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
          stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M13 16h-1v-4h-1m1-4h.01M12 20.5a8.5 8.5 0 100-17 8.5 8.5 0 000 17z" />
        </svg>
        <p class="text-sm text-gray-700">
          <?php if ($today_applications > 0): ?>
          <?= $pending_accs ?> User account/s<?= $pending_accs > 1? '/es' : '' ?> waiting for approval.
      <?php else: ?>
      No new accounts
    <?php endif; ?>
        
        </p>
      </div>


    </div>



  </section>

<section id="stickers">
  <div class="flex flex-col md:flex-row gap-6">
    
    <!-- Pie Chart Container -->
    <div class="flex-1 bg-white shadow p-4 rounded">
      <h4 class="text-lg font-semibold mb-4">Vehicle Sticker Applications</h4>
      <canvas id="stickerChart" width="384" height="384"></canvas>
    </div>

    <!-- Summary Container -->
    <div class="flex-1 bg-white shadow p-4 rounded">
      <h4 class="text-lg font-semibold mb-2">Summary Overview</h4>
      <p class="text-sm text-gray-500 mb-4">As of <span id="summaryDate"></span></p>
      
      <div class="space-y-4">
        <div class="bg-blue-50 border-l-4 border-blue-400 p-4 rounded">
          <p class="text-sm text-gray-700">
            <strong>Completed Vehicle Stickers:</strong> <?php echo $sticks_completed; ?>
          </p>
        </div>

        <div class="bg-green-50 border-l-4 border-green-400 p-4 rounded">
          <p class="text-sm text-gray-700">
            <strong>Permits Issued:</strong> <?php echo $today_applications_gp; ?>
          </p>
        </div>

        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded">
          <p class="text-sm text-gray-700">
            <strong>Pending Applications:</strong> <?php echo $pending_sticks; ?>
          </p>
        </div>

	<div class="bg-red-50 border-l-4 border-red-400 p-4 rounded">
      <p class="text-sm text-gray-700">
        <strong>Pending Accounts:</strong> <?php echo $pending_accs; ?>
      </p>
    </div>

      </div>
    </div>

  </div>
</section>






</main>


<script>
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
</script>

<script>

  const dateElement = document.getElementById('summaryDate');
  const today = new Date();
  const options = { year: 'numeric', month: 'long', day: 'numeric' };
  dateElement.textContent = today.toLocaleDateString(undefined, options);
</script>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
  const ctx = document.getElementById('stickerChart').getContext('2d');
  const stickerChart = new Chart(ctx, {
    type: 'pie',
    data: {
      labels: <?php echo $phases_json; ?>,
      datasets: [{
        label: 'Sticker Applications',
        data: <?php echo $phase_counts_json; ?>,
        backgroundColor: [
          'rgba(59, 130, 246, 0.7)',
          'rgba(16, 185, 129, 0.7)',
          'rgba(234, 179, 8, 0.7)',
          'rgba(239, 68, 68, 0.7)',
          'rgba(139, 69, 19, 0.7)',
          'rgba(132, 204, 22, 0.7)',
          'rgba(192, 38, 211, 0.7)'
        ],
        borderColor: [
          'rgba(59, 130, 246, 1)',
          'rgba(16, 185, 129, 1)',
          'rgba(234, 179, 8, 1)',
          'rgba(239, 68, 68, 1)',
          'rgba(139, 69, 19, 1)',
          'rgba(132, 204, 22, 1)',
          'rgba(192, 38, 211, 1)'
        ],
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      plugins: {
        legend: {
          position: 'bottom'
        },
        title: {
          display: true,
          text: 'Vehicle Sticker Applications by Phase'
        }
      }
    }
  });
</script>


</body>
</html>
