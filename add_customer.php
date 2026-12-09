<?php
include('config.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $contact = mysqli_real_escape_string($conn, $_POST['contact']);
    $date = date('Y-m-d');

    $insert = "INSERT INTO customers (name, contact, created_at) VALUES ('$name', '$contact', '$date')";
    if (mysqli_query($conn, $insert)) {
        echo "Customer added successfully!";


        header("Location: customers.php");
        exit();
    } else {
        echo "Error adding customer: " . mysqli_error($conn);
    }
}
?>
