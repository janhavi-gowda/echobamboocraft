<?php
include "includes/db.php";
session_start();
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if (!$product_id) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    // Allow view-only cart action: redirect to login with message or store in session fallback.
    // We'll prompt login.
    $_SESSION['redirect_after_login'] = "add_to_cart.php?product_id=$product_id";
    header("Location: login.php");
    exit;
}
$user_id = (int)$_SESSION['user_id'];

// If item exists increment, else insert
$stmt = $conn->prepare("SELECT id,quantity FROM cart WHERE user_id=? AND product_id=? LIMIT 1");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
if ($res) {
    $newq = $res['quantity'] + 1;
    $up = $conn->prepare("UPDATE cart SET quantity=? WHERE id=?");
    $up->bind_param("ii",$newq,$res['id']);
    $up->execute();
} else {
    $ins = $conn->prepare("INSERT INTO cart (user_id,product_id,quantity) VALUES (?,?,1)");
    $ins->bind_param("ii",$user_id,$product_id);
    $ins->execute();
}
header("Location: cart.php");
exit;
