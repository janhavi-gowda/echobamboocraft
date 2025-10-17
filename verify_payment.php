<?php
include "includes/db.php";
include "includes/notify.php";
session_start();

// Get Razorpay response
$razorpay_payment_id = $_POST['razorpay_payment_id'] ?? '';
$razorpay_order_id   = $_POST['razorpay_order_id'] ?? '';
$razorpay_signature  = $_POST['razorpay_signature'] ?? '';
$total_amount        = $_POST['amount'] ?? 0; // from form (in rupees)

$user_id = $_SESSION['user_id'] ?? 0;

// Load Razorpay library
require 'razorpay-php/Razorpay.php';
use Razorpay\Api\Api;

$api = new Api("rzp_live_XXXXXX", "your_secret_key");

// Verify payment signature
try {
    $attributes = array(
        'razorpay_order_id' => $razorpay_order_id,
        'razorpay_payment_id' => $razorpay_payment_id,
        'razorpay_signature' => $razorpay_signature
    );

    $api->utility->verifyPaymentSignature($attributes);

    // ✅ Signature verified = Payment Success
    $payment_method = "Razorpay";

    // Insert order
    $ins = $conn->prepare("INSERT INTO orders (user_id, total, payment_method, status) VALUES (?,?,?, 'Paid')");
    $ins->bind_param("ids", $user_id, $total_amount, $payment_method);
    $ins->execute();
    $order_id = $conn->insert_id;

    // Insert order items (similar to COD logic)
    $stmt = $conn->prepare("SELECT c.product_id, p.price, c.quantity FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?,?,?,?)");
    foreach ($items as $it) {
        $stmtItem->bind_param("iiid", $order_id, $it['product_id'], $it['quantity'], $it['price']);
        $stmtItem->execute();
    }

    // Clear cart
    $del = $conn->prepare("DELETE FROM cart WHERE user_id=?");
    $del->bind_param("i", $user_id);
    $del->execute();

    // Get customer email
    $stmtUser = $conn->prepare("SELECT email FROM users WHERE id=?");
    $stmtUser->bind_param("i", $user_id);
    $stmtUser->execute();
    $userRow = $stmtUser->get_result()->fetch_assoc();
    $customer_email = $userRow['email'];

    // ✅ Send notifications
    sendEmail($customer_email, "Order Confirmation #$order_id", "Thank you for your payment. Order ID: $order_id, Total: ₹$total_amount.");
    sendEmail("admin@bamboo.com", "New Paid Order", "Order #$order_id placed by $customer_email. Total: ₹$total_amount.");

    // Redirect to success page
    header("Location: order_success.php?id=".$order_id);
    exit;

} catch (Exception $e) {
    // ❌ Payment Failed
    if ($user_id) {
        $stmtUser = $conn->prepare("SELECT email FROM users WHERE id=?");
        $stmtUser->bind_param("i", $user_id);
        $stmtUser->execute();
        $userRow = $stmtUser->get_result()->fetch_assoc();
        $customer_email = $userRow['email'] ?? '';
    }

    // Send failed notification
    if (!empty($customer_email)) {
        sendEmail($customer_email, "Payment Failed", "Unfortunately your payment attempt was not successful. Please try again.");
    }
    sendEmail("admin@bamboo.com", "Payment Failed", "A payment attempt failed for user ID $user_id ($customer_email).");

    // Redirect to failed page
    header("Location: order_failed.php");
    exit;
}
