<?php
include "includes/header.php";
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $notice = "Enter a valid email.";
    else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s",$email); $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if (!$res) $notice = "No account found with that email.";
        else {
            $token = bin2hex(random_bytes(16));
            // store token temporarily in session for demo purposes, in production store in DB with expiry and send email
            $_SESSION['pw_reset_token_'.$res['id']] = $token;
            $notice = "Use this token to reset password for user id {$res['id']}: <strong>{$token}</strong>. Now go to reset_password.php.";
        }
    }
}
?>
<div class="form-card">
  <h2>Forgot Password</h2>
  <?php if($notice) echo "<p>$notice</p>"; ?>
  <form method="post">
    <div class="form-row"><label>Email</label><input type="email" name="email" required></div>
    <div class="form-row"><button type="submit">Generate Reset Token (Demo)</button></div>
  </form>
</div>
<?php include "includes/footer.php"; ?>
