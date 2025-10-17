<?php
include "includes/header.php";

// Fetch all products from database
$res = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<h1>Welcome to EchoBambooCraft</h1>
<p>Explore our handmade bamboo products crafted with love and tradition.</p>

<!-- Product Grid -->
<div class="products-grid">
<?php while($p = $res->fetch_assoc()): ?>
  <div class="card">
    <!-- Product Image (clickable for popup) -->
    <?php if($p['image']): ?>
      <img src="assets/images/products/<?php echo $p['image']; ?>"
           alt="<?php echo htmlspecialchars($p['name']); ?>"
           class="product-lightbox clickable-image">
    <?php else: ?>
      <img src="assets/images/products/placeholder.png"
           alt="No image available"
           class="product-lightbox clickable-image">
    <?php endif; ?>

    <!-- Product Details -->
    <h3><?php echo htmlspecialchars($p['name']); ?></h3>
    <p><?php echo htmlspecialchars(substr($p['description'], 0, 100)); ?>...</p>
    <p class="price">₹<?php echo number_format($p['price'], 2); ?></p>

    <div class="actions">
      <a class="btn" href="add_to_cart.php?product_id=<?php echo $p['id']; ?>">Add to Cart</a>
      <a class="btn secondary" href="buy.php?product_id=<?php echo $p['id']; ?>">Buy Now</a>
    </div>
  </div>
<?php endwhile; ?>
</div>


<!-- Simple Image Modal -->
<div id="imageModal" class="img-modal">
  <span class="close" onclick="closeModal()">&times;</span>
  <img class="modal-content" id="modalImg">
  <div id="caption"></div>
</div>


<!-- Simple Modal CSS -->
<style>
.img-modal {
  display: none;
  position: fixed;
  z-index: 1200;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  overflow: auto;
  background: rgba(0,0,0,0.9);
  text-align: center;
}

.img-modal img {
  margin-top: 5%;
  max-width: 90%;
  max-height: 80vh;
  border-radius: 10px;
  box-shadow: 0 0 20px rgba(255,255,255,0.2);
}

.img-modal .close {
  position: absolute;
  top: 20px;
  right: 35px;
  color: #fff;
  font-size: 40px;
  font-weight: bold;
  cursor: pointer;
}

.img-modal .close:hover {
  color: #ccc;
}

#caption {
  color: #ccc;
  font-size: 18px;
  margin-top: 10px;
}
</style>


<!-- Simple Modal Script -->
<script>
const modal = document.getElementById("imageModal");
const modalImg = document.getElementById("modalImg");
const captionText = document.getElementById("caption");

document.querySelectorAll(".product-lightbox").forEach(img => {
  img.addEventListener("click", function() {
    modal.style.display = "block";
    modalImg.src = this.src;
    captionText.innerHTML = this.alt;
  });
});

function closeModal() {
  modal.style.display = "none";
}

// Optional: close by clicking outside the image
modal.addEventListener("click", function(e) {
  if (e.target === modal) closeModal();
});

// Optional: close with ESC key
document.addEventListener("keydown", function(e) {
  if (e.key === "Escape") closeModal();
});
</script>

<?php include "includes/footer.php"; ?>
