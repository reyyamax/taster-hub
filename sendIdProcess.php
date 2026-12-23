<?php
session_start();
include "connection.php";

if (!isset($_SESSION["u"])) {
    echo "You have to signin to the system for access this function.";
    exit;
}

if (isset($_GET['id'])) {
    $_SESSION['p'] = $_GET['id']; // store only product ID
    echo "Success";
} else {
    echo "No product ID received.";
}