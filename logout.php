<?php
// logout.php
session_start();
$_SESSION = [];
session_unset();
session_destroy();
// clear remember cookie if set
setcookie('remember_token', '', time() - 3600, '/', '', false, true);
header("Location: login.php");
exit;
