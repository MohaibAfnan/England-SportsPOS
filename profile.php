<?php
// profile.php
include('config.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user_id'];
$userStmt = $conn->prepare("SELECT id, username, password, profile_image FROM users WHERE id = ?");
$userStmt->bind_param('i', $uid);
$userStmt->execute();
$userResult = $userStmt->get_result();
if ($userResult->num_rows !== 1) {
    // user missing - log out
    header("Location: logout.php");
    exit;
}
$user = $userResult->fetch_assoc();
$userStmt->close();

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $newUsername = trim($_POST['username'] ?? '');
        if ($newUsername === '') {
            $error = "Username cannot be empty.";
        } else {
            // ensure unique username (except self)
            $chk = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $chk->bind_param('si', $newUsername, $uid);
            $chk->execute();
            $res = $chk->get_result();
            if ($res->num_rows > 0) {
                $error = "Username already taken.";
            } else {
                // handle image upload (optional)
                $imagePath = $user['profile_image'];
                if (!empty($_FILES['profile_image']['name'])) {
                    $ext = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                    $fn = 'uploads/profile_' . $uid . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $fn)) {
                        $imagePath = $fn;
                    }
                }

                $up = $conn->prepare("UPDATE users SET username = ?, profile_image = ? WHERE id = ?");
                $up->bind_param('ssi', $newUsername, $imagePath, $uid);
                if ($up->execute()) {
                    $_SESSION['username'] = $newUsername;
                    $success = "Profile updated successfully.";
                    // refresh local user info
                    $user['username'] = $newUsername;
                    $user['profile_image'] = $imagePath;
                } else {
                    $error = "Update failed: " . $up->error;
                }
                $up->close();
            }
            $chk->close();
        }

    } elseif (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($new === '' || $current === '') {
            $error = "Please fill all password fields.";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match.";
        } else {
            // verify current password (plain text)
            if ($current !== $user['password']) {
                $error = "Current password is incorrect.";
            } else {
                // update new password directly (plain text)
                $up2 = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $up2->bind_param('si', $new, $uid);
                if ($up2->execute()) {
                    $success = "Password changed successfully.";
                    $user['password'] = $new;
                } else {
                    $error = "Password update failed: " . $up2->error;
                }
                $up2->close();
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>My Profile — England Sports</title>
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background:#f5f7fa; font-family:'Poppins',sans-serif; }
    .btn-orange { background-color:#ff7f00; color:#fff; border:none; }
    .btn-orange:hover { background-color:#e56e00; }
    .profile-card { max-width:980px; margin:30px auto; }
    .profile-left { background:#fff; border-radius:12px; padding:22px; height:100%; box-shadow:0 6px 20px rgba(0,0,0,0.05); }
    .profile-right { background:#fff; border-radius:12px; padding:22px; box-shadow:0 6px 20px rgba(0,0,0,0.05); }
    img.profile-pic { width:110px; height:110px; object-fit:cover; border-radius:50%; border:4px solid #f3f3f3; }
  </style>
</head>
<body>

<?php include('topbar.php'); ?>

<div class="container profile-card">
  <div class="row g-4">
    <div class="col-md-4">
      <div class="profile-left text-center">
        <img src="<?= ($user['profile_image'] ?: 'bootstrap/font/user.png'); ?>" class="profile-pic mb-3" alt="Profile">
        <h5 class="mb-0"><?= htmlspecialchars($user['username']); ?></h5>
        <p class="text-muted">Admin</p>
        <a href="index.php" class="btn btn-outline-secondary btn-sm w-100 mb-2">Back to Dashboard</a>
        <a href="logout.php" class="btn btn-dark w-100">Logout</a>
      </div>
    </div>

    <div class="col-md-8">
      <div class="profile-right">
        <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>
        <?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>

        <h6>Update Profile</h6>
        <form method="post" enctype="multipart/form-data" class="mb-4">
          <div class="mb-3">
            <label>Username</label>
            <input name="username" class="form-control" value="<?= htmlspecialchars($user['username']); ?>" required>
          </div>
          <div class="mb-3">
            <label>Profile Image (optional)</label>
            <input type="file" name="profile_image" class="form-control">
          </div>
          <button name="update_profile" class="btn btn-orange">Save</button>
        </form>

        <hr>

        <h6>Change Password</h6>
        <form method="post">
          <div class="mb-3">
            <label>Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>New Password</label>
            <input type="password" name="new_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
          <button name="change_password" class="btn btn-orange">Change Password</button>
        </form>

      </div>
    </div>
  </div>
</div>

</body>
</html>
