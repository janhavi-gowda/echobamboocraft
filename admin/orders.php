<?php
// admin/orders.php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

/**
 * Helper: check if column exists in current DB
 */
function column_exists($conn, $table, $column) {
    $t = $conn->real_escape_string($table);
    $c = $conn->real_escape_string($column);
    $sql = "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = '{$t}'
              AND COLUMN_NAME = '{$c}'";
    $res = $conn->query($sql);
    if (!$res) return false;
    $r = $res->fetch_assoc();
    return ((int)$r['c'] > 0);
}

/**
 * Helper: choose the best timestamp column for orders events
 * prefer status_changed_at (if present) else created_at
 */
function order_event_timestamp_col($conn) {
    if (column_exists($conn, 'orders', 'status_changed_at')) return 'status_changed_at';
    if (column_exists($conn, 'orders', 'updated_at')) return 'updated_at';
    if (column_exists($conn, 'orders', 'created_at')) return 'created_at';
    return null;
}

/**
 * Count stats safely for periods (day/week/month/year)
 * type: 'added', 'updated', 'sold', 'cancelled'
 */
function stat_count($conn, $type, $period) {
    $period = strtolower($period); // day|week|month|year
    switch ($type) {
        case 'added':
            if (!column_exists($conn, 'products', 'created_at')) return 0;
            $sql = "SELECT COUNT(*) AS cnt FROM products WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 $period)";
            break;
        case 'updated':
            // only if products.updated_at exists
            if (!column_exists($conn, 'products', 'updated_at')) return 0;
            $sql = "SELECT COUNT(*) AS cnt FROM products WHERE updated_at IS NOT NULL AND updated_at >= DATE_SUB(NOW(), INTERVAL 1 $period)";
            break;
        case 'sold':
            // sold = orders with status 'Delivered' (or 'Completed' depending on your app)
            $order_ts_col = order_event_timestamp_col($conn);
            if (!$order_ts_col || !column_exists($conn, 'orders', 'status')) return 0;
            $sql = "SELECT COUNT(DISTINCT o.id) AS cnt
                    FROM orders o
                    WHERE o.status IN ('Delivered','Completed') AND COALESCE(o.`{$order_ts_col}`, o.created_at) >= DATE_SUB(NOW(), INTERVAL 1 $period)";
            break;
        case 'cancelled':
            $order_ts_col = order_event_timestamp_col($conn);
            if (!$order_ts_col || !column_exists($conn, 'orders', 'status')) return 0;
            $sql = "SELECT COUNT(DISTINCT o.id) AS cnt
                    FROM orders o
                    WHERE o.status = 'Cancelled' AND COALESCE(o.`{$order_ts_col}`, o.created_at) >= DATE_SUB(NOW(), INTERVAL 1 $period)";
            break;
        default:
            return 0;
    }

    $res = $conn->query($sql);
    if ($res) {
        $r = $res->fetch_assoc();
        return (int)$r['cnt'];
    }
    return 0;
}

/**
 * Build timeline SELECTs only for events supported by DB
 * Each SELECT must return product_name, event_type, ts
 */
$selects = [];

// Added events: products.created_at
if (column_exists($conn, 'products', 'created_at') && column_exists($conn, 'products', 'name')) {
    $selects[] = "SELECT p.name AS product_name, 'Added' AS event_type, p.created_at AS ts
                  FROM products p";
}

// Updated events: products.updated_at (optional)
if (column_exists($conn, 'products', 'updated_at') && column_exists($conn, 'products', 'name')) {
    $selects[] = "SELECT p.name AS product_name, 'Updated' AS event_type, p.updated_at AS ts
                  FROM products p
                  WHERE p.updated_at IS NOT NULL";
}

// Sold / Cancelled events: rely on orders table status + best timestamp column
$order_ts_col = order_event_timestamp_col($conn);
if ($order_ts_col && column_exists($conn, 'orders', 'status') && column_exists($conn, 'order_items', 'product_id') && column_exists($conn, 'products', 'name')) {
    // Sold: Delivered/Completed
    $selects[] = "SELECT p.name AS product_name, 'Sold' AS event_type, COALESCE(o.`{$order_ts_col}`, o.created_at) AS ts
                  FROM order_items oi
                  JOIN products p ON oi.product_id = p.id
                  JOIN orders o ON oi.order_id = o.id
                  WHERE o.status IN ('Delivered','Completed')";

    // Cancelled
    $selects[] = "SELECT p.name AS product_name, 'Cancelled' AS event_type, COALESCE(o.`{$order_ts_col}`, o.created_at) AS ts
                  FROM order_items oi
                  JOIN products p ON oi.product_id = p.id
                  JOIN orders o ON oi.order_id = o.id
                  WHERE o.status = 'Cancelled'";
}

