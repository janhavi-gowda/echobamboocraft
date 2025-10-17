<?php
require "includes/db.php";

$username = "Janhavi";
$email = "janhavi23gowda@gmail.com";
$phone = "7303135869";
$password = "jan23u"; // plain password
$hash = password_hash($password, PASSWORD_DEFAULT);
$role = "admin";

// if email exists, update instead of insert
$stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // update existing user
    $stmt = $conn->prepare("UPDATE users SET password=?, role=? WHERE email=?");
    $stmt->bind_param("sss", $hash, $role, $email);
    if ($stmt->execute()) {
        echo "Admin user updated successfully!";
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    // insert new user
    $stmt = $conn->prepare("INSERT INTO users (username,email,phone,password,role) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssss", $username, $email, $phone, $hash, $role);
    if ($stmt->execute()) {
        echo "Admin user created successfully!";
    } else {
        echo "Error: " . $conn->error;
    }
}
