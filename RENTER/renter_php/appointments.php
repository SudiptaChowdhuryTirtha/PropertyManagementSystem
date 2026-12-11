<?php
// Returns one renter's appointments.
// Called by renter.js:  renter_php/appointments.php?renter=Rahim
require "db.php";

$renter = isset($_GET["renter"]) ? trim($_GET["renter"]) : "";

$sql = "SELECT property_id, property, date, time, note, status
        FROM appointments WHERE renter = ? ORDER BY id";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $renter);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$list = [];
while ($row = mysqli_fetch_assoc($result)) {
  $row["property_id"] = (int) $row["property_id"];
  $list[] = $row;
}

echo json_encode(["ok" => true, "appointments" => $list]);
