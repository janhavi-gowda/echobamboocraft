<?php
include "includes/header.php";
require 'includes/notify.php'; // for sendEmail()

if (!isset($_SESSION['user_id'])) { 
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header("Location: login.php"); exit;
}

$user_id = (int)$_SESSION['user_id'];

// If product_id passed -> one-item checkout; else checkout whole cart
if (isset($_GET['product_id'])) {
    $pid = (int)$_GET['product_id'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
    $stmt->bind_param("i",$pid); $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    if (!$product) { echo "<p>Product not found.</p>"; include "includes/footer.php"; exit; }
    $items = [
      ['product_id'=>$product['id'],'name'=>$product['name'],'price'=>$product['price'],'quantity'=>1]
    ];
} else {
    // Fetch from cart
    $stmt = $conn->prepare("SELECT c.product_id, p.name, p.price, c.quantity 
                            FROM cart c 
                            JOIN products p ON c.product_id=p.id 
                            WHERE c.user_id=?");
    $stmt->bind_param("i",$user_id); $stmt->execute();
    $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    if (count($items) === 0) { echo "<p>Your cart is empty.</p>"; include "includes/footer.php"; exit; }
}

// Calculate total
$total = 0; 
foreach($items as $it) $total += $it['price'] * $it['quantity'];

// Handle COD order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['payment_method'] ?? '') === 'COD') {
    $payment_method = "COD";

    $fullname = trim($_POST['fullname']);
    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);
    $city     = trim($_POST['city']);
    $pincode  = trim($_POST['pincode']);

    $ins = $conn->prepare("INSERT INTO orders 
        (user_id,total,payment_method,address,city,pincode,phone) 
        VALUES (?,?,?,?,?,?,?)");
    $ins->bind_param("idsssss",$user_id,$total,$payment_method,$address,$city,$pincode,$phone);

    if ($ins->execute()) {
        $order_id = $conn->insert_id;
        // Insert order items
        $stmtItem = $conn->prepare("INSERT INTO order_items (order_id,product_id,quantity,price) VALUES (?,?,?,?)");
        foreach($items as $it) {
            $stmtItem->bind_param("iiid",$order_id,$it['product_id'],$it['quantity'],$it['price']);
            $stmtItem->execute();
            // reduce stock
            $upd = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $upd->bind_param("ii", $it['quantity'], $it['product_id']);
            $upd->execute();
        }
        // Clear cart if full checkout
        if (!isset($_GET['product_id'])) {
            $del = $conn->prepare("DELETE FROM cart WHERE user_id=?");
            $del->bind_param("i",$user_id); $del->execute();
        }

        // ✅ Fetch customer email for notification
        $stmtUser = $conn->prepare("SELECT email FROM users WHERE id=?");
        $stmtUser->bind_param("i",$user_id);
        $stmtUser->execute();
        $userRow = $stmtUser->get_result()->fetch_assoc();
        $customer_email = $userRow['email'];

        // ✅ Send notifications
        sendEmail($customer_email, "Order Confirmation #$order_id", 
                  "Thank you for your order. Order ID: $order_id, Total: ₹$total.");

        sendEmail("admin@bamboo.com", "New Order", 
                  "Order #$order_id placed by $customer_email. Total: ₹$total.");

        header("Location: order_success.php?id=".$order_id);
        exit;
    } else {
        echo "<p>Failed to place order. Try again.</p>";
    }
}
?>

<h1>Checkout</h1>
<div class="card">
  <h3>Order Summary</h3>
  <ul>
    <?php foreach($items as $it): ?>
      <li><?php echo htmlspecialchars($it['name']); ?> — ₹ <?php echo number_format($it['price'],2); ?> × <?php echo $it['quantity']; ?></li>
    <?php endforeach; ?>
  </ul>
  <p><strong>Total: ₹ <?php echo number_format($total,2); ?></strong></p>

  <!-- Checkout Form -->
  <form method="post">
    <h3>Delivery Details</h3>
    <div class="form-row">
      <label>Full Name</label>
      <input type="text" name="fullname" required>
    </div>
    <div class="form-row">
      <label>Phone</label>
      <input type="text" name="phone" required>
    </div>
    <div class="form-row">
      <label>Address</label>
      <textarea name="address" required></textarea>
    </div>
    <div class="form-row">
      <label>City</label>
      <input type="text" name="city" required>
    </div>
    <div class="form-row">
      <label>Pincode</label>
      <input type="text" name="pincode" required>
    </div>

    <h3>Payment Method</h3>
    <select name="payment_method" id="payment_method">
      <option value="COD">Cash on Delivery (COD)</option>
      <option value="Online">Pay Online (Razorpay)</option>
    </select>

    <div style="margin-top:12px;">
      <button type="submit" id="codBtn">Place Order</button>
      <a href="cart.php" class="btn secondary">⬅ Back</a>
    </div>
  </form>
</div>

<?php include "includes/footer.php"; ?>
