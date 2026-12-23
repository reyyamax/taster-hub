<?php
session_start();
include "connection.php";

// Initialize DB connection
Database::setUpConnection();

header('Content-Type: text/plain');

if (!isset($_SESSION["u"])) {
    echo "fail: not logged in";
    exit;
}

if (!isset($_POST["id"])) {
    echo "fail: missing product ID";
    exit;
}

$id = intval($_POST["id"]);
$email = Database::$connection->real_escape_string($_SESSION["u"]["email"]);

// Check if product exists and belongs to user
$product_rs = Database::search("SELECT * FROM `food` WHERE `id`='$id' AND `user_email`='$email'");
if (!$product_rs) {
    echo "fail: database query error (" . Database::$connection->error . ")";
    exit;
}

if ($product_rs->num_rows !== 1) {
    echo "fail: product not found or not owned by user";
    exit;
}

// Delete associated images from server
$img_rs = Database::search("SELECT * FROM `food_image` WHERE `food_id`='$id'");
if (!$img_rs) {
    echo "fail: database query error while fetching images (" . Database::$connection->error . ")";
    exit;
}

while ($img_data = $img_rs->fetch_assoc()) {
    $img_path = $img_data["img_path"];
    if (file_exists($img_path)) {
        if (!unlink($img_path)) {
            echo "fail: could not delete image file $img_path";
            exit;
        }
    }
}

// Delete image records from DB
$delete_images_sql = "DELETE FROM `food_image` WHERE `food_id`='$id'";
if (!Database::iud($delete_images_sql)) {
    $error = Database::$connection->error ?? "unknown";
    echo "fail: could not delete image records ($error)";
    exit;
}

// Delete the food product record
$delete_product_sql = "DELETE FROM `food` WHERE `id`='$id' AND `user_email`='$email'";
if (!Database::iud($delete_product_sql)) {
    $error = Database::$connection->error ?? "unknown";
    echo "fail: could not delete product record ($error)";
    exit;
}

echo "success";