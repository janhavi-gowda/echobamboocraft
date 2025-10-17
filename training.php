<?php
include "includes/header.php";
$errors=[];$success='';
if ($_SERVER['REQUEST_METHOD']==='POST'){
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $age = (int)($_POST['age'] ?? 0);
    $course = $_POST['course_type'] ?? 'Demo';
    if ($name==='' || $email==='') $errors[]="Name and email required.";
    if (empty($errors)) {
        $ins = $conn->prepare("INSERT INTO training (name,email,phone,age,course_type) VALUES (?,?,?,?,?)");
        $ins->bind_param("sssis",$name,$email,$phone,$age,$course);
        if ($ins->execute()) $success = "Training request submitted. We will contact you.";
        else $errors[] = "Failed to submit.";
    }
}
?>
<div class="form-card">
  <h2>Training Request</h2>
  <?php foreach($errors as $e) echo "<p style='color:red;'>$e</p>"; ?>
  <?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
  <form method="post">
    <div class="form-row"><label>Name</label><input type="text" name="name" required></div>
    <div class="form-row"><label>Email</label><input type="email" name="email" required></div>
    <div class="form-row"><label>Phone</label><input type="text" name="phone"></div>
    <div class="form-row"><label>Age</label><input type="number" name="age"></div>
    <div class="form-row"><label>Course Type</label>
      <select name="course_type">
        <option value="Demo">Demo (2 days)</option>
        <option value="Full">Full (1-3 months)</option>
      </select>
    </div>
    <div class="form-row"><button type="submit">Submit</button></div>
  </form>
</div>
<?php include "includes/footer.php"; ?>
