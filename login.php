<?php
include "includes/header.php";
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors[] = "Email and password required.";
    } else {
        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();

        if ($res && password_verify($password, $res['password'])) {
            $_SESSION['user_id'] = $res['id'];

            // ✅ Redirect based on role
            if ($res['role'] === 'admin') {
                header("Location: admin/index.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $errors[] = "Invalid email/password.";
        }
    }
}
?>
<div class="form-card">
  <h2>Login</h2>
  <?php foreach($errors as $e) echo "<p style='color:red;'>".htmlspecialchars($e)."</p>"; ?>
  
  <form method="post">
    <div class="form-row">
      <label>Email</label>
      <input type="email" name="email" required>
    </div>
    <div class="form-row">
      <label>Password</label>
      <input type="password" name="password" required>
    </div>
    <div class="form-row">
      <button type="submit">Login</button>
    </div>
    <p><a href="forgot_password.php">Forgot password?</a></p>
  </form>

  <!-- ✅ New Option for Signup -->
  <p style="margin-top:15px;">
    Don’t have an account? 
    <a href="signup.php" style="color:blue;">Sign up here</a>
  </p>
</div>
<?php include "includes/footer.php"; ?>
