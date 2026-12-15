<?php
session_start();

if (isset($_GET["name"])) {
    $name = trim($_GET["name"]);
    if ($name !== "") {
        session_regenerate_id(true);
        $_SESSION["renter"] = $name;
    }
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION["renter"])) {
    header("Location: ../LOGIN/login.html");
    exit;
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/controllers/RenterController.php';

$controller = new RenterController($pdo, $_SESSION["renter"]);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["favorite_id"])) {
        $controller->toggleFavorite();
    } else {
        $controller->book();
    }
} else {
    $page = $_GET["page"] ?? "properties";
    switch ($page) {
        case "favorites":
            $controller->favorites();
            break;
        case "book":
            $controller->bookForm();
            break;
        case "appointments":
            $controller->appointments();
            break;
        default:
            $controller->properties();
    }
}
