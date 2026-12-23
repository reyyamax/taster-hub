<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "connection.php";
Database::setUpConnection();
$conn = Database::$connection;

header("Content-Type: text/plain; charset=UTF-8");

if (!isset($_SESSION["u"]["email"])) {
    echo "Please login first.";
    exit();
}

$invoiceId = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
$buyerEmail = trim((string)$_SESSION["u"]["email"]);

if ($invoiceId === false || $invoiceId < 1) {
    echo "Invalid invoice ID.";
    exit();
}

if (!filter_var($buyerEmail, FILTER_VALIDATE_EMAIL)) {
    echo "Invalid login session.";
    exit();
}

$safeEmail = $conn->real_escape_string($buyerEmail);


$deleted = $conn->query(
    "DELETE FROM `invoice`
     WHERE `invoice_id`='" . (int)$invoiceId . "'
     AND `user_email`='" . $safeEmail . "'
     LIMIT 1"
);

if (!$deleted) {
    error_log("deleteInvoiceProcess.php: " . $conn->error);
    echo "Could not delete invoice.";
    exit();
}

if ($conn->affected_rows !== 1) {
    echo "Invoice not found or access denied.";
    exit();
}

echo "success";