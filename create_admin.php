<?php
// create_admin.php — run once, then delete for security
include('config.php');

$username = 'england';           // change if you want
$password_plain = 'england333'; // change to a strong password before running

$pass_hash = password_hash($password_plain, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
$stmt->bind_param('ss', $username, $pass_hash);

if ($stmt->execute()) {
    echo "Admin created with username: {$username}";
} else {
    echo "Error: " . $stmt->error;
}
$stmt->close();
