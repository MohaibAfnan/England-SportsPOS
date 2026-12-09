<?php
// login.php
include('config.php');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, go to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Settings
$max_attempts = 5;
$lock_minutes = 15;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {
        // Fetch user
        $stmt = $conn->prepare("SELECT id, username, password, failed_attempts, locked_until FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();

            // Check lock
            if (!is_null($user['locked_until']) && (new DateTime() < new DateTime($user['locked_until']))) {
                $error = "Account locked until " . $user['locked_until'] . ". Please try later.";
            } else {
                if ($password == $user['password']) {
                    // Success: reset failed attempts
                    $reset = $conn->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?");
                    $reset->bind_param('i', $user['id']);
                    $reset->execute();
                    $reset->close();

                    // Create session
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = 'admin';

                    // Remember me (optional)
                    if ($remember) {
                        $token = bin2hex(random_bytes(20));
                        setcookie('remember_token', $token, time() + (86400 * 7), '/', '', false, true);
                        // store token in DB (optional)
                    }

                    header("Location: index.php");
                    exit;
                } else {
                    // Wrong password: simple error without attempt counter
                    $error = "Invalid username or password.";
                }
            }
        } else {
            $error = "Invalid username or password.";
        }
        $stmt->close();
    }
}
?>


<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Login — England Sports</title>
  <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: linear-gradient(180deg,#f5f7fa,#ffffff); font-family: 'Poppins', sans-serif; }
    .login-box { max-width:420px; margin:6vh auto; background:#fff; border-radius:12px; box-shadow:0 8px 30px rgba(0,0,0,0.08); padding:28px; }
    .brand { font-weight:700; letter-spacing: 0.4px; }
    .btn-orange { background-color:#ff7f00; color:#fff; border:none; }
    .btn-orange:hover { background-color:#e56e00; }
    .topbar-mock { height:56px; background:#000; color:#fff; display:flex; align-items:center; padding:0 20px; border-radius:8px; margin-bottom:18px; }
    .form-text-muted { font-size:13px; color:#6c757d; }
    .show-pass { cursor:pointer; }
  </style>
</head>
<body>
  <div class="container">
    <div class="login-box">
      <div class="topbar-mock"><div class="brand">ENGLAND SPORTS</div></div>

      <h5 class="mb-3">Sign in to your dashboard</h5>
      <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
      <?php endif; ?>
<?php
$prefilled_username = $_GET['username'] ?? '';
$prefilled_password = $_GET['password'] ?? '';
$updated = isset($_GET['updated']);
?>

<form method="post" novalidate>
  <?php if ($updated): ?>
    <div class="alert alert-success text-center py-2">
      Password updated successfully. Please log in.
    </div>
  <?php endif; ?>

  <div class="mb-3">
    <label class="form-label">Username</label>
    <input name="username" class="form-control" required
      value="<?= htmlspecialchars($prefilled_username ?: ($_POST['username'] ?? '')) ?>">
  </div>

  <div class="mb-3 position-relative">
    <label class="form-label">Password</label>
    <input name="password" id="password" type="password" class="form-control" required
      value="<?= htmlspecialchars($prefilled_password) ?>">
    <small class="position-absolute" style="right:10px; top:38px;">
      <a class="show-pass" onclick="togglePass()">Show</a>
    </small>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <input type="checkbox" name="remember" id="remember">
      <label for="remember" class="form-text-muted">Remember me</label>
    </div>
    <div>
      <a href="forgot_password.php" class="form-text-muted" style="font-size:13px;">Forgot Password?</a>
    </div>
  </div>

  <button name="login" class="btn btn-orange w-100 mb-2">Login</button>
</form>

<script>
function togglePass(){
  var p = document.getElementById('password');
  p.type = (p.type === 'password') ? 'text' : 'password';
}
</script>

<!-- Fixed Footer -->
<div class="footer-brand">
  © 2025 <strong>Mohaib Afnan</strong> | Contact: 03188358361
</div>
<style>
  .footer-brand {
    position: fixed;
    bottom: 10px;
    right: 20px;
    background: rgba(92, 85, 85, 0.61);
    color: #f1f1f1;
    font-size: 11px;
    padding: 6px 14px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    z-index: 1000;
    backdrop-filter: blur(5px);
    transition: all 0.3s ease;
  }

  .footer-brand:hover {
    background: rgba(255, 140, 0, 0.85);
    color: #fff;
    transform: scale(1.03);
  }
</style>

</body>
</html>
