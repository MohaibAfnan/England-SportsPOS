<?php
include('../config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate if arrays exist
    if (!isset($_POST['item_name']) || !is_array($_POST['item_name'])) {
        die("Invalid submission: No stock items provided.");
    }

    $item_names = $_POST['item_name'];
    $quantities = $_POST['quantity'];
    $unit_prices = $_POST['unit_price'];

    $success_count = 0;
    $error_count = 0;

    for ($i = 0; $i < count($item_names); $i++) {
        $product_name = mysqli_real_escape_string($conn, trim($item_names[$i]));
        $quantity = isset($quantities[$i]) ? (float)$quantities[$i] : 0;
        $price = isset($unit_prices[$i]) ? (float)$unit_prices[$i] : 0;

        if ($product_name === '' || $quantity <= 0 || $price <= 0) {
            $error_count++;
            continue;
        }

        $query = "INSERT INTO stock (product_name, quantity, price)
                  VALUES ('$product_name', $quantity, $price)";

        if (mysqli_query($conn, $query)) {
            $success_count++;
        } else {
            $error_count++;
        }
    }

    // Redirect back with success message
    header("Location: ../stock.php?added=$success_count&failed=$error_count");
    exit;
} else {
    die("Invalid request method.");
}
?>
