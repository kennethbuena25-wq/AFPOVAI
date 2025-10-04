<?php
include("database.php");

header('Content-Type: application/json'); // ✅ force JSON output

if (isset($_GET['uid'])) {
    $uid = intval($_GET['uid']);
    $stmt = $conn->prepare("SELECT fullname FROM accounts WHERE uid = ?");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo json_encode(["success" => true, "fullname" => $row['fullname']]);
    } else {
        echo json_encode(["success" => false]);
    }
    $stmt->close();
}
$conn->close();
?>
