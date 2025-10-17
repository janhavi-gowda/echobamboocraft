<?php
// includes/db.php
$host = "localhost";
$user = "root";
$pass = ""; // XAMPP default
$db   = "echobamboocraft";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("DB Connect Error: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
