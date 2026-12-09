<?php
include('../config.php');
if (!isset($_GET['id'])) { header("Location: ../stock.php"); exit; }
$id = (int)$_GET['id'];

mysqli_query($conn, "DELETE FROM stock WHERE id = $id");
header("Location: ../stock.php");
exit;
?>