// Compose timeline query if we have any selects
$timeline = null;
if (!empty($selects)) {
    $timeline_sql = implode("\nUNION\n", $selects) . "\nORDER BY ts DESC LIMIT 500";
    $timeline = $conn->query($timeline_sql);
}

// Fetch orders for the left column
$stmt = $conn->prepare("SELECT o.*, u.username, u.email 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        ORDER BY o.created_at DESC");
$stmt->execute();
$orders = $stmt->get_result();

// Prepare periods for stats
$periods = ['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly', 'year' => 'Yearly'];
$types = ['added' => 'Added', 'updated' => 'Updated', 'sold' => 'Sold', 'cancelled' => 'Cancelled'];
$stats = [];
foreach ($periods as $k => $label) {
    foreach ($types as $t => $tlab) {
        // only compute updated stat if updated column exists; stat_count returns 0 otherwise
        $stats[$k][$t] = stat_count($conn, $t, $k);
    }
}

/**
 * Utility to format datetime strings safely
 */
function fmt_dt($s) {
    if (!$s) return '-';
    $ts = strtotime($s);
    if ($ts === false) return htmlspecialchars($s);
    return date('Y-m-d H:i:s', $ts);
}

?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin — Orders | EchoBambooCraft</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  :root {
    --max-w:1100px;
    --accent:#2e7d32;
    --muted:#666;
    --card-bg:#fff;
    --page-bg:#f4f6f8;
  }
  body { font-family: "Segoe UI", Arial, sans-serif; background: var(--page-bg); margin:0; padding:20px; color:#222; }
  .container { max-width: var(--max-w); margin: auto; }

  .topbar { display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; }
  .back { text-decoration:none; padding:8px 12px; background:#fff; border:1px solid #ddd; border-radius:6px; color:#333; }
  .back:hover { background:#eee; }
  h1 { margin:0; font-size:26px; text-align:left; }

  .layout { display:grid; grid-template-columns: 1fr 360px; gap:20px; align-items:start; }

  /* Orders */
  .order { background:var(--card-bg); border-left:6px solid var(--accent); border-radius:10px; padding:16px; margin-bottom:18px; box-shadow: 0 2px 6px rgba(0,0,0,0.06); }
  .order h3 { margin:0 0 8px; color:var(--accent); }
  .meta { color:var(--muted); margin:4px 0; }
  .items { margin-top:10px; padding-left:18px; }

  .actions { margin-top:12px; }
  .btn { display:inline-block; padding:7px 12px; border-radius:6px; color:#fff; text-decoration:none; margin-right:8px; font-size:13px;}
  .btn.ship { background:#4CAF50; }
  .btn.del { background:#2196F3; }
  .btn.cancel { background:#f44336; }

  /* right column */
  .panel { background:var(--card-bg); border-radius:10px; padding:12px; box-shadow: 0 2px 6px rgba(0,0,0,0.06); margin-bottom:16px; }
  .panel h4 { margin-top:0; }

  .stat-row { display:flex; gap:8px; flex-wrap:wrap; margin-top:8px; }
  .stat-box { flex:1 1 45%; background:#f8faf8; border:1px solid #e6efe6; border-radius:8px; padding:10px; min-width:120px; }
  .stat-box strong { display:block; color:var(--accent); font-size:18px; }
  .stat-box small { color:var(--muted); }

  .timeline-item { padding:8px 0; border-bottom:1px dashed #eee; }
  .timeline-item:last-child { border-bottom:none; }
  .etype { font-weight:600; color:#333; }
  .when { color:var(--muted); font-size:12px; margin-top:4px; }

  footer { text-align:center; color:#777; font-size:13px; margin-top:30px; }

  @media (max-width:900px) {
    .layout { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>
  <div class="container">
    <div class="topbar">
      <a class="back" href="index.php">← Back to Admin Dashboard</a>
      <h1>All Orders (Admin Panel)</h1>
      <div style="width:120px"></div>
    </div>

    <div class="layout">
      <!-- LEFT: Orders list -->
      <div>
        <?php if (!$orders || $orders->num_rows === 0): ?>
          <div class="order"><p class="meta">No orders found.</p></div>
        <?php else: ?>
          <?php while ($o = $orders->fetch_assoc()): ?>
            <div class="order">
              <h3>Order #<?php echo (int)$o['id']; ?> — <?php echo htmlspecialchars($o['status'] ?: '-'); ?></h3>

              <!-- exact when this order was placed by the customer -->
              <p class="meta"><strong>Placed at:</strong> <?php echo fmt_dt($o['created_at'] ?? null); ?></p>

              <p class="meta"><strong>Customer:</strong> <?php echo htmlspecialchars($o['username'] ?? '-'); ?> (<?php echo htmlspecialchars($o['email'] ?? '-'); ?>)</p>
              <p class="meta"><strong>Total:</strong> ₹ <?php echo number_format($o['total'] ?? 0, 2); ?></p>
              <p class="meta"><strong>Payment:</strong> <?php echo htmlspecialchars($o['payment_method'] ?? '-'); ?></p>

              <h4>Delivery Details</h4>
              <p class="meta">
                <?php echo nl2br(htmlspecialchars($o['address'] ?: '-')); ?><br>
                <?php echo htmlspecialchars($o['city'] ?: '-'); ?> - <?php echo htmlspecialchars($o['pincode'] ?: '-'); ?><br>
                <strong>Phone:</strong> <?php echo htmlspecialchars($o['phone'] ?: '-'); ?>
              </p>

              <h4>Items (Ordered on <?php echo fmt_dt($o['created_at'] ?? null); ?>)</h4>
              <ul class="items">
                <?php
                $stmt2 = $conn->prepare("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
                $stmt2->bind_param("i", $o['id']);
                $stmt2->execute();
                $items = $stmt2->get_result();
                while ($it = $items->fetch_assoc()) {
                    echo '<li>' . htmlspecialchars($it['name'] ?? 'Product') . ' — qty: ' . (int)$it['quantity'] . ' — ₹ ' . number_format($it['price'] ?? 0, 2) . '</li>';
                }
                $stmt2->close();
                ?>
              </ul>

              <div class="actions">
                <a class="btn ship" href="update_order.php?id=<?php echo (int)$o['id']; ?>&status=Shipped">Mark as Shipped</a>
                <a class="btn del" href="update_order.php?id=<?php echo (int)$o['id']; ?>&status=Delivered">Mark as Delivered</a>
                <a class="btn cancel" href="update_order.php?id=<?php echo (int)$o['id']; ?>&status=Cancelled" onclick="return confirm('Are you sure you want to cancel this order?');">Cancel Order</a>
              </div>
            </div>
          <?php endwhile; ?>
        <?php endif; ?>
      </div>

      <!-- RIGHT: Stats & Timeline -->
      <aside>
        <div class="panel">
          <h4>Product Activity Summary</h4>
          <?php foreach ($periods as $pkey => $plabel): ?>
            <div style="margin-top:10px;">
              <strong style="font-size:14px;"><?php echo $plabel; ?></strong>
              <div class="stat-row" style="margin-top:8px;">
                <div class="stat-box">
                  <small>Added</small>
                  <strong><?php echo $stats[$pkey]['added']; ?></strong>
                </div>

                <div class="stat-box">
                  <small>Updated</small>
                  <strong><?php echo $stats[$pkey]['updated']; ?></strong>
                </div>

                <div class="stat-box">
                  <small>Sold</small>
                  <strong><?php echo $stats[$pkey]['sold']; ?></strong>
                </div>

                <div class="stat-box">
                  <small>Cancelled</small>
                  <strong><?php echo $stats[$pkey]['cancelled']; ?></strong>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="panel">
          <h4>Product Activity Timeline</h4>
          <?php if ($timeline && $timeline->num_rows > 0): ?>
            <?php while ($row = $timeline->fetch_assoc()): ?>
              <div class="timeline-item">
                <div class="etype"><?php echo htmlspecialchars($row['product_name'] ?? ''); ?> — <?php echo htmlspecialchars($row['event_type'] ?? ''); ?></div>
                <div class="when"><?php echo fmt_dt($row['ts'] ?? null); ?></div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p style="color:#666;">No activity recorded yet.</p>
          <?php endif; ?>
        </div>
      </aside>
    </div>

    <footer>© <?php echo date('Y'); ?> EchoBambooCraft. All rights reserved.</footer>
  </div>
</body>
</html>
