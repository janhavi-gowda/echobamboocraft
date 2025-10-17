<?php
// order_success.php
include "includes/header.php";
require_once "includes/db.php";

// Validate order id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='form-card'><p>Invalid order ID.</p></div>";
    include "includes/footer.php";
    exit;
}

$order_id = (int)$_GET['id'];

// Fetch order & user info
$stmt = $conn->prepare("
    SELECT o.*, u.username, u.email, u.phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
    LIMIT 1
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    echo "<div class='form-card'><p>Order not found.</p></div>";
    include "includes/footer.php";
    exit;
}

// Fetch order items with product info (image)
$stmt2 = $conn->prepare("
    SELECT oi.*, p.name AS product_name, p.image AS product_image
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt2->bind_param("i", $order_id);
$stmt2->execute();
$items = $stmt2->get_result();

// Helper: safe image path
function product_image_url($image_filename) {
    $default = 'assets/images/placeholder.png';
    if (!$image_filename) return $default;
    $candidate = 'assets/images/products/' . $image_filename;
    if (file_exists($candidate)) return $candidate;
    return $default;
}
?>

<h1 style="margin-top:18px;">Order Placed Successfully</h1>

<div class="card" style="max-width:900px; margin:12px auto;">

    <p><strong>Order #<?php echo (int)$order['id']; ?></strong> has been placed.</p>

    <p><strong>Total Amount:</strong> ₹ <?php echo number_format($order['total'], 2); ?></p>
    <p><strong>Payment method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>

    <!-- Ordered items -->
    <h3>Ordered Item<?php if ($items->num_rows !== 1) echo 's'; ?></h3>

    <div style="display:flex; flex-wrap:wrap; gap:16px; margin-top:8px;">
        <?php if ($items->num_rows === 0): ?>
            <p style="color:#666;">No items recorded for this order.</p>
        <?php else: ?>
            <?php while ($it = $items->fetch_assoc()): ?>
                <?php $img = product_image_url($it['product_image']); ?>
                <div style="width:180px; border:1px solid #efefef; padding:10px; border-radius:8px; text-align:center; background:#fff;">
                    <img src="<?php echo htmlspecialchars($img); ?>"
                         alt="<?php echo htmlspecialchars($it['product_name']); ?>"
                         style="width:150px;height:150px;object-fit:cover;border-radius:6px;">
                    <div style="margin-top:8px;font-weight:600;"><?php echo htmlspecialchars($it['product_name']); ?></div>
                    <div style="font-size:13px;color:#555;">₹ <?php echo number_format($it['price'],2); ?> × <?php echo (int)$it['quantity']; ?></div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- Delivery details -->
    <h3 style="margin-top:20px;">Delivery Details</h3>
    <div style="color:#333; line-height:1.5; margin-bottom:10px;">
        <?php
            $address = trim($order['address'] ?? '');
            $city    = trim($order['city'] ?? '');
            $pincode = trim($order['pincode'] ?? '');
            $phone   = trim($order['phone'] ?? '');
        ?>
        <?php if ($address): ?>
            <?php echo nl2br(htmlspecialchars($address)); ?><br>
        <?php endif; ?>
        <?php if ($city || $pincode): ?>
            <?php echo htmlspecialchars($city); ?><?php if ($city && $pincode) echo ' - '; ?><?php echo htmlspecialchars($pincode); ?><br>
        <?php endif; ?>
        <?php if ($phone): ?>
            Phone: <?php echo htmlspecialchars($phone); ?><br>
        <?php endif; ?>
    </div>

    <p>Please pay the amount on delivery. Estimated delivery time: <strong>5 days</strong>.</p>

    <div style="margin-top:12px;">
        <a class="btn" href="orders.php">View My Orders</a>
        <a class="btn secondary" href="index.php" style="margin-left:10px;">← Back to Shop</a>
    </div>

</div>

<?php include "includes/footer.php"; ?>
