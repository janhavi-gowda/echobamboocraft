<?php
require "auth.php";
require "header.php";
require "../includes/db.php";

$res = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>
<h1>All Users</h1>
<table class="table">
<tr><th>ID</th><th>Username</th><th>Email</th><th>Phone</th><th>Role</th><th>Date</th></tr>
<?php while($u=$res->fetch_assoc()): ?>
<tr>
  <td><?php echo $u['id']; ?></td>
  <td><?php echo htmlspecialchars($u['username']); ?></td>
  <td><?php echo htmlspecialchars($u['email']); ?></td>
  <td><?php echo htmlspecialchars($u['phone']); ?></td>
  <td><?php echo $u['role']; ?></td>
  <td><?php echo $u['created_at']; ?></td>
</tr>
<?php endwhile; ?>
</table>
<?php require "footer.php"; ?>
