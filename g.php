<?php
session_start();
include("database.php");

// ✅ Helper function to generate unique Sticker No.
function generateUniqueStickerNo($conn) {
    do {
        $randomNumber = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $stickerNo = "STK-" . $randomNumber;

        $check = $conn->prepare("SELECT COUNT(*) FROM vehicle_sticker WHERE sticker_no = ?");
        $check->bind_param("s", $stickerNo);
        $check->execute();
        $check->bind_result($count);
        $check->fetch();
        $check->close();
    } while ($count > 0);

    return $stickerNo;
}

// ✅ Handle insert (from modal form)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (isset($_POST['action']) && $_POST['action'] === 'add') {

    $status        = $_POST['status'];
    $request_no    = $_POST['id'];
    $applicant     = $_POST['name'];
    $address       = $_POST['address'];
    $phase         = $_POST['phase'];
    $lot           = $_POST['lot'];
    $vehicle       = $_POST['vehicle'];
    $plateno       = $_POST['plateno'];
    $stickercolor  = $_POST['stickercolor'];
    $dateissued    = $_POST['dateissued'];
    $expiration    = $_POST['expiration'];
    $remarks       = $_POST['remarks'];
    $stickerno     = !empty($_POST['stickerno']) ? $_POST['stickerno'] : generateUniqueStickerNo($conn); // ✅ auto-generate if empty

    $stmt = $conn->prepare("INSERT INTO vehicle_sticker (status, request_no, applicant, address, phase, lot, vehicle, plateno, stickercolor, dateissued, expiration, remarks, sticker_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssssss", $status, $request_no, $applicant, $address, $phase, $lot, $vehicle, $plateno, $stickercolor, $dateissued, $expiration, $remarks, $stickerno);
    $stmt->execute();
    $stmt->close();

    header("Location: vsu.php");
    exit();
  }

  // ✅ Handle update (edit)
  if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id            = $_POST['edit_id'];
    $status        = $_POST['status'];
    $request_no    = $_POST['id'];
    $applicant     = $_POST['name'];
    $address       = $_POST['address'];
    $phase         = $_POST['phase'];
    $lot           = $_POST['lot'];
    $vehicle       = $_POST['vehicle'];
    $plateno       = $_POST['plateno'];
    $stickercolor  = $_POST['stickercolor'];
    $dateissued    = $_POST['dateissued'];
    $expiration    = $_POST['expiration'];
    $remarks       = $_POST['remarks'];
    $stickerno     = !empty($_POST['stickerno']) ? $_POST['stickerno'] : generateUniqueStickerNo($conn); // ✅ auto-generate if empty

    $stmt = $conn->prepare("UPDATE vehicle_sticker SET status=?, request_no=?, applicant=?, address=?, phase=?, lot=?, vehicle=?, plateno=?, stickercolor=?, dateissued=?, expiration=?, remarks=?, sticker_no=? WHERE id=?");
    $stmt->bind_param("sssssssssssssi", $status, $request_no, $applicant, $address, $phase, $lot, $vehicle, $plateno, $stickercolor, $dateissued, $expiration, $remarks, $stickerno, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: vsu.php");
    exit();
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vehicle Sticker Management</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
  <!-- Your existing table, modals, forms remain unchanged -->

  <!-- Example Sticker No. field with Generate button -->
  <div class="flex-1">
    <label class="block text-sm">Sticker No.</label>
    <div class="flex gap-2">
      <input type="text" name="stickerno" id="stickerno" class="w-full border px-2 py-1 rounded" required>
      <button type="button" onclick="generateStickerNo()" class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700">Generate</button>
    </div>
  </div>

  <script>
    function generateStickerNo() {
      fetch("generate_sticker.php")
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            document.getElementById('stickerno').value = data.sticker_no;
          } else {
            alert("Failed to generate Sticker No.");
          }
        })
        .catch(err => console.error(err));
    }
  </script>
</body>
</html>
