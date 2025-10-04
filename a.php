<?php
session_start();
include("database.php");

// === Handle POST actions ===

// 1) Create new
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['announcementText']) && isset($_POST['new_for_who'])) {
    $announcement = trim($_POST['announcementText']);
    $for_who = $_POST['new_for_who'];
    if ($announcement !== '') {
        $stmt = $conn->prepare("INSERT INTO announcements (announcement, date_time, status, for_who) VALUES (?, NOW(), 'Not Posted', ?)");
        $stmt->bind_param("ss", $announcement, $for_who);
        $stmt->execute();
    }
    header("Location: a.php");
    exit();
}

// 2) Post
if (isset($_POST['post_id'])) {
    $id = intval($_POST['post_id']);
    $conn->query("UPDATE announcements SET status='Not Posted'");
    $stmt = $conn->prepare("UPDATE announcements SET status='Posted' WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: a.php");
    exit();
}

// 3) Update for_who
if (isset($_POST['announcement_id']) && isset($_POST['for_who'])) {
    $id = intval($_POST['announcement_id']);
    $for_who = $_POST['for_who'];
    $stmt = $conn->prepare("UPDATE announcements SET for_who=? WHERE id=?");
    $stmt->bind_param("si", $for_who, $id);
    $stmt->execute();
    header("Location: a.php");
    exit();
}

// 4) Edit text
if (isset($_POST['edit_id']) && isset($_POST['edit_text'])) {
    $id = intval($_POST['edit_id']);
    $text = trim($_POST['edit_text']);
    if ($text !== '') {
        $stmt = $conn->prepare("UPDATE announcements SET announcement=? WHERE id=?");
        $stmt->bind_param("si", $text, $id);
        $stmt->execute();
    }
    header("Location: a.php");
    exit();
}

// 5) Delete
if (isset($_POST['delete_id'])) {
    $id = intval($_POST['delete_id']);
    $stmt = $conn->prepare("DELETE FROM announcements WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: a.php");
    exit();
}

