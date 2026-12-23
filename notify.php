<?php
/*
 * PayHere server-to-server callback.
 *
 * Do not open this page in a browser to test it. PayHere POSTs to this URL
 * after payment. This script verifies md5sig and creates invoices only when
 * PayHere reports status_code = 2.
 */

require_once "connection.php";
require_once "payhereOrderHelper.php";

Database::setUpConnection();
$conn = Database::$connection;
header("Content-Type: text/plain; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo "Method Not Allowed";
    exit();
}

try {
    $payhereConfig = payhereOrderConfig();
    payhereOrderProcessNotification($conn, $payhereConfig, $_POST);

    /* PayHere only needs a successful HTTP response from this callback. */
    http_response_code(200);
    echo "OK";
} catch (Throwable $error) {
    /* Keep technical details out of the public callback response. */
    error_log("notify.php PayHere callback: " . $error->getMessage());
    http_response_code(500);
    echo "Notification processing failed";
}