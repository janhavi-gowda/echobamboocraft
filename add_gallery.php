<?php
include "includes/header.php";
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
$user_id = $_SESSION['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $imagePath = null;

    // Upload image
    if (!empty($_FILES['image']['name'])) {
        $uploadDir = "assets/images/gallery/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $fileName = time() . "_" . basename($_FILES['image']['name']);
        $targetFile = $uploadDir . $fileName;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
            $imagePath = $targetFile;
        }
    }

    if ($title && $imagePath) {
        $stmt = $conn->prepare("INSERT INTO gallery (user_id, role, title, description, image) VALUES (?,?,?,?,?)");
        $stmt->bind_param("issss", $user_id, $role, $title, $description, $imagePath);
        if ($stmt->execute()) {
            header("Location: gallery.php?msg=success");
            exit;
        } else {
            $errors[] = "Failed to upload.";
        }
    } else {
        $errors[] = "Title and image required.";
    }
}
?>

<div class="form-card">
  <h2>Upload Your Work</h2>
  <?php foreach ($errors as $e) echo "<p style='color:red;'>$e</p>"; ?>
  <form method="post" enctype="multipart/form-data">
    <div class="form-row">
      <label>Your Role</label>
      <select name="role" required>
        <option value="admin">Admin (Store Work)</option>
        <option value="employee">Employee</option>
        <option value="student">Training Student</option>
        <option value="customer">Customer</option>
      </select>
    </div>
    <div class="form-row">
      <label>Title</label>
      <input type="text" name="title" required>
    </div>
    <div class="form-row">
      <label>Description</label>
      <textarea name="description" rows="4"></textarea>
    </div>
    <div class="form-row">
      <label>Upload Image</label>
      <input type="file" name="image" accept="image/*" required>
    </div>
    <div class="form-row">
      <button type="submit">Upload</button>
    </div>
  </form>
</div>

<?php include "includes/footer.php"; ?>
