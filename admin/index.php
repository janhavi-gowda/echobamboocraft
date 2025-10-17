<?php
// admin/index.php

// ---- determine base project root relative to this file ----
// this makes paths resilient if admin/ is moved
$projectRoot = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR;

// ---- include files ----
// Auth and header are usually inside admin/, DB is in projectRoot/includes/
$authFile   = __DIR__ . '/auth.php';           // admin/auth.php
$headerFile = __DIR__ . '/header.php';         // admin/header.php
$dbFile     = $projectRoot . 'includes' . DIRECTORY_SEPARATOR . 'db.php'; // ../includes/db.php

// Require auth and header if present, otherwise show clear error
if (file_exists($authFile)) {
    require_once $authFile;
} else {
    // If you don't want to stop execution, you can comment the next line and allow anonymous viewing.
    die("Missing file: auth.php. Expected at: $authFile");
}

if (file_exists($headerFile)) {
    require_once $headerFile;
} else {
    die("Missing file: header.php. Expected at: $headerFile");
}

if (file_exists($dbFile)) {
    require_once $dbFile; // this file must set $conn (mysqli connection)
} else {
    die("Missing file: db.php (database config). Expected at: $dbFile");
}

// ---- verify DB connection object ----
if (!isset($conn) || !($conn instanceof mysqli)) {
    // If your db.php uses PDO, adjust this check accordingly.
    die("Database connection (\$conn) not found or not a mysqli instance. Check includes/db.php");
}

// ---- helper to run count queries safely ----
function safe_count(mysqli $conn, string $sql, string $col = 'c') {
    $res = $conn->query($sql);
    if ($res === false) {
        // log error in real app, but show small message for debugging
        return "ERR";
    }
    $row = $res->fetch_assoc();
    return isset($row[$col]) ? (int)$row[$col] : 0;
}

// ---- run counts ----
$users_sql = "SELECT COUNT(*) AS c FROM users WHERE role='customer'";
$products_sql = "SELECT COUNT(*) AS c FROM products";
$orders_sql = "SELECT COUNT(*) AS c FROM orders";
$forms_sql = "
    SELECT
      (SELECT COUNT(*) FROM customization) +
      (SELECT COUNT(*) FROM training) +
      (SELECT COUNT(*) FROM employment) AS total
";

$users = safe_count($conn, $users_sql);
$products = safe_count($conn, $products_sql);
$orders = safe_count($conn, $orders_sql);

// forms query returns column 'total' so use 'total' as column name in safe_count result handling:
$res = $conn->query($forms_sql);
if ($res === false) {
    $forms = "ERR";
} else {
    $row = $res->fetch_assoc();
    $forms = isset($row['total']) ? (int)$row['total'] : 0;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Admin Dashboard | EchoBambooCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    /* Minimal inline styling so page looks correct if external CSS not loaded */
    body { font-family: Arial, sans-serif; background:#f7f7f7; margin:0; padding:20px; }
    .container { max-width:1100px; margin:0 auto; }
    h1 { color:#222; }
    .dashboard-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:18px; margin-top:18px; }
    .card { background:#fff; padding:22px; border-radius:10px; box-shadow:0 6px 18px rgba(0,0,0,0.06); text-align:center; text-decoration:none; color:inherit; }
    .card i { font-size:34px; margin-bottom:8px; display:block; }
    .card h3 { margin: 6px 0; font-size:16px; }
    .card p { font-size:20px; font-weight:700; margin:0; color:#0b7a55; }
    .customers { background: linear-gradient(135deg,#c8e6c9,#a5d6a7); }
    .products  { background: linear-gradient(135deg,#fff9c4,#ffe082); }
    .orders    { background: linear-gradient(135deg,#b3e5fc,#81d4fa); }
    .forms     { background: linear-gradient(135deg,#f8bbd0,#f48fb1); }
    a.card-link:hover { transform:translateY(-4px); box-shadow:0 10px 30px rgba(0,0,0,0.12); }
    footer { margin-top:40px; color:#666; font-size:14px; text-align:center; }
  </style>
</head>
<body>
  <div class="container">
    <h1>Admin Dashboard</h1>

    <div class="dashboard-grid">
      <a href="users.php" class="card card-link customers">
        <i class="fas fa-users"></i>
        <h3>Total Customers</h3>
        <p><?php echo htmlspecialchars($users); ?></p>
      </a>

      <a href="products.php" class="card card-link products">
        <i class="fas fa-boxes"></i>
        <h3>Total Products</h3>
        <p><?php echo htmlspecialchars($products); ?></p>
      </a>

      <a href="orders.php" class="card card-link orders">
        <i class="fas fa-shopping-cart"></i>
        <h3>Total Orders</h3>
        <p><?php echo htmlspecialchars($orders); ?></p>
      </a>

      <a href="forms.php" class="card card-link forms">
        <i class="fas fa-envelope"></i>
        <h3>Form Submissions</h3>
        <p><?php echo htmlspecialchars($forms); ?></p>
      </a>
    </div>

    <footer>Admin Panel © <?php echo date('Y'); ?> | EchoBambooCraft</footer>
  </div>
</body>
</html>
