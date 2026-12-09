<?php
include('config.php'); // Database connection

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $new_password = mysqli_real_escape_string($conn, $_POST['new_password']);

    // Check if username exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE username='$username'");
    if (mysqli_num_rows($check) > 0) {
        // Update password (plain text)
        $update = mysqli_query($conn, "UPDATE users SET password='$new_password' WHERE username='$username'");
        if ($update) {
            // Redirect to login page with credentials
            header("Location: login.php?username=" . urlencode($username) . "&password=" . urlencode($new_password) . "&updated=1");
            exit;
        } else {
            $message = "<div style='color:red;'>Error updating password. Try again.</div>";
        }
    } else {
        $message = "<div style='color:red;'>No account found with this username.</div>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Forgot Password</title>
    <style>
        body {
            font-family: Arial;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        form {
            background: #fff;
            padding: 30px;
            width: 300px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 10px;
            margin: 6px 0 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        button {
            width: 100%;
            background: black;
            color: white;
            padding: 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover { background: gray; }
        h2 { text-align: center; }
        .msg { text-align: center; margin-bottom: 10px; }
    </style>
</head>
<body>

<form method="POST">
    <h2>Forgot Password</h2>
    <div class="msg"><?= $message ?></div>

    <label>Username:</label>
    <input type="text" name="username" placeholder="Enter your username" required>

    <label>New Password:</label>
    <input type="password" name="new_password" placeholder="Enter new password" required>

    <button type="submit">Update Password</button>
</form>

</body>
</html>
