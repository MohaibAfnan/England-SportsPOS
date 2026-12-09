<?php
// customer/delete_product.php
include('../config.php');
header('Content-Type: application/json');

$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  $response['error'] = 'Invalid request method';
  echo json_encode($response);
  exit;
}

$id = intval($_POST['id'] ?? 0);
$customer_id = intval($_POST['customer_id'] ?? 0);

if ($id <= 0) {
  $response['error'] = 'Invalid ID';
  echo json_encode($response);
  exit;
}

$q = mysqli_query($conn, "SELECT * FROM customer_products WHERE id=$id");
if (mysqli_num_rows($q) == 0) {
  $response['error'] = 'Product not found';
  echo json_encode($response);
  exit;
}

$r = mysqli_fetch_assoc($q);

mysqli_begin_transaction($conn);
try {
  // restore stock if product_id present
  if ($r['product_id'] > 0) {
    $pid = intval($r['product_id']);
    $restQty = $r['quantity'];
    mysqli_query($conn, "UPDATE stock SET quantity = quantity + $restQty WHERE id=$pid");
  }

  mysqli_query($conn, "DELETE FROM customer_products WHERE id=$id");
  mysqli_commit($conn);

  $response['success'] = true;
  // 🔧 Fixed redirect path
  $response['redirect'] = "/england/view_customer.php?id={$customer_id}&deleted=success";

} catch (Exception $e) {
  mysqli_rollback($conn);
  $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>
