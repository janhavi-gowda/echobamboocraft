<?php
include "includes/header.php";
$errors = []; $success = '';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    $token = trim($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!$user_id || !$token) $errors[] = "User ID and token required.";
    else if ($password === '' || $password !== $confirm) $errors[] = "Passwords missing or do not match.";
    else {
        if (isset($_SESSION['pw_reset_token_'.$user_id]) && $_SESSION['pw_reset_token_'.$user_id] === $token) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param("si", $hash, $user_id);
            if ($stmt->execute()) {
                unset($_SESSION['pw_reset_token_'.$user_id]);
                $success = "Password updated. You may login now.";
            } else $errors[] = "Failed to update password.";
        } else $errors[] = "Invalid token.";
    }
}
?>
<div class="form-card">
  <h2>Reset Password </h2>
  <?php foreach($errors as $e) echo "<p style='color:red;'>".htmlspecialchars($e)."</p>"; ?>
  <?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
  <form method="post">
    <div class="form-row"><label>User ID (from token generation)</label><input type="number" name="user_id" required></div>
    <div class="form-row"><label>Token</label><input type="text" name="token" required></div>
    <div class="form-row"><label>New Password</label><input type="password" name="password" required></div>
    <div class="form-row"><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
    <div class="form-row"><button type="submit">Reset Password</button></div>
  </form>
</div>
<?php include "includes/footer.php"; ?>
