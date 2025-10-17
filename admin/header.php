<?php
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admin - EchoBambooCraft</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    .admin-nav { background:#333; color:#fff; padding:10px; }
    .admin-nav a { color:#fff; margin-right:15px; text-decoration:none; }
    .admin-nav a:hover { text-decoration:underline; }
  </style>
</head>
<body>
<header class="admin-nav">
  <a href="index.php">Dashboard</a>
  <a href="products.php">Products</a>
  <a href="orders.php">Orders</a>
  <a href="users.php">Users</a>
  <a href="forms.php">Forms</a>
  <a href="../logout.php">Logout</a>
</header>
<main class="container">
