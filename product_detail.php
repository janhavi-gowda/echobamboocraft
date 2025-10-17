<?php
include "includes/header.php";
if (session_status() === PHP_SESSION_NONE) session_start();
require_once "includes/db.php";

// Get product id
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "<p>Invalid product.</p>";
    include "includes/footer.php";
    exit;
}

// Fetch product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) {
    echo "<p>Product not found.</p>";
    include "includes/footer.php";
    exit;
}
?>

<div class="container">
  <div class="product-card card">
    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
    <?php if (!empty($product['image'])): ?>
      <img src="assets/images/products/<?php echo htmlspecialchars($product['image']); ?>" 
           alt="<?php echo htmlspecialchars($product['name']); ?>" 
           style="max-width:320px; margin-bottom:12px;">
    <?php endif; ?>
    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
    <p class="price">₹ <?php echo number_format($product['price'], 2); ?></p>

    <!-- Buy / Cart buttons -->
    <p>
      <a href="buy.php?product_id=<?php echo $product['id']; ?>" class="btn">Buy Now</a>
      <a href="add_to_cart.php?id=<?php echo $product['id']; ?>" class="btn secondary">Add to Cart</a>
    </p>

    <!-- Reviews button -->
    <p>
      <a href="reviews.php?product_id=<?php echo $product['id']; ?>" class="btn secondary">
        See Customer Reviews
      </a>
    </p>
  </div>

  <?php
  // Show review form only to delivered customers
  $showForm = false;
  if (isset($_SESSION['user_id'])) {
      $user_id = (int)$_SESSION['user_id'];
      $chk = $conn->prepare("
        SELECT 1 FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'Delivered' LIMIT 1
      ");
      $chk->bind_param("ii", $user_id, $id);
      $chk->execute();
      $res = $chk->get_result();
      if ($res && $res->num_rows > 0) $showForm = true;
  }
  ?>

  <div class="card" style="margin-top:16px;">
    <?php if (!isset($_SESSION['user_id'])): ?>
      <p><a href="login.php">Login</a> to write a review.</p>
    <?php elseif (!$showForm): ?>
      <p><em>You can write a review after you receive this product (status: Delivered).</em></p>
    <?php else: ?>
      <h3>Leave a Review</h3>
      <form method="post" action="submit_review.php" enctype="multipart/form-data">
        <input type="hidden" name="product_id" value="<?php echo $id; ?>">
        <div class="form-row">
          <label>Rating</label>
          <select name="rating" required>
            <option value="5">5 — ⭐⭐⭐⭐⭐</option>
            <option value="4">4 — ⭐⭐⭐⭐</option>
            <option value="3">3 — ⭐⭐⭐</option>
            <option value="2">2 — ⭐⭐</option>
            <option value="1">1 — ⭐</option>
          </select>
        </div>
        <div class="form-row">
          <label>Review</label>
          <textarea name="review_text" rows="4" required></textarea>
        </div>
        <div class="form-row">
          <label>Upload photo (optional)</label>
          <input type="file" name="image" accept="image/*">
        </div>
        <div class="form-row">
          <button type="submit" class="btn">Submit Review</button>
          <a href="index.php" class="btn secondary">Back to Shop</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php include "includes/footer.php"; ?>
