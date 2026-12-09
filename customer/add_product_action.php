<?php
// customer/add_product_action.php
include('../config.php');



header('Content-Type: application/json');

$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['error'] = 'Invalid method';
    echo json_encode($response);
    exit;
}

$customer_id = intval($_POST['customer_id']);
$purchase_date = mysqli_real_escape_string($conn, $_POST['purchase_date']);
$payment_option = $_POST['payment_option'] ?? 'later'; // 'now' or 'later'

$product_ids = $_POST['product_id'] ?? [];
$quantities  = $_POST['quantity'] ?? [];
$prices      = $_POST['price'] ?? [];
$new_products = $_POST['new_product_name'] ?? [];

if (empty($product_ids) || count($product_ids) == 0) {
    $response['error'] = 'No products provided';
    echo json_encode($response);
    exit;
}

mysqli_begin_transaction($conn);

try {
    for ($i = 0; $i < count($product_ids); $i++) {
        $pid  = intval($product_ids[$i]);
        $qty  = floatval($quantities[$i]);
        $price = floatval($prices[$i]);
        $product_name = '';

        if ($qty <= 0 || $price <= 0) {
            throw new Exception("Invalid quantity or price at row " . ($i + 1));
        }

        // === CASE 1: Existing product from stock ===
        if ($pid > 0) {
            $sres = mysqli_query($conn, "SELECT product_name, quantity FROM stock WHERE id = $pid FOR UPDATE");
            if (mysqli_num_rows($sres) == 0) {
                throw new Exception("Stock item not found (ID: $pid)");
            }
            $srow = mysqli_fetch_assoc($sres);

            // stock check
            if ($srow['quantity'] < $qty) {
                throw new Exception("Insufficient stock for " . $srow['product_name']);
            }

            $product_name = mysqli_real_escape_string($conn, $srow['product_name']);
            $newQty = $srow['quantity'] - $qty;
            if (!mysqli_query($conn, "UPDATE stock SET quantity = $newQty WHERE id = $pid")) {
                throw new Exception("Stock update failed: " . mysqli_error($conn));
            }
        } 
        // === CASE 2: New product (not in stock) ===
        else {
            // Find the corresponding new product name by index
            $new_name = $new_products[$i] ?? null;
            if (!$new_name) {
                throw new Exception("Missing new product name for row " . ($i + 1));
            }
            $product_name = mysqli_real_escape_string($conn, $new_name);

            // Insert into stock table with initial quantity = 0
            $insStock = "INSERT INTO stock (product_name, quantity, price) VALUES ('$product_name', 0, $price)";
            if (!mysqli_query($conn, $insStock)) {
                throw new Exception("Failed to add new product to stock: " . mysqli_error($conn));
            }
            $pid = mysqli_insert_id($conn); // new stock ID
        }

        // === Insert into customer_products ===
        $total = $qty * $price;
        $paid  = ($payment_option === 'now') ? $total : 0.00;
        $status = ($paid >= $total) ? 'paid' : (($paid > 0) ? 'partial' : 'pending');

        $insCust = "
            INSERT INTO customer_products 
            (customer_id, product_id, product_name, quantity, price, total_price, paid_amount, date, status)
            VALUES 
            ($customer_id, $pid, '$product_name', $qty, $price, $total, $paid, '$purchase_date', '$status')
        ";

        if (!mysqli_query($conn, $insCust)) {
            throw new Exception("Failed to add product to customer: " . mysqli_error($conn));
        }
    }

    mysqli_commit($conn);
    $response['success'] = true;

} catch (Exception $e) {
    mysqli_rollback($conn);
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
