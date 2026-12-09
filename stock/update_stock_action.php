<?php
include('../config.php');
header('Content-Type: application/json');

$response = ['success' => false];

// Ensure it’s a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['error'] = 'Invalid request method';
    echo json_encode($response);
    exit;
}

// Check if all required keys exist
if (!isset($_POST['id'], $_POST['product_name'], $_POST['quantity'], $_POST['price'])) {
    $response['error'] = 'Missing fields in form submission';
    echo json_encode($response);
    exit;
}

$id = intval($_POST['id']);
$product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
$quantity = (float)$_POST['quantity'];
$price = (float)$_POST['price'];

// Update query
$query = "UPDATE stock SET product_name='$product_name', quantity=$quantity, price=$price WHERE id=$id";

if (mysqli_query($conn, $query)) {
    $response['success'] = true;
} else {
    $response['error'] = mysqli_error($conn);
}

echo json_encode($response);
?>
