<?php
include "includes/header.php";
$errors=[]; $success='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if ($name==='' || $email==='') $errors[] = "Name and email required.";

    // handle image upload
    $filename = null;
    if (!empty($_FILES['image']['name'])) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png','gif'];
        if (!in_array(strtolower($ext), $allowed)) $errors[] = "Image must be jpg/png/gif.";
        else {
            $filename = time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $dest = __DIR__ . '/assets/images/uploads/' . $filename;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $errors[] = "Image upload failed.";
                $filename = null;
            }
        }
    }

    if (empty($errors)) {
        $ins = $conn->prepare("INSERT INTO customization (name,email,phone,description,image) VALUES (?,?,?,?,?)");
        $ins->bind_param("sssss",$name,$email,$phone,$desc,$filename);
        if ($ins->execute()) $success = "Form submitted. Admin will contact you later.";
        else $errors[] = "Submission failed.";
    }
}
?>
<div class="form-card">
  <h2>Customization Request</h2>
  <?php foreach($errors as $e) echo "<p style='color:red;'>".htmlspecialchars($e)."</p>"; ?>
  <?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
  <form method="post" enctype="multipart/form-data">
    <div class="form-row"><label>Name</label><input type="text" name="name" required></div>
    <div class="form-row"><label>Email</label><input type="email" name="email" required></div>
    <div class="form-row"><label>Phone</label><input type="text" name="phone"></div>
    <div class="form-row"><label>Upload reference image</label><input type="file" name="image" accept="image/*"></div>
    <div class="form-row"><label>Description</label><textarea name="description" rows="5"></textarea></div>
    <div class="form-row"><button type="submit">Submit</button></div>
  </form>
</div>
<?php include "includes/footer.php"; ?>
