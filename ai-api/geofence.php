<?php
include "../database/config.php";
/** @var mysqli $con */
$sql = "SELECT * FROM geofence WHERE 1 ORDER BY id DESC";
$result = mysqli_query($con, $sql);
$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

echo json_encode([
    "status" => true,
    "data" => $data
]);
?>