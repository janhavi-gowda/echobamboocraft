<?php
include "includes/header.php";
$errors=[];$success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $exp = trim($_POST['experience'] ?? '');
    $age = (int)($_POST['age'] ?? 0);
    if ($name==='' || $email==='') $errors[]="Name & email required.";
    if (empty($errors)) {
        $ins = $conn->prepare("INSERT INTO employment (name,email,phone,experience,age) VALUES (?,?,?,?,?)");
        $ins->bind_param("ssssi",$name,$email,$phone,$exp,$age);
        if ($ins->execute()) $success = "Employment form submitted. Admin will contact you.";
        else $errors[] = "Submission failed.";
    }
}
?>
<div class="form-card">
  <h2>Employment Application</h2>
  <?php foreach($errors as $e) echo "<p style='color:red;'>$e</p>"; ?>
  <?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
  <form method="post">
    <div class="form-row"><label>Name</label><input type="text" name="name" required></div>
    <div class="form-row"><label>Email</label><input type="email" name="email" required></div>
    <div class="form-row"><label>Phone</label><input type="text" name="phone"></div>
    <div class="form-row"><label>Experience</label><textarea name="experience" rows="4"></textarea></div>
    <div class="form-row"><label>Age</label><input type="number" name="age"></div>
    <div class="form-row"><button type="submit">Submit</button></div>
  </form>
</div>
<?php include "includes/footer.php"; ?>
