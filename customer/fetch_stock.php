<?php
// customer/fetch_stock.php
include('../config.php'); // relative path
$q = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$out = [];
if ($q !== '') {
    $sql = "SELECT id, product_name, price, quantity FROM stock WHERE product_name LIKE '%$q%' AND quantity > 0 LIMIT 10";
    $res = mysqli_query($conn, $sql);
    while ($r = mysqli_fetch_assoc($res)) $out[] = $r;
}
header('Content-Type: application/json');
echo json_encode($out);
