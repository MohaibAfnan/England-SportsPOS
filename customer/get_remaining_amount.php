<?php
// customer/get_remaining_amount.php
include('../config.php');

$ids_raw = $_POST['ids'] ?? '';
if(empty($ids_raw)) { echo json_encode(['success'=>false,'remaining'=>0]); exit; }

$ids = array_map('intval', explode(',', $ids_raw));
$remaining_total = 0;

foreach($ids as $id){
    $rowQ = mysqli_query($conn, "SELECT total_price, paid_amount FROM customer_products WHERE id=$id");
    if($row = mysqli_fetch_assoc($rowQ)){
        $remaining_total += max(0, $row['total_price'] - $row['paid_amount']);
    }
}

echo json_encode(['success'=>true, 'remaining'=>$remaining_total]);
