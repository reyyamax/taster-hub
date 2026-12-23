<?php
session_start();
include "connection.php";

// Make sure the user is logged in
if (!isset($_SESSION["u"])) {
    echo "Unauthorized";
    exit();
}

// Check if cat_name is sent
if (isset($_POST['cat_name']) && !empty(trim($_POST['cat_name']))) {
    $cat_name = trim($_POST['cat_name']);

    // Ensure database connection
    Database::setUpConnection();

    // Escape input
    $cat_name = Database::$connection->real_escape_string($cat_name);

    // Check if category already exists
    $check = Database::$connection->query("SELECT * FROM category WHERE cat_name='$cat_name'");
    if ($check->num_rows > 0) {
        echo "Category already exists";
        exit();
    }

    // Insert new category
    $insert = Database::$connection->query("INSERT INTO category (cat_name) VALUES ('$cat_name')");
    if ($insert) {
        // Send new cat_id in header for JS
        header("newId: " . Database::$connection->insert_id);
        echo "success";
        exit();
    } else {
        echo "Database error: " . Database::$connection->error;
        exit();
    }
} else {
    echo "Category name cannot be empty";
    exit();
}
?>