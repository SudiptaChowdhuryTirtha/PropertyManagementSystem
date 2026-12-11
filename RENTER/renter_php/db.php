<?php
// Connects to the MySQL database in XAMPP.
// XAMPP's default user is "root" with an empty password.
$host = "localhost";
$user = "root";
$password = "";
$database = "property_management";

header("Content-Type: application/json");

try {
  $conn = mysqli_connect($host, $user, $password, $database);
} catch (Exception $e) {
  $conn = false;
}

if (!$conn) {
  echo json_encode(["ok" => false, "error" => "Could not connect to the database."]);
  exit;
}
