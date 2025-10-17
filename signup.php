<?php
include "includes/header.php";
require 'includes/notify.php';
require_once "includes/db.php";

$minLength = 8;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        $errors[] = "Username, email and password are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits !== '' && (strlen($digits) !== 10 || preg_match('/^(\d)\1{9}$/', $digits))) {
        $errors[] = "Please enter a valid 10-digit phone number.";
    }

    if (strlen($password) < $minLength ||
        !preg_match('/[A-Za-z]/', $password) ||
        !preg_match('/\d/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = "Password must be at least 8 characters, include a letter, a number, and a special character.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $errors[] = "Email already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO users (username,email,phone,password) VALUES (?,?,?,?)");
            $ins->bind_param("ssss", $username, $email, $digits, $hash);
            if ($ins->execute()) {
                $_SESSION['user_id'] = $conn->insert_id;
                sendEmail($email, "Welcome to EchoBambooCraft", "Hi $username, thank you for signing up!");
                sendEmail("admin@bamboo.com", "New Signup", "New user registered: $username ($email)");
                header("Location: index.php");
                exit;
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<div class="form-card" style="max-width:450px;margin:auto;">
  <h2>Create an Account</h2>

  <?php if (!empty($errors)): ?>
      <?php foreach ($errors as $e): ?>
          <p style="color:red;"><?php echo htmlspecialchars($e); ?></p>
      <?php endforeach; ?>
  <?php endif; ?>

  <form method="post" action="" id="signupForm" novalidate>
    <div class="form-row">
      <label>Username</label>
      <input type="text" name="username" required>
    </div>
    <div class="form-row">
      <label>Email</label>
      <input type="email" name="email" required>
      <small id="emailMsg" style="color:red;display:none;"></small>
    </div>
    <div class="form-row">
      <label>Phone</label>
      <input type="text" name="phone" maxlength="10" id="phoneInput">
      <small id="phoneMsg" style="display:block;color:#666;">Enter 10-digit mobile number (e.g., 9876543210)</small>
    </div>
    <div class="form-row">
      <label>Password</label>
      <input type="password" name="password" id="passwordInput" required>
      <small id="passMsg" style="display:block;color:#666;">
        Password must be at least <?php echo $minLength; ?> characters, include a letter, number, and special character.
      </small>
      <div id="strengthMsg" style="margin-top:4px;font-weight:bold;"></div>
    </div>
    <div class="form-row">
      <label>Confirm Password</label>
      <input type="password" name="confirm_password" id="confirmInput" required>
      <small id="confirmMsg" style="color:red;display:none;"></small>
    </div>
    <div class="form-row">
      <button type="submit">Sign Up</button>
    </div>
  </form>
</div>

<script>
// ======== LIVE VALIDATION ========
document.addEventListener('DOMContentLoaded', () => {
  const phoneInput = document.getElementById('phoneInput');
  const phoneMsg = document.getElementById('phoneMsg');
  const passwordInput = document.getElementById('passwordInput');
  const strengthMsg = document.getElementById('strengthMsg');
  const confirmInput = document.getElementById('confirmInput');
  const confirmMsg = document.getElementById('confirmMsg');

  // PHONE validation
  phoneInput.addEventListener('input', () => {
    const value = phoneInput.value.replace(/\D/g, '');
    phoneInput.value = value;
    if (value.length === 10 && !/^(\d)\1{9}$/.test(value)) {
      phoneMsg.style.color = 'green';
      phoneMsg.textContent = '✓ Valid phone number';
    } else if (value.length === 0) {
      phoneMsg.style.color = '#666';
      phoneMsg.textContent = 'Enter 10-digit mobile number (e.g., 9876543210)';
    } else {
      phoneMsg.style.color = 'red';
      phoneMsg.textContent = 'Invalid phone number';
    }
  });

  // PASSWORD strength check
  passwordInput.addEventListener('input', () => {
    const val = passwordInput.value;
    let strength = 0;
    if (val.length >= 8) strength++;
    if (/[A-Za-z]/.test(val)) strength++;
    if (/\d/.test(val)) strength++;
    if (/[^A-Za-z0-9]/.test(val)) strength++;

    const messages = ["Too weak", "Weak", "Medium", "Strong", "Very strong"];
    const colors = ["red", "orangered", "orange", "green", "darkgreen"];
    strengthMsg.textContent = val ? messages[strength] : "";
    strengthMsg.style.color = colors[strength];
  });

  // CONFIRM PASSWORD check
  confirmInput.addEventListener('input', () => {
    if (confirmInput.value !== passwordInput.value) {
      confirmMsg.style.display = 'block';
      confirmMsg.textContent = 'Passwords do not match';
    } else {
      confirmMsg.style.display = 'none';
    }
  });
});
</script>

<?php include "includes/footer.php"; ?>
