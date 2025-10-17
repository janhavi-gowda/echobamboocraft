<?php
include "includes/db.php";
session_start();

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $gallery_id = (int)$_POST['gallery_id'];
    $comment = trim($_POST['comment']);
    $user_id = $_SESSION['user_id'];

    if ($gallery_id > 0 && $comment !== '') {
        $stmt = $conn->prepare("INSERT INTO gallery_comments (gallery_id, user_id, comment) VALUES (?,?,?)");
        $stmt->bind_param("iis", $gallery_id, $user_id, $comment);
        $stmt->execute();
    }
}

header("Location: gallery.php");
exit;
