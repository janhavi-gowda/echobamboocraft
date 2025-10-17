<?php
require "auth.php";
require "header.php";
require "../includes/db.php";
?>
<h1>Customer Forms</h1>

<h3>Customization Requests</h3>
<table class="table">
<tr><th>Name</th><th>Email</th><th>Phone</th><th>Description</th><th>Image</th><th>Date</th></tr>
<?php
$res = $conn->query("SELECT * FROM customization ORDER BY created_at DESC");
while($c=$res->fetch_assoc()):
?>
<tr>
  <td><?php echo $c['name']; ?></td>
  <td><?php echo $c['email']; ?></td>
  <td><?php echo $c['phone']; ?></td>
  <td><?php echo htmlspecialchars($c['description']); ?></td>
  <td><?php if($c['image']) echo "<img src='../assets/images/uploads/".$c['image']."' height='50'>"; ?></td>
  <td><?php echo $c['created_at']; ?></td>
</tr>
<?php endwhile; ?>
</table>

<h3>Training Requests</h3>
<table class="table">
<tr><th>Name</th><th>Email</th><th>Phone</th><th>Age</th><th>Course</th><th>Date</th></tr>
<?php
$res = $conn->query("SELECT * FROM training ORDER BY created_at DESC");
while($t=$res->fetch_assoc()):
?>
<tr>
  <td><?php echo $t['name']; ?></td>
  <td><?php echo $t['email']; ?></td>
  <td><?php echo $t['phone']; ?></td>
  <td><?php echo $t['age']; ?></td>
  <td><?php echo $t['course_type']; ?></td>
  <td><?php echo $t['created_at']; ?></td>
</tr>
<?php endwhile; ?>
</table>

<h3>Employment Applications</h3>
<table class="table">
<tr><th>Name</th><th>Email</th><th>Phone</th><th>Age</th><th>Experience</th><th>Date</th></tr>
<?php
$res = $conn->query("SELECT * FROM employment ORDER BY created_at DESC");
while($e=$res->fetch_assoc()):
?>
<tr>
  <td><?php echo $e['name']; ?></td>
  <td><?php echo $e['email']; ?></td>
  <td><?php echo $e['phone']; ?></td>
  <td><?php echo $e['age']; ?></td>
  <td><?php echo htmlspecialchars($e['experience']); ?></td>
  <td><?php echo $e['created_at']; ?></td>
</tr>
<?php endwhile; ?>
</table>
<?php require "footer.php"; ?>
