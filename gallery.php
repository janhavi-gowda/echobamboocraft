<?php
include "includes/header.php";
require_once "includes/db.php";

// Fetch gallery items
$result = $conn->query("SELECT g.*, u.username FROM gallery g 
                        JOIN users u ON g.user_id=u.id 
                        ORDER BY g.created_at DESC");
?>

<h1>Community Gallery</h1>

<div class="products-grid">
<?php while($row = $result->fetch_assoc()): ?>
  <div class="card">
    <img src="<?php echo htmlspecialchars($row['image']); ?>" alt="">
    <h3><?php echo htmlspecialchars($row['title']); ?></h3>
    <p><?php echo htmlspecialchars($row['description']); ?></p>
    <p><em><?php echo ucfirst($row['role']); ?> — <?php echo htmlspecialchars($row['username']); ?></em></p>

    <!-- Comments -->
    <h4>Comments:</h4>
    <?php
    $cid = $row['id'];
    $stmtC = $conn->prepare("SELECT c.*, u.username FROM gallery_comments c JOIN users u ON c.user_id=u.id WHERE c.gallery_id=? ORDER BY c.created_at DESC");
    $stmtC->bind_param("i", $cid);
    $stmtC->execute();
    $comments = $stmtC->get_result();
    if ($comments->num_rows === 0) {
        echo "<p>No comments yet.</p>";
    } else {
        while ($c = $comments->fetch_assoc()) {
            echo "<p><strong>" . htmlspecialchars($c['username']) . ":</strong> " . htmlspecialchars($c['comment']) . "</p>";
        }
    }
    ?>

    <!-- Add Comment -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <form method="post" action="gallery_comment.php" style="margin-top:8px;">
      <input type="hidden" name="gallery_id" value="<?php echo $row['id']; ?>">
      <textarea name="comment" rows="2" placeholder="Write a comment..." required></textarea>
      <button type="submit" class="btn secondary">Post Comment</button>
    </form>
    <?php else: ?>
      <p><a href="login.php">Login</a> to comment.</p>
    <?php endif; ?>
  </div>
<?php endwhile; ?>
</div>

<?php include "includes/footer.php"; ?>
