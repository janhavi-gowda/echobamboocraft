<?php
// cancel_order.php
include "includes/header.php";
require_once "includes/db.php";
require_once "includes/notify.php"; // sendEmail()

// Helper: redirect back to orders with encoded message
function redirect_with_msg($type, $msg) {
    header("Location: orders.php?msg_type=" . urlencode($type) . "&msg=" . urlencode($msg));
    exit;
}

// Ensure user logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = "orders.php";
    redirect_with_msg('error', 'Please log in to manage orders.');
}

// Validate id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect_with_msg('error', 'Invalid order id.');
}

$order_id = (int)$_GET['id'];
$user_id  = (int)$_SESSION['user_id'];

// Fetch order and verify ownership and current status
$stmt = $conn->prepare("SELECT id, user_id, status, total FROM orders WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    redirect_with_msg('error', 'Order not found.');
}

// Check ownership
if ((int)$order['user_id'] !== $user_id) {
    redirect_with_msg('error', 'You are not authorized to cancel this order.');
}

// Disallow cancelling already delivered or already cancelled orders
$blocked_statuses = ['Delivered', 'Cancelled', 'Completed'];
if (in_array($order['status'], $blocked_statuses, true)) {
    redirect_with_msg('error', 'This order cannot be cancelled (status: ' . $order['status'] . ').');
}

// Proceed to cancel inside a transaction
$conn->begin_transaction();

try {
    // 1) Update orders table status -> Cancelled and status_changed_at if present
    $has_status_changed_col = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'status_changed_at'")->num_rows > 0;
    if ($has_status_changed_col) {
        $stmtUpd = $conn->prepare("UPDATE orders SET status = ?, status_changed_at = NOW() WHERE id = ?");
    } else {
        $stmtUpd = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    }
    $new_status = 'Cancelled';
    $stmtUpd->bind_param("si", $new_status, $order_id);
    $ok = $stmtUpd->execute();
    $stmtUpd->close();

    if (!$ok) throw new Exception("Failed to update order status.");

    // 2) Restore stock: fetch items and increment product.stock
    $stmtItems = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $stmtItems->bind_param("i", $order_id);
    $stmtItems->execute();
    $resItems = $stmtItems->get_result();

    $updateStockStmt = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");

    while ($row = $resItems->fetch_assoc()) {
        $pid = (int)$row['product_id'];
        $qty = (int)$row['quantity'];
        $updateStockStmt->bind_param("ii", $qty, $pid);
        if (!$updateStockStmt->execute()) {
            throw new Exception("Failed to update stock for product ID $pid");
        }
    }

    $updateStockStmt->close();
    $stmtItems->close();

    // Commit
    $conn->commit();

    // Send notification emails (best-effort)
    $stmtUser = $conn->prepare("SELECT email, username FROM users WHERE id = ? LIMIT 1");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $urow = $stmtUser->get_result()->fetch_assoc();
    $stmtUser->close();

    if ($urow && !empty($urow['email'])) {
        $subject = "Order #{$order_id} Cancelled";
        $body = "Hello " . htmlspecialchars($urow['username']) . ",<br><br>"
              . "Your order <strong>#$order_id</strong> (Total: ₹" . number_format($order['total'],2) . ") has been <strong>cancelled</strong> as requested.<br><br>"
              . "If you have questions, reply to this email.<br><br>Regards,<br>EchoBambooCraft";
        @sendEmail($urow['email'], $subject, $body);
    }

    // Notify admin
    @sendEmail("admin@bamboo.com", "Order #{$order_id} Cancelled", "Order #{$order_id} was cancelled by user id {$user_id}.");

    redirect_with_msg('success', 'Order cancelled successfully.');

} catch (Exception $ex) {
    $conn->rollback();
    error_log("Cancel order error: " . $ex->getMessage());
    redirect_with_msg('error', 'Failed to cancel order. Please contact support.');
}
