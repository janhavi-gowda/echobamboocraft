<?php
include "../includes/header.php"; 
require "../includes/auth.php"; 
require "../includes/notify.php"; // for sendEmail()

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// Ensure only admin
$stmt = $conn->prepare("SELECT role FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
if (!$res || $res['role'] !== 'admin') {
    echo "Access denied.";
    exit;
}

// Validate inputs
if (!isset($_GET['id']) || !isset($_GET['status'])) {
    die("Invalid request.");
}

$order_id = (int)$_GET['id'];
$status   = $_GET['status'];

// Update order status
$stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=?");
$stmt->bind_param("si", $status, $order_id);

if ($stmt->execute()) {
    // ✅ Fetch customer email
    $stmt2 = $conn->prepare("SELECT u.email, u.username, o.total 
                             FROM orders o 
                             JOIN users u ON o.user_id=u.id 
                             WHERE o.id=?");
    $stmt2->bind_param("i", $order_id);
    $stmt2->execute();
    $row = $stmt2->get_result()->fetch_assoc();

    if ($row) {
        $customer_email = $row['email'];
        $customer_name  = $row['username'];
        $order_total    = $row['total'];

        // ✅ Send email notification
        $subject = "Order #$order_id Status Update";
        $body    = "Hello $customer_name,<br><br>
                    Your order <strong>#$order_id</strong> (Total: ₹$order_total) 
                    has been updated to: <strong>$status</strong>.<br><br>
                    Thank you for shopping with EchoBambooCraft!";

        sendEmail($customer_email, $subject, $body);
    }

    // Redirect back
    header("Location: orders.php");
    exit;
} else {
    echo "Failed to update order: " . $stmt->error;
}

include "../includes/footer.php";
?>
