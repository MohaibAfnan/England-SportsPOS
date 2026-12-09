<?php
include('config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $contact = isset($_POST['contact']) ? trim($_POST['contact']) : '';

    if ($id <= 0 || $name === '' || $contact === '') {
        echo "Invalid input data.";
        exit;
    }

    // Escape to prevent SQL injection
    $name = mysqli_real_escape_string($conn, $name);
    $contact = mysqli_real_escape_string($conn, $contact);

    // Update record
    $query = "UPDATE customers 
              SET name = '$name', contact = '$contact'
              WHERE id = $id";

    if (mysqli_query($conn, $query)) {
        echo "Customer updated successfully.";
    } else {
        echo "Error updating customer: " . mysqli_error($conn);
    }
} else {
    echo "Invalid request method.";
}
?>
