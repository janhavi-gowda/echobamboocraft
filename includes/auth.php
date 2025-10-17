<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php'; // connects to database

if (!isset($_SESSION['user_id'])) {
    header("Location: /echobamboocraft/login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$res || $res['role'] !== 'admin') {
    echo "<p>Access denied.</p>";
    exit;
}
?>
