<?php
// Saves a new appointment with status "Pending".
// Called by renter.js with POST: renter, property_id, property, date, time, note
require "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  echo json_encode(["ok" => false, "error" => "Use POST to book."]);
  exit;
}

$renter = trim($_POST["renter"] ?? "");
$propertyId = (int) ($_POST["property_id"] ?? 0);
$property = trim($_POST["property"] ?? "");
$date = trim($_POST["date"] ?? "");
$time = trim($_POST["time"] ?? "");
$note = trim($_POST["note"] ?? "");

// the same checks as renter.js, done again on the server
$error = "";
if ($renter === "") {
  $error = "Please log in first.";
} else if ($propertyId <= 0 || $property === "") {
  $error = "Please select a property.";
} else if ($date === "") {
  $error = "Please pick a date.";
} else if ($time === "") {
  $error = "Please pick a time.";
} else if (mb_strlen($note) > 100) {
  $error = "Note must be 100 characters or less.";
}

if ($error !== "") {
  echo json_encode(["ok" => false, "error" => $error]);
  exit;
}

if ($note === "") {
  $note = "—";
}

// stop the same renter booking the same property, date and time twice
$sql = "SELECT id FROM appointments
        WHERE renter = ? AND property_id = ? AND date = ? AND time = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "siss", $renter, $propertyId, $date, $time);
mysqli_stmt_execute($stmt);
if (mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
  echo json_encode(["ok" => false, "error" => "You already booked this property at this date and time."]);
  exit;
}

$sql = "INSERT INTO appointments (renter, property_id, property, date, time, note, status)
        VALUES (?, ?, ?, ?, ?, ?, 'Pending')";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sissss", $renter, $propertyId, $property, $date, $time, $note);

if (mysqli_stmt_execute($stmt)) {
  echo json_encode(["ok" => true]);
} else {
  echo json_encode(["ok" => false, "error" => "Could not save the appointment."]);
}
