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

// get selected date or default to today
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// ---------- LOGBOOK ----------
$logbook_stmt = $conn->prepare("SELECT * FROM logbook WHERE DATE(date_time) = ?");
$logbook_stmt->bind_param("s", $date);
$logbook_stmt->execute();
$logbook = $logbook_stmt->get_result();

// ---------- VEHICLE STICKER ----------
$sticker_stmt = $conn->prepare("SELECT * FROM vehicle_sticker WHERE DATE(dateapply) = ?");
$sticker_stmt->bind_param("s", $date);
$sticker_stmt->execute();
$sticker = $sticker_stmt->get_result();

// ---------- GATE PASS ----------
$gatepass_stmt = $conn->prepare("SELECT * FROM vehicle_pass WHERE DATE(date_approved) = ?");
$gatepass_stmt->bind_param("s", $date);
$gatepass_stmt->execute();
$gatepass = $gatepass_stmt->get_result();

// ---------- VIOLATIONS ----------
$violation_stmt = $conn->prepare("SELECT * FROM violation_records WHERE DATE(date) = ?");
$violation_stmt->bind_param("s", $date);
$violation_stmt->execute();
$violation = $violation_stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Daily Report with Sidebar</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @media print {
      body {
        font-family: "Segoe UI", Tahoma, sans-serif;
        margin: 20mm;
      }

      h1, h2 {
        text-align: center;
        margin: 0 0 10px 0;
        font-weight: bold;
      }

      h2 {
        margin-top: 40px;
        page-break-before: always;
      }
      h2:first-of-type {
        page-break-before: auto;
      }

      table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
      }

      th, td {
        border: 1px solid #333;
        padding: 8px;
        text-align: left;
        font-size: 14px;
      }

      th {
        background: #f2f2f2;
        font-weight: bold;
      }

      @page {
        size: A4;
        margin: 20mm;
      }

      header {
        text-align: center;
        border-bottom: 2px solid black;
        padding: 5px;
        margin-bottom: 20px;
      }

      footer {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        text-align: center;
        font-size: 12px;
        border-top: 1px solid #aaa;
        padding: 5px;
      }

      .page-break {
        page-break-before: always;
      }
    }
  </style>
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">
  <aside class="w-55 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
      <br><br><br>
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
<br><br><br>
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
   <div id="reportSection" class="max-w-5xl mx-auto bg-white p-8 shadow rounded">
     <div class="flex justify-between items-center mb-6">
       <h1 class="text-2xl font-bold">Daily Report Generator</h1>
       <button onclick="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Download Report</button>
     </div>

    <form method="get" action="" class="mb-6">
      <label for="date" class="font-semibold">Select Date:</label>
      <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($date); ?>" class="border rounded p-1">
      <button type="submit" class="bg-blue-500 text-white px-4 py-1 rounded">Generate</button>
    </form>

    <!-- LOGBOOK -->
    <header><h1>AFPOVAI Daily Report</h1></header>
    <div id="logbook-section">
      <h2 class="text-xl font-bold mb-2">🚗 Vehicle Logbook Entries</h2>
      <table class="min-w-full border-collapse border border-gray-300 mb-8">
        <thead class="bg-gray-200">
          <tr>
            <th class="border p-2">Name</th>
            <th class="border p-2">Purpose</th>
            <th class="border p-2">Date/Time In</th>
            <th class="border p-2">Date/Time Out</th>
          </tr>
        </thead>
        <tbody>
          <?php if($logbook->num_rows>0): ?>
            <?php while($row=$logbook->fetch_assoc()): ?>
              <tr>
                <td class="border p-2"><?=htmlspecialchars($row['full_name'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['purpose'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['date_time'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['exit_time'])?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="text-center border p-2">No records</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- STICKER -->
    <div id="sticker-section" class="page-break">
      <h2 class="text-xl font-bold mb-2">👤 Sticker Applicants</h2>
      <table class="min-w-full border-collapse border border-gray-300 mb-8">
        <thead class="bg-gray-200">
          <tr>
            <th class="border p-2">Request No</th>
            <th class="border p-2">Name of Requesting</th>
            <th class="border p-2">Plate No</th>
          </tr>
        </thead>
        <tbody>
          <?php if($sticker->num_rows>0): ?>
            <?php while($row=$sticker->fetch_assoc()): ?>
              <tr>
                <td class="border p-2"><?=htmlspecialchars($row['request_no'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['applicant_name'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['vehicle_plate_no'])?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-center border p-2">No records</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- GATEPASS -->
    <div id="gatepass-section" class="page-break">
      <h2 class="text-xl font-bold mb-2">🚪 Gate Passes Issued</h2>
      <table class="min-w-full border-collapse border border-gray-300 mb-8">
        <thead class="bg-gray-200">
          <tr>
            <th class="border p-2">Request No</th>
            <th class="border p-2">Purpose</th>
            <th class="border p-2">Plate No</th>
            <th class="border p-2">Name of Requesting</th>
            <th class="border p-2">Date Issued</th>
          </tr>
        </thead>
        <tbody>
          <?php if($gatepass->num_rows>0): ?>
            <?php while($row=$gatepass->fetch_assoc()): ?>
              <tr>
                <td class="border p-2"><?=htmlspecialchars($row['request_no'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['purpose'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['plate_no'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['name_of_requesting'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['date_requested'])?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-center border p-2">No records</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- VIOLATIONS -->
    <div id="violation-section" class="page-break">
      <h2 class="text-xl font-bold mb-2">⚠️ Violations</h2>
      <table class="min-w-full border-collapse border border-gray-300 mb-8">
        <thead class="bg-gray-200">
          <tr>
            <th class="border p-2">Offender</th>
            <th class="border p-2">Plate No</th>
            <th class="border p-2">Violation</th>
            <th class="border p-2">Gate</th>
            <th class="border p-2">Date</th>
            <th class="border p-2">Reported By</th>
            <th class="border p-2">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if($violation->num_rows>0): ?>
            <?php while($row=$violation->fetch_assoc()): ?>
              <tr>
                <td class="border p-2"><?=htmlspecialchars($row['name_of_offenders'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['plate_no'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['violation'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['gate'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['date'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['reported_by'])?></td>
                <td class="border p-2"><?=htmlspecialchars($row['status'])?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="8" class="text-center border p-2">No records</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <footer>
  Generated by AFPOVAI System | Report Date: <?php echo htmlspecialchars($date); ?> | Generated On: <?php echo date("Y-m-d"); ?>
</footer>

  </div>
 </main>
</div>

<!-- Modal -->
<div id="reportModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
  <div class="bg-white rounded-lg p-6 shadow-lg w-96">
    <h2 class="text-lg font-bold mb-4">Select Report to Download</h2>
    <div class="space-y-2">
      <button onclick="printSection('logbook-section')" class="w-full bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">🚗 Logbook</button>
      <button onclick="printSection('sticker-section')" class="w-full bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">👤 Sticker Applicants</button>
      <button onclick="printSection('gatepass-section')" class="w-full bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">🚪 Gate Passes</button>
      <button onclick="printSection('violation-section')" class="w-full bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">⚠️ Violations</button>
      <button onclick="printAllReports()" class="w-full bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">📄 All Reports</button>
    </div>
    <div class="mt-4 text-right">
      <button onclick="closeModal()" class="text-gray-600 hover:text-gray-800">Cancel</button>
    </div>
  </div>
</div>

<script>
function openModal(){
  document.getElementById('reportModal').classList.remove('hidden');
}
function closeModal(){
  document.getElementById('reportModal').classList.add('hidden');
}

function printSection(id){
  closeModal();
  const section=document.getElementById(id);
  if(!section){alert('Section not found');return;}
  
  const win=window.open('','Print','height=800,width=800');
  win.document.write('<html><head><title>Print</title>');
  win.document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
  win.document.write(`
  <style>
    @media print {
      body { font-family:"Segoe UI", Tahoma, sans-serif; margin:20mm; }
      h1,h2 { text-align:center; margin-bottom:10px; font-weight:bold; }
      h2 { margin-top:40px; page-break-before:always; }
      h2:first-of-type { page-break-before:auto; }
      table { width:100%; border-collapse:collapse; margin-top:15px; }
      th,td { border:1px solid #333; padding:8px; text-align:left; font-size:14px; }
      th { background:#f2f2f2; font-weight:bold; }
      @page { size:A4; margin:20mm; }
      header { text-align:center; border-bottom:2px solid black; padding:5px; margin-bottom:20px; }
      footer { position:fixed; bottom:0; left:0; right:0; text-align:center; font-size:12px; border-top:1px solid #aaa; padding:5px; }
      .page-break { page-break-before: always; }
    }
  </style>
`);

  win.document.write('</head><body class="p-6">');
  win.document.write('<header><h1>AFPOVAI Daily Report</h1></header>');
  win.document.write(section.outerHTML);
  win.document.write('<footer>Generated by AFPOVAI System | <?php echo date("Y-m-d"); ?></footer>');

  win.document.write('</body></html>');
  win.document.close();
  win.focus();
  win.print();
  win.close();
}

function printAllReports(){
  closeModal();
  const logbook=document.getElementById('logbook-section');
  const sticker=document.getElementById('sticker-section');
  const gatepass=document.getElementById('gatepass-section');
  const violation=document.getElementById('violation-section');

  const win=window.open('','Print','height=800,width=800');
  win.document.write('<html><head><title>Print</title>');
  win.document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
  win.document.write(`
  <style>
    @media print {
      body { font-family:"Segoe UI", Tahoma, sans-serif; margin:20mm; }
      h1,h2 { text-align:center; margin-bottom:10px; font-weight:bold; }
      h2 { margin-top:40px; page-break-before:always; }
      h2:first-of-type { page-break-before:auto; }
      table { width:100%; border-collapse:collapse; margin-top:15px; }
      th,td { border:1px solid #333; padding:8px; text-align:left; font-size:14px; }
      th { background:#f2f2f2; font-weight:bold; }
      @page { size:A4; margin:20mm; }
      header { text-align:center; border-bottom:2px solid black; padding:5px; margin-bottom:20px; }
      footer { position:fixed; bottom:0; left:0; right:0; text-align:center; font-size:12px; border-top:1px solid #aaa; padding:5px; }
      .page-break { page-break-before: always; }
    }
  </style>
`);

  win.document.write('</head><body class="p-6">');
  win.document.write('<header><h1>AFPOVAI Daily Report</h1></header>');
  if (logbook) win.document.write(logbook.outerHTML);
  if (sticker) win.document.write(sticker.outerHTML);
  if (gatepass) win.document.write(gatepass.outerHTML);
  if (violation) win.document.write(violation.outerHTML);
 win.document.write('<footer>Generated by AFPOVAI System | Report Date: <?php echo htmlspecialchars($date); ?> | Generated On: <?php echo date("Y-m-d"); ?></footer>');

  win.document.write('</body></html>');
  win.document.close();
  win.focus();
  win.print();
  win.close();
}
</script>

</body>
</html>
