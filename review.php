<?php
include "includes/header.php";
require_once "includes/db.php";

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if ($product_id <= 0) {
    echo "<p>Invalid product.</p>";
    include "includes/footer.php";
    exit;
}

// Fetch product
$stmtP = $conn->prepare("SELECT name FROM products WHERE id=?");
$stmtP->bind_param("i", $product_id);
$stmtP->execute();
$product = $stmtP->get_result()->fetch_assoc();
if (!$product) {
    echo "<p>Product not found.</p>";
    include "includes/footer.php";
    exit;
}
?>

<div class="container">
  <h1>Reviews for <?php echo htmlspecialchars($product['name']); ?></h1>

  <div class="card">
    <?php
    // Fetch reviews
    $stmtR = $conn->prepare("SELECT r.*, u.username 
                             FROM reviews r 
                             JOIN users u ON r.user_id = u.id 
                             WHERE r.product_id=? 
                             ORDER BY r.created_at DESC");
    $stmtR->bind_param("i", $product_id);
    $stmtR->execute();
    $reviews = $stmtR->get_result();

    if ($reviews->num_rows === 0) {
        echo "<p>No reviews yet for this product.</p>";
    } else {
        while ($rev = $reviews->fetch_assoc()) {
            echo "<div class='review'>";
            echo "<div class='rev-head'>";
            echo "<strong>" . htmlspecialchars($rev['username']) . "</strong> ";
            echo "<span class='rev-stars'>" . str_repeat("⭐", (int)$rev['rating']) . str_repeat("☆", 5 - (int)$rev['rating']) . "</span>";
            echo "<span class='rev-date'>" . $rev['created_at'] . "</span>";
            echo "</div>";
            echo "<p>" . nl2br(htmlspecialchars($rev['review_text'])) . "</p>";
            if (!empty($rev['image'])) {
                echo "<div class='rev-img'><img src='" . htmlspecialchars($rev['image']) . "' alt='review image'></div>";
            }
            echo "</div><hr>";
        }
    }
    ?>
  </div>

  <p><a href="product_detail.php?id=<?php echo $product_id; ?>" class="btn secondary">⬅ Back to Product</a></p>
</div>

<style>
.review { margin-bottom: 20px; }
.rev-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; }
.rev-stars { color:#f5a623; font-weight:bold; }
.rev-date { font-size:12px; color:#777; }
.rev-img img { max-width:260px; margin-top:10px; border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,0.1); }
</style>

<?php include "includes/footer.php"; ?>
