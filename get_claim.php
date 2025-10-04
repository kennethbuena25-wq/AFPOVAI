<?php
include("database.php");

$claim_no = intval($_GET['claim_no'] ?? 0);

$response = [];

if ($claim_no > 0) {
    $sql = "SELECT plate_no, full_name, purpose, gate, security, date_time 
            FROM logbook 
            WHERE claim_no = ? AND id_returned = 0";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("i", $claim_no);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $response = $row;
        }
        $stmt->close();
    }
}

header("Content-Type: application/json");
echo json_encode($response);
?>