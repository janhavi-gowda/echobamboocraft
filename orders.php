<?php
// orders.php — My Orders page (item images first, cancel button below)
include "includes/header.php";
require_once "includes/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Flash message (success/error)
$msg = '';
$msg_type = '';
if (isset($_GET['msg'])) {
    $msg = trim($_GET['msg']);
    $msg_type = isset($_GET['msg_type']) ? $_GET['msg_type'] : 'info';
}
?>
<h1>My Orders</h1>

<?php if ($msg): ?>
    <div style="margin-bottom:12px; padding:10px; border-radius:6px;
        <?php
           if ($msg_type === 'success') echo 'background:#e6f7ea;color:#155724;border:1px solid #c3e6cb;';
           elseif ($msg_type === 'error') echo 'background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;';
           else echo 'background:#eef2ff;color:#0f172a;border:1px solid #d6e0ff;';
        ?>">
        <?php echo htmlspecialchars(urldecode($msg)); ?>
    </div>
<?php endif; ?>

<?php
// Fetch all active (non-cancelled) orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? AND (status IS NULL OR status NOT IN ('Cancelled')) ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();
?>

<?php if ($orders->num_rows === 0): ?>
    <p>No active orders yet.</p>
    <a href="index.php" class="btn secondary">← Back to Shop</a>

<?php else: ?>
    <?php while ($o = $orders->fetch_assoc()): ?>
        <div class="card" style="margin-bottom:20px;">
            <h3>Order #<?php echo (int)$o['id']; ?> — <?php echo htmlspecialchars($o['status'] ?: 'Placed'); ?></h3>
            <p>Placed at: <?php echo htmlspecialchars($o['created_at']); ?></p>
            <p>Total: ₹ <?php echo number_format($o['total'], 2); ?></p>
            <p>Payment: <?php echo htmlspecialchars($o['payment_method']); ?></p>

            <!-- 🖼️ Item Images (on top) -->
            <h4>Items</h4>
            <div style="display:flex; flex-wrap:wrap; gap:16px; margin-bottom:15px;">
            <?php
                // Fetch order items with product info
                $stmt2 = $conn->prepare("
                    SELECT oi.*, p.name, p.image 
                    FROM order_items oi 
                    JOIN products p ON oi.product_id = p.id 
                    WHERE oi.order_id = ?
                ");
                $stmt2->bind_param("i", $o['id']);
                $stmt2->execute();
                $items = $stmt2->get_result();

                while ($it = $items->fetch_assoc()):
                    $imgPath = "assets/images/products/" . htmlspecialchars($it['image']);
                    if (!file_exists($imgPath) || empty($it['image'])) {
                        $imgPath = "assets/images/placeholder.png";
                    }
            ?>
                <div style="width:180px; text-align:center; border:1px solid #eee; border-radius:8px; padding:10px; background:#fff;">
                    <img src="<?php echo $imgPath; ?>" 
                         alt="<?php echo htmlspecialchars($it['name']); ?>" 
                         style="width:150px; height:150px; object-fit:cover; border-radius:6px;">
                    <p style="margin-top:6px; font-weight:600;"><?php echo htmlspecialchars($it['name']); ?></p>
                    <p style="font-size:13px; color:#555;">
                        ₹ <?php echo number_format($it['price'], 2); ?> × <?php echo (int)$it['quantity']; ?>
                    </p>
                </div>
            <?php endwhile; $stmt2->close(); ?>
            </div>

            <!-- 📦 Delivery Info -->
            <h4>Delivery Details</h4>
            <p>
                <?php echo nl2br(htmlspecialchars($o['address'])); ?><br>
                <?php echo htmlspecialchars($o['city']); ?> - <?php echo htmlspecialchars($o['pincode']); ?><br>
                Phone: <?php echo htmlspecialchars($o['phone']); ?>
            </p>

            <!-- ❌ Cancel Order button (below items) -->
            <?php
            $not_cancellable = in_array($o['status'], ['Cancelled', 'Delivered', 'Completed'], true);
            if (!$not_cancellable): ?>
                <p style="margin-top:10px;">
                    <a href="cancel_order.php?id=<?php echo (int)$o['id']; ?>" class="btn secondary"
                       onclick="return confirm('Cancel this order?');">
                       Cancel Order
                    </a>
                </p>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>

    <!-- Back button -->
    <div style="margin-top:20px;">
        <a href="index.php" class="btn secondary">← Back to Shop</a>
    </div>
<?php endif; ?>

<?php include "includes/footer.php"; ?>
