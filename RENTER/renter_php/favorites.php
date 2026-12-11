<?php
// GET  favorites.php?renter=Rahim   -> list of saved property ids
// POST renter, property_id, action  -> action is "add" or "remove"
require "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $renter = trim($_POST["renter"] ?? "");
  $propertyId = (int) ($_POST["property_id"] ?? 0);
  $action = $_POST["action"] ?? "";

  if ($renter === "" || $propertyId <= 0) {
    echo json_encode(["ok" => false, "error" => "Missing renter or property."]);
    exit;
  }

  if ($action === "add") {
    $sql = "INSERT IGNORE INTO favorites (renter, property_id) VALUES (?, ?)";
  } else {
    $sql = "DELETE FROM favorites WHERE renter = ? AND property_id = ?";
  }
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "si", $renter, $propertyId);
  mysqli_stmt_execute($stmt);
  echo json_encode(["ok" => true]);
  exit;
}

$renter = isset($_GET["renter"]) ? trim($_GET["renter"]) : "";
$stmt = mysqli_prepare($conn, "SELECT property_id FROM favorites WHERE renter = ?");
mysqli_stmt_bind_param($stmt, "s", $renter);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$ids = [];
while ($row = mysqli_fetch_assoc($result)) {
  $ids[] = (int) $row["property_id"];
}

echo json_encode(["ok" => true, "favorites" => $ids]);
