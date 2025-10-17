<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function currentUserName($conn) {
    if (!isset($_SESSION['user_id'])) return null;
    $id = (int)$_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT username FROM users WHERE id=?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res ? htmlspecialchars($res['username']) : null;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>EchoBambooCraft</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body>
<header class="site-header">
  <div class="container header-row">
    <!-- Logo -->
    <div class="brand">
      <a href="index.php">
        <img src="assets/images/logo.png" alt="EchoBambooCraft" class="logo"> 
        EchoBambooCraft
      </a>
    </div>

    <!-- Search + Nav + Dots -->
    <div class="search-and-menu">
      <!-- Search form -->
      <form action="index.php" method="GET" class="search-form">
        <input type="search" name="q" placeholder="Search products..." 
               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
        <button type="submit">Search</button>
      </form>

      <!-- Navigation -->
      <nav class="main-nav">
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <?php if(isLoggedIn()): ?>
          <a href="customization.php">Customization</a>
          <a href="training.php">Training</a>
          <a href="employment.php">Employment</a>
        <?php else: ?>
          <a href="login.php" onclick="alert('Please log in to access this form');">Customization</a>
          <a href="login.php" onclick="alert('Please log in to access this form');">Training</a>
          <a href="login.php" onclick="alert('Please log in to access this form');">Employment</a>
        <?php endif; ?>
      </nav>

      <!-- Three dots menu -->
      <div class="three-dots">
        <button id="dotsBtn">⋮</button>
        <div id="dotsMenu" class="dots-menu">
          <?php if(isLoggedIn()): ?>
            <a href="orders.php">My Orders</a>
            <a href="cart.php">Cart</a>
            <a href="logout.php">Logout</a>
          <?php else: ?>
            <a href="signup.php">Sign Up</a>
            <a href="login.php">Login</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</header>

<script>
document.addEventListener('click', function(e){
  const menu = document.getElementById('dotsMenu');
  const btn = document.getElementById('dotsBtn');
  if (btn && btn.contains(e.target)) {
    menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
  } else if (menu && !menu.contains(e.target)) {
    menu.style.display = 'none';
  }
});
</script>

<main class="container">
