<?php require "auth.php"; ?>
<?php include "header.php"; ?>
<?php require "../includes/db.php"; ?>

<?php
// Get order id from URL
if (!isset($_GET['id'])) {
    echo "<p>No order selected.</p>";
    include "footer.php"; exit;
}
$order_id = (int)$_GET['id'];

// Fetch order info
$stmt = $conn->prepare("SELECT o.*, u.username, u.email, u.phone 
                        FROM orders o 
                        JOIN users u ON o.user_id=u.id 
                        WHERE o.id=?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo "<p>Order not found.</p>";
    include "footer.php"; exit;
}

// Fetch items in order
$stmt2 = $conn->prepare("SELECT oi.*, p.name 
                         FROM order_items oi 
                         JOIN products p ON oi.product_id=p.id 
                         WHERE oi.order_id=?");
$stmt2->bind_param("i", $order_id);
$stmt2->execute();
$items = $stmt2->get_result();
?>

<h1>Order Details - #<?php echo $order['id']; ?></h1>

<div class="card">
  <h3>Customer Info</h3>
  <p><strong>Name:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
  <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
  <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>

  <h3>Order Info</h3>
  <p><strong>Status:</strong> <?php echo $order['status']; ?></p>
  <p><strong>Total:</strong> ₹<?php echo number_format($order['total'],2); ?></p>
  <p><strong>Payment:</strong> <?php echo $order['payment_method']; ?></p>
  <p><strong>Placed at:</strong> <?php echo $order['created_at']; ?></p>
</div>

<h3>Products in this order</h3>
<table class="table">
<tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th></tr>
<?php 
$total = 0;
while($it = $items->fetch_assoc()): 
  $subtotal = $it['price'] * $it['quantity'];
  $total += $subtotal;
?>
<tr>
  <td><?php echo htmlspecialchars($it['name']); ?></td>
  <td>₹<?php echo number_format($it['price'],2); ?></td>
  <td><?php echo $it['quantity']; ?></td>
  <td>₹<?php echo number_format($subtotal,2); ?></td>
</tr>
<?php endwhile; ?>
<tr>
  <td colspan="3" style="text-align:right;font-weight:700;">Total</td>
  <td style="font-weight:700;">₹<?php echo number_format($total,2); ?></td>
</tr>
</table>

<p><a href="orders.php" class="btn">← Back to Orders</a></p>

<?php include "footer.php"; ?>
