<?php require "auth.php"; ?>
<?php include "header.php"; ?>
<?php require "../includes/db.php"; ?>

<?php
// ---------- ADD PRODUCT ----------
if (isset($_POST['add'])) {
    $name = $_POST['name']; 
    $desc = $_POST['description'];
    $price = (float)$_POST['price']; 
    $stock = (int)$_POST['stock'];

    $img = null;
    if (!empty($_FILES['image']['name'])) {
        $img = time().'_'.basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/products/".$img);
    }

    $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, image) VALUES (?,?,?,?,?)");
    $stmt->bind_param("ssdis", $name, $desc, $price, $stock, $img);
    $stmt->execute();
}

// ---------- DELETE PRODUCT ----------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM products WHERE id=$id");
    header("Location: products.php"); exit;
}

// ---------- EDIT PRODUCT (fetch data) ----------
$editProduct = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM products WHERE id=? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $editProduct = $stmt->get_result()->fetch_assoc();
}

// ---------- UPDATE PRODUCT ----------
if (isset($_POST['update'])) {
    $id = (int)$_POST['id'];
    $name = $_POST['name']; 
    $desc = $_POST['description'];
    $price = (float)$_POST['price']; 
    $stock = (int)$_POST['stock'];

    // keep old image if no new uploaded
    $img = $_POST['old_image'];
    if (!empty($_FILES['image']['name'])) {
        $img = time().'_'.basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "../assets/images/products/".$img);
    }

    $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, stock=?, image=? WHERE id=?");
    $stmt->bind_param("ssdisi", $name, $desc, $price, $stock, $img, $id);
    $stmt->execute();

    header("Location: products.php"); exit;
}

// ---------- FETCH ALL PRODUCTS ----------
$res = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<h1>Manage Products</h1>

<!-- Add or Edit Form -->
<div class="form-card">
  <?php if ($editProduct): ?>
    <h3>Edit Product (ID <?php echo $editProduct['id']; ?>)</h3>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?php echo $editProduct['id']; ?>">
      <input type="hidden" name="old_image" value="<?php echo $editProduct['image']; ?>">

      <div class="form-row"><label>Name</label>
        <input type="text" name="name" value="<?php echo htmlspecialchars($editProduct['name']); ?>" required>
      </div>

      <div class="form-row"><label>Description</label>
        <textarea name="description"><?php echo htmlspecialchars($editProduct['description']); ?></textarea>
      </div>

      <div class="form-row"><label>Price</label>
        <input type="number" step="0.01" name="price" value="<?php echo $editProduct['price']; ?>" required>
      </div>

      <div class="form-row"><label>Stock</label>
        <input type="number" name="stock" value="<?php echo $editProduct['stock']; ?>" required>
      </div>

      <div class="form-row"><label>Image (leave empty to keep old)</label>
        <input type="file" name="image">
        <?php if ($editProduct['image']): ?>
          <img src="../assets/images/products/<?php echo $editProduct['image']; ?>" style="height:60px;margin-top:6px;">
        <?php endif; ?>
      </div>

      <button type="submit" name="update">Update Product</button>
    </form>

  <?php else: ?>
    <h3>Add Product</h3>
    <form method="post" enctype="multipart/form-data">
      <div class="form-row"><label>Name</label><input type="text" name="name" required></div>
      <div class="form-row"><label>Description</label><textarea name="description"></textarea></div>
      <div class="form-row"><label>Price</label><input type="number" step="0.01" name="price" required></div>
      <div class="form-row"><label>Stock</label><input type="number" name="stock" required></div>
      <div class="form-row"><label>Image</label><input type="file" name="image"></div>
      <button type="submit" name="add">Add Product</button>
    </form>
  <?php endif; ?>
</div>

<!-- Product List -->
<h3>Product List</h3>
<table class="table">
<tr><th>ID</th><th>Name</th><th>Price</th><th>Stock</th><th>Image</th><th>Action</th></tr>
<?php while($p=$res->fetch_assoc()): ?>
<tr>
  <td><?php echo $p['id']; ?></td>
  <td><?php echo htmlspecialchars($p['name']); ?></td>
  <td>₹<?php echo $p['price']; ?></td>
  <td><?php echo $p['stock']; ?></td>
  <td>
    <?php if($p['image']): ?>
      <img src="../assets/images/products/<?php echo $p['image']; ?>" style="height:50px;">
    <?php endif; ?>
  </td>
  <td>
    <a href="products.php?edit=<?php echo $p['id']; ?>">Edit</a> | 
    <a href="products.php?delete=<?php echo $p['id']; ?>" onclick="return confirm('Delete this product?')">Delete</a>
  </td>
</tr>
<?php endwhile; ?>
</table>

<?php include "footer.php"; ?>