// Fetch
$result = $conn->query("SELECT * FROM announcements ORDER BY date_time DESC");
$announcements = [];
while ($row = $result->fetch_assoc()) {
    $announcements[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Announcement Board</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body { font-family: 'Montserrat', sans-serif; background: #121212; color: #eee; margin: 0; }
    header { background: #003366; padding: 1.5rem; text-align: center; }
    header h1 { margin: 0; font-weight: 700; font-size: 2rem; color: #ffffff; }
    #adminPanel { margin-bottom: 20px; padding: 15px; border: 1px solid #ccc; background-color: #f9f9f9; color: black; border-radius: 8px; width: 100%; max-width: 800px; }
    .announcement { border: 1px solid #007bff; background-color: #e9f5ff; padding: 10px; margin-bottom: 10px; color: black; border-radius: 8px; max-width: 600px; width: 100%; }
    .announcement time { font-size: 0.8em; color: #666; }
    .manage-table { background: white; color: black; border-radius: 6px; overflow: hidden; }
    .manage-table th, .manage-table td { padding: 8px 10px; border: 1px solid #d1d5db; }
    .manage-table thead { background: #f3f4f6; }
  </style>
  <script>
    function showEditForm(id, text) {
      const cell = document.getElementById("announcement-cell-" + id);
      cell.innerHTML = `
        <form method="POST" class="flex gap-2">
          <input type="hidden" name="edit_id" value="${id}">
          <input type="text" name="edit_text" value="${text}" class="border rounded px-2 py-1 w-full">
          <button type="submit" class="bg-yellow-500 text-white px-2 rounded hover:bg-yellow-700">Save</button>
          <button type="button" onclick="cancelEdit(${id}, '${text.replace(/'/g, "\\'")}')" class="bg-gray-500 text-white px-2 rounded hover:bg-gray-700">Cancel</button>
        </form>`;
    }
    function cancelEdit(id, text) {
      const cell = document.getElementById("announcement-cell-" + id);
      cell.innerText = text;
    }
  </script>
</head>
<body class="bg-gray-100 text-gray-800">

<div class="flex min-h-screen">
  <!-- Sidebar -->
  <aside class="w-55 bg-black text-white shadow-md p-6">
    <div class="flex items-center mb-8">
      <img src="al.png" alt="Logo" class="w-8 h-8 mr-2">
      <h2 class="text-2xl font-bold">AFPOVAI</h2>
    </div>
    <h2><strong>MAIN</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="AD.php" class="hover:text-blue-400">Dashboard</a>
      <a href="vp.php" class="hover:text-blue-400">Vehicle Pass</a>
      <a href="vs.php" class="hover:text-blue-400">Vehicle Sticker</a>
      <a href="vl.php" class="hover:text-blue-400">Vehicle Violation</a>
      <a href="ale.php" class="hover:text-blue-400">Vehicle Logbook</a>
      <a href="a.php" class="hover:text-blue-400">Announcements</a>
    </nav>
    <h2 class="mt-10"><strong>OTHERS</strong></h2><br>
    <nav class="flex flex-col gap-4">
      <a href="accounts.php" class="hover:text-blue-400">Accounts</a>
      <a href="MD.php" class="hover:text-blue-400">Master Data</a>
      <a href="vd.php" class="hover:text-blue-400">Vehicle Data</a>
      <a href="report.php" class="hover:text-blue-400">Reports</a>
    </nav>
  </aside>

  <!-- Main Content -->
  <div class="flex-1 flex flex-col">
    <header>
      <h1>Announcement Board</h1>
    </header>

    <main class="flex flex-col items-center justify-start p-6 gap-6">
      <!-- Create -->
      <section id="adminPanel">
        <h2 class="font-bold text-lg mb-2">Create New Announcement</h2>
        <form method="POST">
          <textarea name="announcementText" rows="4" class="w-full p-2 border rounded" placeholder="Write your announcement here..." required></textarea><br><br>
          <label class="font-semibold">For Who: </label>
          <select name="new_for_who" class="border rounded p-1" required>
            <option value="USER">USER</option>
            <option value="SECURITY">SECURITY</option>
            <option value="EVERYONE" selected>EVERYONE</option>
          </select><br><br>
          <button type="submit" class="bg-blue-600 hover:bg-blue-800 text-white py-1 px-4 rounded">Post Announcement</button>
        </form>

        <!-- Manage -->
        <div class="mt-6 w-full max-w-4xl">
          <h3 class="font-bold text-lg mb-2">Manage Announcements</h3>
          <table class="min-w-full border-collapse border border-gray-400 text-sm bg-white text-black rounded manage-table">
            <thead>
              <tr>
                <th>Announcement</th>
                <th>Date</th>
                <th>Status</th>
                <th>For Who</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($announcements as $a): ?>
              <tr>
                <td id="announcement-cell-<?= $a['id'] ?>"><?= htmlspecialchars($a['announcement']) ?></td>
                <td><?= $a['date_time'] ?></td>
                <td><?= $a['status'] ?></td>
                <td>
                  <form method="POST">
                    <input type="hidden" name="announcement_id" value="<?= $a['id'] ?>">
                    <select name="for_who" onchange="this.form.submit()" class="border rounded px-1">
                      <option value="USER" <?= $a['for_who']=='USER' ? 'selected' : '' ?>>USER</option>
                      <option value="SECURITY" <?= $a['for_who']=='SECURITY' ? 'selected' : '' ?>>SECURITY</option>
                      <option value="EVERYONE" <?= $a['for_who']=='EVERYONE' ? 'selected' : '' ?>>EVERYONE</option>
                    </select>
                  </form>
                </td>
                <td class="flex gap-2">
                  <?php if ($a['status'] === "Posted"): ?>
                    <span class="text-green-600 font-bold">Posted</span>
                  <?php else: ?>
                    <form method="POST">
                      <input type="hidden" name="post_id" value="<?= $a['id'] ?>">
                      <button type="submit" class="bg-green-600 text-white px-2 rounded hover:bg-green-800">Post</button>
                    </form>
                  <?php endif; ?>
                  <button onclick="showEditForm(<?= $a['id'] ?>, '<?= htmlspecialchars($a['announcement'], ENT_QUOTES) ?>')" class="bg-yellow-500 text-white px-2 rounded hover:bg-yellow-700">Edit</button>
                  <form method="POST" onsubmit="return confirm('Delete this announcement?');">
                    <input type="hidden" name="delete_id" value="<?= $a['id'] ?>">
                    <button type="submit" class="bg-red-600 text-white px-2 rounded hover:bg-red-800">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Display -->
      <div id="announcementsContainer" class="flex flex-col items-center w-full max-w-3xl">
        <h2 class="font-bold text-xl mb-4 text-black">Latest Announcements</h2>
        <?php
        $hasPosted = false;
        foreach ($announcements as $a) {
          if ($a['status'] === 'Posted') {
            $hasPosted = true;
            echo '<div class="announcement">';
            echo '<p>'.htmlspecialchars($a['announcement']).'</p>';
            echo '<time>Posted on: '.$a['date_time'].' | For: '.$a['for_who'].'</time>';
            echo '</div>';
          }
        }
        if (!$hasPosted) {
          echo '<div class="text-gray-600">No announcement posted yet.</div>';
        }
        ?>
      </div>
    </main>
  </div>
</div>

</body>
</html>
