<?php

include("database.php");
session_start(); // Start a session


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
// Prepare and execute a SQL query to get all violation records of this user
$sql = "SELECT date, violation, gate, plate_no, fine, status 
        FROM violation_records
        WHERE name_of_offenders = ? AND user_id = ?
        ORDER BY date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $display_name, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$violation_records = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $violation_records[] = $row;
    }
}
$stmt->close();






$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Violation Records</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');
  body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: #f0f3f7;
    color: #333;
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
  .dropdown button {
    display: flex;
    align-items: center;
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    font-size: 14px;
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
  main {
    max-width: 900px;
    margin: 2rem auto;
    padding: 0 1rem;
  }
  .search-container {
    margin-bottom: 1rem;
    text-align: right;
  }
  .search-container input {
    padding: 0.5rem 1rem;
    border: 2px solid #3f51b5;
    border-radius: 25px;
    width: 250px;
    font-size: 1rem;
    transition: border-color 0.3s ease;
  }
  .search-container input:focus {
    outline: none;
    border-color: #1a237e;
  }
  table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    border-radius: 8px;
    overflow: hidden;
  }
  thead {
    background: #003366;
    color: #fff;
  }
  th, td {
    padding: 0.75rem 1.2rem;
    text-align: left;
    cursor: default;
    user-select: none;
  }
  th {
    font-weight: 600;
    font-size: 1rem;
    position: relative;
  }
  th.sortable:hover {
    cursor: pointer;
    background: #303f9f;
  }
  th .sort-arrow {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    font-size: 0.8rem;
    opacity: 0.5;
    transition: opacity 0.2s ease;
  }
  th.sortable:hover .sort-arrow {
    opacity: 1;
  }
  tbody tr {
    border-bottom: 1px solid #ddd;
    transition: background-color 0.25s ease;
  }
  tbody tr:hover {
    background: #e8eaf6;
  }
  td.fine {
    color: #c62828;
    font-weight: 600;
  }
  .unpaid {
    color: #c62828;
    font-weight: 600;
  }
  .paid {
    color: #2e7d32;
    font-weight: 600;
  }
  @media (max-width: 600px) {
    th, td {
      padding: 0.5rem 0.7rem;
      font-size: 0.9rem;
    }
    .search-container input {
      width: 100%;
      box-sizing: border-box;
    }
  }
</style>
</head>
<body>
<header class="header">
    <div class="logo">
      <img src="al.png" alt="Logo" />
      <a href="UI.php" style="color: white; text-decoration: none;">
      <div class="logo-text">AFPOVAI</div>
    </a>
    </div>
    <div class="right-section">
      <div class="dropdown">
        <button onclick="toggleDropdown()">
          <span><?php echo $display_name;?></span>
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
<main>
  <div class="search-container">
    <input type="text" id="searchInput" placeholder="Search violations..." aria-label="Search violations" />
  </div>
  <table id="violationTable" aria-describedby="violationRecordsCaption" role="table">
    <caption id="violationRecordsCaption" style="text-align:left; margin-bottom: 1rem; font-weight:600; font-size:1.1rem; color:#555;">List of your violation records</caption>
    <thead>
  <tr>
    <th>Date</th>
    <th>Violation</th>
    <th>Gate</th>
    <th>Plate No</th>
    <th>Fine</th>
    <th>Status</th>
  </tr>
</thead>
<tbody>
  <?php if (!empty($violation_records)): ?>
    <?php foreach ($violation_records as $record): ?>
      <tr>
        <td><?= htmlspecialchars($record['date']) ?></td>
        <td><?= htmlspecialchars($record['violation']) ?></td>
        <td><?= htmlspecialchars($record['gate']) ?></td>
        <td><?= htmlspecialchars($record['plate_no']) ?></td>
        <td><?= htmlspecialchars($record['fine']) ?></td>
        <td class="<?= strtolower(htmlspecialchars($record['status'])) ?>">
          <?= htmlspecialchars($record['status']) ?>
        </td>
      </tr>
    <?php endforeach; ?>
  <?php else: ?>
    <tr>
      <td colspan="5" style="text-align:center;">No violation records found.</td>
    </tr>
  <?php endif; ?>
</tbody>

  </table>
</main>
<script>
  (() => {
    const table = document.getElementById('violationTable');
    const tbody = table.querySelector('tbody');
    const headers = table.querySelectorAll('th.sortable');
    let sortDirection = {};
    headers.forEach(h => (sortDirection[h.dataset.column] = 'asc'));

    function compareRows(a, b, column) {
      let valA = a.querySelector(`td[data-label="${column.charAt(0).toUpperCase() + column.slice(1).replace('_', ' ')}"]`).textContent.trim();
      let valB = b.querySelector(`td[data-label="${column.charAt(0).toUpperCase() + column.slice(1).replace('_', ' ')}"]`).textContent.trim();

      if (column === 'date') {
        valA = new Date(valA);
        valB = new Date(valB);
      } else if (column === 'fine') {
        valA = parseFloat(valA) || 0;
        valB = parseFloat(valB) || 0;
      } else {
        valA = valA.toLowerCase();
        valB = valB.toLowerCase();
      }

      if (valA < valB) return -1;
      if (valA > valB) return 1;
      return 0;
    }

    function sortTable(column) {
      const rows = Array.from(tbody.querySelectorAll('tr'));
      const direction = sortDirection[column];
      rows.sort((a, b) => {
        const comp = compareRows(a, b, column);
        return direction === 'asc' ? comp : -comp;
      });
      rows.forEach(row => tbody.appendChild(row));
      sortDirection[column] = direction === 'asc' ? 'desc' : 'asc';
    }

    headers.forEach(header => {
      header.addEventListener('click', () => {
        sortTable(header.dataset.column);
      });
    });

    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('input', () => {
      const query = searchInput.value.toLowerCase().trim();
      const rows = tbody.querySelectorAll('tr');
      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
      });
    });
  })();
</script>
<script>
  function toggleDropdown() {
    var menu = document.getElementById("dropdownMenu");
    menu.style.display = menu.style.display === "block" ? "none" : "block";
  }

  window.addEventListener("click", function(e) {
    const dropdown = document.getElementById("dropdownMenu");
    const button = document.querySelector(".dropdown button");
    if (!button.contains(e.target) && !dropdown.contains(e.target)) {
      dropdown.style.display = "none";
    }
  });
</script>

</body>
</html>
