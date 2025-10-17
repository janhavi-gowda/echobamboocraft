<?php
// submit_review.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once "includes/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$review_text = trim($_POST['review_text'] ?? '');

if ($product_id <= 0 || $rating < 1 || $rating > 5 || $review_text === '') {
    die("Invalid input.");
}

// 1) Verify user has a Delivered order with this product
$chk = $conn->prepare("
    SELECT 1 FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE o.user_id = ? AND oi.product_id = ? AND o.status = 'Delivered' LIMIT 1
");
$chk->bind_param("ii", $user_id, $product_id);
$chk->execute();
$res = $chk->get_result();
if (!$res || $res->num_rows === 0) {
    die("You can only review products you have received (Delivered).");
}

// 2) Handle image upload (optional)
$imagePath = null;
if (!empty($_FILES['image']['name'])) {
    $allowedTypes = ['image/jpeg','image/png','image/webp'];
    $maxFileSize = 2 * 1024 * 1024; // 2 MB

    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        die("Image upload error.");
    }
    if ($_FILES['image']['size'] > $maxFileSize) {
        die("Image too large. Max 2 MB.");
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $_FILES['image']['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowedTypes)) {
        die("Only JPG, PNG, WEBP images allowed.");
    }

    // create directory if not exists
    $uploadDir = __DIR__ . "/assets/images/reviews/";
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    // safe file name
    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $safeName = time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target = $uploadDir . $safeName;

    if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
        die("Failed to move uploaded file.");
    }
    // store web path relative to project root
    $imagePath = 'assets/images/reviews/' . $safeName;
}

// 3) Prevent duplicate review by same user for same product (optional)
// You can allow multiple reviews or restrict to one per product per user.
// Uncomment the following block to restrict to one:
$chk2 = $conn->prepare("SELECT id FROM reviews WHERE product_id=? AND user_id=? LIMIT 1");
$chk2->bind_param("ii", $product_id, $user_id);
$chk2->execute();
if ($chk2->get_result()->num_rows > 0) {
    // If you want to allow updates, you could update the existing row instead.
    die("You have already reviewed this product.");
}

// 4) Insert review
$ins = $conn->prepare("INSERT INTO reviews (product_id, user_id, rating, review_text, image) VALUES (?, ?, ?, ?, ?)");
$ins->bind_param("iiiss", $product_id, $user_id, $rating, $review_text, $imagePath);
if ($ins->execute()) {
    header("Location: product_detail.php?id=" . $product_id . "&msg=review_added");
    exit;
} else {
    die("Failed to save review. " . $ins->error);
}
