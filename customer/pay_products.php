<?php
include('../config.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header("Location: ../customers.php");
  exit;
}

$customer_id = intval($_POST['customer_id'] ?? 0);
$ids_raw = $_POST['ids'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);

if (empty($ids_raw) || $amount <= 0 || $customer_id <= 0) {
  echo json_encode(['success' => false, 'error' => 'Invalid data']);
  exit;
}

$ids = array_map('intval', explode(',', $ids_raw));

mysqli_begin_transaction($conn);
try {
  foreach ($ids as $id) {
    $rowQ = mysqli_query($conn, "SELECT * FROM customer_products WHERE id = $id FOR UPDATE");
    if (mysqli_num_rows($rowQ) == 0) throw new Exception("Item $id not found");
    $row = mysqli_fetch_assoc($rowQ);
    $remaining = $row['total_price'] - $row['paid_amount'];
    if ($remaining <= 0) continue;
    $pay = min($remaining, $amount);
    $newPaid = $row['paid_amount'] + $pay;
    $newStatus = ($newPaid >= $row['total_price']) ? 'paid' : 'partial';
    if (!mysqli_query($conn, "UPDATE customer_products SET paid_amount = $newPaid, status = '$newStatus' WHERE id = $id")) {
      throw new Exception(mysqli_error($conn));
    }
    $amount -= $pay;
    if ($amount <= 0) break;
  }

  mysqli_commit($conn);
  echo json_encode([
    'success' => true,
    'redirect' => "../view_customer.php?id={$customer_id}&paid=success"
  ]);
  exit;

} catch (Exception $e) {
  mysqli_rollback($conn);
  echo json_encode(['success' => false, 'error' => $e->getMessage()]);
  exit;
}
?>
