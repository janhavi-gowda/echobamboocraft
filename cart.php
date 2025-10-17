<?php
// cart.php — shows cart, allows single-item checkout via Buy Now or radio-select + Proceed
include "includes/header.php";
require_once "includes/db.php";

if (!isset($_SESSION['user_id'])) {
    echo "<p>Please <a href='login.php'>login</a> to view your cart and checkout.</p>";
    include "includes/footer.php";
    exit;
}
$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
  SELECT c.id as cart_id, p.id as pid, p.name, p.price, p.image, c.quantity, p.stock
  FROM cart c
  JOIN products p ON c.product_id = p.id
  WHERE c.user_id = ?
");
$stmt->bind_param("i",$user_id);
$stmt->execute();
$res = $stmt->get_result();

$total = 0;
?>
<h1>My Cart</h1>

<?php if ($res->num_rows === 0): ?>
  <p>Your cart is empty. Browse <a href="index.php">products</a>.</p>
<?php else: ?>

<!-- Table -->
<table class="table" id="cartTable">
  <thead><tr>
    <th style="width:40px;"></th> <!-- radio -->
    <th>Product</th>
    <th>Price</th>
    <th>Quantity</th>
    <th>Subtotal</th>
    <th>Action</th>
  </tr></thead>
  <tbody>
    <?php while($row = $res->fetch_assoc()):
      $subtotal = $row['price'] * $row['quantity'];
      $total += $subtotal;
      // use safe image path
      $img = $row['image'] ? "assets/images/products/".htmlspecialchars($row['image']) : "assets/images/placeholder.png";
      if (!file_exists($img)) $img = "assets/images/placeholder.png";
    ?>
    <tr data-pid="<?php echo (int)$row['pid']; ?>" class="cart-row">
      <td style="vertical-align:middle; text-align:center;">
        <!-- radio to select a single item -->
        <input type="radio" name="selected_product" class="select-product" value="<?php echo (int)$row['pid']; ?>">
      </td>

      <td>
        <img src="<?php echo $img; ?>" style="height:60px;width:80px;object-fit:cover;border-radius:6px;margin-right:8px;vertical-align:middle;">
        <?php echo htmlspecialchars($row['name']); ?>
      </td>

      <td>₹ <?php echo number_format($row['price'],2); ?></td>

      <td>
        <form method="post" action="update_cart.php" style="display:inline-flex;gap:6px;align-items:center;">
          <input type="hidden" name="cart_id" value="<?php echo $row['cart_id']; ?>">
          <input type="number" name="quantity" value="<?php echo $row['quantity']; ?>" min="1" max="<?php echo max(1,$row['stock']); ?>" style="width:70px;padding:6px;border-radius:6px;border:1px solid #ccc;">
          <button class="btn" type="submit">Update</button>
        </form>
      </td>

      <td>₹ <?php echo number_format($subtotal,2); ?></td>

      <td style="white-space:nowrap;">
        <a class="btn secondary" href="remove_from_cart.php?id=<?php echo $row['cart_id']; ?>">Remove</a>

        <!-- Quick buy this item immediately -->
        <a class="btn" href="buy.php?product_id=<?php echo (int)$row['pid']; ?>" style="margin-left:6px;">Buy Now</a>
      </td>
    </tr>
    <?php endwhile; ?>
    <tr>
      <td colspan="4" style="text-align:right;font-weight:700;">Total</td>
      <td colspan="2" style="font-weight:700;">₹ <?php echo number_format($total,2); ?></td>
    </tr>
  </tbody>
</table>

<div style="margin-top:14px;">
  <!-- Proceed to Checkout: will use selected product if radio chosen, else full cart -->
  <a id="proceedBtn" class="btn" href="buy.php">Proceed to Checkout</a>
</div>

<?php endif; ?>

<?php include "includes/footer.php"; ?>

<!-- JS: make row click toggle radio and update proceed button -->
<script>
document.addEventListener('DOMContentLoaded', function(){
  const rows = document.querySelectorAll('.cart-row');
  const radios = document.querySelectorAll('.select-product');
  const proceedBtn = document.getElementById('proceedBtn');

  function updateProceedHref() {
    const sel = document.querySelector('input.select-product:checked');
    if (sel) {
      // Checkout only selected product
      proceedBtn.href = 'buy.php?product_id=' + encodeURIComponent(sel.value);
    } else {
      // Default: checkout whole cart
      proceedBtn.href = 'buy.php';
    }
  }

  // clicking on a row toggles/selects the radio
  rows.forEach(row => {
    row.addEventListener('click', function(e){
      // avoid toggling when clicking inside interactive elements (buttons, inputs, links)
      const ignore = ['A','BUTTON','INPUT','SELECT','TEXTAREA','LABEL'];
      if (ignore.includes(e.target.tagName)) return;
      const r = this.querySelector('input.select-product');
      if (!r) return;
      r.checked = true;
      updateProceedHref();
    });
  });

  // update link when radio changed directly
  radios.forEach(r => {
    r.addEventListener('change', updateProceedHref);
  });

  // initialize
  updateProceedHref();
});
</script>
