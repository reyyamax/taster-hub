<?php
session_start();
include "connection.php";

if (!isset($_SESSION["u"])) {
    echo "You must log in first!";
    exit;
}

$food_id = intval($_POST['id'] ?? 0);

if ($food_id > 0) {
    $user_email = $_SESSION["u"]["email"];

    // Check if product already in cart
    $cart_rs = Database::search("SELECT * FROM cart WHERE user_email='$user_email' AND food_id='$food_id'");
    if ($cart_rs && $cart_rs->num_rows > 0) {
        echo "Product already in cart!";
    } else {
        // Insert new row with qty=1
        Database::iud("INSERT INTO cart(user_email, food_id, qty) VALUES('$user_email', '$food_id', 1)");
        echo "Product added successfully!";
    }
} else {
    echo "Invalid product ID!";
}