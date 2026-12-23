<?php
session_start();
include "connection.php";

if (!isset($_SESSION["u"])) {
    echo "Please login first.";
    exit;
}

if (!isset($_POST["food_id"]) || !isset($_POST["qty"])) {
    echo "Invalid request.";
    exit;
}

$food_id = intval($_POST["food_id"]);
$qty = intval($_POST["qty"]);
$email = $_SESSION["u"]["email"];

// Check if item already in cart
$check = Database::search("SELECT * FROM `cart` WHERE `user_email`='$email' AND `food_id`='$food_id'");
if ($check->num_rows > 0) {
    // Update quantity
    Database::iud("UPDATE `cart` SET `qty` = `qty` + $qty WHERE `user_email`='$email' AND `food_id`='$food_id'");
} else {
    // Insert new item
    Database::iud("INSERT INTO `cart` (`qty`, `user_email`, `food_id`) VALUES ($qty, '$email', $food_id)");
}

echo "success";